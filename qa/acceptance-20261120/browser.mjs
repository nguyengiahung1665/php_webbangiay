import fs from 'node:fs/promises';
import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const base='http://127.0.0.1:8091';
const fixture=JSON.parse(await fs.readFile(new URL('../fixture-private.json',import.meta.url),'utf8'));
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const results=[];
async function record(id,viewport,steps,run) {
  try { const actual=await run(); results.push({id,viewport,steps,actual,status:'Đạt'}); }
  catch(e) { results.push({id,viewport,steps,actual:e.message,status:'Không đạt'}); }
  await fs.writeFile(new URL('./evidence/browser.json',import.meta.url),JSON.stringify(results,null,2));
}
async function login(page,role) {
  await page.goto(base+'/dang-nhap');
  await page.locator('[name=email]').fill(fixture.users[role].email);
  await page.locator('[name=password]').fill('QA-password-2026');
  await Promise.all([page.waitForURL(u=>!u.pathname.includes('dang-nhap')),page.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
}
async function shot(page,name) { await page.screenshot({path:`qa/acceptance-20261120/evidence/${name}.png`,fullPage:true}); }
for(const viewport of [{width:1440,height:900},{width:390,height:844},{width:320,height:568}]) {
  const label=`${viewport.width}x${viewport.height}`;
  const context=await browser.newContext({viewport});
  if (false) await context.tracing.start({screenshots:true,snapshots:true,sources:true});
  const page=await context.newPage();
  page.setDefaultTimeout(8000);
  await login(page,'admin');
  const paths=['/admin','/admin/san-pham','/admin/san-pham/tao',`/admin/san-pham/${fixture.products[0].id}/sua`,'/admin/danh-muc','/admin/danh-muc/tao','/admin/thuong-hieu','/admin/thuong-hieu/tao','/admin/don-hang'];
  for(const path of paths) await record('LAYOUT '+path,label,'Load; measure full document width; screenshot',async()=>{
    const response=await page.goto(base+path); assert.equal(response.status(),200);
    await page.locator('.main-content').waitFor();
    const size=await page.evaluate(()=>({viewport:innerWidth,width:document.documentElement.scrollWidth}));
    await shot(page,`${label}-${path.replaceAll('/','_')}`);
    assert.ok(size.width<=size.viewport+1,JSON.stringify(size)); return size;
  });
  await record('TC_DASH_001',label,'Verify Chart instance and drawn canvas pixels',async()=>{
    await page.goto(base+'/admin');
    await page.waitForFunction(()=>window.Chart?.getChart(document.getElementById('revenueChart')));
    const data=await page.locator('#revenueChart').evaluate(c=>({width:c.width,height:c.height,nonblank:c.getContext('2d').getImageData(0,0,c.width,c.height).data.some(x=>x!==0),points:window.Chart.getChart(c).data.datasets[0].data.length}));
    assert.ok(data.nonblank&&data.points>0);return data;
  });
  for(const [id,path] of [['TC_AP_001','/admin/san-pham'],['TC_AO_001','/admin/don-hang'],['TC_AB_001','/admin/thuong-hieu'],['TC_AC_001','/admin/danh-muc']]) await record(id,label,'Apply search/status filter; click real page 2; compare query and rows; scroll table and open action; inspect create/edit form',async()=>{
    const query=id==='TC_AP_001'?'?search=QA+shoe':id==='TC_AO_001'?'?status=completed':'';
    await page.goto(base+path+query); const before=await page.locator('tbody tr').first().innerText();
    await shot(page,`${label}-${id}-before`);
    await page.locator('.pagination a').filter({hasText:/^2$/}).first().click();
    await page.waitForURL(u=>u.searchParams.get('page')==='2');
    if(id==='TC_AP_001')assert.equal(new URL(page.url()).searchParams.get('search'),'QA shoe');
    if(id==='TC_AO_001')assert.equal(new URL(page.url()).searchParams.get('status'),'completed');
    const after=await page.locator('tbody tr').first().innerText(); assert.notEqual(before,after);
    await shot(page,`${label}-${id}-after`);
    const action=page.locator('tbody tr').first().getByRole('link',{name:id==='TC_AO_001'?'Chi tiết':'Sửa'});
    await action.scrollIntoViewIfNeeded();await action.click();
    if(id==='TC_AO_001'){await page.locator('.order-detail-grid').waitFor();const overflow=await page.evaluate(()=>document.documentElement.scrollWidth-innerWidth);assert.ok(overflow<=1);await shot(page,`${label}-admin-order-detail`);}
    else {await page.locator('[name=name]').waitFor();await page.goto(base+path+'/tao');await page.locator('[name=name]').waitFor();}
    return {before,after,page:2};
  });
  if (false) await context.tracing.stop({path:`qa/acceptance-20261120/evidence/${label}-admin.zip`});
  await context.close();
}
await browser.close();
console.log(JSON.stringify({checks:results.length,failed:results.filter(r=>r.status!=='Đạt')}));
