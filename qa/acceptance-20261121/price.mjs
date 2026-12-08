
import fs from 'node:fs/promises';
import assert from 'node:assert/strict';
import {randomBytes} from 'node:crypto';
import {execFileSync} from 'node:child_process';
import {chromium} from 'playwright';
const out='qa/acceptance-20261121', evidence=out+'/evidence/', base='http://127.0.0.1:8091', rows=[];
const env={...process.env}; for(const m of (await fs.readFile('qa/acceptance-20261121/env-private.ps1','utf8')).matchAll(/\$env:(\w+)='([^']*)'/g))env[m[1]]=m[2];
const php=(...args)=>JSON.parse(execFileSync('php',[out+'/price-fixture.php',...args],{env,encoding:'utf8'}));
const pass=randomBytes(18).toString('hex'), f=php('create',pass);
const address=JSON.parse(await fs.readFile('qa/acceptance-20261121/fixture-private.json','utf8'));
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const context=await browser.newContext({viewport:{width:1440,height:900}}),p=await context.newPage();
p.setDefaultTimeout(7500);
async function step(id,steps,run){
  try{rows.push({id,steps,status:'Đạt',viewport:'1440x900',actual:await run()});}
  catch(e){rows.push({id,steps,status:'Không đạt',viewport:'1440x900',actual:e.message});}
  await fs.writeFile(evidence+'price.json',JSON.stringify(rows,null,2));
}
const shot=async name=>{await p.screenshot({path:evidence+name+'.png',fullPage:true,mask:[p.locator('input[name=email],input[name=phone],input[name=address_detail],input[name=password]')]});return name+'.png';};
await p.goto(base+'/dang-nhap');await p.locator('[name=email]').fill(f.email);await p.locator('[name=password]').fill(pass);await Promise.all([p.waitForURL(u=>!u.pathname.includes('dang-nhap')),p.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
const before=php('snapshot',f.slug);
await step('AUDIT_SKU_PRICE_CART TC_CART_009','Chọn size 42/Black, số lượng 2, thêm từ PDP và đọc dòng giỏ, phí ship, tổng',async()=>{
 await p.goto(base+'/san-pham/'+f.slug);await p.locator('[data-size="42"]').click();await p.locator('[data-color-name="Black"]').click();await p.locator('#qty-plus').click();
 await Promise.all([p.waitForURL('**/gio-hang'),p.getByRole('button',{name:'Thêm vào giỏ hàng',exact:true}).click()]);
 const price=await p.locator('.cart-item__price').innerText(),subtotal=await p.locator('.cart-item__subtotal').innerText(),ship=await p.locator('.summary-line').nth(1).innerText(),total=await p.locator('.summary-total').innerText(),image=await shot('price-cart');
 assert.match(price,/650,000/);assert.match(subtotal,/1,300,000/);assert.match(ship,/Miễn phí/);assert.match(total,/1,300,000/);
 return {before,price,subtotal,ship,total,image,slug:f.slug};
});
let orderId,csrf;
await step('AUDIT_SKU_PRICE_ORDER','Mở checkout từ giỏ, kiểm tổng; đặt COD; kiểm dòng SQL và API đơn bằng token tạm',async()=>{
 await p.goto(base+'/dat-hang');
 const summary=await p.locator('.summary-line').allInnerTexts(),total=await p.locator('.summary-total').innerText();
 assert.match(summary[0],/1,300,000/);assert.match(summary[1],/Miễn phí/);assert.match(total,/1,300,000/);
 await p.locator('#province_code').selectOption(address.province);await p.locator('#ward_code').selectOption(address.ward);
 await p.locator('#address_detail').fill('1 QA Fixture');const image=await shot('price-checkout');
 csrf=await p.locator('meta[name=csrf-token]').getAttribute('content');
 await Promise.all([p.waitForURL('**/dat-hang/thanh-cong/*'),p.locator('#checkout-form button[type=submit]').click()]);
 orderId=Number(p.url().split('/').at(-1));
 const after=php('snapshot',f.slug);
 assert.equal(after.stock,3);assert.equal(after.orders,1);
 const i=after.items[0];assert.equal(i.quantity,2);assert.equal(i.price,650000);assert.equal(i.total,1300000);assert.equal(i.ship,0);assert.equal(i.sku,f.sku);
 const json={Accept:'application/json'};
 const auth=await context.request.post(base+'/api/login',{headers:json,data:{email:f.email,password:pass}});assert.equal(auth.status(),200);const authBody=await auth.json();const token=authBody.token??authBody.data?.token;assert.ok(token);
 const api=await context.request.get(base+'/api/orders/'+orderId,{headers:{...json,Authorization:'Bearer '+token}});assert.equal(api.status(),200);
 const data=(await api.json()).data;assert.equal(data.items[0].product_price,650000);assert.equal(data.items[0].quantity,2);assert.equal(data.total_price,1300000);assert.equal(data.shipping_fee,0);
 return {orderId,summary,total,image,before,after,api:{http:api.status(),unit:data.items[0].product_price,quantity:data.items[0].quantity,total:data.total_price,ship:data.shipping_fee}};
});
if(orderId)await step('AUDIT_REPLAY_CHECKOUT','Gửi lại POST checkout với CSRF hợp lệ, đọc tồn và số đơn sau lặp',async()=>{
 const before=php('snapshot',f.slug), r=await context.request.post(base+'/dat-hang',{form:{_token:csrf,full_name:'QA SKU price',email:f.email,phone:'0900000001',province_code:address.province,ward_code:address.ward,address_detail:'1 QA Fixture'},maxRedirects:0});
 const after=php('snapshot',f.slug);assert.equal(r.status(),302);assert.deepEqual(after,before);
 return {http:r.status(),location:new URL(r.headers().location,base).pathname,stockBefore:before.stock,stockAfter:after.stock,ordersBefore:before.orders,ordersAfter:after.orders};
});
await browser.close();console.log(JSON.stringify(rows.map(({id,status})=>({id,status}))));
