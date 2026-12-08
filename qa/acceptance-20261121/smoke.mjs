
import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import { chromium } from 'playwright';
const origin='http://127.0.0.1:8091', out='qa/acceptance-20261121/evidence';
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const rows=[];
for(const viewport of [{width:1440,height:900},{width:390,height:844},{width:320,height:568}]){
 const size=viewport.width+'x'+viewport.height,c=await browser.newContext({viewport}),p=await c.newPage();
 p.setDefaultTimeout(6500);
 async function check(id,steps,run){
   try{rows.push({id,viewport:size,steps,actual:await run(),status:'Đạt'});}
   catch(e){rows.push({id,viewport:size,steps,actual:e.message,status:'Không đạt'});}
   await fs.writeFile(out+'/smoke.json',JSON.stringify(rows,null,2));
 }
 const shot=async name=>{const image=size+'-'+name+'.png'; await p.screenshot({path:out+'/'+image}); return image;};
 await check('TC_HOME_001','Mở trang chủ; kiểm tiêu đề hiển thị; bấm Mua sắm ngay',async()=>{
   const response=await p.goto(origin), title=(await p.locator('.hero h1').innerText()).replace(/\s+/g,' ');
   assert.equal(response.status(),200);assert.match(title,/BƯỚC RA\.\s*BỨT PHÁ\./i);assert.ok(await p.locator('.hero h1').isVisible());
   const image=await shot('home');
   await p.getByRole('link',{name:'Mua sắm ngay',exact:true}).click();await p.waitForURL('**/san-pham');
   return {http:response.status(),title,destination:new URL(p.url()).pathname,image};
 });
 await check('AUDIT_SMOKE_BROWSER','Cuộn tới ảnh sản phẩm; chờ ảnh decode; bấm mở chi tiết; mở trang đăng nhập',async()=>{
   await p.goto(origin);const image=p.locator('img[data-product-image]').first();
   await image.scrollIntoViewIfNeeded();
   await p.waitForFunction(()=>{const i=document.querySelector('img[data-product-image]');return i?.complete&&i.naturalWidth>0;});
   const decoded=await image.evaluate(i=>({width:i.naturalWidth,height:i.naturalHeight,src:new URL(i.currentSrc).pathname}));
   assert.ok(await image.isVisible());const screenshot=await shot('product-image');
   await image.locator('xpath=ancestor::a[1]').click();await p.waitForURL('**/san-pham/*');
   const product=new URL(p.url()).pathname,login=await p.goto(origin+'/dang-nhap');
   assert.equal(login.status(),200);assert.ok(await p.locator('input[name=email]').isVisible()&&await p.locator('input[name=password]').isVisible());
   return {decoded,product,login:login.status(),image:screenshot,viewport:await p.evaluate(()=>[innerWidth,innerHeight])};
 });
 await c.close();
}
await browser.close();console.log(JSON.stringify(rows.map(({id,viewport,status})=>({id,viewport,status}))));
