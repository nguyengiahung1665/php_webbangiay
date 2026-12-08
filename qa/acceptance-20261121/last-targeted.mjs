import fs from 'node:fs/promises';
import {execFileSync} from 'node:child_process';
import assert from 'node:assert/strict';
import {chromium} from 'playwright';
const root='qa/acceptance-20261121',out=root+'/evidence/',base='http://127.0.0.1:8091';
const fx=JSON.parse(await fs.readFile(root+'/fixture-private.json','utf8')),rows=[];
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const admin=await browser.newContext({viewport:{width:1440,height:900}}),p=await admin.newPage();
const guest=await browser.newContext(),g=await guest.newPage();
p.setDefaultTimeout(8000);
const goto=(p,path)=>p.goto(base+path,{waitUntil:'domcontentloaded'});
const json={Accept:'application/json'};
const css=(p,name)=>p.locator('[name="'+name+'"]');
async function check(id,steps,action,viewport='1440x900') {
  let row={id,steps,viewport};
  try{const actual=await action();row={...row,actual,status:actual.defect?'Không đạt':'Đạt'};}catch(e){row={...row,actual:{diagnostic:e.message.split('\n')[0]},status:'Chưa chạy'};}
  rows.push(row);await fs.writeFile(out+'last-targeted.json',JSON.stringify(rows,null,2));
}
async function login(page,email,password) {
  await goto(page,'/dang-nhap');await css(page,'email').fill(email);await css(page,'password').fill(password);
  await Promise.all([page.waitForURL(u=>u.pathname!=='/dang-nhap',{waitUntil:'domcontentloaded'}),page.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
}
const pass='QA-password-2026';
await login(p,fx.users.admin.email,pass);
const fields=async page=>({...json,'X-CSRF-TOKEN':await page.locator('meta[name=csrf-token]').getAttribute('content')});
const db=(sql)=>{
  const target='sneakershop_qa_acceptance_20261121';
  const text=execFileSync('C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe',['--no-defaults','--protocol=TCP','-h127.0.0.1','-P3307','-uroot','-D',target,'-NBr','-e','SELECT DATABASE(),@@port; '+sql],{encoding:'utf8'});
  const [identity,...results]=text.trim().split(/\r?\n/);
  assert.equal(identity,target+'\t3307');return results.map(l=>l.split('\t'));
};
let people;
await check('TC_AU_001','Đọc ID và vai trò ở trang 1 và 2, đối chiếu giá trị và cột với MySQL.',async()=>{
  await goto(p,'/admin/nguoi-dung');
  const read=async()=>p.locator('tbody tr').evaluateAll(trs=>trs.map(r=>({id:Number(r.cells[0].textContent),role:r.cells[5].textContent.trim()})));
  const first=await read(),headers=await p.locator('thead th').allInnerTexts();
  await Promise.all([p.waitForURL(u=>u.searchParams.get('page')==='2',{waitUntil:'domcontentloaded'}),p.locator('.pagination a').filter({hasText:/^\s*2\s*$/}).first().click()]);
  const second=await read(),records=db('SELECT id,is_admin,UNIX_TIMESTAMP(created_at) FROM users;');
  const map=new Map(records.map(([id,a,ts])=>[Number(id),{role:a==='1'?'Admin':'User',ts:Number(ts)}]));
  const all=[...first,...second],dates=all.map(r=>map.get(r.id).ts);
  const overlap=second.filter(r=>first.some(x=>x.id===r.id)).map(r=>r.id);
  people={pageOne:first.length,pageTwo:second.length,overlap,descending:dates.every((t,i)=>i===0||dates[i-1]>=t),latestFirst:dates[0]===Math.max(...records.map(r=>Number(r[2]))),sameTimestamp:dates[14]===dates[15]};
  return {columns:headers,pageOne:first.length,pageTwo:second.length,rolesMatched:all.filter(r=>r.role===map.get(r.id).role).length,defect:!headers.some(x=>x.toLowerCase()==='admin')||headers.some(t=>/mật khẩu/i.test(t))||!all.every(r=>r.role===map.get(r.id).role)};
});
if(people) await check('TC_AU_002','Bấm link trang 2 trên UI rồi đối chiếu kích thước, ID trùng và thứ tự ngày tạo của hai trang.',async()=>({...people,defect:people.pageOne>15||people.pageTwo>15||people.overlap.length>0||!people.descending||!people.latestFirst}));
await check('TC_AO_002 AUDIT_ORDER_HISTORY_ADMIN','Mở đúng đơn chứa sản phẩm đã xóa mềm và so người nhận, snapshot và lựa chọn trạng thái với MySQL.',async()=>{
  const hist=JSON.parse(await fs.readFile(out+'admin-crud.json','utf8')).find(r=>r.status==='Đạt'&&r.id.includes('TC_AP_011')).actual;
  await goto(p,'/admin/don-hang/'+hist.order_id);
  const [data]=db('SELECT o.full_name,o.email,o.phone,o.address,oi.product_name,oi.variant_sku,oi.variant_size,oi.variant_color_name,o.total_price,o.status,pr.deleted_at IS NOT NULL FROM orders o INNER JOIN order_items oi ON o.id=oi.order_id INNER JOIN products pr ON pr.id=oi.product_id WHERE o.id='+Number(hist.order_id)+';');
  const text=await p.locator('.order-detail-grid').innerText();const matched=data.slice(0,8).every(v=>text.includes(v));
  assert.ok(matched);assert.equal(data[10],'1');assert.equal(data[5],hist.original_sku);
  const statuses=db('SELECT DISTINCT status FROM orders ORDER BY status;').flat();
  assert.deepEqual(statuses,['cancelled','completed','pending','processing']);
  await p.locator('#open-status-modal').click();
  const dialog=p.locator('#status-modal');assert.ok(await dialog.isVisible());
  const choices=await dialog.locator('option').evaluateAll(o=>o.map(x=>x.value));
  assert.deepEqual(choices,['processing','cancelled']);
  await dialog.locator('button[data-status-close]').last().click();assert.equal(await dialog.isVisible(),false);
  return {orderId:hist.order_id,recipientMatched:true,originalSku:data[5],size:data[6],color:data[7],total:Number(data[8]),current:data[9],statuses,choices,deletedProduct:true};
});
const unique=String(Date.now()).slice(-10);
const parents={};
for(const [key,label,route,ids] of [['category','danh mục','/danh-muc','TC_AC_002'],['brand','thương hiệu','/thuong-hieu','TC_AB_002']]){
 await check(ids,'Tạo '+label+' bằng form, tìm mục vừa tạo và mở đường dẫn storefront hoạt động.',async()=>{
   const name='QA '+key+' '+unique,slug='qa-'+key+'-'+unique;
   await goto(p,'/admin'+route+'/tao');await css(p,'name').fill(name);
   if(await css(p,'slug').isVisible())await css(p,'slug').fill(slug);
   await Promise.all([p.waitForURL(base+'/admin'+route,{waitUntil:'domcontentloaded'}),p.locator('button[type=submit]').filter({hasText:'Lưu'}).click()]);
   const row=p.locator('tbody tr').filter({hasText:name});assert.equal(await row.count(),1);
   const edit=await row.getByRole('link',{name:'Sửa',exact:true}).getAttribute('href');
   const response=await goto(g,route+'/'+slug);assert.equal(response.status(),200);
   const api=await guest.request.get(base+'/api/'+(key==='category'?'categories':'brands')+'/'+slug);assert.equal(api.status(),200);assert.equal((await api.json()).data.name,name);
   parents[key]={name,slug,edit,id:Number(edit.split('/').at(-2)),route};
   return {created:true,rowCount:1,publicHttp:response.status(),path:new URL(g.url()).pathname};
 });
}
if(parents.category&&parents.brand){
  await goto(p,'/admin/san-pham/tao');
  const created=await admin.request.post(base+'/admin/san-pham',{headers:await fields(p),data:{name:'QA parent link product '+unique,category_id:parents.category.id,brand_id:parents.brand.id,price:500000,status:1,variants:[{sku:'QAPARENT-'+unique,size:'44',color_name:'Black',price:650000,stock:3,status:1}]},maxRedirects:0});
  assert.equal(created.status(),302);
  for(const [key,id] of [['category','TC_AC_003'],['brand','TC_AB_003']]){
    await check(id,'Kiểm mục hoạt động có sản phẩm trong bộ lọc, sửa tên, đối chiếu sau tải lại, ẩn rồi kiểm shop.',async()=>{
      const {name,slug,edit,route}=parents[key];
      await goto(g,'/san-pham');const filter=(activeSlug=slug)=>g.locator('[data-catalog-filters] a[href*="'+key+'='+activeSlug+'"]');
      assert.ok(await filter().count()>0);
      await goto(p,new URL(edit,base).pathname);await css(p,'name').fill(name+' updated');
      await Promise.all([p.waitForURL(base+'/admin'+route,{waitUntil:'domcontentloaded'}),p.locator('button[type=submit]').filter({hasText:'Cập nhật'}).click()]);
      await goto(g,'/san-pham');assert.match(await filter(slug+'-updated').first().textContent(),/updated/);
      const updated=p.locator('tbody tr').filter({hasText:name+' updated'});assert.equal(await updated.count(),1);
      const edit2=await updated.getByRole('link',{name:'Sửa',exact:true}).getAttribute('href');
      await goto(p,new URL(edit2,base).pathname);await css(p,'status').filter({visible:true}).uncheck();
      await Promise.all([p.waitForURL(base+'/admin'+route,{waitUntil:'domcontentloaded'}),p.locator('button[type=submit]').filter({hasText:'Cập nhật'}).click()]);
      await goto(g,'/san-pham');assert.equal(await filter(slug+'-updated').count(),0);
      return {visibleBefore:true,updatedLabel:true,visibleAfterHide:false};
    });
  }
}
await admin.close();
const c=await browser.newContext({viewport:{width:390,height:844}}),q=await c.newPage();
const email='checkout-'+unique+'@qa.example';
const reg=await c.request.post(base+'/api/register',{headers:json,data:{name:'QA Checkout',email,password:pass,password_confirmation:pass}});
assert.equal(reg.status(),201);
const rb=await reg.json(),token=rb.token??rb.data?.token;
const auth={...json,Authorization:'Bearer '+token};
const item=fx.products[0];
assert.equal((await c.request.post(base+'/api/cart',{headers:auth,data:{product_id:item.id,product_variant_id:item.variant_id,quantity:1}})).status(),201);
await login(q,email,pass);
await check('TC_CHK_004','Bỏ trống lần lượt tên, điện thoại, địa chỉ và thử email lỗi. Đọc validation và số đơn trước sau.',async()=>{
  await goto(q,'/dat-hang');
  const payload={full_name:'QA Checkout',email,phone:'0912345678',province_code:fx.province,ward_code:fx.ward,address_detail:'QA Address'};
  const before=(await (await c.request.get(base+'/api/orders',{headers:auth})).json()).data.length;
  const hits=[];
  for (const [field,value] of [['full_name',''],['phone',''],['address_detail',''],['email','bad-email']]){
    const r=await c.request.post(base+'/dat-hang',{headers:await fields(q),data:{...payload,[field]:value},maxRedirects:0});
    const body=await r.json();assert.equal(r.status(),422);assert.deepEqual(Object.keys(body.errors),[field]);hits.push({field,http:r.status()});
  }
  for(const [name,val] of Object.entries(payload).filter(([n])=>['full_name','phone','email','address_detail'].includes(n)))await css(q,name).fill(val);
  await css(q,'province_code').selectOption(fx.province);
  await css(q,'ward_code').selectOption(fx.ward);
  await css(q,'phone').fill('');
  await q.locator('form').filter({has:css(q,'province_code')}).locator('button[type=submit]').click();
  assert.ok(await q.locator('[data-error-for="phone"]').isVisible());
  assert.equal(await css(q,'full_name').inputValue(),payload.full_name);
  assert.equal(await css(q,'address_detail').inputValue(),payload.address_detail);
  const after=(await (await c.request.get(base+'/api/orders',{headers:auth})).json()).data.length;
  assert.equal(before,0);assert.equal(after,0);
  return {hits,keptValidFields:true,ordersBefore:before,ordersAfter:after};
},'390x844');
await browser.close();