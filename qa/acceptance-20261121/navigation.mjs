
import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import {randomBytes} from 'node:crypto';
import {chromium} from 'playwright';
const out='qa/acceptance-20261121/evidence/',base='http://127.0.0.1:8091',rows=[];
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
async function check(id,steps,viewport,fn){
 try{const actual=await fn();rows.push({id,steps,viewport,actual,status:actual.defect?'Không đạt':'Đạt'});}
 catch(e){rows.push({id,steps,viewport,actual:e.message.split('\n')[0],status:'Chưa chạy'});}
 await fs.writeFile(out+'navigation.json',JSON.stringify(rows,null,2));
}
for(const viewport of [{width:1440,height:900},{width:390,height:844},{width:320,height:568}]){
 const c=await browser.newContext({viewport}),p=await c.newPage(),size=viewport.width+'x'+viewport.height;p.setDefaultTimeout(6500);
 const page=async target=>p.goto(base+target);
 const g=()=>p.locator('.site-header');
 if(viewport.width===1440)await check('TC_UI_001','Bấm dropdown hãng và link hãng trong header; so SKU hiển thị với API; bấm logo về trang chủ',size,async()=>{
   await page('/san-pham');const trigger=g().locator('.nav-dropdown__trigger');await trigger.click();
   const panel=g().locator('.nav-dropdown__panel');assert.ok(await panel.isVisible());
   const item=panel.locator('a').last(),href=new URL(await item.getAttribute('href')),slug=href.pathname.split('/').at(-1);
   await item.click();await p.waitForURL(u=>u.pathname===href.pathname);
   const actual=await p.locator('.product-card__name a').evaluateAll(ns=>ns.map(n=>new URL(n.href).pathname.split('/').at(-1)));
   const verify=await c.request.get(base+'/api/products?brand='+slug);
   const expected=(await verify.json()).data.map(x=>x.slug),outside=actual.filter(x=>!expected.includes(x));
   await g().locator('a.brand-logo').click();await p.waitForURL(base+'/');
   return {dropdownVisible:true,brand:slug,expectedCount:expected.length,actualCount:actual.length,outside:outside.length,logoDestination:'/',defect:outside.length>0};
 });
 else{
  await check('TC_UI_002','Mở menu mobile, đóng bằng nút; mở lại và bấm Tất cả sản phẩm',size,async()=>{
   await page('/');const toggle=g().locator('[data-mobile-menu-toggle]'),menu=g().locator('[data-mobile-menu]');
   await toggle.click();assert.ok(await menu.isVisible());await menu.locator('[data-mobile-menu-close]').click();assert.equal(await menu.isVisible(),false);
   await toggle.click();await menu.getByRole('link',{name:'Tất cả sản phẩm',exact:true}).click();await p.waitForURL('**/san-pham');
   const width=await p.evaluate(()=>document.documentElement.scrollWidth);assert.ok(width<=viewport.width+1);return {path:new URL(p.url()).pathname,width,menuClosedAfterClick:!(await menu.isVisible())};
  });
  await check('TC_UI_003','Mở tìm kiếm bằng icon, nhập và bấm nút Tìm, đọc các kết quả khớp',size,async()=>{
   await page('/');await g().locator('[data-mobile-search-toggle]').click();const form=g().locator('[data-mobile-search]');
   assert.ok(await form.locator('input').isVisible());await form.locator('input').fill('QA shoe');
   await form.getByRole('button',{name:'Tìm',exact:true}).click();await p.waitForURL(u=>u.searchParams.get('search')==='QA shoe');
   const titles=await p.locator('.product-card__name').allInnerTexts();assert.ok(titles.length&&titles.every(t=>t.includes('QA shoe')));
   return {search:'QA shoe',count:titles.length,subtitle:await p.locator('.page-subtitle').innerText()};
  });
 }
 await check('TC_UI_005','Cuộn footer, đo bốn cột; bấm link nổi bật và kiểm liên hệ có tel/mailto',size,async()=>{
   await page('/');const footer=p.locator('footer');await footer.scrollIntoViewIfNeeded();
   const boxes=await footer.locator('.site-footer__grid > div').evaluateAll(es=>es.map(e=>{const r=e.getBoundingClientRect();return {x:r.x,w:r.width,y:r.y,h:r.height};}));
   assert.equal(boxes.length,4);assert.ok(boxes.every(r=>r.x>=-1&&r.x+r.w<=viewport.width+1));
   for(let i=0;i<boxes.length;i++)for(let j=i+1;j<boxes.length;j++){const a=boxes[i],b=boxes[j];assert.ok(a.x+a.w<=b.x+1||b.x+b.w<=a.x+1||a.y+a.h<=b.y+1||b.y+b.h<=a.y+1);}
   const contacts=await footer.locator('a[href^="mailto:"],a[href^="tel:"]').count();assert.ok(contacts>=2);
   await footer.getByRole('link',{name:'Nổi bật',exact:true}).click();await p.waitForURL(u=>u.searchParams.get('featured')==='1');
   return {columns:boxes.length,overlap:false,contacts,featured:1};
 });
 await c.close();
}
const viewport={width:1440,height:900};
await check('TC_UI_004','Mở header guest, khách, admin ở ba phiên riêng; bấm menu và đối chiếu các link theo vai trò','1440x900',async()=>{
 const observed={};
 for(const role of ['guest','a','admin']){
  const c=await browser.newContext({viewport}),p=await c.newPage();p.setDefaultTimeout(6500);
  if(role==='guest'){await p.goto(base);await p.locator('header a.header-login').click();await p.waitForURL('**/dang-nhap');observed.guest={login:true};}
  else{
   await p.goto(base+'/dang-nhap');await p.locator('#email').fill(role+'@qa.example');await p.locator('#password').fill('QA-password-2026');
   await Promise.all([p.waitForURL(u=>u.pathname!=='/dang-nhap'),p.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
   await p.goto(base);await p.locator('header .account-menu__trigger').click();
   const panel=p.locator('.account-menu__panel');assert.ok(await panel.isVisible());
   const paths=await panel.locator('a').evaluateAll(es=>es.map(a=>new URL(a.href).pathname));
   assert.ok(paths.includes('/thong-tin')&&paths.includes('/don-hang'));assert.equal(paths.includes('/admin'),role==='admin');
   observed[role]={paths};
  }
  await c.close();
 }return observed;
});
await check('TC_REG_002','Đăng ký QA mới trên form, xác minh phiên và tên ở menu tài khoản','1440x900',async()=>{
 const c=await browser.newContext({viewport}),p=await c.newPage();p.setDefaultTimeout(6500);await p.goto(base+'/dang-ky');
 const suffix=randomBytes(4).toString('hex'),name='QA Registration '+suffix,password=randomBytes(9).toString('hex');
 await p.locator('#name').fill(name);await p.locator('#email').fill('qa-ui-'+suffix+'@qa.example');await p.locator('#password').fill(password);await p.locator('#password_confirmation').fill(password);
 await Promise.all([p.waitForURL(base+'/'),p.getByRole('button',{name:'Tạo tài khoản'}).click()]);
 assert.equal(await p.locator('meta[name=app-user-logged-in]').getAttribute('content'),'1');assert.equal((await p.locator('header .account-name').innerText()).trim(),name);
 await c.close();return {destination:'/',session:true,nameMatchesFixture:true};
});
await browser.close();console.log(JSON.stringify(rows.map(({id,status,viewport})=>({id,status,viewport}))));
