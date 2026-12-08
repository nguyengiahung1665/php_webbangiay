import fs from 'node:fs/promises';
import assert from 'node:assert/strict';
import {chromium} from 'playwright';
const base='http://127.0.0.1:8091';
const f=JSON.parse(await fs.readFile('qa/acceptance-20261121/fixture-private.json','utf8'));
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const results=[];
async function check(id,viewport,steps,action){try{results.push({id,viewport,steps,actual:await action(),status:'Đạt'});}catch(e){results.push({id,viewport,steps,actual:e.message,status:'Không đạt'});}await fs.writeFile('qa/acceptance-20261121/evidence/shop.json',JSON.stringify(results,null,2));}
async function shot(p,n){await p.screenshot({path:`qa/acceptance-20261121/evidence/${n}.png`,fullPage:true});}
async function width(p){const d=await p.evaluate(()=>({viewport:innerWidth,width:document.documentElement.scrollWidth}));assert.ok(d.width<=d.viewport+1,JSON.stringify(d));return d;}
for(const viewport of [{width:1440,height:900},{width:390,height:844},{width:320,height:568}]){
 const size=`${viewport.width}x${viewport.height}`;
 const c=await browser.newContext({viewport});
 const p=await c.newPage();p.setDefaultTimeout(8000);
 await p.goto(base);
 await check('TC_REV_005',size,'Guest session, real CSRF token, POST review; reject 419 as success',async()=>{
   const csrf=await p.locator('meta[name=csrf-token]').getAttribute('content');
   const r=await c.request.post(base+`/san-pham/${f.products[0].slug}/danh-gia`,{form:{_token:csrf,rating:5,comment:'QA guest'},maxRedirects:0});
   assert.equal(r.status(),302);assert.ok(r.headers().location.endsWith('/dang-nhap'));return {http:r.status(),redirect:r.headers().location,csrf:'valid guest session'};
 });
 if(viewport.width<900)await check('TC_UI_002 TC_UI_003 TC_CAT_001',size,'Open/close mobile menu, search, and filter drawer using real clicks',async()=>{
   await p.locator('[data-mobile-menu-toggle]').click();assert.ok(await p.locator('[data-mobile-menu]').isVisible());await shot(p,`${size}-menu-open`);await p.locator('[data-mobile-menu] [data-mobile-menu-close]').click();assert.equal(await p.locator('[data-mobile-menu]').isVisible(),false);
   await p.locator('[data-mobile-search-toggle]').click();assert.ok(await p.locator('[data-mobile-search] input').isVisible());await p.locator('[data-mobile-search] input').fill('QA');await p.locator('[data-mobile-search] input').press('Enter');await p.waitForURL(u=>u.searchParams.has('search'));
   await p.locator('[data-filter-open]').click();await p.waitForFunction(()=>document.querySelector('.catalog-sidebar').classList.contains('is-open'));await shot(p,`${size}-filter-open`);await p.locator('[data-filter-close]').click();
   return await width(p);
 });
 await p.goto(base+'/dang-nhap');await p.locator('[name=email]').fill('a@qa.example');await p.locator('[name=password]').fill('QA-password-2026');await Promise.all([p.waitForURL(u=>!u.pathname.includes('dang-nhap')),p.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
 const headers={Authorization:`Bearer ${f.tokens.a}`,Accept:'application/json'};
 const cart=await (await c.request.get(base+'/api/cart',{headers})).json();for(const item of cart.data)await c.request.delete(base+'/api/cart/'+item.id,{headers});
 await check('TC_CART_009 TC_PDP_002 TC_PDP_004 TC_CHK_001 TC_CHK_004 TC_CHK_006',size,'Select sale SKU; quantity controls; cart; checkout field errors and focus; real COD submit; inspect API order',async()=>{
   await p.goto(base+'/san-pham/'+f.products[0].slug);await p.locator('[data-size="42"]').click();await p.locator('[data-color-name="Black"]').click();
   assert.match(await p.locator('#selected-variant-price').innerText(),/499,999/);await p.locator('#qty-plus').click();assert.equal(await p.locator('#qty').inputValue(),'2');await p.locator('#qty-minus').click();
   await shot(p,`${size}-pdp-selected`);await width(p);
   await Promise.all([p.waitForURL('**/gio-hang'),p.getByRole('button',{name:'Thêm vào giỏ hàng',exact:true}).click()]);assert.match(await p.locator('.cart-item__price').innerText(),/499,999/);await width(p);await shot(p,`${size}-cart`);
   await p.getByRole('link',{name:'Tiến hành đặt hàng'}).click();await p.locator('#full_name').fill('');await p.locator('#email').fill('invalid');await p.locator('#checkout-form button[type=submit]').click();
   assert.ok(await p.locator('[data-error-for="full_name"]').isVisible());assert.equal(await p.locator('#full_name').evaluate(e=>document.activeElement===e),true);await shot(p,`${size}-checkout-errors`);
   await p.locator('#full_name').fill('QA <b>Customer A</b>');await p.locator('#email').fill('a@qa.example');await p.locator('#phone').fill('0912345678');await p.locator('#province_code').selectOption(f.province);await p.locator('#ward_code').selectOption(f.ward);await p.locator('#address_detail').fill('12 QA Street');await width(p);await shot(p,`${size}-checkout-ready`);
   await Promise.all([p.waitForURL('**/dat-hang/thanh-cong/*'),p.locator('#checkout-form button[type=submit]').click()]);const id=Number(p.url().split('/').at(-1));await shot(p,`${size}-cod-success`);
   const order=await (await c.request.get(base+'/api/orders/'+id,{headers})).json();assert.equal(order.data.total_price,529999);assert.equal(order.data.items[0].sku,'QA-SKU-1-42-BLACK');return {order_id:id,sku:order.data.items[0].sku,unit_price:order.data.items[0].product_price,shipping:order.data.shipping_fee,total:order.data.total_price};
 });
 await check('TC_BOT_001 TC_BOT_004 TC_BOT_005 TC_BOT_006',size,'Mock HTML reply, HTTP 422/503/429; verify text-only DOM and re-enabled send button',async()=>{
   await p.goto(base);let code=200;await p.route('**/chatbot/message',route=>route.fulfill({status:code,contentType:'application/json',body:JSON.stringify({reply:'<b>QA HTML</b>',message:'QA error'})}));
   await p.locator('#sneaker-chat-toggle').click();await shot(p,`${size}-chat-before`);
   for(const status of [200,422,503,429]){code=status;await p.locator('#sneaker-chat-text').fill('<b>QA question</b>');await p.locator('#sneaker-chat-send').click();await p.waitForFunction(()=>!document.querySelector('#sneaker-chat-send').disabled);}
   assert.equal(await p.locator('#sneaker-chat-messages b').count(),0);assert.match(await p.locator('#sneaker-chat-messages').innerText(),/<b>QA HTML<\/b>/);await width(p);await shot(p,`${size}-chat-after`);await p.locator('#sneaker-chat-close').click();assert.equal(await p.locator('#sneaker-chat-box').isVisible(),false);return {mocked_http:[200,422,503,429],html_elements:0,send_enabled:true};
 });
 await c.close();
}
await browser.close();console.log(JSON.stringify({checks:results.length,failed:results.filter(r=>r.status!=='Đạt')}));
