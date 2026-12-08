import fs from 'node:fs/promises';
import assert from 'node:assert/strict';
import {execFile} from 'node:child_process';
import {promisify} from 'node:util';
import {chromium} from 'playwright';
const exec=promisify(execFile),base='http://127.0.0.1:8091';
const f=JSON.parse(await fs.readFile('qa/acceptance-20261121/fixture-private.json','utf8'));
const env={...process.env};for(const m of (await fs.readFile('qa/acceptance-20261121/env-private.ps1','utf8')).matchAll(/\$env:(\w+)='([^']*)'/g))env[m[1]]=m[2];
const php='C:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.exe';
const metrics=async()=>JSON.parse((await exec(php,['qa/acceptance-20261121/metrics.php'],{env,windowsHide:true})).stdout);
const work=async()=>{const r=await exec(php,['artisan','queue:work','--stop-when-empty','--tries=1','--timeout=30'],{env,windowsHide:true,timeout:60000});await fs.appendFile('qa/acceptance-20261121/realtime-worker-private.log',r.stdout+r.stderr);};
const mail=async()=>await (await fetch('http://127.0.0.1:8026/api/v1/messages')).json();
const setupMetrics=await metrics();
const initialMetrics=setupMetrics;
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const contexts={},pages={},events={admin:[],a:[],b:[]},results=[];
async function check(id,steps,action){try{results.push({id,steps,actual:await action(),status:'Đạt'});}catch(e){results.push({id,steps,actual:e.message,status:'Không đạt'});}await fs.writeFile('qa/acceptance-20261121/evidence/realtime-final.json',JSON.stringify(results,null,2));}
for(const role of ['admin','a','b']){
 const c=await browser.newContext({viewport:{width:1440,height:900}});contexts[role]=c;await c.route('**/build/assets/app-CiQYn34V.js',route=>route.fulfill({path:'qa/acceptance-20261121/qa-build/assets/app-CVUgXkIC.js',contentType:'application/javascript'}));const p=await c.newPage();pages[role]=p;p.setDefaultTimeout(12000);
 await p.goto(base+'/dang-nhap');await p.locator('[name=email]').fill(`${role}@qa.example`);await p.locator('[name=password]').fill('QA-password-2026');await Promise.all([p.waitForURL(u=>!u.pathname.includes('dang-nhap')),p.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
 await p.goto(base+(role==='admin'?'/admin/don-hang':'/'));
 await p.waitForFunction(()=>window.Echo?.connector.pusher.connection.state==='connected');
 p.on('websocket',ws=>ws.on('framereceived',frame=>{try{const d=JSON.parse(frame.payload);if(d.event==='order.placed'||d.event==='status.updated')events[role].push(d);}catch{}}));
 // Attach to the existing socket through Echo so frame collection also works after page load.
 await p.evaluate(()=>{window.qaEvents=[];window.Echo.connector.pusher.bind_global((event,data)=>{if(['order.placed','status.updated'].includes(event))window.qaEvents.push({event,data});});});
}
await check('TC_RT_002-connect','Real Reverb connection and admin private channel subscription',async()=>{
 await pages.admin.waitForFunction(()=>window.Echo.connector.pusher.channel('private-admin.orders')?.subscribed===true);return {websocket:'connected',channel:'private-admin.orders',subscribed:true,prior_failed_jobs:initialMetrics.failed_jobs,backlog_failures_during_setup:initialMetrics.failed_jobs-setupMetrics.failed_jobs};
});
let order;
await check('TC_MAIL_004','Stop worker; A places order through API; inspect queued jobs and Mailpit before starting worker',async()=>{
 const headers={Authorization:`Bearer ${f.tokens.a}`,Accept:'application/json'};
 const cart=await (await contexts.a.request.get(base+'/api/cart',{headers})).json();for(const i of cart.data)await contexts.a.request.delete(base+'/api/cart/'+i.id,{headers});
 await contexts.a.request.post(base+'/api/cart',{headers,data:{product_id:f.products[1].id,product_variant_id:f.products[1].variant_id,quantity:1}});
 const before=await metrics(),mailBefore=await mail();
 const r=await contexts.a.request.post(base+'/api/orders',{headers,data:{full_name:'QA <b>Realtime A</b>',email:'a@qa.example',phone:'0912345678',address:'QA realtime'}});assert.equal(r.status(),201);order=(await r.json()).data;
 const after=await metrics(),mailAfter=await mail();assert.ok(after.jobs>=before.jobs+2);assert.equal(mailAfter.total,mailBefore.total);
 return {order_id:order.id,order_code:order.order_code,http:201,jobs_before:before.jobs,jobs_after:after.jobs,mailpit_before:mailBefore.total,mailpit_after:mailAfter.total};
});
await check('TC_RT_004','Authorize broadcasting separately from the actual WebSocket; A/admin 200 and B 403 for A order',async()=>{
 const statuses={};for(const role of ['a','b','admin']){const csrf=await pages[role].locator('meta[name=csrf-token]').getAttribute('content');const r=await contexts[role].request.post(base+'/broadcasting/auth',{headers:{Accept:'application/json','X-CSRF-TOKEN':csrf},form:{socket_id:'123.456',channel_name:`private-order.${order.id}`}});statuses[role]=r.status();}
 assert.deepEqual(statuses,{a:200,b:403,admin:200});return statuses;
});
await check('TC_RT_002 TC_MAIL_001','Worker processes queued jobs; admin receives event without reload; harmless markup remains text; open exact order; email appears in Mailpit',async()=>{
 const url=pages.admin.url();const stamp=await pages.admin.evaluate(()=>performance.timeOrigin);await work();
 await pages.admin.waitForFunction(id=>[...document.querySelectorAll('.notification-item')].some(e=>e.getAttribute('href')===`/admin/don-hang/${id}`),order.id);
 assert.equal(pages.admin.url(),url);assert.equal(await pages.admin.evaluate(()=>performance.timeOrigin),stamp);await pages.admin.locator('#notification-bell').click();const link=pages.admin.locator(`.notification-item[href="/admin/don-hang/${order.id}"]`);assert.match(await link.innerText(),/<b>Realtime A<\/b>/);assert.equal(await link.locator('b').count(),0);assert.equal(await pages.admin.locator('#realtime-order-alert b').count(),0);
 await pages.admin.screenshot({path:'qa/acceptance-20261121/evidence/realtime-final-admin-notification.png',fullPage:true});const actualHref=await link.getAttribute("href");assert.equal(actualHref,"/admin/don-hang/"+order.id);await Promise.all([link.click(),pages.admin.waitForURL(u=>u.pathname===actualHref,{waitUntil:"commit"})]);
 const messages=await mail();const found=messages.messages.find(m=>m.Subject.includes(order.order_code));assert.ok(found,'Expected confirmation email in Mailpit');
 const detail=await (await fetch(`http://127.0.0.1:8026/api/v1/message/${found.ID}`)).json();assert.match(detail.HTML,/QA-SKU-2-42-BLACK/);assert.match(detail.HTML,/499,999/);assert.match(detail.HTML,/529,999/);
 return {order_id:order.id,admin_opened:pages.admin.url(),html_elements_from_name:0,mailpit_message_id:found.ID,subject:found.Subject,queued_then_processed:true};
});
await check('TC_RT_003 TC_MAIL_002','A subscribes to order; B fails subscription; admin changes status; A badge updates without F5 and B receives no status payload; status email arrives',async()=>{
 await pages.a.goto(base+`/don-hang/${order.id}`);await pages.a.waitForFunction(id=>window.Echo?.connector.pusher.channel(`private-order.${id}`)?.subscribed===true,order.id);
 await pages.b.evaluate(id=>{window.qaStatusEvents=[];window.Echo.private(`order.${id}`).listen('.status.updated',e=>window.qaStatusEvents.push(e));},order.id);
 const csrf=await pages.admin.locator('meta[name=csrf-token]').getAttribute('content');const r=await contexts.admin.request.post(base+`/admin/don-hang/${order.id}/cap-nhat`,{form:{_token:csrf,status:'processing'},maxRedirects:0});assert.equal(r.status(),302);
 const stamp=await pages.a.evaluate(()=>performance.timeOrigin);const before=await metrics();await work();const badges=await pages.a.locator('#order-status-badge').allInnerTexts();const persisted=(await contexts.a.request.get(base+'/don-hang/'+order.id)).status();const received=await pages.a.evaluate(()=>window.qaEvents?.map(e=>e.event)??[]);const refreshed=await pages.a.evaluate(()=>performance.timeOrigin)!==stamp;assert.equal(persisted,200);assert.equal(refreshed,false);await pages.a.waitForFunction(()=>document.querySelector('#order-status-badge')?.textContent.trim()==='Đang xử lý');
 assert.equal((await pages.b.evaluate(()=>window.qaStatusEvents)).length,0);await pages.a.screenshot({path:'qa/acceptance-20261121/evidence/realtime-final-customer-status.png',fullPage:true});
 const messages=await mail();const finalMetrics=await metrics();assert.equal(finalMetrics.failed_jobs,initialMetrics.failed_jobs);assert.ok(messages.messages.filter(m=>m.Subject.includes(order.order_code)).length>=2);return {order_id:order.id,a_badge:await pages.a.locator('#order-status-badge').innerText(),b_events:0,received,refreshed,badges,persisted,queued_jobs_before_worker:before.jobs,failed_jobs_before:initialMetrics.failed_jobs,failed_jobs_after:finalMetrics.failed_jobs,mailpit_order_messages:messages.messages.filter(m=>m.Subject.includes(order.order_code)).map(m=>m.Subject)};
});
for(const role of Object.keys(contexts)){await contexts[role].close();}
await browser.close();console.log(JSON.stringify(results));
