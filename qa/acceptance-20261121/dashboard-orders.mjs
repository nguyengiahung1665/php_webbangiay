
import fs from 'node:fs/promises';
import assert from 'node:assert/strict';
import {execFileSync} from 'node:child_process';
import {chromium} from 'playwright';
const run='qa/acceptance-20261121',out=run+'/evidence/',base='http://127.0.0.1:8091',rows=[];
const config={...process.env};for(const m of (await fs.readFile('qa/acceptance-20261121/env-private.ps1','utf8')).matchAll(/\$env:(\w+)='([^']*)'/g))config[m[1]]=m[2];
const db=(...args)=>JSON.parse(execFileSync('php',[run+'/dashboard-fixture.php',...args],{env:config,encoding:'utf8'}));
const baseline=db('read');if(baseline.users<=15)db('setup');
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
async function login(role,viewport){
 const c=await browser.newContext({viewport}),p=await c.newPage();p.setDefaultTimeout(7000);await p.goto(base+'/dang-nhap');
 await p.locator('#email').fill(role+'@qa.example');await p.locator('#password').fill('QA-password-2026');
 await Promise.all([p.waitForURL(u=>u.pathname!=='/dang-nhap'),p.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
 return {c,p,viewport:viewport.width+'x'+viewport.height};
}
async function test(e,id,steps,fn){try{rows.push({id,viewport:e.viewport,steps,actual:await fn(e.p,e.c),status:'Đạt'});}catch(e){rows.push({id,steps,actual:e.message.split('\n')[0],status:'Không đạt'});}await fs.writeFile(out+'dashboard-orders.json',JSON.stringify(rows,null,2));}
const fixture=JSON.parse(await fs.readFile(out+'admin-crud.json','utf8')).find(r=>r.id.includes('TC_AP_011')).actual;
const fixturePrice=JSON.parse(await fs.readFile(out+'price.json','utf8')).find(r=>r.id==='AUDIT_SKU_PRICE_ORDER').actual;
const number=s=>Number(s.replace(/[^\d]/g,''));
for(const viewport of [{width:1440,height:900},{width:390,height:844},{width:320,height:568}]){
 const admin=await login('admin',viewport);
 if(viewport.width===1440)await test(admin,'TC_DASH_002 TC_DASH_003','Đối chiếu KPI/biểu đồ 7 ngày và 5 đơn mới với truy vấn MySQL, bấm mở đơn gần đây',async p=>{
  await p.goto(base+'/admin');const kpi=(await p.locator('.stat-card .value').allInnerTexts()).map(number);
  const ready=db('read');assert.deepEqual(kpi,[ready.revenue,ready.orders,ready.products,ready.users]);
  await p.waitForFunction(()=>window.Chart?.getChart(document.getElementById('revenueChart')));
  const points=await p.locator('#revenueChart').evaluate(c=>window.Chart.getChart(c).data.datasets[0].data);assert.deepEqual(points,ready.days);
  const codes=await p.locator('tbody tr td:first-child').allInnerTexts();assert.deepEqual(codes,ready.recent);
  const link=p.locator('tbody tr td a').first();const href=new URL(await link.getAttribute('href'),base).pathname;
  await link.click();await p.waitForURL(u=>u.pathname===href);assert.match(await p.locator('.page-header').innerText(),new RegExp(codes[0]));
  return {db:ready,kpi,points,codes,destination:href};
 });
 await test(admin,'TC_AO_002','Đọc chi tiết đơn pending và bấm mở form đổi trạng thái, rồi đóng không lưu',async p=>{
   await p.goto(base+'/admin/don-hang/'+fixturePrice.orderId);
   const d=db('order',String(fixturePrice.orderId)),details=await p.locator('.order-detail-grid').innerText();
   assert.ok(details.includes(d.sku)&&details.includes(d.color)&&details.includes('1,300,000'));
   assert.equal(d.status,'pending');
   await p.locator('#open-status-modal').click();const dialog=p.locator('#status-modal');
   assert.ok(await dialog.isVisible());
   const choices=await dialog.locator('option').evaluateAll(options=>options.map(o=>o.value));assert.ok(choices.includes('processing')&&choices.includes('cancelled'));
   const image=admin.viewport+'-order-status-modal.png';
   await p.screenshot({path:out+image,mask:[p.locator('.order-detail-grid > :first-child')]});
   await dialog.getByRole('button',{name:'Hủy',exact:true}).click();assert.equal(await dialog.isVisible(),false);
   return {total:d.total,snapshot:d.sku,choices,dialogClosed:true,image};
 });
 await test(admin,'TC_RT_001','Mở và đóng chuông thông báo, đo hộp hiển thị trong viewport',async p=>{
   await p.goto(base+'/admin');const bell=p.locator('#notification-bell'),panel=p.locator('#notification-panel');
   await bell.click();assert.ok(await panel.isVisible());
   const box=await panel.boundingBox();assert.ok(box.x>=-1&&box.x+box.width<=viewport.width+1);
   await bell.click();assert.equal(await panel.isVisible(),false);
   return {panelWidth:box.width,viewport:viewport.width,closed:true};
 });
 if(viewport.width===1440)await test(admin,'TC_AU_001 TC_AU_002','Kiểm cột và vai trò của bảng người dùng, bấm trang 2, so ID và đối chiếu user mới nhất với DB',async p=>{
   await p.goto(base+'/admin/nguoi-dung');
   const heads=await p.locator('thead th').allInnerTexts();assert.ok(!heads.some(v=>/mật khẩu/i.test(v)));
   const read=()=>p.locator('tbody tr td:first-child').allInnerTexts();
   const pageOne=await read();assert.equal(pageOne.length,15);assert.equal(Number(pageOne[0]),db('read').newestUserId);
   await p.locator('.pagination a').filter({hasText:/^2$/}).first().click();await p.waitForURL(u=>u.searchParams.get('page')==='2');
   const pageTwo=await read();assert.ok(pageTwo.length>0&&pageTwo.length<=15&&pageTwo.every(id=>!pageOne.includes(id)));
   return {heads,pageOne,pageTwo,page:2};
 });
 await admin.c.close();
 const customer=await login('a',viewport);
 await test(customer,'TC_ORD_001 AUDIT_ORDER_HISTORY','Mở lịch sử khách và chi tiết đơn có SKU đã đổi và sản phẩm đã xóa mềm. Đối chiếu snapshot MySQL và API',async(p,c)=>{
   const orderID=fixture.order_id,d=db('order',String(orderID));assert.ok(d.productIsDeleted);
   await p.goto(base+'/don-hang');
   let detail=p.locator('tbody a[href$="/don-hang/'+orderID+'"]');
   if(!await detail.count()){await p.locator('.pagination a').filter({hasText:/^2$/}).first().click();await p.waitForURL(u=>u.searchParams.get('page')==='2');}
   detail=p.locator('tbody a[href$="/don-hang/'+orderID+'"]');
   if(await detail.count()){await detail.click();await p.waitForURL('**/don-hang/'+orderID);}else await p.goto(base+'/don-hang/'+orderID);
   const item=await p.locator('.order-mini-item').first().innerText();
   assert.ok(item.includes(d.name)&&item.includes(d.size)&&item.includes(d.color)&&item.includes('499,999'));
   assert.ok(await p.locator('#order-status-badge').isVisible());assert.ok((await p.locator('.summary-total').innerText()).includes('529,999'));
   const f=JSON.parse(await fs.readFile('qa/acceptance-20261121/fixture-private.json','utf8'));
   const response=await c.request.get(base+'/api/orders/'+orderID,{headers:{Authorization:'Bearer '+f.tokens.a,Accept:'application/json'}});
   const json=(await response.json()).data;assert.equal(json.items[0].sku,d.sku);assert.equal(json.items[0].size,d.size);assert.equal(json.items[0].color,d.color);
   return {sql:d,apiHttp:response.status(),uiItem:item,orderID,width:await p.evaluate(()=>document.documentElement.scrollWidth),fromList:await detail.count()>0};
 });
 if(viewport.width===1440)await test(customer,'TC_ORD_003','Bấm trang 2 lịch sử khách A, so mã hiển thị giữa 2 trang với truy vấn sở hữu DB',async p=>{
   await p.goto(base+'/don-hang');
   const ids=()=>p.locator('tbody tr td:first-child strong').allInnerTexts(),first=await ids();assert.equal(first.length,10);
   await p.locator('.pagination a').filter({hasText:/^2$/}).first().click();await p.waitForURL(u=>u.searchParams.get('page')==='2');
   const second=await ids(),owner=db('customer');
   assert.ok(second.length>0&&second.length<=10&&second.every(id=>!first.includes(id))&&[...first,...second].every(id=>owner.codes.includes(id)));
   return {pageOne:first.length,pageTwo:second.length,owned:owner.orders,overlap:0};
 });
 await customer.c.close();
}
await browser.close();console.log(JSON.stringify(rows.map(r=>[r.id,r.status,r.status==='Đạt'?null:r.actual])));
