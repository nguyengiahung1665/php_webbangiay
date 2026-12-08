import assert from 'node:assert/strict';
import path from 'node:path';
import fs from 'node:fs/promises';
import { php, chromium, base, vp, runtime, browserOptions, fixtures as f, credentials, output, check, clean, signIn, sql, csrf, htmlForm, mail, Missing } from './shared.mjs';

const browser=await chromium.launch(browserOptions);
const A='CUSTOMER_A', B='CUSTOMER_B', D='ADMIN', G='GUEST';
const prod='/san-pham/'+f.products['sku-price'].slug;
const reviewed='/san-pham/'+f.products['reviewed'].slug;
const ca='/danh-muc/qa-final-cat-running', br='/thuong-hieu/qa-final-brand-running';
const adminProduct='/admin/san-pham/'+f.products['sku-price'].id+'/sua';
const adminOrder='/admin/don-hang/'+f.orders['PENDING-A'];
const category=Number(sql("SELECT id FROM categories WHERE slug='qa-final-cat-running'"));
const brand=Number(sql("SELECT id FROM brands WHERE slug='qa-final-brand-running'"));
const orders={[A]:f.orders['PENDING-A'],[B]:f.orders['PENDING-B']};
const plan=[
    [1,[G],'/','.hero, h1', 'home'],
    [2,[G,A],'/san-pham','.product-grid, .catalog-results','catalog'],
    [3,[G],'/san-pham?sale=1','.product-card','sale'],
    [4,[G],'/san-pham?featured=1','.product-card','featured'],
    [5,[G,A],'/san-pham?search=sku-price','.catalog-results','search'],
    [6,[G],ca,'.product-card','category'],
    [7,[G],br,'.product-card','brand'],
    [8,[G],'/san-pham','[data-catalog-filters]','filter'],
    [9,[G,A],prod,'#main-product-image','pdp'],
    [10,[G,A,B],reviewed,'#reviews','reviews'],
    [11,[G,A,D],'/','header .brand-logo','nav'],
    [12,[G],'/','#sneaker-chat-toggle','chat'],
    [13,[G],'/dang-nhap','input[name=email], input[name=password]','login'],
    [14,[G],'/dang-ky','input[name=name]','register'],
    [15,[G],'/quen-mat-khau','input[name=email]','forgot'],
    [16,[G],'/dat-lai-mat-khau/qa-ui-local-form?email=qa-interface%40qa.test','input[name=token]','reset'],
    [17,[G,A],'/qa-final-page-does-not-exist','body','404'],
    [18,[A],'/thong-tin','body','419'],
    [19,[D],'/admin/danh-muc/tao','body','500'],
    [20,[A,B],'/thong-tin','#province_code','profile'],
    [21,[A],'/thong-tin','[name=current_password]','password'],
    [22,[A,B],'/yeu-thich','main','wish'],
    [23,[A,B],'/gio-hang','main','cart'],
    [24,[A,B],'/dat-hang','#checkout-form','checkout'],
    [25,[A],'/dat-hang/thanh-cong/'+orders[A],'main','thanks'],
    [26,[A,B],'/don-hang','main','orderlist'],
    [27,[A,B],null,'main','order'],
    [28,[D],'/admin','canvas','dash'],
    [29,[D],'/admin/san-pham','table','adminlist'],
    [30,[D],'/admin/san-pham/tao','form input[name=name]','adminform'],
    [31,[D],adminProduct,'form input[name=name]','editform'],
    [32,[D],adminProduct,'input[name$="[sku]"]','skus'],
    [33,[D],adminProduct,'input[type=file]','media'],
    [34,[D],'/admin/danh-muc','table','adminlist'],
    [35,[D],'/admin/danh-muc/tao','form input[name=name]','adminform'],
    [36,[D],'/admin/danh-muc/'+category+'/sua','form input[name=name]','editform'],
    [37,[D],'/admin/thuong-hieu','table','adminlist'],
    [38,[D],'/admin/thuong-hieu/tao','form input[name=name]','adminform'],
    [39,[D],'/admin/thuong-hieu/'+brand+'/sua','form input[name=name]','editform'],
    [40,[D],'/admin/don-hang','select[name=status]','adminorders'],
    [41,[D],adminOrder,'table','adminorder'],
    [42,[D],adminOrder,'#open-status-modal','modal'],
    [43,[D],'/admin/nguoi-dung','table','users'],
    [44,[D],'/admin','#admin-notification-toggle, #notification-bell, [data-notification-toggle]','bell'],
    [45,[D],'/admin/san-pham','form[data-confirm]','confirm'],
    [46,[D],'/admin/san-pham/tao','[data-cancel-form]','dirty'],
    [47,[G,A,B,D],null,'#toast-container','toast'],
    [48,[G],null,'body','emailreset'],
    [49,[A],null,'body','emailplaced'],
    [50,[D],null,'body','emailstatus'],
];
const selection=process.argv[2]||'all';
const screens=plan.filter(row=>selection==='nav' ? row[0]===11 : selection==='admin' ? row[0]>=28&&row[0]<=46 : selection==='emails' ? row[0]>=48 : selection==='recheck' ? [11,15,21,47].includes(row[0]) : selection==='feature-recheck' ? row[0]===4 : selection==='image-recheck' ? [1,2,9,12,33].includes(row[0]) : row[0]<48);
const contextOptions=(width,height)=>({viewport:{width,height}, reducedMotion:'reduce'});
const sample=new Set([1,2,8,9,12,17,18,19,23,24,28,33,42,44]);
const px=(await fsModule()).join;
async function fsModule(){return path;}
const money=/<|₫|đ/;
async function text(p,re) { assert.match((await p.locator('body').innerText()).replace(/\s+/g,' '),re); }
async function visible(p,sel){ assert.ok(await p.locator(sel).first().isVisible(),'Không thấy '+sel); }
async function network(p,location) {
    const r=await p.goto(base+location,{waitUntil:'domcontentloaded',timeout:24000});
    return r.status();
}
async function mailArtifact(kind) {
    const r=await fetch(mail+'/api/v1/messages');
    if(!r.ok) throw new Missing('Mailpit HTTP '+r.status);
    const minTime = Date.parse((await fs.stat(path.join(runtime,'execution','migration.out'))).mtime.toISOString());
    const list=((await r.json()).messages||[]).filter(item=>Date.parse(item.Created||item.Received||'')>=minTime);
    const patterns={emailreset:/đặt lại mật khẩu/i,emailplaced:/xác nhận đơn hàng|đặt hàng thành công/i,emailstatus:/trạng thái đơn hàng|cập nhật đơn/i};
    const message=list.find(x=>patterns[kind].test(x.Subject||''));
    if(!message) throw new Missing('Chưa có email fixture thực tế cho '+kind);
    return await (await fetch(mail+'/api/v1/message/'+message.ID)).json();
}
async function ensureCart(role) {
    const id=f.accounts[role].id;
    const variant=f.variants['sku-price'].id;
    const product=f.products['sku-price'].id;
    sql('INSERT INTO cart_items (user_id,product_id,product_variant_id,quantity,created_at,updated_at) SELECT '+id+','+product+','+variant+',1,NOW(),NOW() WHERE NOT EXISTS(SELECT 1 FROM cart_items WHERE user_id='+id+')');
}
try {
    if(selection!=='emails') for(const actor of [A,B]) await ensureCart(actor);
    for(const [width,height] of vp) {
        const viewport=width+'×'+height;
        const userContexts={};
        for(const role of [G,A,B,D]) {
            if(!screens.some(s=>s[1].includes(role)))continue;
            const c=await browser.newContext(contextOptions(width,height));
            if(role!==G) {
                try { await signIn(c.request,role,role===D?php('qa/final-acceptance-after-fix/run-tools/fixture.php','user',D):undefined); } catch (error) { userContexts[role]={c,error}; continue; }
            }
            userContexts[role]={c};
        }
        for(const [index,roles,entry,selector,mode] of screens) {
            const id='FA-'+(223+index);
            for(const role of roles) {
                const {c,error}=userContexts[role];
                const page=await c.newPage();
                const issues=[],apiMiss=[];
                page.on('pageerror',err=>issues.push(err.message));
                page.on('response',res=>{
                    const u=new URL(res.url());
                    if(u.origin===base&&/^\/(build|images|storage)\//.test(u.pathname)&&res.status()>=400)apiMiss.push([u.pathname,res.status()]);
                });
                const snap='ui-'+id+'-'+width+'-'+role+'.png';
                const capture=async()=>{await page.screenshot({path:px(output,snap),animations:'disabled',timeout:6000});return 'evidence/'+snap;};
                await check(selection==='recheck'?'ui-recheck':selection==='image-recheck'?'ui-images':'ui',id,'Mở '+(entry||mode)+', chạy tương tác '+mode+', đo bố cục và thu console',async seen=>{
                    if(error) throw new Missing('Phiên QA không sẵn sàng: '+error.message);
                    const location=entry||(mode==='order'?'/don-hang/'+orders[role]:(mode==='toast'?(role===D?'/admin':'/'):'/'));
                    let http;
                    if(mode.startsWith('email')) {
                        const msg=await mailArtifact(mode);
                        http=200;
                        // Reset href is intentionally never included in archived browser material.
                        await page.setContent(msg.HTML,{waitUntil:'domcontentloaded'});
                        assert.ok((await page.locator('body').innerText()).trim().length>50);
                        if(mode==='emailreset') assert.ok(await page.locator('a[href*="dat-lai-mat-khau"]').count()>0);
                        if(mode==='emailplaced') await text(page,/đơn hàng|tổng/i);
                        if(mode==='emailstatus') await text(page,/trạng thái|xử lý|Hoàn thành/i);
                        seen.mailSubject=msg.Subject;
                    } else if(mode==='419'||mode==='500') {
                        let result;
                        if(mode==='419') {
                            result=await c.request.post(base+'/thong-tin',{form:{name:'QA UI'},maxRedirects:0});
                        } else {
                            result=await c.request.get('http://127.0.0.1:8140/__qa/error');
                        }
                        http=result.status();
                        const html=await result.text();
                        assert.doesNotMatch(html,/SQLSTATE|Stack trace|APP_KEY|DB_PASSWORD/i);
                        await page.setContent(html,{waitUntil:'domcontentloaded'});
                        await text(page,mode==='419'?/419|expired/i:/500|Server Error/i);
                    } else {
                        http=await network(page,location);
                    }
                    seen.http=http;
                    assert.equal(http,mode==='404'?404:mode==='419'?419:mode==='500'?500:200);
                    if(!['reset','media','bell','filter','password','toast','forgot'].includes(mode)) await visible(page,selector);
                    if(mode==='home') {await text(page,/BƯỚC RA|BỨT PHÁ/);assert.ok(await page.getByRole('link',{name:'Mua sắm ngay',exact:true}).first().isVisible());}
                    if(mode==='catalog') {await visible(page,'.product-card');await visible(page,'#catalog-sort');}
                    if(mode==='sale'){await text(page,/SALE/);assert.ok(await page.locator('.product-card .price-old').count()>0);}
                    if(mode==='featured') {
                        const rows=Number(sql('SELECT COUNT(*) FROM products WHERE status=1 AND featured=TRUE AND deleted_at IS NULL'));
                        seen.featuredCount=await page.locator('.product-card').count();
                        assert.equal(seen.featuredCount,Math.min(rows,12));
                    }
                    if(mode==='search') {
                        assert.ok(await page.locator('.product-card').count()>0);
                        assert.equal(await network(page,'/san-pham?search=qa-impossible-2468'),200);
                        await visible(page,'.empty-state');
                    }
                    if(mode==='category'||mode==='brand'){await visible(page,'.filter-link.is-active');assert.ok(await page.locator('.product-card').count()>0);}
                    if(mode==='filter'){
                        const opener=page.locator('[data-filter-open]');
                        if(await opener.isVisible()){
                            await opener.click();await visible(page,'[data-catalog-filters] input[name=min_price]');
                            await page.locator('[data-filter-close]').click();
                            assert.equal(await page.locator('[data-catalog-filters]').evaluate(x=>x.classList.contains('is-open')),false);
                        } else await visible(page,'[data-catalog-filters] input[name=min_price]');
                    }
                    if(mode==='pdp'){
                        const img=page.locator('#main-product-image');
                        const decoded=await img.evaluate(async image=>{await image.decode();return image.naturalWidth;});
                        assert.ok(decoded>0); seen.image=await img.getAttribute('src'); if(selection==='image-recheck')assert.match(seen.image,/qa-final-main/);
                        const thumb=page.locator('[data-gallery-thumb]').last();
                        await thumb.click();
                        assert.equal(await img.getAttribute('src'),await thumb.getAttribute('data-src'));
                        assert.ok(await page.locator('[data-size]').count()>0);
                    }
                    if(mode==='reviews'){
                        const form=page.locator('form[action$="/danh-gia"]');
                        assert.equal(await form.count(),role===A?1:0);
                        await text(page,/đánh giá/i);
                    }
                    if(mode==='nav'){ await page.waitForFunction(()=>typeof window.Toast?.show==='function');
                        assert.equal(new URL(await page.locator('header .brand-logo').getAttribute('href')).pathname,'/');
                        if(await page.locator('[data-mobile-menu-toggle]').isVisible()){
                            await page.locator('[data-mobile-menu-toggle]').click();
                            assert.deepEqual(await page.locator('#mobile-navigation nav a').allTextContents(),['Trang chủ','Sản phẩm','Sale']);
                            seen.mobile=await page.locator('#mobile-navigation').evaluate(el=>({display:getComputedStyle(el).display,hidden:el.hidden})); await visible(page,'#mobile-navigation');
                            await page.keyboard.press('Escape');
                            assert.equal(await page.locator('#mobile-navigation').isVisible(),false);
                            assert.equal(await page.evaluate(()=>document.activeElement.matches('[data-mobile-menu-toggle]')),true);
                            await page.locator('[data-mobile-menu-toggle]').click();
                            await page.locator('#mobile-navigation [data-mobile-menu-close]').click();
                        }else{
                            assert.deepEqual(await page.locator('.desktop-nav > a').allTextContents(),['Trang chủ','Sản phẩm','Sale']);
                            const trigger=page.locator('.nav-dropdown__trigger');
                            await trigger.focus(); seen.expanded=await trigger.getAttribute('aria-expanded'); await page.locator('.nav-dropdown__panel a').first().waitFor({state:'visible',timeout:3000}); await page.keyboard.press('Tab'); seen.tabTarget=await page.evaluate(()=>({tag:document.activeElement.tagName, link:document.activeElement.getAttribute('href')?.split('/').at(-1)??null}));
                            assert.ok(await page.evaluate(()=>!!document.activeElement.closest('.nav-dropdown__panel')),'Tab chưa đến liên kết thương hiệu');
                            await page.keyboard.press('Escape');
                            assert.equal(await trigger.getAttribute('aria-expanded'),'false');
                        }
                        assert.ok(await page.locator('footer a[href^="mailto:"]').count()>0);
                    }
                    if(mode==='chat'){
                        await page.locator('#sneaker-chat-toggle').click();await visible(page,'#sneaker-chat-box');
                        await page.locator('#sneaker-chat-close').click();assert.equal(await page.locator('#sneaker-chat-box').isVisible(),false);
                    }
                    if(mode==='login')await visible(page,'input[name=password]');
                    if(mode==='register')await visible(page,'input[name=password_confirmation]');
                    if(mode==='forgot')await visible(page,'main form button[type=submit]');
                    if(mode==='reset')assert.equal(await page.locator('input[name=token]').inputValue(),'qa-ui-local-form');
                    if(mode==='profile'){await visible(page,'#ward_code');await visible(page,'[name=address_detail]');}
                    if(mode==='password'){await page.locator('[data-profile-tab=password]').click();await visible(page,'[name=current_password]');assert.equal(await page.locator('[name=current_password]').getAttribute('type'),'password');}
                    if(mode==='wish')await visible(page,role===A?'.product-card':'.empty-state');
                    if(mode==='cart')await text(page,/giỏ hàng|tạm tính/i);
                    if(mode==='checkout'){await visible(page,'#province_code');await text(page,/COD|khi nhận hàng/i);}
                    if(mode==='thanks')await text(page,/QAF-PENDING-A/);
                    if(mode==='orderlist'||mode==='order')await text(page,role===A?/QAF-PENDING-A|QAF-PAGE-A-/:/QAF-PENDING-B/);
                    if(mode==='dash'){assert.ok(await page.locator('canvas').count()>=1);await text(page,/doanh thu/i);}
                    if(mode==='editform')assert.ok((await page.locator('input[name=name]').inputValue()).length>0);
                    if(mode==='skus')assert.ok(await page.locator('input[name$="[sku]"]').count()>=2);
                    if(mode==='media'){assert.ok(await page.locator('input[type=file]').count()>=2);assert.ok(await page.locator('input[name="delete_images[]"]').count()>0);}
                    if(mode==='adminorders')assert.equal(await page.locator('select[name=status] option').count(),5);
                    if(mode==='adminorder')await text(page,/QAF-PENDING-A/);
                    if(mode==='modal'){
                        const trigger=page.locator('#open-status-modal'); await trigger.click();
                        assert.equal(await page.getByRole('dialog',{name:'Cập nhật trạng thái'}).count(),1);
                        assert.equal(await page.evaluate(()=>document.activeElement.id),'status');
                        await page.keyboard.press('Escape');
                        assert.equal(await page.locator('#status-modal').isVisible(),false);
                        assert.equal(await page.evaluate(()=>document.activeElement.id),'open-status-modal');
                    }
                    if(mode==='users')await text(page,/ADMIN|Admin/);
                    if(mode==='bell'){
                        const toggle=page.locator('#admin-notifications button, #notification-bell, #notifications-toggle, button[aria-controls="notifications-panel"]').first();
                        assert.ok(await toggle.isVisible(),'Không thấy nút chuông admin');
                        await toggle.click();
                        assert.equal(await toggle.getAttribute('aria-expanded'),'true');
                    }
                    if(mode==='confirm'){
                        await page.locator('form[data-confirm] button[type=submit]').first().click();
                        await visible(page,'#confirm-modal [role=dialog]');
                        await page.keyboard.press('Escape');
                        assert.equal(await page.locator('#confirm-modal').isVisible(),false);
                    }
                    if(mode==='dirty'){
                        const form=page.locator('input[name=name]');await form.fill('QA draft interface');
                        await page.locator('[data-cancel-form]').click();await visible(page,'#confirm-modal');
                        await page.keyboard.press('Escape');
                        assert.equal(await form.inputValue(),'QA draft interface');
                    }
                    if(mode==='toast'){
                        await page.waitForFunction(()=>typeof window.Toast?.show==='function');
                        await page.evaluate(()=>window.Toast.show('QA feedback','success',10000));
                        await visible(page,'.app-toast');
                        await page.locator('.app-toast__close').last().click();
                    }
                    const dimensions=await page.evaluate(()=>({viewport:document.documentElement.clientWidth,document:document.documentElement.scrollWidth}));
                    seen.geometry=dimensions;
                    seen.console=issues;
                    seen.missingAssets=apiMiss;
                    assert.ok(dimensions.document<=dimensions.viewport+2,'Tràn ngang toàn trang '+JSON.stringify(dimensions));
                    assert.equal(issues.length,0,'Browser pageerror');
                    assert.equal(apiMiss.length,0,'Tài nguyên cục bộ lỗi');
                    if(sample.has(index)&&roles[0]===role)seen.capture=await capture();
                },{viewport,actors:[role],tool:'Playwright / Chromium',failureShot:index===16||index>=48?null:capture});
                await page.close();
            }
        }
        for(const v of Object.values(userContexts))await v.c.close();
    }
} finally {
    await browser.close();
}
