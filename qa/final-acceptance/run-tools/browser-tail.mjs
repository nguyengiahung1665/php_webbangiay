import assert from 'node:assert/strict';
import { chromium,browserOptions,base,check,signIn,php,sql,fixtures,qaId,live,newReq,pathOnly } from './shared.mjs';

const helper='qa/final-acceptance/run-tools/fixture.php';
const browser=await chromium.launch(browserOptions);
const sku='/san-pham/qa-final-sku-price';
const guests=['GUEST'], customer=['CUSTOMER_A'];
const admin=['ADMIN'], multi=['GUEST','CUSTOMER_A','ADMIN'];
const mobile=[[390,844],[320,568]], desktop=[1440,900];
const options=actors=>({actors,tool:'Playwright Chromium + Laravel HTTP + MySQL QA'});
const ok=async locator=>{await locator.waitFor({state:'visible',timeout:4500});assert.equal(await locator.isVisible(),true)};
const widthOK=async page=>assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),true);
async function withPage(size, role, action, account) {
    const context=await browser.newContext({viewport:{width:size[0],height:size[1]},baseURL:base});
    try{
        if(role!=='GUEST')await signIn(context.request,role,account);
        const page=await context.newPage();
        page.setDefaultTimeout(5000);
        await action(page,context);
    }finally{await context.close()}
}
async function open(page,url){const r=await page.goto(url,{waitUntil:'load'});assert.equal(r.status(),200);return r;}
const productPath=slug=>'/san-pham/'+slug;
const roleName=(role)=>php(helper,'user',role);

