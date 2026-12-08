import fs from 'node:fs/promises';
import assert from 'node:assert/strict';
import {chromium} from 'playwright';
const f=JSON.parse(await fs.readFile('qa/acceptance-20261121/fixture-private.json','utf8')),base='http://127.0.0.1:8091';
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const results=[];
for(const viewport of [{width:1440,height:900},{width:390,height:844},{width:320,height:568}]){
 const c=await browser.newContext({viewport});if (false) await c.tracing.start({screenshots:true,snapshots:true});const p=await c.newPage();p.setDefaultTimeout(8000);
 await p.goto(base+'/dang-nhap');await p.locator('[name=email]').fill('admin@qa.example');await p.locator('[name=password]').fill('QA-password-2026');await Promise.all([p.waitForURL(u=>!u.pathname.includes('dang-nhap')),p.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
 for(const [id,path] of [['TC_AP_012','/admin/san-pham/tao'],['TC_AC_007','/admin/danh-muc/tao'],['TC_AB_007','/admin/thuong-hieu/tao'],['TC_AP_012',`/admin/san-pham/${f.products[0].id}/sua`]]){
  const r={id,viewport:`${viewport.width}x${viewport.height}`,steps:'Change name; Cancel opens modal; keyboard Tab stays inside; Escape preserves input and restores focus; confirm discard navigates'};
  try{await p.goto(base+path);await p.locator('[name=name]').fill('QA UNSAVED');const cancel=p.locator('[data-cancel-form]');await cancel.click();await p.locator('#confirm-modal-submit').waitFor({state:'visible'});await p.waitForFunction(()=>document.activeElement?.id==='confirm-modal-submit');await p.keyboard.press('Tab');assert.ok(await p.locator('#confirm-modal').evaluate(e=>e.contains(document.activeElement)));await p.screenshot({path:`qa/acceptance-20261121/evidence/${viewport.width}-${id}-${path.endsWith('sua')?'edit':'create'}-modal.png`,fullPage:true});await p.keyboard.press('Escape');assert.equal(await p.locator('#confirm-modal').isVisible(),false);assert.equal(await p.locator('[name=name]').inputValue(),'QA UNSAVED');assert.equal(await cancel.evaluate(e=>e===document.activeElement),true);await cancel.click();await Promise.all([p.waitForURL(u=>!u.pathname.endsWith('/tao')&&!u.pathname.endsWith('/sua')),p.locator('#confirm-modal-submit').click()]);r.status='Đạt';r.actual='Input preserved on Escape, modal focus contained, confirmed discard returned to list';}catch(e){r.status='Không đạt';r.actual=e.message;}results.push(r);await fs.writeFile('qa/acceptance-20261121/evidence/admin-actions.json',JSON.stringify(results,null,2));
 }
 if (false) await c.tracing.stop({path:`qa/acceptance-20261121/evidence/${viewport.width}-admin-actions.zip`});await c.close();
}
await browser.close();console.log(JSON.stringify({checks:results.length,failed:results.filter(r=>r.status!=='Đạt')}));
