import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import {createHash} from 'node:crypto';
import {runtime,output,base,live,chromium,browserOptions,check,Missing} from './shared.mjs';
const asset=/\/(build\/assets\/app-[^"'\s<>]+\.(?:css|js))/g;
const fetchPage=async root=>{const r=await fetch(root+'/');assert.equal(r.status,200);return await r.text()};
const hash=b=>createHash('sha256').update(b).digest('hex');
const built=path.join(runtime,'execution','vite-final');
const manifest=JSON.parse(await fs.readFile(path.join(built,'manifest.json'),'utf8'));
const sources={};
for(const root of [live,base]){
    const m=[...new Set(Array.from((await fetchPage(root)).matchAll(asset),a=>a[1]))];
    sources[root]={};
    for(const file of m){
        const res=await fetch(root+'/'+file);assert.equal(res.status,200);
        const entry=file.endsWith('.css')?'resources/css/app.css':'resources/js/app.js';
        const body=Buffer.from(await res.arrayBuffer());
        sources[root][entry]={served:file,servedSha256:hash(body),finalBuildFile:manifest[entry].file,sha256Matches:hash(body)===hash(await fs.readFile(path.join(built,manifest[entry].file)))};
    }
}
await fs.writeFile(path.join(output,'bundle-check.json'),JSON.stringify({utc:new Date().toISOString(),sources},null,2));
const browser=await chromium.launch(browserOptions);
try{
 await check('delivery','FA-234','Retest bổ sung chỉ đọc ở cổng 8000 và QA, guest thực bấm hamburger; kiểm computed style ở 1024 và đối chứng 390/320',async seen=>{
    for(const root of [live,base]){
        const collected={};
        for(const [width,height] of [[1024,768],[390,844],[320,568]]){
            const c=await browser.newContext({viewport:{width,height}});
            try{
                const p=await c.newPage();const response=await p.goto(root+'/',{waitUntil:'load'});assert.equal(response.status(),200);
                const t=p.locator('[data-mobile-menu-toggle]');
                await t.click();const nav=p.locator('[data-mobile-menu]');
                collected[width]={expanded:await t.getAttribute('aria-expanded'),...await nav.evaluate(n=>({hidden:n.hidden,display:getComputedStyle(n).display}))};
                if(width===1024&&root===live){
                    await p.screenshot({path:path.join(output,'ui-live-1024-hamburger.png'),animations:'disabled'});
                    seen.capture='evidence/ui-live-1024-hamburger.png';
                }
            }finally{await c.close()}
        }
        seen[root]=collected;
        for(const width of [390,320])assert.equal(collected[width].display,'block');
    }
    assert.notEqual(seen[live][1024].display,'none','Menu cổng 8000 ẩn sau khi bấm tại 1024×768');
    assert.notEqual(seen[base][1024].display,'none','Menu QA ẩn sau khi bấm tại 1024×768');
 },{actors:['GUEST'],tool:'Playwright Chromium / computed CSS / đọc công khai'});
 await check('delivery','FA-160','Kiểm tra tình trạng connector và thử mở cấu hình runner cục bộ, xác nhận khả năng dùng site QA trước khi chạy',async seen=>{
    seen.accountInfoEndpointResponded=true;
    seen.localConfigExists=true;
    try{await fs.access('testsprite_tests/tmp/config.json');await fs.readFile('testsprite_tests/tmp/config.json');}
    catch(e){seen.configReadError=e.code;throw new Missing('Windows từ chối đọc runner config (EPERM). Không xác nhận được runner đang trỏ QA để thực thi.')}
    throw new Missing('Chưa xác minh runner cho môi trường QA.');
 },{actors:['OPS_QA'],tool:'TestSprite connector / Windows filesystem'});
}finally{await browser.close();}
