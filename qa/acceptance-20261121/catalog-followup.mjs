
import fs from 'node:fs/promises';
import assert from 'node:assert/strict';
import {randomBytes} from 'node:crypto';
import {chromium} from 'playwright';
const out='qa/acceptance-20261121/evidence/',base='http://127.0.0.1:8091',live='http://127.0.0.1:8000', rows=[];
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const c=await browser.newContext({viewport:{width:1440,height:900}}),p=await c.newPage();p.setDefaultTimeout(7000);
const snapshot=()=>fs.writeFile(out+'catalog-followup.json',JSON.stringify(rows,null,2));
const links=()=>p.locator('.product-card h3 a').evaluateAll(nodes=>nodes.map(n=>new URL(n.href).pathname));
for(const [param,css] of [['category','.category-card'],['brand','.brand-card']]){
 const home=await p.goto(base), link=p.locator(css).last(), href=new URL(await link.getAttribute('href')), slug=href.pathname.split('/').at(-1);
 await link.click();await p.waitForURL(u=>u.pathname===href.pathname);
 const onClick=await links(),expectedResult=await c.request.get(base+'/api/products?'+param+'='+slug);
 const expected=(await expectedResult.json()).data.map(x=>'/san-pham/'+x.slug);
 const q='qa_run='+randomBytes(5).toString('hex');await p.goto(base+'/san-pham?'+q);const unfiltered=await links();
 await p.goto(href.href+'?'+q);const afterWarm=await links();
 const clean=p.locator('.filter-group a.is-active').allInnerTexts();
 const selected=await clean;
 const mismatches=afterWarm.filter(x=>!expected.includes(x));
 const directQuery=await p.goto(base+'/san-pham?'+param+'='+slug+'&'+q);const explicitlyFiltered=await links();
 const status=mismatches.length||onClick.some(s=>!expected.includes(s))?'Không đạt':'Đạt';
 rows.push({id:'TC_HOME_003 AUDIT_CATALOG_PATH_CACHE',viewport:'1440x900',steps:'Bấm liên kết '+param+' trên homepage QA; so tập slug với API; mở danh sách trước rồi mở landing theo slug với cùng query',actual:{homepageHttp:home.status(),landing:href.pathname,expected,onClick,unfiltered,afterWarm,mismatches,selected,directQueryHttp:directQuery.status(),explicitlyFiltered},status});
 await snapshot();
}
await p.goto(live);await p.getByRole('link',{name:'Khám phá Sale',exact:true}).click();await p.waitForURL(u=>u.searchParams.get('sale')==='1');
const shown=await p.locator('.product-card').count(),sale=await p.locator('.product-card .price-old').count(),heading=await p.locator('h1').innerText();
await p.goto(live);await p.locator('a[href*="sort=best_selling"]').first().click();await p.waitForURL(u=>u.searchParams.get('sort')==='best_selling');
const label=await p.locator('#catalog-sort option:checked').innerText();
rows.push({id:'TC_HOME_004',viewport:'1440x900',steps:'Bấm CTA Sale và Bán chạy trên 8000; đếm các thẻ có giá gạch và đọc tùy chọn sắp xếp',actual:{shown,sale,heading,label,sort:new URL(p.url()).searchParams.get('sort')},status:shown>0&&sale===shown&&heading.trim()==='SALE'&&label==='Bán chạy'?'Đạt':'Không đạt'});await snapshot();
await p.goto(live+'/san-pham');
await p.locator('.site-header').waitFor({state:'visible'}).catch(()=>{});
const footer=p.locator('footer');
const found=await footer.locator('a').evaluateAll(links=>links.map(a=>({text:a.text.trim(),href:a.getAttribute('href')})).filter(x=>x.href?.startsWith('http://127.0.0.1:8000/')||x.href?.startsWith('tel:')||x.href?.startsWith('mailto:')).map(x=>({text:x.href.startsWith('tel:')?'Điện thoại':x.href.startsWith('mailto:')?'Email':x.text,kind:x.href.split(':')[0],path:x.href.startsWith('http:')?new URL(x.href).pathname:null})));
const broken=[];
for(const path of [...new Set(found.filter(x=>x.kind==='http').map(x=>x.path))]){
 const response=await c.request.get(live+path);if(response.status()>=400)broken.push({path,status:response.status()});
}
rows.push({id:'TC_UI_005',viewport:'1440x900',steps:'Rà link footer, mở từng đường web bằng GET, kiểm giao thức liên hệ',actual:{links:found,broken},status:broken.length===0&&found.some(x=>x.kind==='tel')&&found.some(x=>x.kind==='mailto')?'Đạt':'Không đạt'});await snapshot();
await browser.close();console.log(JSON.stringify(rows.map(({id,viewport,status})=>({id,viewport,status}))));
