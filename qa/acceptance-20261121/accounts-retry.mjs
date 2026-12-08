
import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import {randomBytes} from 'node:crypto';
import {chromium} from 'playwright';
const out='qa/acceptance-20261121/evidence/', base='http://127.0.0.1:8091';
const f=JSON.parse(await fs.readFile('qa/acceptance-20261121/fixture-private.json','utf8')),rows=[];
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const account={name:'QA Acceptance '+randomBytes(4).toString('hex'),email:'acceptance-'+randomBytes(5).toString('hex')+'@qa.example',password:randomBytes(9).toString('hex')};
const newPassword=randomBytes(9).toString('hex'), resetPassword=randomBytes(9).toString('hex');
const allSecrets=[account.email,account.password,newPassword,resetPassword];
async function env(width,height){const c=await browser.newContext({viewport:{width,height}}),p=await c.newPage();p.setDefaultTimeout(7000);return {c,p,viewport:width+'x'+height};}
async function run(e,id,steps,action){
 try{rows.push({id,steps,viewport:e.viewport,actual:await action(e.p,e.c),status:'Đạt'});}
 catch(err){let msg=err.message;for(const s of allSecrets)msg=msg.replaceAll(s,'[redacted]');msg=msg.replace(/\/dat-lai-mat-khau\/[a-f0-9]{20,}(\?[^\s"']+)?/gi,'/dat-lai-mat-khau/[redacted]');rows.push({id,steps,viewport:e.viewport,actual:msg,status:'Không đạt'});}
 await fs.writeFile(out+'accounts-retry.json',JSON.stringify(rows,null,2));
}
const read=async(p,sel)=>p.locator(sel).innerText();
const csrf=async p=>p.locator('meta[name=csrf-token]').getAttribute('content');
const shot=async(e,name,p=e.p)=>{
 const image=e.viewport+'-'+name+'.png';
 await p.screenshot({path:out+image,mask:[p.locator('input[type=password],input[type=email],input[type=tel],input[name=address_detail]')]});
 return image;
};
const fillLogin=async(p,email,password)=>{
 await p.locator('#email').fill(email);await p.locator('#password').fill(password);
 return p.getByRole('button',{name:'Đăng nhập',exact:true}).click();
};
const login=async(e,email,password,wanted='/')=>{
 await e.p.goto(base+'/dang-nhap');
 const nav=e.p.waitForURL(u=>u.pathname===wanted);await fillLogin(e.p,email,password);await nav;
};
const logout=async(p,c)=>{
 const r=await c.request.post(base+'/dang-xuat',{form:{_token:await csrf(p)},maxRedirects:0});
 assert.equal(r.status(),302);assert.equal(new URL(r.headers().location,base).pathname,'/');
 return r.status();
};
for(const size of [[1440,900],[390,844],[320,568]]){
 const e=await env(...size);
 await run(e,'TC_LOGIN_001','Mở form đăng nhập; kiểm nút, các trường, che mật khẩu và hai liên kết',async p=>{
   const r=await p.goto(base+'/dang-nhap');assert.equal(r.status(),200);
   assert.ok(await p.locator('#email').isVisible());assert.equal(await p.locator('#password').getAttribute('type'),'password');
   assert.ok(await p.getByRole('button',{name:'Đăng nhập',exact:true}).isVisible());
   const links=await p.locator('main a[href$="/dang-ky"],main a[href$="/quen-mat-khau"]').count();assert.equal(links,2);
   return {http:r.status(),links,image:await shot(e,'login'),width:await p.evaluate(()=>document.documentElement.scrollWidth)};
 });
 if(size[0]!==1440){
  await run(e,'TC_REG_001','Mở form đăng ký; kiểm toàn bộ trường, xác nhận, nút và link đăng nhập tại viewport mobile',async p=>{
   await p.goto(base+'/dang-ky');const fields=await p.locator('main input:not([type=hidden])').all();
   assert.equal(fields.length,5);for(const field of fields)assert.ok(await field.isVisible());
   assert.ok(await p.locator('#password_confirmation').isVisible());assert.ok(await p.getByRole('button',{name:'Tạo tài khoản'}).isVisible());
   const image=await shot(e,'signup'),width=await p.evaluate(()=>document.documentElement.scrollWidth);
   assert.ok(width<=size[0]+1);assert.ok(await p.locator('main a[href$="/dang-nhap"]').isVisible());return {fields:fields.length,width,image};
  });
  await run(e,'TC_RESET_001','Mở form quên mật khẩu và kiểm nút/chiều rộng thật trên mobile',async p=>{
   const r=await p.goto(base+'/quen-mat-khau');assert.equal(r.status(),200);assert.ok(await p.locator('#email').isVisible());assert.ok(await p.locator('main button[type=submit]').isVisible());
   const width=await p.evaluate(()=>document.documentElement.scrollWidth);assert.ok(width<=size[0]+1);return {http:r.status(),width,image:await shot(e,'forgot')};
  });
 }
 await e.c.close();
}
const e=await env(390,844);
const {p,c}=e;
await run(e,'TC_LOGIN_004 TC_LOGIN_005','Thử email và mật khẩu trống, email sai định dạng rồi email hợp lệ với mật khẩu sai; quan sát lỗi và phiên',async p=>{
 await p.goto(base+'/dang-nhap');const submit=p.getByRole('button',{name:'Đăng nhập',exact:true});
 await submit.click();const empty=p.locator('[data-error-for=email]');assert.ok(await empty.isVisible());
 await p.locator('#email').fill('invalid');await p.locator('#password').fill('not-a-qa-password');await submit.click();assert.ok(await empty.isVisible());
 const bad=p.waitForNavigation();await fillLogin(p,f.users.a.email,'not-a-qa-password');await bad;
 assert.equal(new URL(p.url()).pathname,'/dang-nhap');assert.ok(await p.locator('main .field-error').filter({visible:true}).count()>0);
 assert.equal(await p.locator('#password').inputValue(),'');assert.equal(await p.locator('meta[name=app-user-logged-in]').getAttribute('content'),'0');
 return {emptyError:true,invalidEmail:true,wrongPasswordError:true,session:'guest',clearedPassword:true};
});
await run(e,'TC_REG_002 TC_REG_003 TC_REG_004','Thử mật khẩu 5 ký tự, xác nhận lệch, email fixture đã có; đăng ký mới qua form và kiểm phiên',async p=>{
 const observations=[];
 for(const [email,pw,confirm] of [[account.email,'abcde','abcde'],[account.email,'abcde1','abcde2'],[f.users.a.email,account.password,account.password],[account.email,account.password,account.password]]){
  await p.goto(base+'/dang-ky');
  await p.locator('#name').fill(account.name);await p.locator('#email').fill(email);await p.locator('#password').fill(pw);await p.locator('#password_confirmation').fill(confirm);
  const valid=email===account.email&&pw===account.password;
  await p.getByRole('button',{name:'Tạo tài khoản'}).click();
  if(valid){await p.waitForURL(base+'/');assert.equal(await p.locator('meta[name=app-user-logged-in]').getAttribute('content'),'1');}
  else{const feedback=p.locator('main .field-error').filter({visible:true}).first();await feedback.waitFor();assert.ok(await feedback.innerText());assert.equal(new URL(p.url()).pathname,'/dang-ky');}
  observations.push({length:pw.length,matching:pw===confirm,duplicate:email!==account.email,accepted:valid});
 }
 return {observations,autoLogin:true};
});
await run(e,'TC_ORD_002 TC_WISH_001 TC_CART_001 TC_CHK_009','Dùng tài khoản mới, mở ba trang rỗng và bấm đường dẫn; truy cập checkout khi không có giỏ',async(p,c)=>{
 const states=[];
 for(const url of ['/don-hang','/yeu-thich','/gio-hang']){
  await p.goto(base+url);const empty=p.locator('.empty-state').first(),title=await empty.locator('h2').innerText();
  assert.ok(await empty.isVisible());assert.equal(await p.locator('.summary-total').count(),0);
  await empty.getByRole('link').first().click();await p.waitForURL('**/san-pham');states.push({url,title});
 }
 const r=await c.request.get(base+'/dat-hang',{maxRedirects:0});
 assert.equal(r.status(),302);assert.equal(new URL(r.headers().location,base).pathname,'/gio-hang');
 await p.goto(base+'/gio-hang');const notice=await p.locator('#toast-container').innerText();
 return {states,emptyCheckout:{http:r.status(),to:'/gio-hang',notice}};
});
await run(e,'TC_PRO_001 TC_PRO_002 TC_PRO_004','Mở hồ sơ; chọn tỉnh/phường, đổi tỉnh kiểm reset phường, lưu và tải lại',async p=>{
 await p.goto(base+'/thong-tin');
 const name=p.locator('#name'),phone=p.locator('#phone'),province=p.locator('#province_code'),ward=p.locator('#ward_code'),detail=p.locator('#address_detail');
 for(const input of [name,phone,province,detail,p.locator('input[name=gender]').first()])assert.ok(await input.isVisible());
 assert.ok(await p.locator('[data-profile-tab=password]').isVisible());
 await name.fill('QA Profile Updated');await phone.fill('0900000001');await province.selectOption(f.province);await ward.selectOption(f.ward);
 const other=await province.locator('option').evaluateAll((opts,val)=>opts.find(x=>x.value&&x.value!==val).value,f.province);
 await province.selectOption(other);const afterSwitch=await ward.inputValue();assert.equal(afterSwitch,'');
 const newWard=await ward.locator('option').evaluateAll(opts=>opts.find(x=>x.value).value);await ward.selectOption(newWard);await detail.fill('QA address 11');
 await Promise.all([p.waitForNavigation(),p.getByRole('button',{name:'Lưu thay đổi'}).click()]);
 const feedback=await p.locator('#toast-container').innerText();
 await p.reload();assert.equal(await name.inputValue(),'QA Profile Updated');assert.equal(await province.inputValue(),other);assert.equal(await ward.inputValue(),newWard);
 return {afterSwitch,savedProvince:other,savedWard:newWard,nameUpdated:true,feedback,image:await shot(e,'profile')};
});
await run(e,'TC_PRO_005','Gửi điện thoại chữ qua form rồi cập nhật số QA +84, tải lại và xác nhận giá trị lưu',async p=>{
 await p.goto(base+'/thong-tin');
 const phone=p.locator('#phone'),submit=p.getByRole('button',{name:'Lưu thay đổi'});
 await phone.fill('qa-invalid-phone');await Promise.all([p.waitForNavigation(),submit.click()]);
 const bad=await p.locator('.field-error').filter({visible:true}).first().innerText();
 assert.ok(bad);await p.reload();assert.equal(await phone.inputValue(),'0900000001');
 await phone.fill('+84900000001');await Promise.all([p.waitForNavigation(),submit.click()]);
 await p.reload();assert.equal(await phone.inputValue(),'+84900000001');
 return {invalidRejected:bad,validPlus84Persisted:true};
});
await run(e,'TC_WISH_002 TC_WISH_003 TC_WISH_004','Bấm tim của thẻ, tải lại danh sách A; đối chiếu B và khách; bỏ bằng nút tim trong danh sách',async(p,c)=>{
 await p.goto(base+'/san-pham?search=QA+shoe');
 const card=p.locator('.product-card').first();const href=new URL(await card.locator('h3 a').getAttribute('href')).pathname;
 const button=card.locator('button[aria-pressed]');await button.click();await p.waitForFunction(s=>[...document.querySelectorAll('.product-card')].find(x=>new URL(x.querySelector('h3 a').href).pathname===s)?.querySelector('button').getAttribute('aria-pressed')==='true',href);
 await p.goto(base+'/yeu-thich');await p.reload();assert.equal(await p.locator('.product-card h3 a').count(),1);
 const other=await env(390,844);await login(other,f.users.b.email,'QA-password-2026');
 await other.p.goto(base+'/yeu-thich');assert.equal(await other.p.locator('a[href$="'+href+'"]').count(),0);await other.c.close();
 const guest=await env(390,844),g=await guest.c.request.get(base+'/yeu-thich',{maxRedirects:0});assert.equal(g.status(),302);assert.equal(new URL(g.headers().location,base).pathname,'/dang-nhap');await guest.c.close();
 await p.locator('.product-card button[aria-pressed=true]').click();await p.locator('.product-card').waitFor({state:'detached'});
 return {item:href,afterReload:1,other:0,guest:g.status(),afterRemove:0};
});
await run(e,'TC_PWD_001 TC_PWD_002 TC_PWD_003 TC_LOGIN_006','Mở tab mật khẩu, gửi sai mật khẩu cũ, gửi xác nhận lệch rồi gửi hợp lệ. Đăng xuất và thử hai mật khẩu ở phiên mới',async(p,c)=>{
 await p.goto(base+'/thong-tin');
 const fieldNames=['current_password','new_password','new_password_confirmation'];
 for(const [old,confirm,ok] of [['qa-wrong-password',newPassword,false],[account.password,'qa-no-match',false],[account.password,newPassword,true]]){
  await p.locator('[data-profile-tab=password]').click();
  for(const field of fieldNames){const input=p.locator('#'+field);assert.ok(await input.isVisible());assert.equal(await input.getAttribute('type'),'password');}
  for(const [field,value] of Object.entries({current_password:old,new_password:newPassword,new_password_confirmation:confirm}))await p.locator('#'+field).fill(value);
  const submit=p.locator('main form[action$="/doi-mat-khau"] button[type=submit]');
  if(!ok){await submit.click();await p.locator('main .field-error').filter({visible:true}).first().waitFor();}
  else{await Promise.all([p.waitForResponse(r=>r.request().method()==='POST'&&new URL(r.url()).pathname.endsWith('/doi-mat-khau')),submit.click()]);await p.waitForLoadState();}
 }
 const status=await logout(p,c),guard=await c.request.get(base+'/thong-tin',{maxRedirects:0});assert.equal(guard.status(),302);
 await p.goto(base+'/dang-nhap');await Promise.all([p.waitForNavigation(),fillLogin(p,account.email,account.password)]);assert.equal(new URL(p.url()).pathname,'/dang-nhap');
 await login(e,account.email,newPassword);
 return {wrongCurrentRejected:true,mismatchRejected:true,afterLogout:status,profileRedirect:guard.status(),oldPasswordAccepted:false,newPasswordAccepted:true};
});
await run(e,'TC_LOGIN_002','Tạo phiên Chromium mới, đăng nhập khách có mật khẩu đúng, xem trạng thái header',async()=>{
 const other=await env(390,844);await login(other,f.users.b.email,'QA-password-2026');
 const loggedIn=await other.p.locator('meta[name=app-user-logged-in]').getAttribute('content');assert.equal(loggedIn,'1');
 const url=new URL(other.p.url()).pathname;assert.equal(url,'/');const navigation=await other.p.locator('header a[href$="/thong-tin"],header a[href$="/don-hang"]').count();assert.ok(navigation>0);await other.c.close();
 return {url,loggedIn,navigation};
});
await run(e,'TC_LOGIN_003','Mở /admin bằng phiên mới, đi qua form đăng nhập admin rồi xem sidebar',async()=>{
 const other=await env(1440,900);await other.p.goto(base+'/admin');await other.p.waitForURL('**/dang-nhap');
 const next=other.p.waitForURL('**/admin');await fillLogin(other.p,f.users.admin.email,'QA-password-2026');await next;
 const sidebar=await other.p.locator('aside').first().isVisible();assert.ok(sidebar);await other.c.close();return {destination:'/admin',sidebar};
});
await run(e,'TC_RESET_003','Thử địa chỉ email sai định dạng và email QA chưa tồn tại',async(p,c)=>{
 if(await p.locator('meta[name=app-user-logged-in]').getAttribute('content')==='1')await logout(p,c);
 const results=[];
 for(const mail of ['invalid','missing-abc421@qa.example']){
  await p.goto(base+'/quen-mat-khau');const r=await c.request.post(base+'/quen-mat-khau',{headers:{Accept:'application/json','X-CSRF-TOKEN':await csrf(p)},data:{email:mail},maxRedirects:0});
  assert.ok([302,422].includes(r.status()));
  if(r.status()===302){await p.goto(base+'/quen-mat-khau');assert.ok(await p.locator('main .field-error').filter({visible:true}).count()>0);}
  results.push(r.status());
 }
 return {invalid:results[0],unknown:results[1],successReported:false};
});
await run(e,'TC_RESET_002 TC_MAIL_003','Gửi form quên mật khẩu, lấy message QA trong Mailpit, mở link đúng host, đặt lại, thử mật khẩu cũ và mới',async(p,c)=>{
 await p.goto(base+'/quen-mat-khau');await p.locator('#email').fill(account.email);
 const sent=p.waitForResponse(r=>r.request().method()==='POST'&&new URL(r.url()).pathname==='/quen-mat-khau',{timeout:15000});
 await p.locator('main button[type=submit]').click();const submission=await sent;assert.equal(submission.status(),302);
 let message;
 for(let i=0;i<15&&!message;i++){
   const r=await fetch('http://127.0.0.1:8026/api/v1/search?query='+encodeURIComponent('to:'+account.email));
   const result=await r.json();message=result.messages?.find(x=>x.To?.some(t=>t.Address===account.email));
   if(!message)await new Promise(r=>setTimeout(r,250));
 }
 assert.ok(message,'Mailbox QA did not receive reset message');
 const detail=await (await fetch('http://127.0.0.1:8026/api/v1/message/'+message.ID)).json();
 const possible=(detail.HTML??'').match(/href="([^"]*dat-lai-mat-khau[^"]+)"/)?.[1];
 assert.ok(possible,'Expected reset link in the QA email');
 const reset=new URL(possible.replaceAll('&amp;','&'));assert.equal(reset.origin,base);
 const response=await p.goto(reset.href);assert.equal(response.status(),200);
 await p.locator('input[name=password]').fill(resetPassword);await p.locator('input[name=password_confirmation]').fill(resetPassword);
 await Promise.all([p.waitForURL(base+'/'),p.locator('main button[type=submit]').click()]);
 await p.goto(base+'/dang-nhap');await Promise.all([p.waitForNavigation(),fillLogin(p,account.email,newPassword)]);
 assert.equal(new URL(p.url()).pathname,'/dang-nhap');
 await login(e,account.email,resetPassword);
 return {mailpitID:message.ID,recipientMatched:true,resetOrigin:base,formHttp:response.status(),oldPasswordAccepted:false,newPasswordAccepted:true};
});
await browser.close();console.log(JSON.stringify(rows.map(({id,viewport,status})=>({id,viewport,status}))));
