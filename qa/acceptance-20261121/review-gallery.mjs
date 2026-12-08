
import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import {randomBytes} from 'node:crypto';
import {execFileSync} from 'node:child_process';
import {chromium} from 'playwright';
const run='qa/acceptance-20261121',out=run+'/evidence/',base='http://127.0.0.1:8091',rows=[];
const config={...process.env};for(const m of (await fs.readFile('qa/acceptance-20261121/env-private.ps1','utf8')).matchAll(/\$env:(\w+)='([^']*)'/g))config[m[1]]=m[2];
const db=(...args)=>JSON.parse(execFileSync('php',[run+'/review-fixture.php',...args],{env:config,encoding:'utf8'})),pass=randomBytes(10).toString('hex');
const f=db('setup',pass), browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
async function check(id,steps,viewport,action){
 try{const actual=await action();rows.push({id,steps,viewport,actual,status:actual.defect?'Không đạt':'Đạt'});}
 catch(e){rows.push({id,steps,viewport,actual:e.message.split('\n')[0].replaceAll(pass,'[redacted]'),status:'Chưa chạy'});}
 await fs.writeFile(out+'review-gallery.json',JSON.stringify(rows,null,2));
}
const product=caseName=>base+'/san-pham/'+f[caseName].slug;
for(const viewport of [{width:1440,height:900},{width:390,height:844},{width:320,height:568}]){
 const c=await browser.newContext({viewport}),p=await c.newPage(),size=viewport.width+'x'+viewport.height;p.setDefaultTimeout(7000);
 await check('TC_PDP_001 TC_PDP_004','Mở PDP, bấm hai ảnh gallery, chờ ảnh decode; kiểm mô tả/sản phẩm liên quan, giảm số lượng hai lần tại biên 1',size,async()=>{
   const r=await p.goto(product('web'));assert.equal(r.status(),200);const main=p.locator('#main-product-image'),thumbs=p.locator('[data-gallery-thumb]');assert.equal(await thumbs.count(),3);
   const sources=[];for(const i of [1,2]){const t=thumbs.nth(i);await t.click();await main.evaluate(img=>img.decode());const source=await main.getAttribute('src');assert.equal(source,await t.getAttribute('data-src'));sources.push(source);}
   assert.notEqual(sources[0],sources[1]);assert.match(await p.locator('h1').innerText(),/QA Review web/);
   assert.ok(await p.getByText('Fixture mo ta gallery',{exact:true}).isVisible());assert.ok(await p.locator('#reviews h2').first().isVisible());
   assert.equal(await p.locator('section:has(h2:text-is("Sản phẩm liên quan")) a[href="'+product('web')+'"]').count(),0);
   await p.locator('[data-size="42"]').click();await p.locator('[data-color-name="Black"]').click();await p.locator('#qty-minus').click();await p.locator('#qty-minus').click();assert.equal(await p.locator('#qty').inputValue(),'1');
   const width=await p.evaluate(()=>document.documentElement.scrollWidth);assert.ok(width<=viewport.width+1);
   const image=size+'-pdp-gallery.png';await p.screenshot({path:out+image});
   return {http:r.status(),gallerySources:sources.map(s=>new URL(s).pathname),thumbnailCount:3,quantity:1,width,image};
 });
 await c.close();
}
for(const caseName of ['web','api']){
 const c=await browser.newContext({viewport:{width:1440,height:900}}),p=await c.newPage();p.setDefaultTimeout(7000);
 if(caseName==='web'){
  await p.goto(base+'/dang-nhap');await p.locator('#email').fill(f.web.email);await p.locator('#password').fill(pass);
  await Promise.all([p.waitForURL(base+'/'),p.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
 }
 const url=product(caseName);
 await check(caseName==='web'?'TC_REV_002 AUDIT_REVIEW_CACHE':'TC_AR_001 AUDIT_REVIEW_CACHE','Làm nóng PDP khi 0 review; gửi review '+caseName+' với khách đã mua; đọc lại trình duyệt và MySQL', '1440x900',async()=>{
  await p.goto(url);const text='QA new review '+caseName,before=await p.locator('#reviews .review-card').count();assert.equal(before,0);
  let postStatus;
  if(caseName==='web'){
    const data={_token:await p.locator('meta[name=csrf-token]').getAttribute('content')};
    const err=[];
    for(const [rating,comment]of [[0,'QA'],[6,'QA'],[4,'x'.repeat(501)]]){
      const r=await c.request.post(url+'/danh-gia',{headers:{Accept:'application/json'},form:{...data,rating,comment},maxRedirects:0});
      err.push(r.status());assert.equal(r.status(),422);
    }
    assert.equal(db('reviews',f.web.slug).length,0);
    rows.push({id:'TC_REV_004',steps:'POST web có CSRF hợp lệ với rating 0, 6 và comment 501; kiểm maxlength và số bản ghi',viewport:'1440x900',actual:{statuses:err,uiMaxLength:await p.locator('#comment').getAttribute('maxlength'),reviewsAfter:0},status:'Đạt'});
    await p.locator('label[for=star4]').click();await p.locator('#comment').fill(text);
    const posted=p.waitForResponse(r=>r.request().method()==='POST'&&new URL(r.url()).pathname.endsWith('/danh-gia'));
    await p.getByRole('button',{name:'Gửi đánh giá'}).click();postStatus=(await posted).status();assert.equal(postStatus,302);
  }else{
    const login=await c.request.post(base+'/api/login',{headers:{Accept:'application/json'},data:{email:f.api.email,password:pass}});
    const info=await login.json(),token=info.token??info.data?.token;
    const r=await c.request.post(base+'/api/products/'+f.api.slug+'/reviews',{headers:{Accept:'application/json',Authorization:'Bearer '+token},data:{rating:4,comment:text}});
    postStatus=r.status();assert.equal(postStatus,201);
  }
  await p.goto(url);const uiCount=await p.locator('#reviews .review-card').count(), commentVisible=await p.locator('#reviews .review-card').getByText(text,{exact:true}).count()>0;
  const stored=db('reviews',f[caseName].slug);assert.equal(stored.length,1);assert.equal(stored[0].comment,text);assert.equal(stored[0].rating,4);
  const image=caseName+'-review-state.png';await p.locator('#reviews').screenshot({path:out+image});
  return {slug:f[caseName].slug,before,postStatus,uiCount,dbCount:stored.length,dbRating:stored[0].rating,commentVisible,defect:!commentVisible,image};
 });
 await c.close();
}
await browser.close();console.log(JSON.stringify(rows.map(r=>[r.id,r.status,r.actual])));