try{
    if(!process.argv[2]) await check('browser-tail','FA-008','Click mở, đóng và chọn Tất cả sản phẩm tại 390×844 và 320×568',async seen=>{
        seen.sizes=[];
        for(const size of mobile)await withPage(size,'GUEST',async page=>{
            await open(page,'/'); const toggle=page.locator('[data-mobile-menu-toggle]'); const nav=page.locator('[data-mobile-menu]');
            await toggle.click(); await ok(nav); assert.equal(await toggle.getAttribute('aria-expanded'),'true');
            await nav.locator('[data-mobile-menu-close]').click();
            await nav.waitFor({state:'hidden'});
            await toggle.click(); await nav.getByRole('link',{name:'Tất cả sản phẩm',exact:true}).click();
            await page.waitForURL('**/san-pham'); await widthOK(page);seen.sizes.push(size.join('x'));
        });
    },options(guests));
    if(!process.argv[2]) await check('browser-tail','FA-009','Mở tìm kiếm, nhập tên fixture và nhấn Tìm trên mobile; kiểm thẻ sản phẩm và từ khóa giữ nguyên',async seen=>{
        const p=php(helper,'catalog','1').products[0];const keyword=p.slug.split('-')[2];
        for(const size of mobile)await withPage(size,'GUEST',async page=>{
            await open(page,'/'); await page.locator('[data-mobile-search-toggle]').click();
            const form=page.locator('[data-mobile-search]');
            await ok(form.locator('input[type=search]'));await form.locator('input').fill(keyword);await ok(form.getByRole('button',{name:'Tìm',exact:true}));
            await form.getByRole('button',{name:'Tìm',exact:true}).click();await page.waitForURL('**/san-pham?search='+keyword);
            assert.ok(await page.locator('a.product-card__image-link[href$="'+productPath(p.slug)+'"]').count()>0);
            assert.equal(await form.locator('input').inputValue(),keyword);await widthOK(page);
        });seen.slug=p.slug;seen.viewports=mobile;
    },options(guests));
    if(!process.argv[2]) await check('browser-tail','FA-010','Mở header và menu tài khoản trong ba cookie jar độc lập; đối chiếu liên kết theo vai trò',async seen=>{
        seen.roles={};
        for(const role of multi)await withPage(desktop,role,async page=>{
            await open(page,'/');
            if(role==='GUEST'){const link=page.locator('header a.header-login');await ok(link);assert.ok((await link.getAttribute('href')).endsWith('/dang-nhap'));seen.roles[role]='login';return}
            await page.locator('.account-menu__trigger').click();const panel=page.locator('.account-menu__panel');
            await ok(panel.getByRole('link',{name:'Thông tin tài khoản'}));await ok(panel.getByRole('link',{name:'Đơn hàng của tôi'}));
            const adminLink=await panel.getByRole('link',{name:'Quản trị cửa hàng'}).count();assert.equal(adminLink,role==='ADMIN'?1:0);
            seen.roles[role]={profile:true,orders:true,adminLink};
        },role==='GUEST'?undefined:roleName(role));
    },options(multi));
    if(!process.argv[2]) for(const [id,kind] of [['FA-019','register'],['FA-023','reset']])await check('browser-tail',id,'Điều hướng thật từ liên kết, cuộn kiểm field/nút và hiển thị form ở desktop/mobile',async seen=>{
        seen.sizes=[];
        for(const size of [desktop,...mobile])await withPage(size,'GUEST',async page=>{
            if(kind==='register'){
                await open(page,'/dang-ky');const form=page.locator('form').filter({has:page.locator('input[name=password_confirmation]')});
                for(const name of ['name','email','password','password_confirmation'])await ok(form.locator('input[name='+name+']'));
                await form.locator('button[type=submit]').scrollIntoViewIfNeeded();await ok(form.locator('button[type=submit]'));await widthOK(page);
                const back=page.locator('a[href$="/dang-nhap"]').filter({hasText:'Đăng nhập'}).last(); await back.click();await page.waitForURL('**/dang-nhap');
            }else{
                await open(page,'/dang-nhap'); await page.getByRole('link',{name:/Quên mật khẩu/}).click();await page.waitForURL('**/quen-mat-khau');
                const form=page.locator('form').filter({has:page.locator('input[name=email]')});
                await ok(form.locator('label[for=email]'));await ok(form.locator('input[type=email]'));await ok(form.locator('button[type=submit]'));
                await form.locator('button[type=submit]').click();await ok(form.locator('[data-error-for=email]'));await widthOK(page);
            }
            seen.sizes.push(size.join('x'));
        });
    },options(guests));
    await check('browser-tail','FA-037','Mở PDP công khai, bấm ảnh phụ, cuộn tới mô tả/đánh giá và xác minh nhóm liên quan loại chính sản phẩm',async seen=>{
        for(const size of [desktop,mobile[0]])await withPage(size,'GUEST',async page=>{
            await open(page,sku);const img=page.locator('#main-product-image');await ok(img);
            assert.ok((await img.getAttribute('src')).includes('qa-final-main'));
            const next=page.locator('[data-gallery-thumb]').nth(1);
            const href=await next.getAttribute('data-src');await next.click();assert.equal(await img.getAttribute('src'),href);
            await page.waitForFunction(()=>document.getElementById('main-product-image').naturalWidth>0);
            await ok(page.locator('h1'));await ok(page.locator('#selected-variant-price'));await ok(page.locator('#reviews h2').first());
            const related=page.locator('section').filter({has:page.getByRole('heading',{name:'Sản phẩm liên quan'})});
            await related.scrollIntoViewIfNeeded();assert.ok(await related.locator('a.product-card__image-link').count()>0);
            assert.equal(await related.locator('a.product-card__image-link[href$="'+sku+'"]').count(),0);
            seen.galleryPath=new URL(href).pathname;seen.related=await related.locator('a.product-card__image-link').count();
            const description=sql("SELECT description FROM products WHERE slug='qa-final-sku-price'");
            assert.ok(description&&await page.locator('main').getByText(description,{exact:false}).count()>0);
        });
    },options(guests));
    const empty=roleName('CUSTOMER_A');
    sql('DELETE FROM orders WHERE user_id='+empty.id);
    for(const [id,url,re] of [
        ['FA-042','/gio-hang',/trống/i], ['FA-062','/don-hang',/chưa có đơn/i], ['FA-065','/yeu-thich',/chưa có|trống/i],
    ])if(!process.argv[2]||id==='FA-042')await check('browser-tail',id,'Tạo tài khoản QA không có lịch sử/giỏ/yêu thích; mở trạng thái rỗng và thử lối mua sắm nếu hiển thị',async seen=>{
        for(const size of [desktop,mobile[0]])await withPage(size,'CUSTOMER_A',async page=>{
            await open(page,url);const region=page.locator('main .empty-state');await ok(region);assert.ok(re.test(await region.innerText()));
            const link=region.locator('a[href$="/san-pham"]');
            if(id!=='FA-062')assert.equal(await link.count(),1);
            if(await link.count()){await link.click();await page.waitForURL('**/san-pham')}
            await widthOK(page);seen[size.join('x')]={hadCTA:await link.count()>0||new URL(page.url()).pathname==='/san-pham'};
        },empty);
        if(id==='FA-042')assert.equal(Number(sql('SELECT COUNT(*) FROM cart_items WHERE user_id='+empty.id)),0);
    },options(customer));
    if(!process.argv[2]) await check('browser-tail','FA-066','Từ thẻ danh sách nhấn tim, kiểm trạng thái PDP, số thẻ wishlist sau reload và một bản ghi MySQL',async seen=>{
        const fixture=php(helper,'catalog','1').products[0];const who=roleName('CUSTOMER_A');
        await withPage(mobile[0],'CUSTOMER_A',async page=>{
            await open(page,'/san-pham?search='+fixture.slug.split('-')[2]);const card=page.locator('.product-card').filter({has:page.locator('a.product-card__image-link[href$="/'+fixture.slug+'"]')});
            const button=card.locator('form[data-wishlist-form] button');assert.equal(await button.getAttribute('aria-pressed'),'false');
            const toggled=page.waitForResponse(r=>r.url().includes('/yeu-thich/toggle/')&&r.request().method()==='POST');
            await button.click();assert.equal((await toggled).status(),200);await card.locator('button[aria-pressed=true]').waitFor();
            await card.locator('a.product-card__image-link').click();await page.waitForURL('**/'+fixture.slug);
            assert.equal(await page.locator('button[form=product-wishlist-form]').getAttribute('aria-pressed'),'true');
            const wishlist=()=>page.locator('main a.product-card__image-link[href$="/'+fixture.slug+'"]').count();
            await open(page,'/yeu-thich');assert.equal(await wishlist(),1);await page.reload();assert.equal(await wishlist(),1);
            seen.mySqlEntries=Number(sql('SELECT COUNT(*) FROM wishlists WHERE user_id='+who.id+' AND product_id='+fixture.id));assert.equal(seen.mySqlEntries,1);
        },who);
    },options(customer));
    if(!process.argv[2]) await check('browser-tail','FA-069','So số sao/điểm/nội dung giữa trang công khai với MySQL, sau đó mở PDP fixture mới không có đánh giá',async seen=>{
        const p=php(helper,'catalog','1').products[0];
        await withPage(desktop,'GUEST',async page=>{
            await open(page,sku);const reviews=page.locator('#reviews');await reviews.scrollIntoViewIfNeeded();
            const rows=sql("SELECT rating,comment FROM reviews r JOIN products p ON p.id=r.product_id WHERE p.slug='qa-final-sku-price' AND comment IS NOT NULL").split('\n').map(x=>x.split('\t'));
            assert.ok(rows.length>0);const [rating,comment]=rows[0];
            const review=reviews.locator('.review-card').filter({hasText:comment});await ok(review.locator('.comment'));
            assert.ok((await review.locator('.stars').getAttribute('aria-label')).startsWith(rating+' '));
            assert.ok(Number(await reviews.locator('.review-score').innerText())>0);
            await open(page,productPath(p.slug));await ok(page.locator('#reviews .empty-state'));seen.rating=Number(rating);seen.empty=true;
        });
    },options(guests));
    const profile=roleName('CUSTOMER_A');
    if(!process.argv[2]) await check('browser-tail','FA-074','Mở hồ sơ cùng tài khoản tại desktop/390, đối chiếu dữ liệu có sẵn và tab mật khẩu tách khỏi hồ sơ cá nhân',async seen=>{
        for(const size of [desktop,mobile[0]])await withPage(size,'CUSTOMER_A',async page=>{
            await open(page,'/thong-tin');const area=page.locator('[data-profile-section=personal]');
            for(const field of ['#name','#phone','#province_code','#ward_code','#address_detail','input[name=gender]:checked'])await ok(area.locator(field));
            assert.equal(await area.locator('#name').inputValue(),'QA CUSTOMER_A');assert.equal((await area.locator('#phone').inputValue()).length,10);
            await page.locator('[data-profile-tab=password]').click();await ok(page.locator('[data-profile-section=password]'));assert.equal(await area.isVisible(),false);
            await widthOK(page);
        },profile);seen.viewports=[desktop,mobile[0]];
    },options(customer));
    if(!process.argv[2]) await check('browser-tail','FA-077','Chọn tỉnh/phường rồi đổi tỉnh, lưu cặp mới; tải lại và đối chiếu đúng cặp MySQL',async seen=>{
        await withPage(desktop,'CUSTOMER_A',async page=>{
            await open(page,'/thong-tin');const province=page.locator('#province_code'), ward=page.locator('#ward_code');
            await page.waitForFunction(()=>document.querySelector('#province_code').options.length>2);
            const ps=await province.locator('option').evaluateAll(nodes=>nodes.map(n=>n.value).filter(Boolean).slice(0,2));
            const pick=async () => {await page.waitForFunction(()=>!document.querySelector('#ward_code').disabled&&document.querySelector('#ward_code').options.length>1);const v=await ward.locator('option').nth(1).getAttribute('value');await ward.selectOption(v);return v;};
            await province.selectOption(ps[0]);const old=await pick();await province.selectOption(ps[1]);
            assert.equal(await ward.inputValue(),'');const fresh=await pick();assert.notEqual(fresh,old);await page.locator('#address_detail').fill('QA structured address');
            const post=page.waitForResponse(r=>r.url().endsWith('/thong-tin')&&r.request().method()==='POST');
            await page.locator('[data-profile-section=personal] button[type=submit]').click();assert.equal((await post).status(),302);
            await page.waitForLoadState('load');await page.reload();await page.waitForFunction(()=>document.querySelector('#ward_code').value!=='');
            assert.equal(await province.inputValue(),ps[1]);assert.equal(await ward.inputValue(),fresh);
            assert.equal(sql('SELECT province_code,ward_code FROM users WHERE id='+profile.id),ps[1]+'\t'+fresh);seen.persisted=true;
        },profile);
    },options(customer));
    if(!process.argv[2]) await check('browser-tail','FA-079','Mở tab đổi mật khẩu trên desktop và 390; đi qua ba input và nút submit bằng Tab',async seen=>{
        seen.tabOrder=[];
        for(const size of [desktop,mobile[0]])await withPage(size,'CUSTOMER_A',async page=>{
            await open(page,'/thong-tin');await page.locator('[data-profile-tab=password]').click();const area=page.locator('[data-profile-section=password]');
            const fields=['current_password','new_password','new_password_confirmation'];const order=[];
            await area.locator('#'+fields[0]).focus();
            for(const id of fields){assert.equal(await page.evaluate(()=>document.activeElement.id),id);assert.equal(await area.locator('#'+id).getAttribute('type'),'password');order.push(id);await page.keyboard.press('Tab')}
            assert.equal(await area.locator('button[type=submit]').evaluate(b=>document.activeElement===b&&!b.disabled),true);seen.tabOrder.push(order);
        },profile);
    },options(customer));
    const manager=roleName('ADMIN');
    if(!process.argv[2]) await check('browser-tail','FA-091','Click tất cả module sidebar admin ở desktop/mobile, đo active link và thao tác về shop',async seen=>{
        seen.modules={};
        for(const size of [desktop,mobile[0]])await withPage(size,'ADMIN',async page=>{
            await open(page,'/admin');const sidebar=page.locator('.sidebar nav');
            const hrefs=['/admin','/admin/san-pham','/admin/danh-muc','/admin/thuong-hieu','/admin/don-hang','/admin/nguoi-dung'];let checked=0;
            for(const u of hrefs){const link=sidebar.locator('a[href$="'+u+'"]');await link.click();await page.waitForURL('**'+u);assert.equal(await link.evaluate(n=>n.classList.contains('active')),true);await ok(page.locator('.topbar h1'));await widthOK(page);checked++}
            await sidebar.getByRole('link',{name:'Về cửa hàng'}).click();await page.waitForURL(base+'/');seen.modules[size.join('x')]=checked;
        },manager);
    },options(admin));
    if(!process.argv[2]) await check('browser-tail','FA-128','Tạo hai tài khoản mới, kiểm từng hàng và cột vai trò bảng admin trên desktop/mobile',async seen=>{
        const listingAdmin=roleName('ADMIN'), member=roleName('CUSTOMER_A');
        for(const size of [desktop,mobile[0]])await withPage(size,'ADMIN',async page=>{
            await open(page,'/admin/nguoi-dung');
            for(const [fixture,expect] of [[listingAdmin,/admin/i],[member,/user|khách/i]]){
                const row=page.locator('table tbody tr').filter({hasText:fixture.email});await ok(row);assert.equal(await row.count(),1);
                assert.ok(expect.test(await row.innerText()));assert.ok(!(await row.innerText()).includes(fixture.password));
                assert.equal(await row.locator('a[href*="/sua"], form[action*="/xoa"]').count(),0);
            }
            assert.equal(await page.locator('table').getByRole('columnheader',{name:/mật khẩu/i}).count(),0);await widthOK(page);
        },listingAdmin);seen.roles=['ADMIN','CUSTOMER_A'];
    },options(admin));
    if(!process.argv[2]) await check('browser-tail','FA-161','GET trang public, /login và các asset từ HTML trên 8000 và QA; chỉ đọc',async seen=>{
        const ctx=await newReq();
        try{
            seen.servers={};
            for(const address of [live,base]){
                const urls=['/','/dang-nhap','/san-pham','/login'];
                const res=await Promise.all(urls.map(url=>ctx.get(address+url,{maxRedirects:0})));
                assert.deepEqual(res.map(r=>r.status()),[200,200,200,404]);
                const html=await res[0].text();
                const assets=[...new Set(Array.from(html.matchAll(/(?:src|href)="([^"]+\/build\/assets\/[^"]+\.(?:css|js))"/g),m=>m[1]))];
                assert.ok(assets.length>=2);const found=[];
                for(const uri of assets){const u=new URL(uri,address);const r=await ctx.get(address+u.pathname);const mime=r.headers()['content-type'];assert.equal(r.status(),200);assert.ok(u.pathname.endsWith('.css')?/css/.test(mime):/javascript/.test(mime));found.push(mime)}
                seen.servers[address]={status:res.map(r=>r.status()),mime:found};
            }
        }finally{await ctx.dispose()}
    },options(guests));
    await check('browser-tail','FA-194','So ảnh guest/khách đăng nhập; chặn riêng HTTP ảnh fixture trong Chromium, kiểm fallback và click thẻ mở đúng PDP',async seen=>{
        const role=roleName('CUSTOMER_A');const basename='qa-final-main.jpg';const uri=sku;
        const show=page=>page.locator('a.product-card__image-link[href$="'+uri+'"]').first();
        const view='/san-pham?search=sku-price';
        const paths=[];
        for(const actor of ['GUEST','CUSTOMER_A'])await withPage(desktop,actor,async(page,context)=>{
            await open(page,view);const link=show(page);await ok(link);const cardImg=link.locator('img');
            const raw=await cardImg.getAttribute('src');assert.ok(raw.includes(basename));paths.push(new URL(raw).pathname);
            if(actor!=='GUEST')return;
            let hits=0;
            await context.route('**/storage/products/'+basename,async route=>{hits++;await route.abort('failed')});
            await page.reload({waitUntil:'load'});
            await page.waitForFunction(img=>Array.from(document.images).some(i=>i.closest('a')?.href.endsWith(img)&&i.src.endsWith('product-placeholder.svg')&&i.complete&&i.naturalWidth>0),uri);
            assert.ok(hits>0&&hits<12);await show(page).click();await page.waitForURL('**'+uri);
            const next=page.locator('[data-gallery-thumb]').nth(1);const nextSrc=await next.getAttribute('data-src');await next.click();
            assert.equal(await page.locator('#main-product-image').getAttribute('src'),nextSrc);seen.blockedRequests=hits;
        },actor==='GUEST'?undefined:role);assert.equal(paths[0],paths[1]);seen.paths=paths;
    },options(['GUEST','CUSTOMER_A']));
}finally{await browser.close();}
