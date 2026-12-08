import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import {randomUUID} from 'node:crypto';
import {execFileSync} from 'node:child_process';
import {createRequire} from 'node:module';

const require = createRequire(import.meta.url);
const {chromium} = require('../node_modules/playwright');
const baseURL = 'http://127.0.0.1:8191';
const otherServer = 'http://127.0.0.1:8193';
const evidence = 'qa/upgrade/evidence';
const sqlClient = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe';
const baseArgs = ['--no-defaults','--no-login-paths','--protocol=TCP','--host=127.0.0.1','--port=3307','--user=root','-r','-N','-B'];
const sql = (query) => execFileSync(sqlClient,[...baseArgs,'--database=sneakershop_upgrade_http','-e',query],{encoding:'utf8',windowsHide:true}).trim();
assert.match(sql('SELECT @@datadir'), /[\\/]qa[\\/]mysql-data[\\/]$/i);
const [productId, variantId, productSlug] = sql('SELECT p.id,v.id,p.slug FROM products p JOIN product_variants v ON p.id=v.product_id WHERE p.status=1 AND v.status=1 AND p.deleted_at IS NULL AND v.deleted_at IS NULL AND v.stock>=10 LIMIT 1').split('\t');
assert.match(productId, /^\d+$/);
assert.match(variantId, /^\d+$/);

