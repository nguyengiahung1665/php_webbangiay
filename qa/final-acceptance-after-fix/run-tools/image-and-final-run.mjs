import assert from 'node:assert/strict';
import {chromium,browserOptions,base,check,php,sql,signIn} from './shared.mjs';
const helper='qa/final-acceptance-after-fix/run-tools/fixture.php';
const browser=await chromium.launch(browserOptions);
try{
await check('image-final','FA-194','Với ba viewport, so cùng SKU ở guest/A, chặn file ảnh trước điều hướng trong context riêng; đo fallback, bấm ảnh và mở gallery thật',async seen=>{
    const fixture=php(helper,'catalog','1').products[0];
    sql("UPDATE products SET thumbnail='products/qa-final-main.jpg' WHERE id="+fixture.id);
    const target='/san-pham?search='+fixture.slug.split('-')[2];
    const selector='.product-card__image-link[href$="/'+fixture.slug+'"]';
    const cleanSrc='/storage/products/qa-final-main.jpg';
    seen.sizes=[];
    for(const [width,height] of [[1440,900],[390,844],[320,568]]){
        const observed=[];
        for(const role of ['GUEST','CUSTOMER_A','FAULT']){
            const ctx=await browser.newContext({baseURL:base,viewport:{width,height}});
            try{
                let faults=0;
                if(role==='FAULT')await ctx.route('**/storage/products/qa-final-main.jpg',route=>{faults++;return route.abort('failed');});
                if(role==='CUSTOMER_A')await signIn(ctx.request,role,php(helper,'user',role));
                const p=await ctx.newPage();
                await p.goto(target,{waitUntil:'load'});
                const card=p.locator(selector),img=card.locator('img');
                await card.scrollIntoViewIfNeeded();
                await img.evaluate(el=>{el.loading='eager'});
                await p.waitForFunction(()=>typeof window.Toast?.show==='function');
                const src=await img.evaluate(async el=>{
                    for(let i=0;i<25;i++){
                        try { await el.decode(); if(el.naturalWidth)return new URL(el.src).pathname; }catch{}
                        await new Promise(r=>setTimeout(r,120));
                    }
                    return new URL(el.src).pathname;
                });
                observed.push(src);
                if(role==='FAULT'){
                    assert.ok(faults>0&&faults<10);
                    assert.equal(src,'/images/product-placeholder.svg');
                    await card.click();
                    await p.waitForURL('**/'+fixture.slug);
                    const thumb=p.locator('[data-gallery-thumb]').last();
                    assert.ok((await thumb.getAttribute('data-src')).includes('qa-final-gallery.jpg'));
                    await thumb.click();
                    assert.ok((await p.locator('#main-product-image').getAttribute('src')).includes('qa-final-gallery.jpg'));
                } else assert.equal(src,cleanSrc);
            }finally{await ctx.close();}
        }
        assert.deepEqual(observed,[cleanSrc,cleanSrc,'/images/product-placeholder.svg']);
        seen.sizes.push([width,height,observed]);
    }
}, {actors:['GUEST','CUSTOMER_A'],tool:'Playwright Chromium trên QA'});
}finally{await browser.close();}
