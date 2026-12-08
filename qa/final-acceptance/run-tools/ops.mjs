import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import { execFile,execFileSync } from 'node:child_process';
import { promisify } from 'node:util';
import { request,base,mail,check,clean,credentials,fixtures as f,env,argv,output,runtime,php,sql,sqlQuote,bearer } from './shared.mjs';

const helper='qa/final-acceptance/run-tools/fixture.php';
const options={actors:['OPS_QA'],tool:'Artisan / MySQL QA'};
const origin='http://127.0.0.1:8132',queueDir=path.join(runtime,'execution/queue');
const mysql=(db,query)=>execFileSync('C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe',[
    '-h','127.0.0.1','-P','3307','-u','root','-N','-B','-D',db,'-e',query,
],{encoding:'utf8',windowsHide:true,timeout:15000}).trim();
const exec=promisify(execFile);
async function cmd(t,parameters,environment={}){
    const run=await exec('php',['artisan',t,...parameters],{...argv,env:{...argv.env,...environment},timeout:60000,maxBuffer:1024*1024});
    return run.stdout.trim();
}
const parseStat=line=>line.split('\t').map(Number);
const queueDB='sneakershop_qa_final_queue';
const queueValue=(query)=>mysql(queueDB,query);
async function waitInbox(email,orderCode){
    for(let i=0;i<20;i++){
        const res=await fetch(mail+'/api/v1/search?query='+encodeURIComponent('to:'+email));
        const listing=(await res.json()).messages;
        const matching=listing.filter(m=>m.Subject?.includes(orderCode)&&m.Subject?.includes('Xác nhận'));
        if(matching.length)return matching;
        await new Promise(r=>setTimeout(r,350));
    }
    return [];
}
const routeContext=await request.newContext({baseURL:origin,timeout:20000});
try {
    await check('ops','FA-381','Chạy CategorySeeder, BrandSeeder và ProductSeeder hai lần trên schema mới; đối chiếu SKU, kho, giá và ảnh',async seen=>{
        const seed=JSON.parse(await fs.readFile(path.join(output,'seeder-run.json'),'utf8'));
        assert.equal(seed.schema,'sneakershop_qa_final_seed');assert.equal(seed.port,'3307');
        const [row,named]=seed.first;const [variants,sku,neg,wrong,missing]=parseStat(row);
        const [product,photos,invalidMedia]=parseStat(named);
        Object.assign(seen,{variants,sku,neg,wrong,missing,product,photos,invalidMedia,identity:seed.variantIdentityEqual});
        assert.equal(product,50);assert.equal(variants,sku);assert.deepEqual([neg,wrong,missing,invalidMedia],[0,0,0,0]);
        assert.ok(photos>0&&seed.sameCounters&&seed.variantIdentityEqual);
    },options);
    await check('ops','FA-383','Dùng QA seed danh mục thật, lọc Nike/Adidas/Puma và đối chiếu tập slug theo MySQL',async seen=>{
        const win=await request.newContext({baseURL:'http://127.0.0.1:8130'});
        try{
            seen.brands=[];
            for(const brand of ['nike','adidas','puma']){
                const baseWhere="WHERE p.status=1 AND p.deleted_at IS NULL AND b.slug="+sqlQuote(brand)+" AND b.status=1";
                const query=mysql('sneakershop_qa_final_seed','SELECT p.slug FROM products p JOIN brands b ON b.id=p.brand_id '+baseWhere).split(/\r?\n/).sort();
                const api=await win.get('/api/products?brand='+brand);assert.equal(api.status(),200);
                const data=(await api.json()).data.map(x=>x.slug).sort();
                assert.deepEqual(data,query);
                const landing=await win.get('/thuong-hieu/'+brand);assert.equal(landing.status(),200);
                const text=await landing.text();
                const card=[...text.matchAll(/product-card__name"><a href="[^"]*\/san-pham\/([^"]+)"/g)].map(x=>x[1]).sort();
                assert.deepEqual(card,query);
                seen.brands.push([brand,query.length]);
            }
        } finally {await win.dispose();}
    },{...options,actors:['GUEST','OPS_QA'],tool:'HTTP Playwright / MySQL QA seed'});
    await check('ops','FA-217','Chạy artisan cho size-only/color-only/mixed, hai process cùng ID, --force, kiểm ID sai và tham chiếu lịch sử',async seen=>{
        const cases=[];
        for(const mode of ['both','size','color']){
            const fixture=php(helper,'cli',mode);
            const args=['--product='+fixture.id,'--no-ansi'];
            const valid=mode==='both'?await Promise.all([cmd('products:generate-variants',args),cmd('products:generate-variants',args)]):
                [await cmd('products:generate-variants',args)];
            const row=sql('SELECT id,sku,size,color_name,stock FROM product_variants WHERE product_id='+fixture.id);
            const tuple=row.split('\t'), was=mode==='size'?7:5;
            assert.equal(Number(tuple.at(-1)),was);
            assert.equal(row.split('\n').length,1);
            const owner=php(helper,'user','CUSTOMER_A');
            sql('UPDATE order_items SET product_id='+fixture.id+',product_variant_id='+tuple[0]+' WHERE order_id='+owner.order);
            if(mode!=='color')sql('UPDATE product_sizes SET stock=18 WHERE product_id='+fixture.id);
            if(mode!=='size')sql('UPDATE product_colors SET stock=18 WHERE product_id='+fixture.id);
            await cmd('products:generate-variants',[...args,'--force']);
            assert.equal(sql('SELECT id,sku,size,color_name,stock FROM product_variants WHERE product_id='+fixture.id),row);
            assert.equal(sql('SELECT product_variant_id FROM order_items WHERE order_id='+owner.order),tuple[0]);
            cases.push({mode,stock:was,processes:valid.length,referencePreserved:true});
        }
        let invalid;
        try{await cmd('products:generate-variants',['--force','--product=zero','--no-ansi']);}
        catch(err){invalid=err.code;}
        seen.cases=cases;seen.invalidExit=invalid;
        assert.equal(invalid,2);
    },options);
    const conf=JSON.parse(await fs.readFile(path.join(queueDir,'profile.json'),'utf8'));
    const pid=JSON.parse(await fs.readFile(path.join(queueDir,'pids.json'),'utf8')).worker;
    assert.equal(conf.DB_DATABASE,queueDB);assert.equal(conf.DB_PORT,'3307');
    let orderId,code;
    const login=credentials.CUSTOMER_A;
    const queueOpt={actors:['CUSTOMER_A','OPS_QA','SYSTEM'],tool:'HTTP Playwright / Artisan Queue / Mailpit / MySQL'};
    await check('queue','FA-137','Dừng worker riêng ở schema queue QA, đặt COD và đợi job ở DB, chưa có email trước khi chạy lại',async seen=>{
        execFileSync('powershell.exe',['-NoProfile','-Command','Stop-Process -Id '+Number(pid)+' -ErrorAction Stop'],{stdio:'pipe',windowsHide:true,timeout:10000});
        const logged=await routeContext.post('/api/login',{data:{email:login.email,password:login.password},headers:{Accept:'application/json'}});
        assert.equal(logged.status(),200);
        const t=(await logged.json()).token;
        const ord=await routeContext.post('/api/orders',{headers:bearer(t),data:{full_name:'QA queue outage',email:login.email,phone:'0900000001',address:'QA only'}});
        assert.equal(ord.status(),201);
        const j=(await ord.json()).data;orderId=j.id;code=j.order_code;
        assert.equal(queueValue('SELECT status FROM orders WHERE id='+orderId),'pending');
        assert.equal(j.total_price,1300000);
        const count=Number(queueValue('SELECT count(*) FROM jobs'));
        const inbox=await (await fetch(mail+'/api/v1/search?query='+encodeURIComponent('to:'+login.email))).json();
        assert.ok(!(inbox.messages||[]).some(x=>x.Subject.includes(code)));
        assert.ok(count>=1);
        seen.order=code;seen.queuedBeforeWorker=count;seen.emailBeforeProcessing=0;
    },queueOpt);
    if(orderId)await check('queue','FA-216','Worker thử SMTP local ngắt, kiểm failed_jobs/đơn, retry đúng job rồi xử lý hàng đợi và đối chiếu inbox',async seen=>{
        const prev=queueValue('SELECT COUNT(*),(SELECT stock FROM product_variants WHERE id='+f.variants['sku-price'].id+') FROM orders');
        await cmd('queue:work',['--once','--tries=1','--timeout=12','--no-ansi'],{...conf,MAIL_PORT:'11936'});
        const failures=queueValue('SELECT uuid FROM failed_jobs ORDER BY id DESC LIMIT 1');
        assert.match(failures,/^[0-9a-f-]{30,}$/i);
        const afterFail=Number(queueValue('SELECT COUNT(*) FROM failed_jobs'));
        assert.equal(afterFail,1);
        assert.equal(queueValue('SELECT status FROM orders WHERE id='+orderId),'pending');
        assert.equal(queueValue('SELECT COUNT(*),(SELECT stock FROM product_variants WHERE id='+f.variants['sku-price'].id+') FROM orders'),prev);
        await cmd('queue:retry',[failures,'--no-ansi'],conf);
        await cmd('queue:work',['--stop-when-empty','--tries=1','--timeout=16','--no-ansi'],conf);
        const found=await waitInbox(login.email,code);
        seen.failedDuringSMTP=afterFail;seen.remainingJobs=Number(queueValue('SELECT COUNT(*) FROM jobs'));seen.received=found.length;seen.order=code;
        seen.remainingFailures=Number(queueValue('SELECT count(*) FROM failed_jobs'));
        assert.equal(seen.remainingJobs,0);assert.equal(seen.remainingFailures,0);assert.equal(seen.received,1);
        assert.equal(queueValue('SELECT COUNT(*),(SELECT stock FROM product_variants WHERE id='+f.variants['sku-price'].id+') FROM orders'),prev);
    },queueOpt);
} finally {await routeContext.dispose();}
