import { base, check, php, sql, chromium, browserOptions } from './shared.mjs';
import assert from 'node:assert/strict';
const helper='qa/final-acceptance-after-fix/run-tools/fixture.php';
const browser=await chromium.launch(browserOptions);
try{
await check('image-diagnostic','FA-194','Kiểm tra thứ tự tải module và ảnh lỗi trên Chromium QA, ghi src/currentSrc/naturalWidth và sự kiện fallback',async seen=>{
  const item=php(helper,'catalog','1').products[0];
  sql("UPDATE products SET thumbnail='products/qa-final-main.jpg' WHERE id="+item.id);
  const c=await browser.newContext({baseURL:base,viewport:{width:1440,height:900}});
  try{
    let intercepted=0;
    await c.route('**/storage/products/qa-final-main.jpg',r=>{intercepted++; return r.abort('failed');});
    const p=await c.newPage();
    p.on('pageerror',e=>{seen.err=e.message;});
    p.on('response',r=>{if(r.url().includes('placeholder'))seen.fallbackHttp=r.status();});
    await p.goto('/san-pham?search='+item.slug.split('-')[2],{waitUntil:'load'});
    const img=p.locator('.product-card__image-link[href$="/'+item.slug+'"] img');
    await img.scrollIntoViewIfNeeded();
    await img.evaluate(i=>{i.loading='eager'});
    await p.waitForFunction(()=>typeof window.Toast?.show==='function');
    await new Promise(r=>setTimeout(r,650));
    const snapshot=()=>img.evaluate(i=>({src:new URL(i.src).pathname, currentSrc:i.currentSrc?new URL(i.currentSrc).pathname:'', loaded:i.complete, width:i.naturalWidth,marked:i.dataset.fallbackApplied||false, fallback:i.dataset.fallbackSrc?new URL(i.dataset.fallbackSrc).pathname:null}));
    seen.before=await snapshot();seen.intercepted=intercepted;
    await img.evaluate(i=>i.dispatchEvent(new Event('error')));
    await new Promise(r=>setTimeout(r,500));seen.afterManualEvent=await snapshot();
    assert.ok(seen.intercepted>=1);
    assert.ok(seen.before.width>0&&seen.before.src.endsWith('product-placeholder.svg'),'Ảnh hỏng sớm không đổi sang placeholder sau khi module tải');
  }finally{await c.close();}
},{actors:['GUEST','CUSTOMER_A'],tool:'Chromium network interception / DOM diagnosis'});
}finally{await browser.close();}
