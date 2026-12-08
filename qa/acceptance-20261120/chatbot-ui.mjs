
import fs from 'node:fs/promises';
import assert from 'node:assert/strict';
import {chromium} from 'playwright';
const out='qa/acceptance-20261120/evidence/',base='http://127.0.0.1:8091', rows=[];
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
for(const viewport of [{width:1440,height:900},{width:390,height:844},{width:320,height:568}]){
 const size=viewport.width+'x'+viewport.height,c=await browser.newContext({viewport}),p=await c.newPage();
 p.setDefaultTimeout(7500);await p.goto(base);
 const button=p.locator('#sneaker-chat-toggle'),send=p.locator('#sneaker-chat-send'),text=p.locator('#sneaker-chat-text');
 let requests=0,finish,release;let fail=true;
 await p.route('**/chatbot/message',async route=>{
  requests++;
  if(fail)await new Promise(r=>{release=r;});
  await route.fulfill({status:fail?503:200,contentType:'application/json',body:JSON.stringify(fail?{message:'QA service unavailable'}:{reply:'QA retry succeeded'})});
 });
 const record=async(id,steps,fn)=>{
  try{rows.push({id,viewport:size,steps,actual:await fn(),status:'Đạt'});}
  catch(e){rows.push({id,viewport:size,steps,actual:e.message.split('\n')[0],status:'Chưa chạy'});}
  await fs.writeFile(out+'chatbot-ui.json',JSON.stringify(rows,null,2));
 };
 await record('TC_BOT_003','Mở widget bằng Enter; gửi trống và khoảng trắng; đếm network request và đọc maxlength',async()=>{
   await button.focus();await p.keyboard.press('Enter');assert.ok(await text.isVisible());assert.equal(await text.getAttribute('maxlength'),'500');
   await send.click();await text.fill('  ');await send.click();assert.equal(requests,0);
   return {emptyRequestCount:requests,maxlength:500};
 });
 await record('TC_BOT_004 AUDIT_BOT_PENDING','Giữ phản hồi mock 503, quan sát nút chờ; trả lỗi và gửi lại để nhận 200',async()=>{
   await text.fill('QA message');await send.click();await p.waitForFunction(()=>document.querySelector('#sneaker-chat-send').disabled);
   for(let i=0;!release&&i<30;i++)await new Promise(r=>setTimeout(r,20));
   assert.ok(release);const image=size+'-bot-pending.png';await p.screenshot({path:out+image});
   release();await p.waitForFunction(()=>!document.querySelector('#sneaker-chat-send').disabled);fail=false;
   const serviceError=(await p.locator('#sneaker-chat-messages').innerText()).includes('đang gặp lỗi');assert.ok(serviceError);
   await text.fill('QA retry');await send.click();await p.getByText('QA retry succeeded',{exact:true}).waitFor();
   const close=p.locator('#sneaker-chat-close');await close.focus();await p.keyboard.press('Enter');assert.equal(await p.locator('#sneaker-chat-box').isVisible(),false);
   return {provider:'browser mock',pendingDisabled:true,serviceError,requests,retryDisplayed:true,keyboardClose:true,image};
 });
 await c.close();
}
await browser.close();console.log(JSON.stringify(rows.map(r=>[r.id,r.viewport,r.status])));
