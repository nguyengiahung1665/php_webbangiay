import fs from 'node:fs/promises';
import {execFileSync,execFile} from 'node:child_process';
import assert from 'node:assert/strict';
import {chromium} from 'playwright';
const settings=await fs.readFile('qa/acceptance-20261121/env-private.ps1','utf8');
const env={...process.env};
for(const m of settings.matchAll(/\$env:(\w+)='([^']*)'/g))env[m[1]]=m[2];
const data=JSON.parse(await fs.readFile('qa/acceptance-20261121/fixture-private.json','utf8'));
const php='C:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.exe';
const fixture=(...args)=>JSON.parse(execFileSync(php,['qa/acceptance-20261121/race-fixture.php',...args],{env,encoding:'utf8'}));
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const first=await browser.newContext();
const login=await first.newPage();await login.goto('http://127.0.0.1:8091/dang-nhap');await login.locator('[name=email]').fill('admin@qa.example');await login.locator('[name=password]').fill('QA-password-2026');await Promise.all([login.waitForURL(u=>!u.pathname.includes('dang-nhap')),login.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);await login.goto('http://127.0.0.1:8091/admin');
const second=await browser.newContext({storageState:await first.storageState()});
const page2=await second.newPage();await page2.goto('http://127.0.0.1:8091/admin');
const contexts=[first,second];
const results=[];
for(const scenario of ['last','duplicate','cancel']) {
  const before=fixture(scenario);
  const requests=[0,1].map(i=>({port:i===0?8091:8093,role:scenario==='last'?(i===0?'a':'b'):'a',payload:scenario==='cancel'?{status:'cancelled'}:{full_name:'QA race',email:'a@qa.example',phone:'0912345678',address:'QA race'}}));
  const started=Date.now();
  await fs.rm('qa/acceptance-20261121/lock-ready.json',{force:true});
  const holder=new Promise((resolve,reject)=>execFile(php,['qa/acceptance-20261121/race-fixture.php','hold',scenario,String(scenario==='cancel'?before.order_id:before.variant_id)],{env,windowsHide:true},(error)=>error?reject(error):resolve()));
  for(let tries=0;tries<100;tries++){try{await fs.access('qa/acceptance-20261121/lock-ready.json');break;}catch{await new Promise(r=>setTimeout(r,25));}}
  const responsesPromise=Promise.all(requests.map(async(r,i)=>{
    let response;
    if(scenario==='cancel') {
      const page=contexts[i].pages()[0];const csrf=await page.locator('meta[name=csrf-token]').getAttribute('content');
      response=await contexts[i].request.post(`http://127.0.0.1:${r.port}/admin/don-hang/${before.order_id}/cap-nhat`,{form:{...r.payload,_token:csrf},maxRedirects:0});
    } else response=await contexts[i].request.post(`http://127.0.0.1:${r.port}/api/orders`,{headers:{Authorization:`Bearer ${data.tokens[r.role]}`,Accept:'application/json'},data:r.payload});
    return {status:response.status(),body:scenario==='cancel'?response.headers().location:await response.json(),elapsed_ms:Date.now()-started};
  }));
  await new Promise(r=>setTimeout(r,1200));
  const processlist=execFileSync('C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe',['--user=root','--host=127.0.0.1','--port=3307','--batch','--execute=SHOW PROCESSLIST'],{encoding:'utf8'});
  const mysql_connections=processlist.trim().split('\n').slice(1).map(line=>line.split('\t')).filter(row=>row[3]==='sneakershop_qa_acceptance_20261121').map(row=>({id:Number(row[0]),database:row[3],command:row[4],state:row[6]}));
  const responses=await responsesPromise;
  await holder;
  const after=fixture('status',String(before.product_id));
  const result={scenario,before,requests,responses,after,mysql_connections};
  try {
    assert.ok(mysql_connections.length>=3,'Both HTTP MySQL sessions must be waiting concurrently under the fixture lock');
    assert.ok(mysql_connections.filter(row=>['Query','Execute'].includes(row.command)).length>=2,'Two HTTP queries must overlap under the fixture lock');
    if(scenario==='cancel'){assert.deepEqual(responses.map(r=>r.status),[302,302]);assert.ok(responses.every(r=>!r.body?.includes('dang-nhap')));assert.equal(after.stock,5);assert.equal(after.orders,1);}
    else {assert.deepEqual(responses.map(r=>r.status).sort(),[201,422]);assert.equal(after.orders,1);assert.equal(after.stock,scenario==='last'?0:4);}
    result.status='Đạt';
  }catch(e){result.status='Không đạt';result.error=e.message;}
  results.push(result);await fs.writeFile('qa/acceptance-20261121/evidence/concurrency.json',JSON.stringify(results,null,2));
}
await browser.close();
console.log(JSON.stringify(results.map(r=>({scenario:r.scenario,status:r.status,before:r.before.stock_before,after:r.after.stock,orders:r.after.orders,http:r.responses.map(x=>x.status)}))));
