import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import {execFile,execFileSync,spawn} from 'node:child_process';
import {promisify} from 'node:util';
import {base,argv,runtime,check,mail,php,signIn,loginAPI,newReq,bearer,sql,sqlQuote} from './shared.mjs';
const helper='qa/final-acceptance-after-fix/run-tools/fixture.php';
const file=path.join(runtime,'execution/processes.json');
const procs=JSON.parse(await fs.readFile(file,'utf8'));
const options={...argv,timeout:65000};
const entry=path.join(runtime,'artisan-qa.php');
const artifact={actors:['CUSTOMER_A','OPS_QA','SYSTEM'],tool:'Worker PHP audit / Mailpit / MySQL QA'};
const cli=(...args)=>promisify(execFile)('php',[entry,...args],options);
const getMessages=async (email,code)=>{
    for(let attempt=0;attempt<22;attempt++){
        const response=await fetch(mail+'/api/v1/search?query='+encodeURIComponent('to:'+email));
        assert.equal(response.status,200);
        const messages=((await response.json()).messages||[]).filter(m=>m.Subject?.includes(code));
        if(messages.length)return messages;
        await new Promise(r=>setTimeout(r,300));
    }
    return [];
};
const status=()=>sql('SELECT DATABASE(),@@port');
assert.equal(status(),'sneakershop_qa_after_fix\t3307');
assert.ok(Number.isSafeInteger(procs.worker)&&procs.worker>0);
const a=php(helper,'user','CUSTOMER_A'),p=php(helper,'catalog','1').products[0];
const c=await newReq();
await signIn(c,'CUSTOMER_A',a);
const t=await loginAPI(c,'CUSTOMER_A',a);
const add=await c.post('/api/cart',{headers:bearer(t),data:{product_id:p.id,product_variant_id:p.variant,quantity:1}});
assert.equal(add.status(),201);
let success;
try{
    execFileSync('powershell',['-NoProfile','-Command','Stop-Process -Id '+procs.worker+' -ErrorAction SilentlyContinue'],argv);
    const leftoverBefore=Number(sql('SELECT COUNT(*) FROM jobs'));
    let code,initialJobs;
    success=await check('queue','FA-216','Dừng đúng worker của QA, đặt đơn thật, kích lỗi SMTP loopback, thử lại đúng job và xác nhận thư',async seen=>{
        const before=sql('SELECT stock FROM product_variants WHERE id='+p.variant);
        const order=await c.post('/api/orders',{headers:bearer(t),data:{full_name:'QA Queue',email:a.email,phone:'0901234567',address:'QA local'}});
        assert.equal(order.status(),201);
        code=(await order.json()).data.order_code;
        initialJobs=Number(sql('SELECT COUNT(*) FROM jobs'))-leftoverBefore;
        assert.ok(initialJobs>=1);
        const failedBefore=Number(sql('SELECT COUNT(*) FROM failed_jobs'));
        const prepare={...options,env:{...options.env,MAIL_HOST:'127.0.0.1',MAIL_PORT:'11936'}};
        await promisify(execFile)('php',[entry,'queue:work','database','--stop-when-empty','--tries=3','--timeout=13','--no-ansi'],prepare);
        const failed=sql('SELECT uuid FROM failed_jobs ORDER BY id DESC LIMIT 1');
        assert.match(failed,/^[0-9a-f-]{30,}$/i);
        assert.ok(Number(sql('SELECT COUNT(*) FROM failed_jobs'))>failedBefore);
        const afterFault=sql('SELECT stock FROM product_variants WHERE id='+p.variant);
        assert.equal(Number(afterFault),Number(before)-1);
        await cli('queue:retry',failed,'--no-ansi');
        await cli('queue:work','database','--stop-when-empty','--tries=3','--timeout=15','--no-ansi');
        const received=await getMessages(a.email,code);
        assert.equal(received.length,1);
        assert.equal(sql('SELECT COUNT(*) FROM failed_jobs WHERE uuid='+sqlQuote(failed)),'0');
        assert.equal(sql('SELECT stock FROM product_variants WHERE id='+p.variant),afterFault);
        seen.order=code;seen.enqueued=initialJobs;seen.failedAndRecovered=true;seen.emails=received.length;seen.stockAfter=Number(afterFault);
    },artifact);
    if(success==='Đạt'){
        await check('queue','FA-137','Sau worker khởi động lại, đối chiếu email theo đúng mã đơn đã đưa vào hàng đợi',async seen=>{
            seen.code=code;seen.initialJobs=initialJobs;
            assert.ok(initialJobs>=1);assert.equal((await getMessages(a.email,code)).length,1);
            assert.equal(sql('SELECT COUNT(*) FROM orders WHERE order_code='+sqlQuote(code)),'1');
            seen.delivered=true;
        },artifact);
    }
}finally{
    const replacement=spawn('php',[entry,'queue:work','database','--sleep=1','--timeout=15','--tries=2'],{...argv,detached:true,stdio:'ignore'});
    replacement.unref();
    procs.worker=replacement.pid;
    await fs.writeFile(file,JSON.stringify(procs), 'utf8');
    await c.dispose();
}
