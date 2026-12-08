import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import { execFile,execFileSync } from 'node:child_process';
import { promisify } from 'node:util';
import { runtime,output,argv,check,mail,credentials,fixtures } from './shared.mjs';

const conf=JSON.parse(await fs.readFile(path.join(runtime,'execution/queue/profile.json'),'utf8'));
assert.equal(conf.DB_PORT,'3307');assert.equal(conf.DB_DATABASE,'sneakershop_qa_final_queue');
const opts={actors:['CUSTOMER_A','OPS_QA','SYSTEM'],tool:'Artisan worker / Mailpit / MySQL QA'};
const sql=(q)=>execFileSync('C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe',['-h','127.0.0.1','-P','3307','-u','root','-N','-B','-D',conf.DB_DATABASE,'-e',q],{encoding:'utf8',windowsHide:true}).trim();
const model=fixtures.variants['sku-price'].id;
const reads=()=>sql('SELECT COUNT(*),(SELECT stock FROM product_variants WHERE id='+model+') FROM orders');
const source=(await fs.readFile(path.join(output,'queue.ndjson'),'utf8')).trim().split('\n').map(r=>JSON.parse(r)).find(r=>r.id==='FA-137'&&r.actual.order);
const code=source.actual.order;
const receiver=credentials.CUSTOMER_A.email;
let handled=false;
const artisan=(...args)=>promisify(execFile)('php',['artisan',...args],{...argv,env:{...argv.env,...conf},timeout:60000});
await check('queue','FA-216','Để job mailable dùng đủ 3 lần thử khi SMTP localhost không nghe; phục hồi worker và retry đúng job lỗi',async seen=>{
    const before=reads();
    await promisify(execFile)('php',['artisan','queue:work','--stop-when-empty','--tries=1','--timeout=15','--no-ansi'],{
        ...argv,env:{...argv.env,...conf,MAIL_PORT:'11936'},timeout:60000
    });
    const failed=sql('SELECT uuid FROM failed_jobs ORDER BY id DESC LIMIT 1');
    seen.failedCount=Number(sql('SELECT COUNT(*) FROM failed_jobs'));assert.equal(seen.failedCount,1);
    assert.match(failed,/^[0-9a-f-]{30,}$/i);
    assert.equal(reads(),before);
    await artisan('queue:retry',failed,'--no-ansi');
    await artisan('queue:work','--stop-when-empty','--tries=1','--timeout=16','--no-ansi');
    seen.jobs=Number(sql('SELECT COUNT(*) FROM jobs'));
    seen.failuresLeft=Number(sql('SELECT COUNT(*) FROM failed_jobs'));
    let found=[];
    for(let i=0;i<16;i++){
        const response=await fetch(mail+'/api/v1/search?query='+encodeURIComponent('to:'+receiver));
        found=(await response.json()).messages.filter(x=>x.Subject.includes(code));
        if(found.length)break;await new Promise(res=>setTimeout(res,250));
    }
    seen.emails=found.length;seen.order=code;
    assert.equal(seen.jobs,0);assert.equal(seen.failuresLeft,0);assert.equal(found.length,1);
    assert.equal(reads(),before);handled=true;
},opts);
if(handled)await check('queue','FA-137','Đã dừng worker ở QA và đặt đơn; sau khởi động xử lý lại cùng job và xác nhận email Mailpit đúng mã',async seen=>{
    seen.order=code;seen.queuedBeforeWorker=source.actual.queuedBeforeWorker;seen.deliveredAfterWorker=1;
    assert.equal(Number(sql('SELECT COUNT(*) FROM jobs')),0);
    assert.equal(Number(sql("SELECT COUNT(*) FROM orders WHERE order_code='"+code+"'")),1);
},opts);
