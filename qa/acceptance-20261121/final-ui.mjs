
import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import {chromium} from 'playwright';
const out='qa/acceptance-20261121/evidence/',base='http://127.0.0.1:8091', rows=[];
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
let c=await browser.newContext({viewport:{width:1440,height:900}}),p=await c.newPage();p.setDefaultTimeout(6500);
async function check(id,steps,viewport,fn){
 try{const actual=await fn();rows.push({id,viewport,steps,actual,status:actual.defect?'Không đạt':'Đạt'});}
 catch(e){rows.push({id,viewport,steps,actual:e.message.split('\n')[0],status:'Chưa chạy'});}
 await fs.writeFile(out+'final-ui.json',JSON.stringify(rows,null,2));
}
await check('TC_HOME_005','Mở server QA 8094 dùng schema MySQL vừa migrate chưa seed; chờ trạng thái rỗng và bấm CTA','1440x900',async()=>{
 const empty='http://127.0.0.1:8094',r=await p.goto(empty);
 assert.equal(r.status(),200);const text=await p.getByText('Sản phẩm đang được cập nhật',{exact:false}).first().innerText();assert.ok(text);
 const cards=await p.locator('.product-card').count();assert.equal(cards,0);
 await p.getByRole('link',{name:'Mua sắm ngay',exact:true}).click();await p.waitForURL('**/san-pham');
 return {http:r.status(),text,cards,afterClick:new URL(p.url()).pathname};
});
await check('TC_UI_001','Đưa con trỏ vào dropdown hãng, dùng Tab mở link, đối chiếu hãng, sau đó bấm logo','1440x900',async()=>{
 await p.goto(base+'/san-pham');
 const trigger=p.locator('.nav-dropdown__trigger'),panel=p.locator('.nav-dropdown__panel');
 await trigger.focus();await panel.waitFor({state:'visible'});
 const item=panel.locator('a').first(),href=new URL(await item.getAttribute('href')),slug=href.pathname.split('/').at(-1);
 await item.focus();await p.keyboard.press('Enter');await p.waitForURL(u=>u.pathname===href.pathname);
 const listed=await p.locator('.product-card__name a').evaluateAll(a=>a.map(x=>new URL(x.href).pathname.split('/').at(-1)));
 const expected=(await (await c.request.get(base+'/api/products?brand='+slug)).json()).data.map(x=>x.slug);
 const foreign=listed.filter(x=>!expected.includes(x));
 await p.locator('header a.brand-logo').click();await p.waitForURL(base+'/');
 return {dropdownVisible:true,listed:listed.length,expected:expected.length,foreign:foreign.length,logoHref:'/',defect:foreign.length>0};
});
const rev=JSON.parse(await fs.readFile(out+'review-gallery.json','utf8')).find(r=>r.id.includes('TC_REV_002')).actual;
await check('TC_REV_001','Mở PDP fixture có review sau khi cache fixture đã cập nhật, đọc nội dung/sao và đối chiếu PDP chưa có review','1440x900',async()=>{
 const f=JSON.parse(await fs.readFile('qa/acceptance-20261121/fixture-private.json','utf8'));
 await p.goto(base+'/san-pham/'+rev.slug);
 const score=await p.locator('#reviews .review-score').innerText(),stars=await p.locator('#reviews .review-card .stars').getAttribute('aria-label'),comment=await p.locator('#reviews .review-card .comment').innerText();
 assert.match(score,/4/);assert.match(stars,/4 trên 5/);assert.equal(comment,'QA new review web');
 await p.goto(base+'/san-pham/'+f.products[5].slug);
 const empty=await p.locator('#reviews .empty-state h2').innerText();assert.match(empty,/Chưa có đánh giá/);
 return {score,stars,comment,empty};
});
await check('TC_UI_004','Bấm link tài khoản ở guest, kiểm menu hồ sơ/đơn hàng ở desktop cho khách và admin trong phiên riêng','1440x900',async()=>{
 await p.goto(base);
 await p.locator('header a.header-login').click();await p.waitForURL('**/dang-nhap');
 const roles={guest:'/dang-nhap'};
 for(const role of ['b','admin']){
  const pane=await browser.newContext({viewport:{width:1440,height:900}}),q=await pane.newPage();q.setDefaultTimeout(6500);
  await q.goto(base+'/dang-nhap');await q.locator('#email').fill(role+'@qa.example');await q.locator('#password').fill('QA-password-2026');
  await Promise.all([q.waitForURL(u=>u.pathname!=='/dang-nhap'),q.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
  await q.goto(base);const btn=q.locator('.account-menu__trigger');await btn.click();
  const menu=q.locator('.account-menu__panel');await menu.waitFor({state:'visible'});const paths=await menu.locator('a').evaluateAll(a=>a.map(x=>new URL(x.href).pathname));
  const visible=await menu.locator('a[href$="/thong-tin"]').isVisible();assert.ok(visible&&paths.includes('/don-hang'));assert.equal(paths.includes('/admin'),role==='admin');
  roles[role]=paths;await pane.close();
 }return roles;
});
for(const viewport of [{width:1440,height:900},{width:390,height:844},{width:320,height:568}]){
 await c.close();c=await browser.newContext({viewport});p=await c.newPage();p.setDefaultTimeout(6500);
 const size=viewport.width+'x'+viewport.height;
 await check('TC_UI_006','Dùng Tab chọn bỏ qua điều hướng và Enter, mở báo lỗi giỏ trống với phiên B; dùng bàn phím để đóng toast',''+size,async()=>{
  await p.goto(base);await p.keyboard.press('Tab');const visible=await p.locator('.skip-link').evaluate(e=>document.activeElement===e&&e.getBoundingClientRect().top>=0);
  assert.ok(visible);await p.keyboard.press('Enter');assert.equal(new URL(p.url()).hash,'#main-content');
  await p.goto(base+'/dang-nhap');await p.locator('#email').fill('b@qa.example');await p.locator('#password').fill('QA-password-2026');
  await Promise.all([p.waitForURL(u=>u.pathname!=='/dang-nhap'),p.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
  await p.goto(base+'/dat-hang');await p.waitForURL('**/gio-hang');
  const toast=p.locator('#toast-container .app-toast').first();await toast.waitFor();const text=await toast.locator('.app-toast__message').innerText();
  const reach=p.locator('.empty-state a').first();await reach.click({trial:true});
  const close=toast.getByRole('button',{name:'Đóng thông báo'});await close.focus();await p.keyboard.press('Enter');await toast.waitFor({state:'hidden'});
  return {skipLinkVisible:visible,toast:text,buttonReachable:true,closedByEnter:true};
 });
 if(viewport.width===390)await check('TC_PRO_003','Bỏ trống tên trên hồ sơ B, sau đó gửi phường sai tỉnh bằng CSRF thật; GET API hồ sơ trước/sau','390x844',async()=>{
  const f=JSON.parse(await fs.readFile('qa/acceptance-20261121/fixture-private.json','utf8')),headers={Accept:'application/json',Authorization:'Bearer '+f.tokens.b};
  const read=async()=>(await (await c.request.get(base+'/api/profile',{headers})).json()).data;
  const before=await read();await p.goto(base+'/thong-tin');await p.locator('#name').fill('');await p.getByRole('button',{name:'Lưu thay đổi'}).click();
  const error=p.locator('[data-error-for=name]');await error.waitFor({state:'visible'});
  const csrf=await p.locator('meta[name=csrf-token]').getAttribute('content');
  const province=await p.locator('#province_code option').evaluateAll((os,old)=>os.find(o=>o.value&&o.value!==old).value,f.province);
  const bad=await c.request.post(base+'/thong-tin',{headers:{Accept:'application/json','X-CSRF-TOKEN':csrf},data:{name:'QA B',phone:'0900000001',gender:'other',province_code:province,ward_code:f.ward,address_detail:'QA fixture'}});
  assert.equal(bad.status(),422);
  const e=await bad.json();assert.ok(e.errors.ward_code);assert.deepEqual(await read(),before);
  return {missingNameVisible:true,invalidWardHttp:bad.status(),invalidWardField:'ward_code',profileUnchanged:true};
 });
}
await browser.close();console.log(JSON.stringify(rows.map(r=>[r.id,r.viewport,r.status,r.actual])));
