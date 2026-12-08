import fs from 'node:fs/promises';
import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {build} from '../provenance.mjs';
const f=JSON.parse(await fs.readFile('qa/acceptance-20261121/fixture-private.json','utf8')),base='http://127.0.0.1:8091';
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'}),rows=[];
for(const viewport of [{width:1440,height:900},{width:390,height:844},{width:320,height:568}]){
 const c=await browser.newContext({viewport}),p=await c.newPage();p.setDefaultTimeout(8000);await p.goto(base+'/dang-nhap');await p.locator('[name=email]').fill('admin@qa.example');await p.locator('[name=password]').fill('QA-password-2026');await Promise.all([p.waitForURL(u=>!u.pathname.includes('dang-nhap')),p.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
 const result={id:'TC_AP_001',build,viewport:`${viewport.width}x${viewport.height}`,steps:'Enter search into real form; click Search; select category with onchange submit; inspect query and every result row'};
 try{const product=(await(await c.request.get(base+'/api/products/'+f.products[0].slug)).json()).data;await p.goto(base+'/admin/san-pham');await p.locator('[name=search]').fill('QA shoe');await p.getByRole('button',{name:'Tìm',exact:true}).click();assert.equal(new URL(p.url()).searchParams.get('search'),'QA shoe');await Promise.all([p.waitForURL(u=>u.searchParams.get('category_id')===String(product.category.id)),p.locator('[name=category_id]').selectOption(String(product.category.id))]);const count=await p.locator('tbody tr').count();assert.ok(count>0);for(const row of await p.locator('tbody tr').all())assert.equal((await row.locator('td').nth(3).innerText()).trim(),product.category.name);await p.screenshot({path:`qa/acceptance-20261121/evidence/${viewport.width}-admin-category-filter.png`,fullPage:true});result.status='Đạt';result.actual={query:new URL(p.url()).search,category:product.category.name,rows:count,all_rows_match:true};}catch(e){result.status='Không đạt';result.actual=e.message;}rows.push(result);await fs.writeFile('qa/acceptance-20261121/evidence/admin-filter.json',JSON.stringify(rows,null,2));await c.close();
}
await browser.close();console.log(JSON.stringify(rows));
