
import fs from 'node:fs/promises';
import assert from 'node:assert/strict';
import {execFileSync} from 'node:child_process';
import {chromium} from 'playwright';
const run='qa/acceptance-20261121',out=run+'/evidence/',base='http://127.0.0.1:8091',rows=[];
const env={...process.env};for(const m of (await fs.readFile('qa/acceptance-20261121/env-private.ps1','utf8')).matchAll(/\$env:(\w+)='([^']*)'/g))env[m[1]]=m[2];
const seed=JSON.parse(execFileSync('php',[run+'/catalog-matrix-fixture.php'],{env,encoding:'utf8'}));
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const c=await browser.newContext({viewport:{width:1440,height:900}}),p=await c.newPage();p.setDefaultTimeout(6500);
async function check(id,steps,fn){
 try{rows.push({id,viewport:'1440x900',steps,actual:await fn(),status:'Đạt'});}
 catch(e){rows.push({id,viewport:'1440x900',steps,actual:e.message.split('\n')[0],status:'Chưa chạy'});}
 await fs.writeFile(out+'catalog-matrix.json',JSON.stringify(rows,null,2));
}
const list=()=>p.locator('.product-card__name a').evaluateAll(a=>a.map(x=>new URL(x.href).pathname.split('-').at(-1)));
const url=base+'/san-pham?'+new URLSearchParams({search:seed.term});
await check('TC_CAT_008','Kiểm tập sale và featured theo fixture; kiểm sản phẩm status=0 vắng trong danh sách và PDP trả 404',async()=>{
 await p.goto(url+'&sale=1');const sale=(await list()).sort();assert.deepEqual(sale,['alpha','zulu']);
 await p.goto(url+'&featured=1');const featured=await list();assert.deepEqual(featured,['beta']);
 await p.goto(url);const publicSlugs=(await list()).sort();assert.deepEqual(publicSlugs,['alpha','beta','zulu']);
 const hidden=await p.goto(base+'/san-pham/'+seed.products.Hidden.slug);assert.equal(hidden.status(),404);
 return {sale,featured,publicSlugs,hiddenHttp:hidden.status()};
});
await check('TC_CAT_009','Chọn đủ năm cách sắp xếp trong select, so thứ tự với dữ liệu giá/bán/ngày fixture và kiểm giữ search',async()=>{
 await p.goto(url);
 const obs={};
 for(const [sort,expected] of Object.entries({latest:['alpha','beta','zulu'],price_asc:['zulu','alpha','beta'],price_desc:['beta','alpha','zulu'],name_asc:['alpha','beta','zulu'],best_selling:['beta','alpha','zulu']})){
  const select=p.locator('#catalog-sort'),value=await select.locator('option[value*="sort='+sort+'"]').getAttribute('value');
  await select.selectOption(value);await p.waitForURL(u=>u.searchParams.get('sort')===sort);
  assert.equal(new URL(p.url()).searchParams.get('search'),seed.term);obs[sort]=await list();assert.deepEqual(obs[sort],expected);
 }return obs;
});
await check('TC_ACAT_001','GET /api/products dùng search + size + màu; đọc links/meta; theo links.next và so slug/tập khả dụng, thử SKU ẩn riêng',async()=>{
 const q='/api/products?search=QA+shoe&size=42&color=Black';
 const first=await c.request.get(base+q);assert.equal(first.status(),200);
 const one=await first.json();assert.equal(one.meta.per_page,12);assert.equal(one.meta.current_page,1);assert.equal(one.data.length,12);assert.ok(one.links.next);
 const second=await c.request.get(one.links.next);assert.equal(second.status(),200);
 const two=await second.json();assert.equal(two.meta.current_page,2);
 const slugs=d=>d.map(x=>x.slug);
 assert.ok(two.data.length>0&&two.data.every(d=>!slugs(one.data).includes(d.slug)));
 const inspected=[];for(const product of [...one.data,...two.data]){
  const detail=(await (await c.request.get(base+'/api/products/'+product.slug)).json()).data;
  assert.ok(detail.variants.some(v=>v.size==='42'&&v.color_name==='Black'&&v.stock>0));
  inspected.push(product.slug);
 }
 const missing=await c.request.get(base+'/api/products/'+seed.products.Hidden.slug);assert.equal(missing.status(),404);
 return {http:[200,200,404],pageOne:one.data.length,pageTwo:two.data.length,variantsMatched:inspected.length,perPage:one.meta.per_page};
});
await p.goto(base+'/dang-nhap');await p.locator('#email').fill('admin@qa.example');await p.locator('#password').fill('QA-password-2026');
await Promise.all([p.waitForURL(u=>u.pathname!=='/dang-nhap'),p.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
await check('TC_AP_010','Mở form sửa QA, ẩn fixture và xác minh 404; bật lại và tick Nổi bật, kiểm cả PDP lẫn kết quả lọc',async()=>{
 const fixture=seed.products.Alpha, dest=base+'/admin/san-pham/'+fixture.id+'/sua', storefront=base+'/san-pham/'+fixture.slug;
 for(const active of [false,true]){
  await p.goto(dest);const form=p.locator('#product-edit-form');
  await form.locator('input[type=checkbox][name=status]').setChecked(active);
  await form.locator('input[type=checkbox][name=featured]').setChecked(active);
  await Promise.all([p.waitForURL('**/admin/san-pham'),form.locator('button[type=submit]').click()]);
  const response=await c.request.get(storefront);assert.equal(response.status(),active?200:404);
 }
 await p.goto(url+'&featured=1');assert.ok((await list()).includes('alpha'));
 return {product:fixture.slug,hiddenPdp:404,restoredPdp:200,featuredVisible:true};
});
await check('TC_ACL_003','Bấm sáu liên kết sidebar và kiểm active cùng trang đích, bấm Về cửa hàng',async()=>{
 await p.goto(base+'/admin');
 const paths=['/admin','/admin/san-pham','/admin/danh-muc','/admin/thuong-hieu','/admin/don-hang','/admin/nguoi-dung'];
 for(const route of paths){
  const link=p.locator('aside.sidebar nav a[href="'+base+route+'"]');await link.click();
  await p.waitForURL(u=>u.pathname===route);assert.match(await link.getAttribute('class'),/\bactive\b/);assert.ok(await p.locator('.main-content h1').isVisible());
 }
 await p.locator('aside.sidebar nav a[href="'+base+'"]').click();await p.waitForURL(base+'/');
 return {paths,active:6,storefront:'/'};
});
await browser.close();console.log(JSON.stringify(rows.map(r=>[r.id,r.status,r.actual])));
