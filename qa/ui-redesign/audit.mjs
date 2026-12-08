import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import {createRequire} from 'node:module';

const {chromium} = createRequire(import.meta.url)('../node_modules/playwright');
const qa = 'http://127.0.0.1:8195';
const phase = process.argv[2] || 'before';
assert.ok(['before','after','priority-1','priority-2','priority-3'].includes(phase));
const groups = process.argv.slice(3);
const screen = process.env.UI_SCREEN;
const screenWidth = Number(process.env.UI_WIDTH || 0);
const dir = 'qa/ui-redesign';
const shots = path.join(dir, phase);
await fs.mkdir(shots, {recursive:true});
const f = JSON.parse(await fs.readFile(path.join(dir,'fixtures.json'),'utf8'));
const p = '/san-pham/'+f.product;
const order = '/don-hang/';
const [g,c,a,e] = ['Guest','Customer','Admin','Customer trống'];
const pages = [
    ['home',g,'/','store'],
    ['catalog',g,'/san-pham','store'],
    ['catalog-sale',g,'/san-pham?sale=1','store'],
    ['catalog-category',g,'/danh-muc/'+f.category,'store'],
    ['catalog-brand',g,'/thuong-hieu/'+f.brand,'store'],
    ['catalog-empty',g,'/san-pham?search=khong-co-ket-qua-ui-2026','store'],
    ['catalog-filters',g,'/san-pham','critical','filters'],
    ['product',g,p,'store'],
    ...(phase === 'after' ? [['product-gallery',g,p,'store','gallery']] : []),
    ['header-menu',c,'/','critical','menu'],
    ...(phase === 'after' ? [['header-account',c,'/','critical','account']] : []),
    ['header-search',g,'/','critical','search'],
    ['wishlist-guest',g,'/yeu-thich','store'],
    ['login',g,'/dang-nhap','critical'],
    ['register',g,'/dang-ky','critical'],
    ['login-validation',g,'/dang-nhap','critical','validation'],
    ['forgot',g,'/quen-mat-khau','critical'],
    ['reset',g,'/dat-lai-mat-khau/ui-audit-form?email=ui-audit-customer%40example.test','critical'],
    ['privacy',g,'/quyen-rieng-tu','support'],
    ['support',g,'/ho-tro','support'],
    ['support-inbox',g,'/ho-tro/chat','support'],
    ['assistant',g,'/ho-tro?mode=ai','support','assistant'],
    ['wishlist',c,'/yeu-thich','store'],
    ['cart',c,'/gio-hang','store'],
    ['cart-modal',c,'/gio-hang','critical','confirm'],
    ['cart-empty',e,'/gio-hang','store'],
    ['checkout',c,'/dat-hang','store'],
    ['checkout-validation',c,'/dat-hang','critical','validation'],
    ['checkout-success',c,'/dat-hang/thanh-cong/'+f.orders.pending,'store'],
    ['profile',c,'/thong-tin','critical'],
    ['profile-password',c,'/thong-tin','critical','password'],
    ['orders',c,'/don-hang','critical'],
    ['orders-delivered',c,'/don-hang?tab=delivered','critical'],
    ['orders-cancelled',c,'/don-hang?tab=cancelled','critical'],
    ...Object.entries(f.orders).map(([status,id])=>['order-'+status,c,order+id,'critical']),
    ['order-cancel-modal',c,order+f.orders.pending,'critical','cancel'],
    ['loyalty',c,'/khach-hang-than-thiet','store'],
    ['chat-customer',c,'/ho-tro/chat/'+f.conversation,'support'],
    ['dashboard',a,'/admin','admin'],
    ['admin-navigation',a,'/admin','admin','admin-nav'],
    ['admin-notifications',a,'/admin','admin','bell'],
    ['admin-products',a,'/admin/san-pham','admin'],
    ['admin-product-create',a,'/admin/san-pham/tao','admin'],
    ['admin-product-variant',a,'/admin/san-pham/tao','admin','variant'],
    ['admin-product-edit',a,'/admin/san-pham/'+f.productId+'/sua','admin'],
    ['admin-categories',a,'/admin/danh-muc','admin'],
    ['admin-category-create',a,'/admin/danh-muc/tao','admin'],
    ['admin-category-edit',a,'/admin/danh-muc/'+f.categoryId+'/sua','admin'],
    ['admin-brands',a,'/admin/thuong-hieu','admin'],
    ['admin-brand-create',a,'/admin/thuong-hieu/tao','admin'],
    ['admin-brand-edit',a,'/admin/thuong-hieu/'+f.brandId+'/sua','admin'],
    ['admin-orders',a,'/admin/don-hang','admin'],
    ['admin-order-filter',a,'/admin/don-hang?status=cancelled','admin'],
    ['admin-order-pending',a,'/admin/don-hang/'+f.orders.pending,'admin'],
    ['admin-order-cancelled',a,'/admin/don-hang/'+f.orders.cancelled,'admin'],
    ['admin-order-modal',a,'/admin/don-hang/'+f.orders.pending,'critical','status'],
    ['admin-users',a,'/admin/nguoi-dung','admin'],
    ['admin-user',a,'/admin/nguoi-dung/'+f.owner,'admin'],
    ['admin-promotions',a,'/admin/khuyen-mai','admin'],
    ['admin-loyalty',a,'/admin/than-thiet','admin'],
    ['admin-journal',a,'/admin/nhat-ky','admin'],
    ['admin-journal-customer',a,'/admin/nhat-ky?tab=customer','admin'],
    ['admin-support',a,'/admin/ho-tro','support'],
    ['chat-admin',a,'/admin/ho-tro/'+f.conversation,'support'],
];
if (f.promotion) pages.push(['admin-promotion-edit',a,'/admin/khuyen-mai?edit='+f.promotion,'admin']);
if (f.tier) pages.push(['admin-tier-edit',a,'/admin/than-thiet?edit='+f.tier,'admin']);
const sizes = [[1440,900],[1280,800],[1024,768],[768,1024],[390,844],[320,568]];
const emails = {[a]:'ui-audit-admin@example.test',[c]:'ui-audit-customer@example.test',[e]:'ui-audit-empty@example.test'};
const browser = await chromium.launch({headless:true, executablePath:process.env.LOCALAPPDATA+'/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const contexts = {};
const results = [];
const clean = text => String(text).replace(/\?(.*)$/,'').replace(/XSRF-TOKEN[^\s]*/g,'[ẩn]').slice(0,200);
const routeKind = new URL(qa);
try {
    for (const role of [g,c,a,e]) {
        const ctx=await browser.newContext({baseURL:qa,reducedMotion:'reduce',extraHTTPHeaders:{DNT:'1'}});
        contexts[role]=ctx;
        if (emails[role]) {
            const first=await ctx.request.get('/dang-nhap');
            const token=(await first.text()).match(/name="csrf-token"\s+content="([^"]+)"/)?.[1];
            assert.ok(token,'QA csrf');
            const auth=await ctx.request.post('/dang-nhap',{form:{_token:token,email:emails[role],password:'QA-ui-audit-2026'},maxRedirects:0});
            assert.equal(auth.status(),302);
            assert.ok(!auth.headers().location?.includes('/dang-nhap'),'Đăng nhập QA thất bại');
        }
    }
    for (const [width,height] of sizes) {
        if (screenWidth && width !== screenWidth) continue;
        for (const [id,role,route,group,action] of pages) {
            if (screen && id !== screen) continue;
            if (groups.length && !groups.includes(group)) continue;
            const row={id,role,route,width,height,group,phase,issues:[],assets:[],console:[]};
            const page=await contexts[role].newPage();
            page.setDefaultTimeout(2400);
            page.on('pageerror', error=>row.console.push(clean(error.message)));
            page.on('response',res=>{const url = new URL(res.url());if (url.origin===routeKind.origin && res.status()>=400 && ['image','stylesheet','script','font'].includes(res.request().resourceType())) row.assets.push(url.pathname+' '+res.status());});
            try {
                await page.setViewportSize({width,height});
                const res=await page.goto(route,{waitUntil:'domcontentloaded',timeout:12000});
                row.http=res.status();
                const address=new URL(page.url());
                if (address.pathname!==new URL(route,qa).pathname) row.issues.push('Chuyển trang ngoài dự kiến '+address.pathname);
                if (!res.ok()) row.issues.push('HTTP '+res.status());
                if (res.ok() && await page.locator('meta[name="app-user-logged-in"]').getAttribute('content') !== (role===g ? '0' : '1')) row.issues.push('Sai vai trò phiên kiểm thử');
                if (res.ok()) {
                    await page.waitForFunction(()=>typeof window.Toast?.show==='function',{},{timeout:4000});
                    if (action==='filters') {
                        if (width<=900) await page.locator('[data-filter-open]').click();
                        const pane=page.locator('[data-catalog-filters]');
                        await pane.locator('summary').nth(0).click();
                        await pane.locator('summary').nth(1).click();
                        assert.equal(await pane.locator('details[open]').count(),2);
                    } else if(action==='menu'){
                        const trigger = page.locator(width<=1120 ? '[data-mobile-menu-toggle]' : '.account-menu__trigger');
                        await trigger.click();
                        assert.equal(await trigger.getAttribute('aria-expanded'),'true');
                        await page.locator(width<=1120 ? '[data-mobile-menu]' : '#account-panel').waitFor({state:'visible'});
                    } else if(action==='account') {
                        await page.locator('.account-menu__trigger').click();
                        await page.locator('#account-panel').waitFor({state:'visible'});
                    } else if(action==='search'){
                        if(width<=900) { await page.locator('[data-mobile-search-toggle]').click(); assert.ok(await page.locator('.mobile-search').isVisible()); }
                        else await page.locator('.header-search input').focus();
                    } else if (action==='validation'){
                        await page.locator('main form[data-validate] button[type=submit]').first().click();
                        assert.ok(await page.locator('[data-error-for]:visible').count(),'Thiếu lỗi gần ô nhập');
                    } else if(action==='confirm'){
                        await page.locator('form[data-confirm] button').first().click();
                        assert.ok(await page.locator('#confirm-modal').isVisible());
                    } else if(action==='cancel'){
                        await page.locator('#open-order-cancel').click();
                        await page.selectOption('#cancel-reason','other');
                        assert.ok(await page.locator('#cancel-details').isVisible());
                    } else if(action==='status'){
                        await page.locator('#open-status-modal').click();
                        assert.ok(await page.locator('#status-modal').isVisible());
                    } else if(action==='password'){
                        await page.locator('[data-tab="password"], [data-profile-tab="password"]').first().click();
                    } else if(action==='gallery') {
                        await page.locator('[data-gallery-thumb]').last().click();
                        assert.equal(await page.locator('[data-gallery-thumb]').last().getAttribute('aria-pressed'),'true');
                    } else if(action==='assistant') {
                        assert.ok(await page.locator('#sneaker-chat-box').isVisible());
                        assert.ok(await page.locator('#sneaker-chat-send').evaluate(button => {
                            const style=getComputedStyle(button);
                            return style.backgroundColor !== 'rgba(0, 0, 0, 0)' && style.color !== style.backgroundColor;
                        }), 'Nút gửi AI thiếu tương phản');
                    } else if(action==='bell') {
                        await page.locator('#notification-bell').click();
                        assert.ok(await page.locator('#notification-panel').isVisible());
                    } else if(action==='admin-nav') {
                        const toggle=page.locator('[data-admin-nav-toggle]');
                        if(await toggle.isVisible()) await toggle.click();
                        await page.locator('.sidebar nav').waitFor({state:'visible'});
                    } else if(action==='variant'){
                        await page.getByRole('button',{name:/thêm biến thể/i}).click();
                        assert.ok(await page.locator('.variant-row').count()>1);
                    }
                    await page.evaluate(async () => {
                        const images = [...document.querySelectorAll('img')];
                        images.forEach(image => { image.loading = 'eager'; });
                        await Promise.race([
                            Promise.allSettled(images.map(image => image.decode())),
                            new Promise(resolve => setTimeout(resolve, 450)),
                        ]);
                    });
                    row.metrics=await page.evaluate(()=>{
                        const box = selector=>{
                            const node=document.querySelector(selector);
                            if(!node || node.getClientRects().length===0) return null;
                            const r=node.getBoundingClientRect(),style=getComputedStyle(node);
                            if(style.visibility==='hidden'||style.display==='none') return null;
                            return {left:Math.round(r.left),right:Math.round(r.right),top:Math.round(r.top),bottom:Math.round(r.bottom),height:Math.round(r.height)};
                        };
                        const tables=[...document.querySelectorAll('.table-wrap')].filter(node=>node.scrollWidth>node.clientWidth+2);
                        const overflow=[...document.querySelectorAll('main *, .main-content *, .site-header *')]
                            .filter(node=>node.getBoundingClientRect().right>innerWidth+1 && !node.closest('.table-wrap,.profile-menu,[hidden], svg') && getComputedStyle(node).visibility==='visible')
                            .slice(0,6).map(node=>String(node.className||node.tagName).slice(0,90));
                        const boxA=box('.site-header__inner .brand-logo'),boxB=box('.header-actions');
                        return {pageWidth:document.documentElement.scrollWidth,overflow, h1:document.querySelectorAll('h1').length,
                            tables:tables.length, unfocusableTables:tables.filter(node=>node.tabIndex<0).length,
                            logoCollision:Boolean(boxA && boxB && boxA.right>boxB.left), hero:box('.hero'),
                            chatbot:box('#sneaker-chat-box'), chatToggle:box('#sneaker-chat-toggle'), bell:box('#notification-panel'),
                            table:box('.table-wrap'), empty:!!document.querySelector('.empty-state'), badAlts:[...document.images].filter(i=>!i.hasAttribute('alt')).length,
                            fieldsWithoutName:[...document.querySelectorAll('main input, .main-content input, main select, .main-content select, main textarea, .main-content textarea')]
                                .filter(x=>x.type!=='hidden'&&!(x.labels?.length||x.getAttribute('aria-label')||x.getAttribute('aria-labelledby'))).length};
                    });
                    const m=row.metrics;
                    if(m.pageWidth>width+1) row.issues.push('Tràn ngang toàn trang '+m.pageWidth+' px');
                    if(m.logoCollision) row.issues.push('Logo chạm dãy thao tác');
                    if(m.bell && (m.bell.left<0 || m.bell.right>width)) row.issues.push('Thông báo bị cắt mép');
                    if(m.chatbot && (m.chatbot.left<0 || m.chatbot.right>width || m.chatbot.top<0)) row.issues.push('Khung AI vượt viewport');
                    if(m.h1!==1) row.issues.push('Số lượng h1 '+m.h1);
                    if(m.badAlts) row.issues.push('Ảnh thiếu alt '+m.badAlts);
                    if(m.fieldsWithoutName) row.issues.push('Trường thiếu nhãn '+m.fieldsWithoutName);
                    if(m.unfocusableTables) row.issues.push('Bảng cuộn ngang thiếu điểm focus '+m.unfocusableTables);
                    if (id==='catalog-empty') assert.ok(m.empty);
                    if (id==='admin-order-cancelled') assert.equal(await page.locator('#open-status-modal').count(),0);
                }
            } catch(error) { row.issues.push(String(error.message).split('\n')[0]); }
            try {
                const file=id+'-'+width+'x'+height+'.jpg';
                await page.screenshot({path:path.join(shots,file),fullPage:!action,type:'jpeg',quality:77,animations:'disabled',timeout:12000});
                row.screenshot=phase+'/'+file;
            } catch(error) { row.issues.push('Ảnh: '+String(error.message).split('\n')[0]); }
            row.issues.push(...new Set(row.console.map(x=>'Console: '+x)),...new Set(row.assets.map(x=>'Asset: '+x)));
            row.status=row.issues.length ? 'Không đạt' : 'Đạt';
            results.push(row);
            await fs.writeFile(path.join(dir,phase+(screen ? '-retest-'+screen : '')+'.json'),JSON.stringify(results,null,2));
            await page.close();
        }
        console.log(JSON.stringify({phase,viewport:width+'×'+height,captures:results.length,issues:results.filter(r=>r.status!=='Đạt').length}));
    }
} finally { await browser.close(); }
