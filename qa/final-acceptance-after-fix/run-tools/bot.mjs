import assert from 'node:assert/strict';
import { chromium, request, base, runtime, env, vp, browserOptions, check, Missing } from './shared.mjs';
import fs from 'node:fs/promises';
import path from 'node:path';

const mock='http://127.0.0.1:8140';
const context=await request.newContext({baseURL:mock,timeout:15000});
const real=await request.newContext({baseURL:base,timeout:15000});
const browser=await chromium.launch(browserOptions);
async function csrfFor(req,origin) {
    const response=await req.get(origin+'/');
    assert.equal(response.status(),200);
    const token=(await response.text()).match(/name="csrf-token"\s+content="([^"]+)"/)?.[1];
    assert.ok(token);return token;
}
const post=(rq,origin,token,msg,mode)=>rq.post(origin+'/chatbot/message',{
    data:{message:msg},headers:{Accept:'application/json','X-CSRF-TOKEN':token,'X-QA-Provider':mode||'ok'},maxRedirects:0,
});
const common={actors:['GUEST'],tool:'HTTP Playwright và Laravel Http::fake QA'};
try {
    await check('bot','FA-083','Kiểm credential Gemini của profile QA và điều kiện gọi upstream thật',async seen=>{
        seen.qaCredential=!!env.GEMINI_API_KEY&&!['(empty)','(null)'].includes(env.GEMINI_API_KEY);
        if(!seen.qaCredential) throw new Missing('Profile QA chưa có khóa Gemini. Đã giữ ca gọi thật riêng khỏi fake.');
        throw new Missing('Cần xác nhận phạm vi khóa Gemini trước khi gửi yêu cầu thật.');
    },common);
    await check('bot','FA-160','Thử đọc cấu hình runner TestSprite tại workspace',async seen=>{
        try{await fs.access(path.join('testsprite_tests','tmp','config.json'),fs.constants.R_OK); await fs.readFile(path.join('testsprite_tests','tmp','config.json'));}
        catch(e){seen.errorCode=e.code;throw new Missing('Cấu hình TestSprite runner không đọc được ('+e.code+').');}
        throw new Missing('Chưa có xác nhận cấu hình runner trỏ QA; giữ smoke Playwright riêng.');
    },{actors:['OPS_QA'],tool:'Kiểm quyền truy cập runner TestSprite'});
    const token=await csrfFor(context,mock), rToken=await csrfFor(real,base);
    await check('bot','FA-084','POST trống/quá biên 501 và kiểm JSON errors của Laravel qua HTTP',async seen=>{
        const missing=await post(context,mock,token,'','ok');
        const long=await post(context,mock,token,'x'.repeat(501),'ok');
        seen.http=[missing.status(),long.status()];
        for(const reply of [missing,long]){
            assert.equal(reply.status(),422);assert.ok((await reply.json()).errors.message.length);
        }
    },common);
    await check('bot','FA-085','Mô phỏng Gemini 503, timeout; gửi request thật vào server QA không có khóa',async seen=>{
        const actual=await post(real,base,rToken,'Giày QA','ok');
        const unavailable=await post(context,mock,token,'Giày QA','unavailable');
        const timeout=await post(context,mock,token,'Giày QA','timeout');
        seen.http=[actual.status(),unavailable.status(),timeout.status()];
        for(const reply of [actual,unavailable,timeout]){
            assert.equal(reply.status(),503);const data=await reply.json();assert.equal(data.success,false);
            assert.doesNotMatch(data.reply,/api.key|ConnectionException|qa-fake-provider-key/i);
        }
    },common);
    await check('bot','FA-322','POST /chatbot/message trên Laravel thật với HTTP upstream được fake',async seen=>{
        const p=await post(context,mock,token,'Tìm mẫu giày QA','ok');
        seen.http=p.status();assert.equal(p.status(),200);
        const data=await p.json();assert.equal(data.success,true);assert.ok(data.reply.length);assert.ok(Array.isArray(data.products));seen.reply=data.reply;
    },common);
    await check('bot','FA-205','Đo prompt catalog khi provider fake và timeout/JSON rỗng; chạy 1/500/501 ký tự',async seen=>{
        const bodies=[];
        for(const [message,mode,status] of [['x','audit',200],['x'.repeat(500),'ok',200],['x'.repeat(501),'ok',422],['giày','timeout',503],['giày','empty',503],['sản phẩm ngoài catalog','no-match',200]]){
            const reply=await post(context,mock,token,message,mode);const j=await reply.json();
            bodies.push([message.length,mode,reply.status()]);seen.http=bodies;
            assert.equal(reply.status(),status);
            if(mode==='audit'){
                seen.transport=j.reply;assert.match(j.reply,/catalog=100 private=0 nonSellable=0 hidden=0/);
            }
            assert.doesNotMatch(JSON.stringify(j),/qa-fake-provider-key/);
        }
    },common);
    for(const [width,height] of vp){
        const c=await browser.newContext({viewport:{width,height},extraHTTPHeaders:{'X-QA-Provider':'markup'}});
        const p=await c.newPage();
        await check('bot','FA-087','Mở widget thật với fake Gemini chứa HTML/script trơ, nhập thẻ dạng text và kiểm DOM',async seen=>{
            await p.goto(mock+'/',{waitUntil:'domcontentloaded'});
            await p.locator('#sneaker-chat-toggle').click();
            await p.locator('#sneaker-chat-text').fill('<strong data-qa-text>QA user</strong>');
            const completed=p.waitForResponse(res=>res.url().endsWith('/chatbot/message') && res.request().method()==='POST');
            await p.locator('#sneaker-chat-send').click();
            seen.http=(await completed).status();
            assert.equal(seen.http,200);
            await p.locator('#sneaker-chat-messages').getByText('<em data-qa-text>QA fixture</em><script>void(0)</script>',{exact:true}).waitFor();
            assert.equal(await p.locator('#sneaker-chat-messages [data-qa-text], #sneaker-chat-messages script').count(),0);
            assert.match(await p.locator('#sneaker-chat-messages').innerText(),/<strong data-qa-text>/);
        },{actors:['GUEST'],tool:'Playwright / Chromium + Laravel Http::fake',viewport:width+'×'+height});
        await c.close();
    }
    await check('bot','FA-086','Gửi liên tiếp cho bucket guest đã dùng và quan sát 429/Retry-After sau số request hợp lệ',async seen=>{
        const counts={};
        for(let i=0;i<21;i++){
            const response=await post(context,mock,token,'QA rate sample '+i,'ok');
            counts[response.status()]=(counts[response.status()]||0)+1;
            if(response.status()===429)seen.retryAfter=Number(response.headers()['retry-after']);
        }
        seen.counts=counts;assert.ok(counts[429]>=1);assert.ok(seen.retryAfter>0);
    },common);
    await check('bot','FA-088','GET /chatbot-test trên server Laravel và kiểm route widget thực vẫn tồn tại',async seen=>{
        const nonexistent=await real.get('/chatbot-test');seen.dev=nonexistent.status();
        assert.equal(nonexistent.status(),404);
        const widget=await real.get('/');assert.match(await widget.text(),/sneaker-chat-toggle/);
    },common);
} finally {
    await context.dispose();await real.dispose();await browser.close();
}
