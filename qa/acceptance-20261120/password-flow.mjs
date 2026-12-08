
import fs from 'node:fs/promises';
import assert from 'node:assert/strict';
import {randomBytes} from 'node:crypto';
import {chromium} from 'playwright';
const base='http://127.0.0.1:8091', out='qa/acceptance-20261120/evidence/', rows=[];
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const e='qa-pass-'+randomBytes(5).toString('hex')+'@qa.example', p1=randomBytes(10).toString('hex'),p2=randomBytes(10).toString('hex'),p3=randomBytes(10).toString('hex');
const newSession=async()=>{const c=await browser.newContext({viewport:{width:390,height:844}}),p=await c.newPage();p.setDefaultTimeout(7500);return [c,p];};
const [c,p]=await newSession();
const csrf=async p=>p.locator('meta[name=csrf-token]').getAttribute('content');
const session=async p=>p.locator('meta[name=app-user-logged-in]').getAttribute('content');
const register=await c.request.post(base+'/api/register',{headers:{Accept:'application/json'},data:{name:'QA Password fixture',email:e,password:p1,password_confirmation:p1}});
assert.equal(register.status(),201);
async function tryLogin(password){
 const [context,page]=await newSession();
 await page.goto(base+'/dang-nhap');await page.locator('#email').fill(e);await page.locator('#password').fill(password);
 const sent=page.waitForResponse(r=>r.request().method()==='POST'&&new URL(r.url()).pathname==='/dang-nhap');
 await page.getByRole('button',{name:'Đăng nhập',exact:true}).click();
 const r=await sent;
 await page.waitForLoadState('domcontentloaded');
 const logged=await session(page);
 return {context,page,logged,http:r.status()};
}
async function run(id,steps,fn){
 try{rows.push({id,steps,viewport:'390x844',status:'Đạt',actual:await fn()});}
 catch(error){rows.push({id,steps,viewport:'390x844',status:'Không đạt',actual:error.message.split('\n')[0].replaceAll(e,'[redacted]').replaceAll(p1,'[redacted]').replaceAll(p2,'[redacted]').replaceAll(p3,'[redacted]')});}
 await fs.writeFile(out+'password-flow.json',JSON.stringify(rows,null,2));
}
await run('TC_PWD_001 TC_PWD_002 TC_PWD_003','Đăng nhập fixture mới, kiểm trường che, gửi mật khẩu cũ sai/xác nhận lệch và hợp lệ; thử đăng nhập lại ở hai phiên mới',async()=>{
 const {context,page,logged}=await tryLogin(p1);assert.equal(logged,'1');await page.goto(base+'/thong-tin');
 const shown=[];
 for(const [old,confirmation,valid] of [['qa-wrong',p2,false],[p1,'qa-wrong-confirm',false],[p1,p2,true]]){
  await page.locator('[data-profile-tab=password]').click();
  for(const [id,value] of Object.entries({current_password:old,new_password:p2,new_password_confirmation:confirmation})){const f=page.locator('#'+id);assert.equal(await f.getAttribute('type'),'password');await f.fill(value);}
  const button=page.locator('form[action$="/doi-mat-khau"] button[type=submit]');
  if(!valid){await button.click();const err=page.locator('main .field-error').filter({visible:true}).first();await err.waitFor();shown.push(await err.innerText());}
  else{const sent=page.waitForResponse(r=>r.request().method()==='POST'&&new URL(r.url()).pathname.endsWith('/doi-mat-khau'));await button.click();assert.equal((await sent).status(),302);}
 }
 const l=await context.request.post(base+'/dang-xuat',{form:{_token:await csrf(page)},maxRedirects:0});assert.equal(l.status(),302);
 const bad=await tryLogin(p1),good=await tryLogin(p2);
 assert.equal(bad.logged,'0');assert.equal(good.logged,'1');await context.close();await bad.context.close();await good.context.close();
 return {passwordMasked:3,validationErrors:shown,logout:l.status(),oldLoginAccepted:false,newLoginAccepted:true};
});
await run('TC_RESET_002 TC_MAIL_003','Gửi form khôi phục, mở mail đúng người nhận, kiểm host, đổi mật khẩu và đối chiếu đăng nhập bằng từng mật khẩu',async()=>{
 await p.goto(base+'/quen-mat-khau');await p.locator('#email').fill(e);
 const sent=p.waitForResponse(r=>r.request().method()==='POST'&&new URL(r.url()).pathname==='/quen-mat-khau');await p.locator('main button[type=submit]').click();assert.equal((await sent).status(),302);
 const inbox=await fetch('http://127.0.0.1:8026/api/v1/search?query='+encodeURIComponent('to:'+e)).then(r=>r.json());
 const msg=inbox.messages?.find(m=>m.To?.some(to=>to.Address===e));assert.ok(msg,'Mailpit did not receive QA reset email');
 const doc=await fetch('http://127.0.0.1:8026/api/v1/message/'+msg.ID).then(r=>r.json());
 const href=(doc.HTML??'').match(/href="([^"]*dat-lai-mat-khau[^"]+)"/)?.[1];assert.ok(href,'Reset link missing');
 const url=new URL(href.replaceAll('&amp;','&'));assert.equal(url.origin,base);
 const form=await p.goto(url.href);assert.equal(form.status(),200);
 await p.locator('input[name=password]').fill(p3);await p.locator('input[name=password_confirmation]').fill(p3);
 const changed=p.waitForResponse(r=>r.request().method()==='POST'&&new URL(r.url()).pathname==='/dat-lai-mat-khau');await p.locator('main button[type=submit]').click();assert.equal((await changed).status(),302);
 const bad=await tryLogin(p2),good=await tryLogin(p3);assert.equal(bad.logged,'0');assert.equal(good.logged,'1');
 await bad.context.close();await good.context.close();
 return {mailpitMessageId:msg.ID,exactRecipient:true,formOrigin:url.origin,formHttp:form.status(),oldLoginAccepted:false,newLoginAccepted:true};
});
await browser.close();console.log(JSON.stringify(rows.map(({id,status,actual})=>({id,status,actual}))));
