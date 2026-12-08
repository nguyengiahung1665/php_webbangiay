
import fs from 'node:fs/promises';
import {execFileSync} from 'node:child_process';
import {chromium} from 'playwright';
const out='qa/acceptance-20261121/evidence/',base='http://127.0.0.1:8091', rows=[];
const env={...process.env};for(const m of (await fs.readFile('qa/acceptance-20261121/env-private.ps1','utf8')).matchAll(/\$env:(\w+)='([^']*)'/g))env[m[1]]=m[2];
const metrics=()=>JSON.parse(execFileSync('php',['qa/acceptance-20261121/metrics.php'],{env,encoding:'utf8'}));
const mail=()=>fetch('http://127.0.0.1:8026/api/v1/messages').then(r=>r.json());
const price=JSON.parse(await fs.readFile(out+'price.json','utf8')).find(r=>r.id==='AUDIT_SKU_PRICE_ORDER')?.actual?.after?.items?.[0];
const stateBefore=metrics(), mailsBefore=await mail();
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const pages={}, contexts={}, ws=[], errors=[];
for(const role of ['a','b','admin']){
  const c=await browser.newContext({viewport:{width:1440,height:900}}),p=await c.newPage();contexts[role]=c;pages[role]=p;p.setDefaultTimeout(7000);
  p.on('websocket',s=>{const u=new URL(s.url());ws.push({role,scheme:u.protocol,host:u.host,opened:true});s.on('socketerror',()=>errors.push({role,kind:'socketerror'}));s.on('framereceived',frame=>{try {const d=JSON.parse(frame.payload);if(String(d.event).startsWith('pusher:'))ws.push({role,event:d.event});}catch{}});});
  p.on('pageerror',e=>errors.push({role,kind:e.name}));
  await p.goto(base+'/dang-nhap');await p.locator('#email').fill(role+'@qa.example');await p.locator('#password').fill('QA-password-2026');await Promise.all([p.waitForURL(u=>u.pathname!=='/dang-nhap'),p.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
  await p.goto(base+(role==='admin'?'/admin':role==='a'?'/':'/yeu-thich'));
}
const states={};
for(const [role,p] of Object.entries(pages))states[role]=await p.evaluate(()=>({echo:!!window.Echo,state:window.Echo?.connector?.pusher?.connection?.state??null}));
const race=JSON.parse(await fs.readFile(out+'concurrency.json','utf8'))[0],orderId=race.after.order_ids[0];
const acl={};
for(const [role,p] of Object.entries(pages)){
 const t=await p.locator('meta[name=csrf-token]').getAttribute('content');
 acl[role]={};
 for(const [kind,channel] of [['customer','private-order.'+orderId],['admin','private-admin.orders']]){
  const r=await contexts[role].request.post(base+'/broadcasting/auth',{headers:{Accept:'application/json','X-CSRF-TOKEN':t},form:{socket_id:'123.456',channel_name:channel}});
  acl[role][kind]=r.status();
 }
}
const admin=pages.admin;
const bell=admin.locator('#notification-bell');
let notification={};
if(await bell.isVisible()){
 await bell.click();const dropdown=admin.locator('#notification-dropdown');const visible=await dropdown.isVisible();
 await admin.screenshot({path:out+'1440x900-admin-notification-state.png'});
 await bell.click();notification={opened:visible,closed:!(await dropdown.isVisible())};
}
rows.push({id:'AUDIT_RT_TRANSPORT TC_RT_002 TC_RT_003 TC_RT_004 TC_RT_001',viewport:'1440x900',steps:'Ba phiên; theo dõi socket thật, thử auth kênh khách và admin, bấm chuông',actual:{states,ws,errors,acl,notification},status:Object.values(states).every(s=>s.state==='connected')?'Chưa chạy':'Bị chặn'});
await fs.writeFile(out+'integrations.json',JSON.stringify(rows,null,2));
const worker=execFileSync('php',['artisan','queue:work','--stop-when-empty','--tries=1','--timeout=30','--no-ansi'],{env,encoding:'utf8',timeout:65000});
const safeWorker=worker.split(/\r?\n/).filter(l=>/RUNNING|DONE|FAIL/.test(l)).map(l=>l.replace(/[^. ]+@[^\s]+/g,'[redacted]'));
await fs.writeFile(out+'queue-worker.log',safeWorker.join('\n'));
const stateAfter=metrics(), mailsAfter=await mail();
let priceMail;
if(price){
 const hit=mailsAfter.messages?.find(m=>m.Subject.includes(price.code));
 if(hit){
  const doc=await (await fetch('http://127.0.0.1:8026/api/v1/message/'+hit.ID)).json();
  const html=doc.HTML??'', text=doc.Text??'';
  priceMail={id:hit.ID,codeMatches:hit.Subject.includes(price.code),toFixture:hit.To?.some(x=>x.Address.endsWith('@qa.example')),skuMatches:html.includes(price.sku)||text.includes(price.sku),unitMatches:/650[,.]000/.test(html+text),totalMatches:/1[,.]300[,.]000/.test(html+text),recipientMatchesSyntheticPrice:hit.To?.some(x=>x.Address.startsWith('price-')&&x.Address.endsWith('@qa.example'))};
 }
}
const done=safeWorker.filter(l=>/\bDONE\b/.test(l)).length,failed=safeWorker.filter(l=>/\bFAIL\b/.test(l)).length;
rows.push({id:'AUDIT_SKU_PRICE_EMAIL TC_MAIL_001 TC_MAIL_004',steps:'Đọc job/QA inbox trước; chạy worker thật đến hết; đối chiếu số job và tìm email của đơn 2 × 650.000đ',actual:{before:stateBefore,after:stateAfter,workerDone:done,workerFailed:failed,mailpitBefore:mailsBefore.total,mailpitAfter:mailsAfter.total,priceMail},status:priceMail?.totalMatches&&priceMail?.skuMatches&&priceMail?.recipientMatchesSyntheticPrice?'Đạt':'Chưa chạy'});
await fs.writeFile(out+'integrations.json',JSON.stringify(rows,null,2));
await browser.close();
console.log(JSON.stringify(rows.map(r=>({id:r.id,status:r.status,actual:r.actual}))));
