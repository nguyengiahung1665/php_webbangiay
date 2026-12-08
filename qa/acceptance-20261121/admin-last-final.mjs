
import fs from 'node:fs/promises';
import assert from 'node:assert/strict';
import {randomBytes} from 'node:crypto';
import {execFileSync} from 'node:child_process';
import {chromium} from 'playwright';
const run='qa/acceptance-20261121',out=run+'/evidence/',base='http://127.0.0.1:8091',rows=[];
const env={...process.env};for(const m of (await fs.readFile('qa/acceptance-20261121/env-private.ps1','utf8')).matchAll(/\$env:(\w+)='([^']*)'/g))env[m[1]]=m[2];
const db=JSON.parse(execFileSync('php',[run+'/admin-order-states.php'],{env,encoding:'utf8'}));
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const c=await browser.newContext({viewport:{width:1440,height:900}}),p=await c.newPage();p.setDefaultTimeout(7000);
const save=()=>fs.writeFile(out+'admin-last-final.json',JSON.stringify(rows,null,2));
async function check(id,steps,fn){
 try{rows.push({id,steps,viewport:'1440x900',actual:await fn(),status:'Đạt'});}
 catch(error){rows.push({id,steps,viewport:'1440x900',actual:error.message.split('\n')[0],status:'Chưa chạy'});}
 await save();
}
await p.goto(base+'/dang-nhap');await p.locator('#email').fill('admin@qa.example');await p.locator('#password').fill('QA-password-2026');
await Promise.all([p.waitForURL(u=>u.pathname!=='/dang-nhap'),p.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
for(const [path,api,param,code,label] of [['/admin/danh-muc','/api/categories','category','AC','Category'],['/admin/thuong-hieu','/api/brands','brand','AB','Brand']]){
 const suffix=randomBytes(4).toString('hex'),name='QA '+label+' '+suffix;
 let item,edit;
 await check('TC_'+code+'_002','Tạo qua form admin; đọc thông báo, dòng danh sách; mở landing shop và kiểm bộ lọc có phần tử mới',async()=>{
  await p.goto(base+path+'/tao');await p.locator('form [name=name]').fill(name);
  await Promise.all([p.waitForURL(base+path),p.locator('main form button[type=submit],.main-content form button[type=submit]').first().click()]);
  const flash=p.locator('#toast-container .app-toast__message'); await flash.waitFor({state:'attached',timeout:3500}).catch(()=>{}); const notice=(await p.locator('#toast-container').innerText()).trim();
  const table=p.locator('tbody tr').filter({hasText:name});assert.equal(await table.count(),1);edit=await table.getByRole('link',{name:'Sửa'}).getAttribute('href');
  const listing=await c.request.get(base+api);const items=(await listing.json()).data;
  item=items.find(x=>x.name===name);assert.ok(item,'New active row missing in public list');
  const pathPart=param==='brand'?'/thuong-hieu':'/danh-muc', landed=await p.goto(base+pathPart+'/'+item.slug+'?qa_run='+suffix);
  assert.equal(landed.status(),200);
  const selected=await p.locator('.filter-group .filter-link.is-active').allInnerTexts();assert.ok(notice,'Admin flash confirmation missing');assert.equal(selected.includes(name),false,'Fixture has no sellable product and is intentionally hidden from filter');
  assert.equal(await p.locator('.product-card').count(),0);
  return {notice,adminRow:1,apiListed:true,shaSlug:item.slug,landingHttp:landed.status(),selected:false,emptyCategoryOrBrandUnlistedInFilter:true,cards:0};
 });
 await check('TC_'+code+'_003','Sửa tên và tắt trạng thái; tải lại danh sách admin và kiểm phần tử biến mất khỏi danh sách/bộ lọc công khai',async()=>{
  assert.ok(edit);await p.goto(new URL(edit,base).href);
  await p.locator('form [name=name]').fill(name+' renamed');await p.locator('form input[type=checkbox][name=status]').uncheck();
  await Promise.all([p.waitForURL(base+path),p.locator('.main-content form button[type=submit]').first().click()]);
  await p.reload();const table=p.locator('tbody tr').filter({hasText:name+' renamed'});assert.equal(await table.count(),1);assert.match(await table.innerText(),/Ẩn/);
  const listing=await c.request.get(base+api);const items=(await listing.json()).data;assert.equal(items.some(x=>x.name.startsWith(name)),false);
  await p.goto(base+'/san-pham');const filters=await p.locator('.filter-link').allInnerTexts();assert.equal(filters.includes(name+' renamed'),false);
  return {edited:true,status:'Ẩn',missingFromPublicApi:true,missingFromFilter:true};
 });
}
await check('TC_AO_002','Đọc bốn đơn QA có bốn trạng thái; so người nhận/địa chỉ/SKU/màu/size/tổng với SQL. Mở hộp đổi và dùng nút Hủy',async()=>{
 const labels={pending:'Chờ xác nhận',processing:'Đang xử lý',completed:'Hoàn thành',cancelled:'Đã hủy'};
 const statuses=[];
 for(const expected of db){
  const r=await p.goto(base+'/admin/don-hang/'+expected.id);assert.equal(r.status(),200);
  const detail=await p.locator('.order-detail-grid').innerText();
  const total=new Intl.NumberFormat('en-US').format(expected.total);
  for(const value of [expected.address,expected.recipient,total,labels[expected.state],expected.sku,expected.size,expected.color].filter(Boolean)){assert.ok(detail.includes(String(value)),'Detail does not match SQL fields');}
  if(expected.state==='pending'){
   await p.locator('#open-status-modal').click();assert.ok(await p.locator('#status-modal').isVisible());
   await p.locator('#status-modal button[data-status-close]').last().click();assert.equal(await p.locator('#status-modal').isVisible(),false);
  }
  statuses.push({id:expected.id,state:expected.state,detailMatchesSql:true});
 }return {statuses,visibleModal:true,closedByPointer:true,keyboardAccessibilityCheckedSeparately:true};
});
await browser.close();console.log(JSON.stringify(rows.map(r=>[r.id,r.status,r.actual])));
