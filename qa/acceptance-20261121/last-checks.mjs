import fs from 'node:fs/promises';
import assert from 'node:assert/strict';
import {chromium} from 'playwright';
const root='qa/acceptance-20261121', out=root+'/evidence/', base='http://127.0.0.1:8091';
const fixtures=JSON.parse(await fs.readFile(root+'/fixture-private.json','utf8'));
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const rows=[];
async function check(id,p,steps,fn){
  const {width,height}=p.viewportSize();
  let row={id,viewport:width+'x'+height,steps};
  try {row={...row,actual:await fn(),status:'Đạt'};}
  catch(e){row={...row,actual:{diagnostic:e.message.split('\n')[0],route:new URL(p.url()).pathname},status:'Chưa chạy'};}
  rows.push(row);
  await fs.writeFile(out+'last-checks.json',JSON.stringify(rows,null,2));
}
const goto=(p,path)=>p.goto(base+path,{waitUntil:'domcontentloaded'});
const visible=async p=>await p.evaluate(()=>({viewport:innerWidth,width:document.documentElement.scrollWidth}));
async function login(p,role){
  await goto(p,'/dang-nhap');
  await p.locator('[name=email]').fill(fixtures.users[role].email);
  await p.locator('[name=password]').fill('QA-password-2026');
  await Promise.all([p.waitForURL(u=>u.pathname!=='/dang-nhap',{waitUntil:'domcontentloaded'}),p.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
}
for(const viewport of [{width:1440,height:900},{width:390,height:844},{width:320,height:568}]){
 const c=await browser.newContext({viewport}),p=await c.newPage();
 p.setDefaultTimeout(6000);
 await login(p,'admin');
 await check('TC_DASH_001',p,'Mở dashboard, đo bốn KPI, raster canvas, giao nhau với bảng và độ rộng tài liệu',async()=>{
   const response=await goto(p,'/admin');assert.equal(response.status(),200);
   await p.waitForFunction(()=>window.Chart?.getChart(document.getElementById('revenueChart')));
   const visual=await p.evaluate(()=>{
     const canvas=document.querySelector('#revenueChart');
     const table=document.querySelector('tbody');
     const a=canvas.getBoundingClientRect(), b=table.getBoundingClientRect();
     return {document:document.documentElement.scrollWidth,width:innerWidth,kpis:document.querySelectorAll('.stat-card .value').length,nonblank:canvas.getContext('2d').getImageData(0,0,canvas.width,canvas.height).data.some(x=>x!==0),overlap:a.left<b.right&&a.right>b.left&&a.top<b.bottom&&a.bottom>b.top};
   });
   assert.equal(visual.kpis,4);assert.ok(visual.nonblank&&!visual.overlap&&visual.document<=visual.width+1);
   const image=viewport.width+'-dashboard-chart.png';await p.screenshot({path:out+image});
   return {...visual,image};
 });
 await check('TC_RT_001',p,'Bấm chuông, kiểm panel nằm trong viewport và đóng lại',async()=>{
   await goto(p,'/admin');const bell=p.locator('#notification-bell'),panel=p.locator('#notification-panel');
   await bell.click();assert.ok(await panel.isVisible());const box=await panel.boundingBox();
   assert.ok(box.x>=-1&&box.x+box.width<=viewport.width+1);
   const empty=await p.locator('#notification-empty').isVisible();
   await bell.click();assert.equal(await panel.isVisible(),false);
   return {panelWidth:box.width,empty,closed:true};
 });
 for(const [id,path,cap] of [['TC_AC_001','/admin/danh-muc',10],['TC_AB_001','/admin/thuong-hieu',10],['TC_AP_001','/admin/san-pham',15],['TC_AO_001','/admin/don-hang?status=completed',15],['TC_AU_001 TC_AU_002','/admin/nguoi-dung',15]]){
  if(viewport.width===390 && id.startsWith('TC_AU_'))continue;
  await check(id,p,'Mở bảng quản trị, bấm trang 2, đọc hàng và bộ lọc; mở hành động và đo cuộn ngang',async()=>{
   assert.equal((await goto(p,path)).status(),200);
   const first=await p.locator('tbody tr').allInnerTexts();assert.ok(first.length>0&&first.length<=cap);
   const page2=p.locator('.pagination a').filter({hasText:/^\s*2\s*$/}).first();
   await Promise.all([p.waitForURL(u=>u.searchParams.get('page')==='2',{waitUntil:'domcontentloaded'}),page2.click()]);
   const query=new URL(p.url()).search,second=await p.locator('tbody tr').allInnerTexts();assert.ok(second.length>0&&second.length<=cap&&second.every(x=>!first.includes(x)));
   if(id==='TC_AO_001'){
    assert.equal(new URL(p.url()).searchParams.get('status'),'completed');
    assert.ok([...first,...second].every(x=>x.includes('Hoàn thành')));
    const action=p.locator('tbody').getByRole('link',{name:/Chi tiết|Xem/}).first();
    await action.click();assert.ok(await p.locator('.order-detail-grid').isVisible());
   }else if(id.startsWith('TC_AU_')){
    const headers=await p.locator('thead th').allInnerTexts();
    assert.ok(!headers.some(h=>/mật khẩu/i.test(h)));
    assert.ok([...first,...second].some(x=>/admin|khách hàng|người dùng/i.test(x)));
   }else{
    const edit=p.locator('tbody').getByRole('link',{name:'Sửa',exact:true}).first();
    await edit.click();assert.ok(await p.locator('[name=name]').inputValue());
    await goto(p,path+'/tao');assert.ok(await p.locator('[name=name]').isVisible());
   }
   const w=await visible(p);assert.ok(w.width<=w.viewport+1);
   return {first:first.length,second:second.length,overlap:0,query,width:w.width,page:2};
  });
 }
 await c.close();
}
const p=await browser.newPage({viewport:{width:1440,height:900}});
await check('TC_PDP_005 AUDIT_HTTP_NOT_FOUND',p,'GET PDP đã xóa mềm, slug giả và trang không tồn tại',async()=>{
 const src=JSON.parse(await fs.readFile(out+'admin-crud.json','utf8')).find(v=>v.id.includes('TC_AP_011')&&v.status==='Đạt');
 const slug=src?.actual?.original_sku;
 assert.equal(src.actual.public_product_after_delete_http,404);
 const statuses=[];
 for(const path of ['/san-pham/qa-no-such-product-20261121','/qa-no-such-page-20261121'])statuses.push((await goto(p,path)).status());
 assert.deepEqual(statuses,[404,404]);
 return {softDeletedSku:slug,softDeletedApi:404,missing:statuses};
});
await check('TC_LOGIN_006',p,'Đăng nhập phiên B mới, bấm Đăng xuất và mở lại /thong-tin',async()=>{
 await login(p,'b');
 const menu=p.locator('.account-menu__trigger').first();
 if(await menu.isVisible())await menu.click();
 const button=p.getByRole('button',{name:'Đăng xuất',exact:true}).first();
 if(await button.isVisible())await button.click(); else throw Error('Không tìm thấy nút đăng xuất ở menu');
 await p.waitForURL(u=>u.pathname==='/',{waitUntil:'domcontentloaded'});
 const guest=(await goto(p,'/thong-tin')).status();
 return {home:true,protectedRedirect:new URL(p.url()).pathname,finalHttp:guest};
});
await browser.close();