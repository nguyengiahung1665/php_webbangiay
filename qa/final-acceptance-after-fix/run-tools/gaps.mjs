import assert from 'node:assert/strict';
import path from 'node:path';
import { randomBytes } from 'node:crypto';
import {execFileSync} from 'node:child_process';
import {base,check,php,sql,sqlQuote,chromium,browserOptions,newReq,signIn,csrf,htmlForm,fixtures as f,argv,runtime} from './shared.mjs';
const helper='qa/final-acceptance-after-fix/run-tools/fixture.php';
const browser=await chromium.launch(browserOptions),requests=[];
const scope=(...actors)=>({actors,tool:'Playwright Chromium & MySQL QA'});
const selected=new Set(process.argv.slice(2));
const doCase=(id,steps,run,options)=>selected.size&&!selected.has(id)?Promise.resolve():check('gaps',id,steps,run,options);
const views=[[1440,900],[390,844],[320,568]];
const req=async()=>{const c=await newReq();requests.push(c);return c;};
async function pageTest(w,h,role,work){
    const c=await browser.newContext({baseURL:base,viewport:{width:w,height:h}});
    try{
        const account=role==='GUEST'?null:php(helper,'user',role);
        if(account)await signIn(c.request,role,account);
        const p=await c.newPage();
        await work(p,c,account);
    }finally{await c.close();}
}
function artisan(...args){return execFileSync('php',[path.join(runtime,'artisan-qa.php'),...args],{...argv,timeout:16000});}
try{
    await doCase('FA-005','Vô hiệu hóa tạm dữ liệu sản phẩm active trong schema QA; mở trang chủ, kiểm empty state và điều hướng, phục hồi fixture',async seen=>{
        const ids=sql('SELECT id FROM products WHERE status=1 AND deleted_at IS NULL').split(/\r?\n/).map(Number);
        assert.ok(ids.length>0&&ids.every(Number.isSafeInteger));
        sql('UPDATE products SET status=0 WHERE id IN ('+ids.join(',')+')');
        try{
            artisan('cache:clear','--no-interaction','--no-ansi');
            await pageTest(390,844,'GUEST',async p=>{
                assert.equal((await p.goto('/')).status(),200);
                assert.ok(await p.getByText(/Sản phẩm đang được cập nhật/i).count()>0);
                await p.locator('[data-mobile-menu-toggle]').click();
                assert.ok(await p.locator('#mobile-navigation').isVisible());
                assert.ok(await p.evaluate(()=>document.body.scrollWidth<=innerWidth+1));
                seen.emptyState=true;seen.mobileNavigation=true;
            });
        }finally{
            sql('UPDATE products SET status=1 WHERE id IN ('+ids.join(',')+')');
            artisan('cache:clear','--no-interaction','--no-ansi');
        }
        assert.equal(Number(sql('SELECT COUNT(*) FROM products WHERE status=1 AND id IN ('+ids.join(',')+')')),ids.length);
        seen.restored=ids.length;
    },scope('GUEST','OPS_QA'));

    await doCase('FA-012','Dùng Tab điều khiển form đăng nhập và nút/header, hiển thị toast, đo không tràn trang tại ba viewport',async seen=>{
        seen.sizes=[];
        for(const [w,h] of views)await pageTest(w,h,'GUEST',async p=>{
            await p.goto('/dang-nhap',{waitUntil:'load'});
            const first=p.locator('input[name=email]');
            await first.focus();
            assert.equal(await p.evaluate(()=>document.activeElement.name),'email');
            await p.keyboard.press('Tab');
            assert.equal(await p.evaluate(()=>document.activeElement.name),'password');
            await p.evaluate(()=>window.Toast?.show('Thông báo QA điều hướng', 'success'));
            const message=p.getByText('Thông báo QA điều hướng',{exact:true});
            await message.waitFor({state:'visible'});
            assert.ok(await p.evaluate(()=>document.body.scrollWidth<=innerWidth+1));
            seen.sizes.push([w,h]);
        });
    },scope('GUEST'));
    await doCase('FA-020','Đăng ký tài khoản mới trên browser QA; kiểm về trang chủ, vùng tài khoản và lưu user',async seen=>{
        await pageTest(1440,900,'GUEST',async(p,c)=>{
            await p.goto('/dang-ky',{waitUntil:'load'});
            const stamp=randomBytes(6).toString('hex'), email='new-'+stamp+'@sneakershop.test', secret=randomBytes(14).toString('hex');
            const name='QA register '+stamp;
            await p.locator('[name=name]').fill(name);
            await p.locator('[name=email]').fill(email);
            await p.locator('[name=password]').fill(secret);
            await p.locator('[name=password_confirmation]').fill(secret);
            const posting=p.waitForResponse(r=>r.url().endsWith('/dang-ky')&&r.request().method()==='POST');
            await p.locator('form[action$="/dang-ky"] button[type=submit]').click();
            assert.equal((await posting).status(),302);
            await p.waitForURL(base+'/');
            assert.ok((await p.locator('.account-menu').innerText()).includes(name));
            assert.equal(sql('SELECT COUNT(*) FROM users WHERE email='+sqlQuote(email)+' AND is_admin=0'),'1');
            seen.home=true;seen.authenticated=true;
        });
    },scope('GUEST'));
    await doCase('FA-041','GET PDP ẩn và slug không tồn tại, so status và bảo mật nội dung',async seen=>{
        const c=await req();
        const products=[f.products.hidden.slug,'qa-fix-missing-product'];
        seen.responses=[];
        for(const slug of products){
            const r=await c.get('/san-pham/'+slug,{maxRedirects:0});
            assert.equal(r.status(),404);
            const html=await r.text();assert.ok(!/SQLSTATE|stack trace|APP_KEY/.test(html));
            assert.ok(!html.includes('QA Final hidden'));
            seen.responses.push([slug,r.status()]);
        }
    },scope('GUEST'));
    await doCase('FA-051','Khách A mở checkout thật với mỗi viewport, kiểm trường, phí và nhánh COD',async seen=>{
        seen.views=[];
        for(const [w,h] of views)await pageTest(w,h,'CUSTOMER_A',async(p,c,a)=>{
            const product=php(helper,'catalog','1').products[0];
            const csrfToken=await csrf(c.request,'/');
            assert.equal((await c.request.post('/gio-hang/them',htmlForm(csrfToken,{product_id:product.id,product_variant_id:product.variant,quantity:1}))).status(),302);
            assert.equal((await p.goto('/dat-hang',{waitUntil:'load'})).status(),200);
            for(const field of ['full_name','phone','province_code','ward_code','address_detail','note']){
                assert.ok(await p.locator('[name='+field+']').isVisible());
            }
            const text=await p.locator('main').innerText();
            assert.match(text,/COD|khi nhận hàng/);assert.match(text,/650[,.]000/);
            assert.equal(await p.locator('input[name=payment_method]').count(),0);
            seen.views.push([w,h]);
        });
    },scope('CUSTOMER_A'));
    await doCase('FA-076','Gửi sửa hồ sơ rỗng hoặc sai tỉnh/phường, xác minh trả validation và dữ liệu hồ sơ không đổi',async seen=>{
        const a=php(helper,'user','CUSTOMER_A'),c=await req();
        const token=await signIn(c,'CUSTOMER_A',a);
        const read=()=>sql('SELECT name,phone,province_code,ward_code,address_detail FROM users WHERE id='+a.id);
        const previous=read();
        const results=[];
        for(const body of [{},{name:'QA profile',phone:'0900000099',gender:'other',province_code:'ZZQA',ward_code:'QAZZ',address_detail:'QA synthetic'}]){
            const r=await c.post('/thong-tin',{...htmlForm(token,body),headers:{Accept:'application/json'}});
            assert.equal(r.status(),422);
            const errors=Object.keys((await r.json()).errors);
            assert.ok(body.name?errors.includes('province_code')||errors.includes('ward_code'):errors.includes('name'));
            results.push(errors);
        }
        assert.equal(previous,read());seen.fields=results;seen.preserved=true;
    },scope('CUSTOMER_A'));
    await doCase('FA-218','Chạy Laravel inspire trên CLI bootstrap bảo vệ schema, đọc exit 0 và output',async seen=>{
        const message=artisan('inspire','--no-ansi').trim();
        assert.ok(message.length>=6);seen.exit=0;seen.messageLength=message.length;
    },scope('OPS_QA'));
    await doCase('FA-223','Bấm mailto/tel dựa trên sự kiện Chromium CDP, xác nhận URL không đổi và không có yêu cầu ghi từ tab',async seen=>{
        await pageTest(1440,900,'GUEST',async(p,c)=>{
            const dev=await c.newCDPSession(p);await dev.send('Page.enable');
            const protocols=[],writes=[];
            p.on('request',r=>{if(['POST','PUT','PATCH','DELETE'].includes(r.method())) writes.push(r.method());});
            dev.on('Page.frameRequestedNavigation',event=>{const n=new URL(event.url);if(['mailto:','tel:'].includes(n.protocol))protocols.push([n.protocol,event.reason]);});
            await p.goto('/',{waitUntil:'load'});
            const mailLink=p.getByRole('link',{name:'Đăng ký nhận tin',exact:true});
            const target=new URL(await mailLink.getAttribute('href'));
            assert.equal(target.protocol,'mailto:');assert.ok(target.pathname.length>4);
            assert.equal(target.searchParams.get('subject'),'Đăng ký nhận tin SneakerShop');
            await mailLink.click();
            const tel=p.locator('footer a[href^="tel:"]');assert.equal(await tel.getAttribute('href'),'tel:0987654321');await tel.click();
            for(let i=0;protocols.length<2&&i<20;i++)await new Promise(r=>setTimeout(r,100));
            assert.deepEqual(protocols,[['mailto:','anchorClick'],['tel:','anchorClick']]);
            assert.deepEqual(writes,[]);assert.equal(p.url(),base+'/');
            seen.protocols=protocols;seen.targetConfigured=true;seen.unchanged=true;seen.requestsThatModify=[];
        });
    },scope('GUEST'));
}finally{await browser.close();for(const c of requests)await c.dispose();}
