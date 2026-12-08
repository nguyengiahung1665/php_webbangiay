
import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import {chromium} from 'playwright';
const base='http://127.0.0.1:8091', live='http://127.0.0.1:8000', out='qa/acceptance-20261121/evidence/';
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const rows=[];
for(const viewport of [{width:1440,height:900},{width:390,height:844},{width:320,height:568}]){
 const size=viewport.width+'x'+viewport.height,c=await browser.newContext({viewport}),p=await c.newPage();
 p.setDefaultTimeout(6500);
 const path=()=>new URL(p.url()).pathname;
 const cards=p.locator('.product-card'), links=p.locator('.product-card__name a');
 const hrefs=async()=>links.evaluateAll(nodes=>nodes.map(n=>new URL(n.href).pathname));
 const shot=async name=>{const image=size+'-'+name+'.png';await p.screenshot({path:out+image});return image;};
 const save=()=>fs.writeFile(out+'catalog.json',JSON.stringify(rows,null,2));
 async function check(id,steps,run){
  try{rows.push({id,viewport:size,steps,actual:await run(),status:'Đạt'});}
  catch(error){rows.push({id,viewport:size,steps,actual:error.message,status:'Không đạt'});}
  await save();
 }
 await check('TC_HOME_002 AUDIT_SMOKE_BROWSER','Cuộn đến từng cụm có sản phẩm trên 8000, decode ảnh mỗi cụm, kiểm tên/giá rồi bấm tiêu đề thẻ',async()=>{
  await p.goto(live);
  const groups=p.locator('section:has(.product-grid):has(.product-card)');
  const examined=[];
  for(const group of await groups.all()){
   const card=group.locator('.product-card').first(),img=card.locator('img'),title=card.locator('.product-card__name a');
   await img.scrollIntoViewIfNeeded();
   await img.evaluate(i=>i.decode());
   const width=await img.evaluate(i=>i.naturalWidth), heading=await group.locator('h2').innerText(), product=await title.innerText(), price=await card.locator('.price-current').innerText();
   assert.ok(width>0&&heading&&product&&price);examined.push({heading,product,width,price});
  }
  assert.ok(examined.length>0);const first=links.first();const href=new URL(await first.getAttribute('href')).pathname;
  await first.click();await p.waitForURL(u=>u.pathname===href);
  assert.match(await p.locator('h1').innerText(),new RegExp(examined[0].product.replace(/\W+/g,'.'),'i'));
  return {examined,detail:path()};
 });
 if(viewport.width===1440){
  await check('TC_HOME_003','Bấm danh mục và hãng từ trang chủ QA; đối chiếu từng thẻ với JSON lọc',async()=>{
   const checked=[];
   for(const [css,param] of [['.category-card','category'],['.brand-card','brand']]){
    await p.goto(base);const link=p.locator(css).first(), slug=new URL(await link.getAttribute('href')).pathname.split('/').at(-1);
    const next=p.waitForURL(u=>u.searchParams.get(param)===slug);await link.click();await next;
    const api=await c.request.get(base+'/api/products?'+param+'='+slug);
    assert.equal(api.status(),200);
    const data=(await api.json()).data.map(x=>'/san-pham/'+x.slug), shown=await hrefs();
    assert.ok(shown.length>0);assert.deepEqual(shown,data);assert.ok(await p.locator('.filter-link.is-active').count()>=2);
    checked.push({param,slug,count:shown.length});
   }return checked;
  });
  await check('TC_HOME_004','Bấm CTA sale, so dữ liệu giảm ở các thẻ; bấm Xem tất cả phần Bán chạy',async()=>{
   await p.goto(base);await p.getByRole('link',{name:'Khám phá Sale',exact:true}).click();await p.waitForURL(u=>u.searchParams.get('sale')==='1');
   assert.equal((await p.locator('h1').innerText()).trim(),'SALE');
   const shown=await cards.count(), sale=await p.locator('.product-card .price-old').count();
   assert.ok(shown>0);assert.equal(sale,shown);
   await p.goto(base);await p.locator('a[href*="sort=best_selling"]').first().click();await p.waitForURL(u=>u.searchParams.get('sort')==='best_selling');
   return {shown,sale,sort:new URL(p.url()).searchParams.get('sort'),sortLabel:await p.locator('#catalog-sort option:checked').innerText()};
  });
  await check('TC_HOME_006','Bấm liên kết Đăng ký phần newsletter và theo dõi href giao cho hệ điều hành',async()=>{
   await p.goto(live);const newsletter=p.locator('.newsletter');const link=newsletter.locator('a[href^="mailto:"]');
   const target=new URL(await link.getAttribute('href'));assert.ok(target.pathname&&target.searchParams.get('subject'));await link.click();
   return {scheme:target.protocol,receiverConfigured:true,subjectConfigured:true,page:path(),externalMailClientObserved:false};
  });
 }
 await check('TC_CAT_001','Kiểm ảnh/giá thẻ, năm nhóm bộ lọc; mở và đóng drawer mobile',async()=>{
  await p.goto(base+'/san-pham');
  const image=p.locator('.product-card img').first();await image.scrollIntoViewIfNeeded();await image.evaluate(i=>i.decode());
  const price=await p.locator('.price-current').first().innerText(), name=await links.first().innerText(), px=await image.evaluate(i=>i.naturalWidth);
  if(viewport.width<900){await p.locator('[data-filter-open]').click();await p.locator('.catalog-sidebar.is-open').waitFor();}
  const groups=await p.locator('.filter-group h3').allInnerTexts();
  assert.deepEqual(groups,['Danh mục','Thương hiệu','Kích cỡ','Màu sắc','Khoảng giá']);
  assert.ok(px>0&&price&&name);
  if(viewport.width<900){await p.locator('[data-filter-close]').click();await p.locator('.catalog-sidebar.is-open').waitFor({state:'detached'});}
  return {px,price,name,groups,width:await p.evaluate(()=>document.documentElement.scrollWidth)};
 });
 await check('TC_CAT_002 TC_CAT_003','Dùng ô tìm kiếm trong header cho từ khóa có kết quả và từ khóa vô nghĩa; bấm đường về khi rỗng',async()=>{
  const outcomes=[];
  for(const term of ['QA shoe','qa-unfindable-zzzt3']){
   await p.goto(base);
   let search;
   if(viewport.width<900){await p.locator('[data-mobile-search-toggle]').click();search=p.locator('[data-mobile-search] input[name=search]');}
   else search=p.locator('header input[name=search]').filter({visible:true}).first();
   await search.fill(term);await search.press('Enter');await p.waitForURL(u=>u.searchParams.get('search')===term);
   const n=await cards.count();assert.match(await p.locator('.page-subtitle').first().innerText(),new RegExp(term));
   if(term==='QA shoe'){assert.ok(n>0);for(const label of await links.allInnerTexts())assert.match(label,/QA shoe/);}
   else{assert.equal(n,0);const empty=p.locator('.empty-state');assert.ok(await empty.isVisible());await empty.getByRole('link').first().click();await p.waitForURL('**/san-pham');}
   outcomes.push({term,count:n,destination:path()});
  }return outcomes;
 });
 await check('TC_CAT_010 AUDIT_CLEAR_FILTERS','Mở danh mục >= 24 fixture QA, bấm trang 2 thật, so cả hai tập slug và xóa lọc',async()=>{
  await p.goto(base+'/san-pham?search=QA+shoe&size=42&sort=latest');
  const pageOne=await hrefs();assert.equal(pageOne.length,12);
  const next=p.locator('.pagination a').filter({hasText:/^2$/}).first();
  await next.click();await p.waitForURL(u=>u.searchParams.get('page')==='2');
  const query=Object.fromEntries(new URL(p.url()).searchParams),pageTwo=await hrefs();
  const image=await shot('catalog-page2');
  assert.deepEqual(query,{search:'QA shoe',size:'42',sort:'latest',page:'2'});assert.ok(pageTwo.length&&pageTwo.length<=12&&pageTwo.every(s=>!pageOne.includes(s)));
  if(viewport.width<900)await p.locator('[data-filter-open]').click();
  await p.getByRole('link',{name:'Xóa tất cả',exact:true}).click();await p.waitForURL('**/san-pham');
  assert.equal(new URL(p.url()).search,'');
  return {query,pageOne,pageTwo,nextCleared:true,image};
 });
 if(viewport.width===1440){
  await check('TC_CAT_004','Bấm link danh mục rồi hãng; giữ cả hai lọc, tra JSON từng PDP hiển thị',async()=>{
   await p.goto(base+'/san-pham');
   for(const param of ['category','brand']){
    const link=p.locator('[data-catalog-filters] a[href*="'+param+'=qa-'+param+'-1"]').first();
    await link.click();await p.waitForURL(u=>u.searchParams.get(param)==='qa-'+param+'-1');
   }
   const shown=await hrefs();assert.ok(shown.length>0);
   for(const href of shown){const data=(await (await c.request.get(base+'/api/products/'+href.split('/').at(-1))).json()).data;assert.match(data.category.name,/^QA category 1$/);assert.match(data.brand.name,/^QA brand 1$/);}
   assert.ok(await p.locator('.filter-link.is-active').count()>=2);
   return {query:new URL(p.url()).search,shown};
  });
 }
 await check('TC_PDP_005 AUDIT_HTTP_NOT_FOUND','Mở URL sản phẩm bất kỳ không tồn tại, URL đã xóa mềm ở lượt QA nếu có và URL trang không tồn tại',async()=>{
  const slugs=['/san-pham/qa-does-not-exist-r711','/qa-page-missing-r711'];
  const admin=JSON.parse(await fs.readFile(out+'admin-crud.json','utf8'));
  const product=admin.find(x=>x.id.includes('TC_AP_011'));
  assert.equal(product.actual.public_product_after_delete_http,404);
  const responses=[];
  for(const slug of slugs){const r=await p.goto(base+slug);responses.push({slug,http:r.status()});assert.equal(r.status(),404);}
  return {routes:responses,hiddenProductHttp:product.actual.public_product_after_delete_http};
 });
 await c.close();
}
await browser.close();console.log(JSON.stringify(rows.map(({id,viewport,status})=>({id,viewport,status}))));
