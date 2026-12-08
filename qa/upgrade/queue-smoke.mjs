import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import {once} from 'node:events';
import {randomUUID} from 'node:crypto';
import {execFileSync, spawn} from 'node:child_process';
import {createRequire} from 'node:module';

const {request} = createRequire(import.meta.url)('../node_modules/playwright');
const output = 'qa/upgrade/evidence';
const baseURL = 'http://127.0.0.1:8191';
const secondURL = 'http://127.0.0.1:8193';
const mail = 'http://127.0.0.1:8106';
assert.equal(process.env.DB_DATABASE,'sneakershop_upgrade_http');
assert.equal(process.env.DB_PORT,'3307');
const client = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe';
const mysql = query => execFileSync(client,['--no-defaults','--no-login-paths','--protocol=TCP','--host=127.0.0.1',
    '--port=3307','--user=root','--database=sneakershop_upgrade_http','-r','-N','-B','-e',query],{encoding:'utf8',windowsHide:true}).trim();
assert.match(mysql('SELECT @@datadir'),/[\\/]qa[\\/]mysql-data[\\/]$/i);
const qaMailFile = path.join(process.env.TEMP, 'sneakershop-upgrade-queue-smoke.db');
const mailpit = spawn('C:/laragon/bin/mailpit/1.22.3/mailpit.exe',
    ['--listen=127.0.0.1:8106','--smtp=127.0.0.1:1126','--database='+qaMailFile],{windowsHide:true,stdio:'ignore'});