const report = [];
const browser = await chromium.launch({headless:true,
    executablePath:process.env.LOCALAPPDATA + '/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const context = async (viewport={width:390,height:844}) => browser.newContext({baseURL,viewport,userAgent:'Mozilla/5.0 SneakerShop Chromium QA'});
const guest = await context();
const owner = await context();
const other = await context();
const admin = await context({width:1440,height:900});
const suffix = randomUUID().slice(0,8);
const password = 'Upgrade-qa-'+suffix;
const emails = ['upgrade-a-'+suffix+'@example.test','upgrade-b-'+suffix+'@example.test'];
const text = '<b>Hỗ trợ '+suffix+'</b>';
const code = ('UP'+suffix).toUpperCase();
const url = path => baseURL+path;
const csrf = async (ctx,p='/') => {
    const response = await ctx.request.get(url(p));
    assert.equal(response.status(),200,p);
    const token = (await response.text()).match(/name="csrf-token"\s+content="([^"]+)"/)?.[1];
    assert.ok(token);
    return token;
};
const post = async (ctx,path,form,host=baseURL,token=null) => ctx.request.post(host+path,
    {form:{...form,_token:token || await csrf(ctx)},maxRedirects:0,headers:{Referer:url('/')}});
const login = async (ctx,email,key) => {
    const reply=await post(ctx,'/dang-nhap',{email,password:key});
    assert.equal(reply.status(),302);
    assert.ok(!reply.headers().location?.endsWith('/dang-nhap'));
    assert.ok((await ctx.request.get(url('/'))).ok());
};
const register = async (ctx,email) => {
    const reply = await post(ctx,'/dang-ky',{name:'QA Customer',email,password,password_confirmation:password});
    assert.equal(reply.status(),302);
    assert.ok(!reply.headers().location?.endsWith('/dang-ky'));
};
const bearer = async (ctx,email) => {
    const result = await ctx.request.post(url('/api/login'),{data:{email,password},headers:{Accept:'application/json'}});
    assert.equal(result.status(),200);
    return {Authorization:'Bearer '+(await result.json()).token,Accept:'application/json'};
};
async function check(id, role, test) {
    try {
        const actual = await test();
        report.push({id,role,status:'Đạt',actual});
    } catch (error) {
        report.push({id,role,status:'Không đạt',actual:String(error.message).split('\n').slice(0,8).join('\n')});
    }
    await fs.writeFile(evidence+'/upgrade-flows.json',JSON.stringify(report,null,2));
}
async function pageVisit(page,path) {
    const response = await page.goto(url(path),{waitUntil:'domcontentloaded',timeout:28000});
    assert.equal(response.status(),200,path);
    const overflow = await page.evaluate(() => {
        if (document.documentElement.scrollWidth <= innerWidth+1) return '';
        return [...document.querySelectorAll('main *, .main-content *, .page-header *')]
            .filter(node=>node.getBoundingClientRect().right>innerWidth+1 && !node.closest('.table-wrap'))
            .slice(0,6).map(node=>node.className || node.nodeName).join(', ');
    });
    assert.equal(overflow,'','Tràn ngang '+path+' · '+overflow);
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth+1),'Tràn ngang '+path);
}
let authA, authB, winning, beforeStock, resultingOrder, cancelledOwner, orderInProgress;
try {
    await check('UP-WISH-02','Guest → Customer A',async () => {
        const page = await owner.newPage();
        await pageVisit(page,'/san-pham/'+productSlug);
        const button = page.locator('button[form="product-wishlist-form"]');
        await button.click();
        await page.waitForFunction(() => document.querySelector('button[form="product-wishlist-form"]').getAttribute('aria-pressed')==='true');
        await pageVisit(page,'/yeu-thich');
        assert.equal(await page.locator('.product-card').count(),1);
        await register(owner,emails[0]);
        await pageVisit(page,'/yeu-thich');
        assert.equal(await page.locator('.product-card').count(),1);
        return 'Một sản phẩm được giữ qua đăng ký mới.';
    });
    await check('FA-007','Guest / 1440×900',async () => {
        const ctx = await context({width:1440,height:900});
        const page = await ctx.newPage();
        await pageVisit(page,'/');
        const brands = await page.locator('header .header-brand-filter').count();
        await ctx.close();
        assert.ok(brands > 0, 'Dropdown thương hiệu của kỳ vọng cũ đã được gỡ khỏi header theo yêu cầu nâng cấp.');
        return 'Dropdown thương hiệu hiển thị.';
    });
    await check('FA-234','Guest / Customer A · 1440×900, 390×844, 320×568',async () => {
        for (const [width,height] of [[1440,900],[390,844],[320,568]]) {
            for (const ctx of [guest,owner]) {
                const page=await ctx.newPage();
                await page.setViewportSize({width,height});
                await pageVisit(page,'/');
                await page.waitForFunction(() => typeof window.Toast?.show === 'function');
                await page.locator('header .brand-logo').focus();
                if (width <= 1120) {
                    const trigger=page.locator('[data-mobile-menu-toggle]');
                    await trigger.focus();
                    await page.keyboard.press('Enter');
                    assert.ok(await page.locator('#mobile-navigation').isVisible());
                    assert.ok(await page.locator('#mobile-navigation').getByRole('link',{name:'Hỗ trợ',exact:true}).isVisible());
                    await page.keyboard.press('Tab');
                    await page.keyboard.press('Escape');
                    assert.equal(await trigger.getAttribute('aria-expanded'),'false');
                } else {
                    assert.ok(await page.locator('.announcement-links').getByText('Hỗ trợ',{exact:true}).isVisible());
                    const account=page.locator('.account-menu__trigger');
                    if (await account.count()) {
                        await account.focus();
                        await page.keyboard.press('Enter');
                        assert.equal(await account.getAttribute('aria-expanded'),'true','Enter mở menu tài khoản trên desktop');
                        await page.keyboard.press('Tab');
                        await page.keyboard.press('Escape');
                        assert.equal(await account.getAttribute('aria-expanded'),'false','Escape đóng menu tài khoản trên desktop');
                    } else {
                        assert.ok(await page.locator('.header-login').isVisible());
                    }
                }
                await page.screenshot({path:evidence+'/header-keyboard-'+width+'-'+(ctx===guest?'guest':'customer')+'.png'});
                await page.close();
            }
        }
        return 'Header dùng được với Tab/Enter/Escape, có Hỗ trợ và menu đúng phiên trên ba viewport.';
    });
    await check('UP-CHAT-02','Guest / Customer B / Admin',async () => {
        const reply = await post(guest,'/ho-tro/chat',{message:text});
        assert.equal(reply.status(),302);
        const conversation = new URL(reply.headers().location).pathname;
        assert.match(conversation,/\/ho-tro\/chat\/[a-f0-9-]{36}$/);
        await register(other,emails[1]);
        assert.equal((await other.request.get(url(conversation+'/tin-moi'),{headers:{Accept:'application/json'}})).status(),404);
        await login(admin,'admin@webanhang.com','12345678');
        const adminPath=conversation.replace('/ho-tro/chat','/admin/ho-tro');
        const asAdmin = await admin.newPage();
        await pageVisit(asAdmin,adminPath);
        assert.ok((await asAdmin.locator('#support-messages').textContent()).includes(text));
        assert.equal(await asAdmin.locator('#support-messages b').count(),0);
        await post(admin,adminPath,{message:'Đã tiếp nhận'});
        const userPage = await guest.newPage();
        await pageVisit(userPage,conversation);
        assert.ok(await userPage.getByText('Đã tiếp nhận').isVisible());
        await post(admin,adminPath,{message:'Phản hồi qua polling'});
        await userPage.getByText('Phản hồi qua polling').waitFor({timeout:12000});
        await userPage.screenshot({path:evidence+'/chat-polling-390.png',fullPage:true});
        return 'Khách khác nhận 404; khách vãng lai thấy phản hồi mới qua polling và nội dung HTML hiển thị dưới dạng chữ.';
    });
    await check('UP-CHAT-06','Guest / Admin',async () => {
        const created=await post(guest,'/ho-tro/chat',{message:'QA luồng chat đồng thời'});
        assert.equal(created.status(),302);
        const address = new URL(created.headers().location).pathname;
        const adminPath = address.replace('/ho-tro/chat','/admin/ho-tro');
        const first = await guest.request.get(url(address+'/tin-moi'),{headers:{Accept:'application/json'}});
        const cursor = (await first.json()).messages.at(-1).id;
        const [guestToken,adminToken] = await Promise.all([csrf(guest),csrf(admin)]);
        const subjectA='Khách '+suffix;
        const subjectB='Shop '+suffix;
        const sent = await Promise.all([
            post(guest,address,{message:subjectA},baseURL,guestToken),
            post(admin,adminPath,{message:subjectB},otherServer,adminToken),
        ]);
        assert.deepEqual(sent.map(reply=>reply.status()),[302,302]);
        const xhr=await guest.request.get(url(address+'/tin-moi?after='+cursor),{headers:{Accept:'application/json'}});
        const messages=(await xhr.json()).messages;
        assert.deepEqual(messages.map(message=>message.body).sort(),[subjectA,subjectB].sort());
        assert.ok(messages[0].id<messages[1].id);
        return 'Hai phản hồi đồng thời được lưu mỗi tin một lần. Polling trả thứ tự ID tăng dần.';
    });
    await check('UP-AI-03','Guest / 390×844',async () => {
        const page=await guest.newPage();
        const question='Chính sách đổi trả?';
        await pageVisit(page,'/ho-tro?mode=ai');
        await page.locator('#sneaker-chat-text').fill(question);
        await page.locator('#sneaker-chat-send').click();
        await page.getByRole('link',{name:'Chuyển sang chat với nhân viên'}).click();
        const draft = page.locator('#support-message');
        assert.equal(await draft.inputValue(),'');
        await page.getByRole('button',{name:'Chép câu hỏi AI vào bản nháp'}).click();
        assert.equal(await draft.inputValue(),question);
        await page.getByRole('button',{name:'Gửi cho cửa hàng'}).click();
        await page.waitForURL(address=>/\/ho-tro\/chat\/[a-f0-9-]{36}$/.test(address.pathname));
        assert.ok(await page.locator('#support-messages').getByText(question,{exact:true}).isVisible());
        await page.close();
        return 'Câu hỏi chỉ được chép sau xác nhận và chỉ xuất hiện trong hội thoại sau khi người dùng gửi.';
    });
    await check('UP-PROMO-03','Admin / Customer A / Customer B',async () => {
        authA=await bearer(owner,emails[0]);
        authB=await bearer(other,emails[1]);
        const make = await post(admin,'/admin/khuyen-mai',{name:'QA '+code,code,discount_type:'fixed',discount_value:10000,
            min_order:0,usage_limit:1,customer_limit:1,audience:'all',active:1});
        assert.equal(make.status(),302);
        assert.equal(sql("SELECT COUNT(*) FROM promotions WHERE code='"+code+"'"),'1');
        const payload={product_id:Number(productId),product_variant_id:Number(variantId),quantity:1};
        for (const [ctx,headers] of [[owner,authA],[other,authB]]) {
            assert.equal((await ctx.request.post(url('/api/cart'),{headers,data:payload})).status(),201);
        }
        await check('UP-PROMO-05','Customer A / 390×844',async () => {
            const page = await owner.newPage();
            await pageVisit(page,'/dat-hang');
            await page.locator('#coupon').fill(code);
            await page.getByRole('button',{name:'Áp dụng',exact:true}).click();
            const remove = page.getByRole('button',{name:'Xóa mã '+code,exact:true});
            await remove.waitFor({timeout:9000});
            assert.ok(await page.getByText('QA '+code,{exact:true}).isVisible());
            await page.screenshot({path:evidence+'/checkout-coupon-390.png',fullPage:true});
            await remove.click();
            await remove.waitFor({state:'detached',timeout:9000});
            await page.close();
            return 'Checkout hiển thị ưu đãi sau khi áp dụng và cập nhật lại khi xóa.';
        });
        beforeStock=Number(sql('SELECT stock FROM product_variants WHERE id='+variantId));
        const data={full_name:'QA Customer',email:'order-'+suffix+'@example.test',phone:'0912345678',address:'Địa chỉ QA',coupon:code};
        const responses = await Promise.all([
            owner.request.post(url('/api/orders'),{headers:authA,data}),
            other.request.post(otherServer+'/api/orders',{headers:authB,data}),
        ]);
        assert.deepEqual(responses.map(r=>r.status()).sort(),[201,422]);
        winning=responses.findIndex(r=>r.status()===201);
        resultingOrder=(await responses[winning].json()).data;
        assert.equal(resultingOrder.discount_total,10000);
        assert.equal(sql("SELECT redeemed_count FROM promotions WHERE code='"+code+"'"),'1');
        assert.equal(Number(sql('SELECT stock FROM product_variants WHERE id='+variantId)),beforeStock-1);
        return 'Hai tiến trình HTTP, một đơn 201 và một yêu cầu 422. Một lượt dùng mã, tồn kho giảm một.';
    });
    await check('UP-ORDER-04','Customer A / Customer B',async () => {
        cancelledOwner = winning===0 ? owner : other;
        const nonOwner = winning===0 ? other : owner;
        const id = resultingOrder.id;
        assert.equal((await nonOwner.request.get(url('/don-hang/'+id))).status(),404);
        const orderPage = await cancelledOwner.newPage();
        await pageVisit(orderPage,'/don-hang/'+id);
        await orderPage.getByRole('button',{name:'Hủy đơn hàng'}).click();
        await orderPage.selectOption('#cancel-reason','other');
        assert.ok(await orderPage.locator('#cancel-details').isVisible());
        await orderPage.screenshot({path:evidence+'/cancel-dialog-390.png'});
        const token = await csrf(cancelledOwner,'/don-hang/'+id);
        const cancel = '/don-hang/'+id+'/huy';
        const replies=await Promise.all([
            post(cancelledOwner,cancel,{reason:'other',details:'QA song song'},baseURL,token),
            post(cancelledOwner,cancel,{reason:'other',details:'QA song song'},otherServer,token),
        ]);
        assert.deepEqual(replies.map(r=>r.status()),[302,302]);
        assert.equal(Number(sql('SELECT stock FROM product_variants WHERE id='+variantId)),beforeStock);
        assert.equal(sql("SELECT COUNT(*) FROM order_events WHERE order_id="+id+" AND action='cancelled'"),'1');
        assert.equal(sql("SELECT COUNT(*) FROM audit_logs WHERE resource_type='order' AND resource_id="+id+" AND action='order_restocked'"),'1');
        return 'Hai phản hồi 302. Một lần hoàn kho và một sự kiện hủy.';
    });
    await check('UP-ORDER-05','Customer',async () => {
        const id = resultingOrder.id;
        assert.equal((await post(cancelledOwner,'/don-hang/'+id+'/mua-lai',{})).status(),302);
        const page = await cancelledOwner.newPage();
        await pageVisit(page,'/gio-hang');
        assert.ok((await page.locator('body').innerText()).includes('1 dòng'));
        assert.equal(sql('SELECT COUNT(*) FROM orders WHERE id='+id),'1');
        return 'Giỏ nhận dòng SKU hiện tại. Đơn gốc vẫn có một bản ghi.';
    });
    await check('UP-WISH-03','Guest / hai tab',async () => {
        const tabs = await context();
        const ids = sql('SELECT id FROM products WHERE status=1 AND deleted_at IS NULL ORDER BY id LIMIT 2').split(/\r?\n/);
        ids.forEach(id=>assert.match(id,/^\d+$/));
        const token = await csrf(tabs);
        const replies = await Promise.all(ids.map((id,i)=>post(tabs,'/yeu-thich/toggle/'+id,{},i ? otherServer : baseURL,token)));
        assert.deepEqual(replies.map(r=>r.status()),[302,302]);
        const nextIdentity='upgrade-wish-'+suffix+'@example.test';
        await register(tabs,nextIdentity);
        assert.equal(sql("SELECT COUNT(*) FROM wishlists JOIN users ON users.id=wishlists.user_id WHERE users.email='"+nextIdentity+"'"),'2');
        await tabs.close();
        return 'Hai yêu cầu song song từ cùng phiên được gộp thành hai bản ghi sau đăng ký.';
    });
    await check('UP-VISIT-02','Guest / Customer A / Admin',async () => {
        const guestVisit = await guest.request.get(url('/san-pham?search=qa-view'));
        const ownerVisit = await owner.request.get(url('/san-pham/'+productSlug));
        assert.equal(guestVisit.status(),200);
        assert.equal(ownerVisit.status(),200);
        assert.ok(Number(sql("SELECT COUNT(*) FROM visitor_page_views WHERE path='/san-pham' AND user_id IS NULL"))>0);
        assert.ok(Number(sql("SELECT COUNT(*) FROM visitor_page_views v JOIN users u ON u.id=v.user_id WHERE u.email='"+emails[0]+"' AND v.product_id="+productId))>0);
        const page = await admin.newPage();
        await pageVisit(page,'/admin');
        assert.equal(await page.locator('#visitorChart').count(),1);
        await page.close();
        return 'Guest và tài khoản đã đăng nhập có hàng thống kê riêng. Dashboard hiển thị biểu đồ lượt xem.';
    });
    await check('UP-SEC-01','Guest / Customer A / Admin',async () => {
        const pairs = [
            [guest,'/yeu-thich/toggle/'+productId,{}],
            [guest,'/ho-tro/chat',{message:'CSRF fixture'}],
            [cancelledOwner,'/don-hang/'+resultingOrder.id+'/huy',{reason:'other'}],
            [admin,'/admin/don-hang/'+resultingOrder.id+'/cap-nhat',{status:'confirmed'}],
        ];
        for (const [ctx,route,form] of pairs) {
            const reply = await ctx.request.post(url(route),{form,maxRedirects:0,headers:{Accept:'application/json'}});
            assert.equal(reply.status(),419,route);
        }
        return 'Bốn POST thiếu CSRF trả 419 cho wishlist, chat, hủy và cập nhật trạng thái admin.';
    });
    await check('UP-SEC-02','Customer A / Customer B',async () => {
        const identifiers = sql("SELECT p.id,v.id FROM products p JOIN product_variants v ON p.id=v.product_id WHERE p.status=1 AND v.status=1 AND p.deleted_at IS NULL AND v.deleted_at IS NULL AND v.stock>=10 AND v.id!="+variantId+" ORDER BY v.id LIMIT 1").split('\t');
        const [lastProduct,lastVariant] = identifiers.map(Number);
        assert.ok(lastProduct && lastVariant);
        const savedStock=Number(sql('SELECT stock FROM product_variants WHERE id='+lastVariant));
        assert.ok(savedStock>=10);
        for (const [ctx,headers] of [[owner,authA],[other,authB]]) {
            const cart = await ctx.request.get(url('/api/cart'),{headers});
            for (const line of (await cart.json()).data) await ctx.request.delete(url('/api/cart/'+line.id),{headers});
            const added = await ctx.request.post(url('/api/cart'),{headers,data:{product_id:lastProduct,product_variant_id:lastVariant,quantity:1}});
            assert.equal(added.status(),201);
        }
        sql('UPDATE product_variants SET stock=1 WHERE id='+lastVariant);
        try {
            const data={full_name:'QA Customer',email:'race-'+suffix+'@example.test',phone:'0912345678',address:'Địa chỉ QA'};
            const checkout = await Promise.all([
                owner.request.post(url('/api/orders'),{headers:authA,data}),
                other.request.post(otherServer+'/api/orders',{headers:authB,data}),
            ]);
            assert.deepEqual(checkout.map(r=>r.status()).sort(),[201,422]);
            assert.equal(sql('SELECT stock FROM product_variants WHERE id='+lastVariant),'0');
            const wonIndex = checkout.findIndex(reply=>reply.status()===201);
            orderInProgress=(await checkout[wonIndex].json()).data.id;
            const failedBrowser = wonIndex===0 ? other : owner;
            const failedHeaders = wonIndex===0 ? authB : authA;
            const remaining = await failedBrowser.request.get(url('/api/cart'),{headers:failedHeaders});
            assert.equal((await remaining.json()).data.length,1);
            assert.equal(sql('SELECT COUNT(*) FROM order_items WHERE order_id='+orderInProgress+' AND product_variant_id='+lastVariant),'1');
        } finally {
            sql('UPDATE product_variants SET stock='+savedStock+' WHERE id='+lastVariant);
        }
        return 'Một checkout thành công, một yêu cầu nhận 422, tồn SKU ở 0 trước khi hoàn lại giá trị fixture.';
    });
    for (const [width,height] of [[1440,900],[1024,768],[768,1024],[390,844],[320,568]]) {
        await check('UP-UI-04','Admin '+width+'×'+height,async () => {
            const page = await admin.newPage({viewport:{width,height}});
            await page.setViewportSize({width,height});
            for (const [location,label] of [['/admin','dashboard'],['/admin/khuyen-mai','promotions'],['/admin/than-thiet','loyalty'],
                ['/admin/nhat-ky','journal'],['/admin/nguoi-dung','users'],['/admin/ho-tro','support'],
                ['/admin/don-hang/'+orderInProgress,'admin-order'],['/admin/san-pham/tao','admin-product-form']]) {
                await pageVisit(page,location);
                if (width===320 || width===1440) await page.screenshot({path:evidence+'/'+label+'-'+width+'.png',fullPage:true});
            }
            await page.close();
            return 'Tám trang admin phản hồi HTTP 200 và vừa chiều ngang viewport.';
        });
    }
} finally {
    await browser.close();
}
console.log(JSON.stringify({total:report.length,failed:report.filter(row=>row.status!=='Đạt')}));
process.exitCode=Number(report.some(row=>row.status!=='Đạt'));
