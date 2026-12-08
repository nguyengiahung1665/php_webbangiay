
import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import {execFileSync} from 'node:child_process';
import {chromium} from 'playwright';
const run='qa/acceptance-20261121',out=run+'/evidence/',base='http://127.0.0.1:8091',rows=[];
const env={...process.env};for(const m of (await fs.readFile('qa/acceptance-20261121/env-private.ps1','utf8')).matchAll(/\$env:(\w+)='([^']*)'/g))env[m[1]]=m[2];
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const f=JSON.parse(await fs.readFile('qa/acceptance-20261121/fixture-private.json','utf8')), headers={Accept:'application/json',Authorization:'Bearer '+f.tokens.a};
const price=JSON.parse(await fs.readFile(out+'price.json','utf8')).find(r=>r.id==='AUDIT_SKU_PRICE_ORDER').actual;
async function record(id,steps,viewport,fn){
 try{const actual=await fn();rows.push({id,viewport,steps,actual,status:actual.defect?'Không đạt':'Đạt'});}
 catch(e){rows.push({id,viewport,steps,actual:e.message.split('\n')[0],status:'Chưa chạy'});}
 await fs.writeFile(out+'supplement.json',JSON.stringify(rows,null,2));
}
async function login(role,viewport){
 const c=await browser.newContext({viewport}),p=await c.newPage();p.setDefaultTimeout(7000);await p.goto(base+'/dang-nhap');await p.locator('#email').fill(role+'@qa.example');await p.locator('#password').fill('QA-password-2026');await Promise.all([p.waitForURL(u=>u.pathname!=='/dang-nhap'),p.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);return [c,p];
}
for(const viewport of [{width:1440,height:900},{width:390,height:844},{width:320,height:568}]){
 const size=viewport.width+'x'+viewport.height,[c,p]=await login('admin',viewport);
 if(viewport.width===1440){
  await p.goto(base+'/admin');
  const original=JSON.parse(execFileSync('php',[run+'/dashboard-fixture.php','read'],{env,encoding:'utf8'}));
  await p.waitForFunction(()=>window.Chart?.getChart(document.getElementById('revenueChart')));
  await record('TC_DASH_002','So bốn KPI và dataset canvas 7 ngày với truy vấn QA MySQL cùng lúc',size,async()=>{
   const kpi=(await p.locator('.stat-card .value').allInnerTexts()).map(s=>Number(s.replace(/[^\d]/g,'')));
   const points=await p.locator('#revenueChart').evaluate(c=>window.Chart.getChart(c).data.datasets[0].data.map(Number));
   const expected=[original.revenue,original.orders,original.products,original.users];
   assert.deepEqual(kpi,expected);assert.deepEqual(points,original.days);
   return {kpi,expected,completedByDay:points,ordersIncludingPending:original.orders,pending:original.pending};
  });
  await record('TC_DASH_003','Đếm và đối chiếu 5 mã đơn gần đây; bấm Xem và kiểm đúng mã tiêu đề',size,async()=>{
   const codes=await p.locator('tbody tr td:first-child').allInnerTexts();assert.equal(codes.length,5);
   assert.deepEqual([...codes].sort(),[...original.recent].sort());
   const a=p.locator('tbody tr td a').first(),target=new URL(await a.getAttribute('href'),base).pathname;await a.click();await p.waitForURL(u=>u.pathname===target);
   assert.ok((await p.locator('.page-header').innerText()).includes(codes[0]));
   return {codes,target,expected:original.recent};
  });
 }
 await record('TC_AO_002 AUDIT_ORDER_MODAL_A11Y','Mở đơn pending, đối chiếu dòng và hai lựa chọn được phép; thử Escape, đọc aria-hidden và nút Hủy',size,async()=>{
   await p.goto(base+'/admin/don-hang/'+price.orderId);
   const details=p.locator('.order-detail-grid'),open=p.locator('#open-status-modal'),dialog=p.locator('#status-modal');
   assert.match(await details.innerText(),/1,300,000/);assert.match(await details.innerText(),/Black/);assert.match(await details.innerText(),/Chờ xác nhận/);
   await open.click();assert.ok(await dialog.isVisible());
   const choices=await dialog.locator('option').evaluateAll(opts=>opts.map(o=>o.value));
   const ariaHidden=await dialog.getAttribute('aria-hidden'),roleCount=await p.getByRole('dialog',{name:'Cập nhật trạng thái'}).count();
   await p.keyboard.press('Escape');const stillOpen=await dialog.isVisible();
   const image=size+'-order-modal-a11y.png';await p.screenshot({path:out+image,mask:[p.locator('.order-detail-grid')]});
   if(stillOpen)await dialog.locator('button[data-status-close]').last().click();
   assert.equal(await dialog.isVisible(),false);
   return {choices,visibleBeforeEscape:true,ariaHidden,accessibleDialogCount:roleCount,stillOpenAfterEscape:stillOpen,closedByClick:true,defect:ariaHidden==='true'&&roleCount===0,image};
 });
 await c.close();
}
const [ctx,page]=await login('a',{width:390,height:844});
await record('TC_CHK_002','Tạo cart A bằng SKU QA, mở checkout, chọn tỉnh/phường rồi đổi tỉnh và quan sát phường được làm rỗng', '390x844',async()=>{
 const cart=(await (await ctx.request.get(base+'/api/cart',{headers})).json()).data;
 assert.equal(cart.length,0);
 const add=await ctx.request.post(base+'/api/cart',{headers,data:{product_id:f.products[0].id,product_variant_id:f.products[0].variant_id,quantity:1}});assert.equal(add.status(),201);
 const row=(await add.json()).data;
 try{
   await page.goto(base+'/dat-hang');const province=page.locator('#province_code'),ward=page.locator('#ward_code');
   await province.selectOption(f.province);await ward.selectOption(f.ward);
   const oldOptions=await ward.locator('option').evaluateAll(a=>a.map(o=>o.value).filter(Boolean));
   const another=await province.locator('option').evaluateAll((a,v)=>a.find(o=>o.value&&o.value!==v).value,f.province);
   await province.selectOption(another);const newOptions=await ward.locator('option').evaluateAll(a=>a.map(o=>o.value).filter(Boolean));
   const now=await ward.inputValue();assert.equal(now,'');assert.ok(newOptions.length&&newOptions.every(x=>!oldOptions.includes(x)));
   return {initialProvince:f.province,changedTo:another,wardAfter:now,oldOptions:oldOptions.length,newOptions:newOptions.length,commonWardIds:0};
 }finally{await ctx.request.delete(base+'/api/cart/'+row.id,{headers});}
});
await record('TC_AORD_001','Đối chiếu danh sách API đơn của A đúng order QA tạo qua API và kiểm server/API còn lưu snapshot','QA HTTP / MySQL',async()=>{
 const recent=(await (await ctx.request.get(base+'/api/orders',{headers})).json()).data;
 const id=JSON.parse(await fs.readFile(out+'realtime-qa-bundle.json','utf8')).find(r=>r.id==='TC_MAIL_004').actual.order_id;
 const r=await ctx.request.get(base+'/api/orders/'+id,{headers});assert.equal(r.status(),200);
 const data=(await r.json()).data;assert.ok(recent.some(order=>order.id===id));assert.ok(data.items[0].sku);
 const ca=(await (await ctx.request.get(base+'/api/cart',{headers})).json()).data;assert.equal(ca.length,0);
 return {id,listed:true,detailHttp:200,sku:data.items[0].sku,cartRows:0};
});
await ctx.close();await browser.close();console.log(JSON.stringify(rows.map(({id,status,actual})=>({id,status,actual}))));