const cmd = (args,port='1126') => execFileSync('php',['artisan',...args],{
    encoding:'utf8',windowsHide:true,timeout:55000,
    env:{...process.env, MAIL_URL:'null', MAIL_PORT:port, BROADCAST_CONNECTION:'null'},
});
const [pId,vId] = mysql('SELECT p.id,v.id FROM products p JOIN product_variants v ON v.product_id=p.id WHERE p.status=1 AND v.status=1 AND p.deleted_at IS NULL AND v.deleted_at IS NULL AND v.stock>=5 ORDER BY v.id LIMIT 1').split('\t').map(Number);
const [secondProduct,secondVariant] = mysql('SELECT p.id,v.id FROM products p JOIN product_variants v ON v.product_id=p.id WHERE p.status=1 AND v.status=1 AND p.deleted_at IS NULL AND v.deleted_at IS NULL AND v.stock>=5 AND v.id!='+vId+' ORDER BY v.id LIMIT 1').split('\t').map(Number);
assert.ok(pId && vId && secondProduct && secondVariant);
const stock = id => Number(mysql('SELECT stock FROM product_variants WHERE id='+id));
const maxJob = () => Number(mysql('SELECT COALESCE(MAX(id),0) FROM jobs'));
const jobs = (after,label) => Number(mysql('SELECT COUNT(*) FROM jobs WHERE id>'+after+" AND JSON_UNQUOTE(JSON_EXTRACT(payload,'$.displayName')) LIKE '%"+label+"'"));
const responseData = async order => (await (await fetch(mail+'/api/v1/search?query='+order.order_code,{signal:AbortSignal.timeout(5000)})).json()).messages || [];
const rows=[];
let failure;
const http = await request.newContext({baseURL});
async function evidence(caseId,run) {
    try { rows.push({id:caseId,status:'Đạt',role:'Customer, Admin và worker QA',actual:await run()}); }
    catch (error) { failure ||= error; rows.push({id:caseId,status:'Không đạt',role:'QA',actual:String(error.message).split('\n').slice(0,8).join('\n')}); }
}
async function csrf(ctx) {
    const response = await ctx.get('/');
    const token = (await response.text()).match(/name="csrf-token"\s+content="([^"]+)"/)?.[1];
    assert.ok(token);
    return token;
}
async function drain(port='1126') {
    const log = cmd(['queue:work','--stop-when-empty','--sleep=1','--timeout=10','--tries=1','--no-ansi'],port);
    await fs.appendFile(output+'/queue-smoke-worker.log',log);
}
try {
    for (let attempt=0;attempt<30;attempt++) {
        try {
            const info=await (await fetch(mail+'/api/v1/info',{signal:AbortSignal.timeout(2000)})).json();
            assert.equal(path.resolve(info.Database),path.resolve(qaMailFile));
            break;
        } catch (error) {
            if (attempt===29) throw error;
            await new Promise(resolve=>setTimeout(resolve,250));
        }
    }
    const unique=randomUUID().slice(0,8);
    const email='queue-'+unique+'@example.test';
    const password='qa-queue-'+unique;
    const signup=await http.post('/api/register',{data:{name:'QA queue',email,password,password_confirmation:password},headers:{Accept:'application/json'}});
    assert.equal(signup.status(),201);
    const {token,user}=await signup.json();
    const headers={Authorization:'Bearer '+token,Accept:'application/json'};
    const admin=await request.newContext({baseURL});
    assert.equal((await admin.post('/dang-nhap',{form:{_token:await csrf(admin),email:'admin@webanhang.com',password:'12345678'},maxRedirects:0})).status(),302);
    const data={full_name:'QA queue',email,phone:'0912345678',address:'QA queue'};
    async function add(product,variant) {
        const response=await http.post('/api/cart',{headers,data:{product_id:product,product_variant_id:variant,quantity:1}});
        assert.equal(response.status(),201);
    }
    await add(pId,vId);
    await add(secondProduct,secondVariant);
    const before=[stock(vId),stock(secondVariant)];
    const start=maxJob();
    let order;
    await evidence('FA-172',async()=>{
        const replies=await Promise.all([http.post('/api/orders',{data,headers}),http.post(secondURL+'/api/orders',{data,headers})]);
        assert.deepEqual(replies.map(p=>p.status()).sort(),[201,422]);
        order=(await replies.find(p=>p.status()===201).json()).data;
        assert.deepEqual([stock(vId),stock(secondVariant)],before.map(n=>n-1));
        assert.equal(mysql('SELECT COUNT(*) FROM orders WHERE user_id='+user.id),'1');
        assert.equal((await (await http.get('/api/cart',{headers})).json()).data.length,0);
        assert.equal(jobs(start,'OrderPlacedMail'),1);
        assert.equal(jobs(start,'NewOrderPlaced'),1);
        return 'Hai request cùng giỏ, một đơn, trừ một ở hai SKU, một job email và một job thông báo.';
    });
    await evidence('FA-173',async()=>{
        const mark=maxJob();
        const route='/admin/don-hang/'+order.id+'/cap-nhat';
        const form={_token:await csrf(admin),status:'cancelled'};
        const results=await Promise.all([admin.post(route,{form,maxRedirects:0}),admin.post(secondURL+route,{form,maxRedirects:0})]);
        assert.deepEqual(results.map(p=>p.status()),[302,302]);
        assert.equal(mysql('SELECT status FROM orders WHERE id='+order.id),'cancelled');
        assert.deepEqual([stock(vId),stock(secondVariant)],before);
        assert.equal(jobs(mark,'OrderStatusUpdated'),1);
        return 'Hai yêu cầu admin, đơn nhiều SKU hủy một lần, kho phục hồi và có một job cập nhật.';
    });
    await evidence('FA-137',async()=>{
        assert.equal((await responseData(order)).length,0);
        assert.equal(jobs(start,'OrderPlacedMail'),1);
        await drain();
        assert.equal(jobs(start,'OrderPlacedMail'),0);
        assert.ok((await responseData(order)).some(item=>/Xác nhận đơn/i.test(item.Subject)));
        return 'Khi worker dừng, đơn và job vẫn tồn tại. Sau khởi động worker, Mailpit nhận thư.';
    });
    await evidence('FA-216',async()=>{
        await add(pId,vId);
        const mark=Number(mysql('SELECT COALESCE(MAX(id),0) FROM failed_jobs'));
        const placed=await http.post('/api/orders',{headers,data});
        assert.equal(placed.status(),201);
        const recovered=(await placed.json()).data;
        const expectedStock=stock(vId);
        assert.equal((await responseData(recovered)).length,0);
        await drain('1199');
        const failed=mysql('SELECT uuid FROM failed_jobs WHERE id>'+mark+" AND JSON_UNQUOTE(JSON_EXTRACT(payload,'$.displayName')) LIKE '%OrderPlacedMail%' ORDER BY id DESC LIMIT 1");
        assert.match(failed,/^[a-f\d-]{36}$/);
        await fs.appendFile(output+'/queue-smoke-worker.log',cmd(['queue:retry',failed,'--no-ansi']));
        await drain();
        assert.ok((await responseData(recovered)).some(item=>/Xác nhận đơn/i.test(item.Subject)));
        assert.equal(mysql('SELECT COUNT(*) FROM orders WHERE user_id='+user.id),'2');
        assert.equal(stock(vId),expectedStock);
        return 'SMTP cổng QA đóng tạo failed_jobs; retry đúng job gửi thư, giữ nguyên số đơn và tồn.';
    });
    await admin.dispose();
} finally {
    await http.dispose();
    if (mailpit.exitCode===null) {
        mailpit.kill();
        await once(mailpit,'exit');
    }
    await fs.writeFile(output+'/queue-smoke.json',JSON.stringify(rows,null,2));
}
console.log(JSON.stringify(rows.map(({id,status})=>({id,status}))));
process.exitCode=Number(Boolean(failure));
