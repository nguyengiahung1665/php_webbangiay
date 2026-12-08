import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import {createRequire} from 'node:module';

const {chromium} = createRequire(import.meta.url)('../node_modules/playwright');
const baseURL = 'http://127.0.0.1:8195';
const fixture = JSON.parse(await fs.readFile('qa/ui-redesign/fixtures.json','utf8'));
const browser = await chromium.launch({executablePath:process.env.LOCALAPPDATA+'/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const contexts = {};
const results=[];
const known = {Customer:'ui-audit-customer@example.test', Admin:'ui-audit-admin@example.test'};
const screenshot = async (id, page) => {
    const file='after/'+id+'.jpg';
    await page.screenshot({path:'qa/ui-redesign/'+file,type:'jpeg',quality:84,animations:'disabled'});
    return file;
};
async function check(id, role, viewport, route, title, expected, task) {
    if (process.env.UI_CASE && process.env.UI_CASE !== id) return;
    const ctx = contexts[role];
    const page = await ctx.newPage();
    page.setDefaultTimeout(5200);
    await page.setViewportSize({width:viewport[0],height:viewport[1]});
    const row = {id,role,width:viewport[0],height:viewport[1],route,title,expected};
    try {
        const res=await page.goto(route,{waitUntil:'domcontentloaded'});
        assert.equal(res.status(),200);
        assert.equal(new URL(page.url()).pathname,new URL(route,baseURL).pathname);
        assert.equal(await page.locator('meta[name="app-user-logged-in"]').getAttribute('content'),role==='Guest'?'0':'1');
        await page.waitForFunction(()=>typeof window.Toast?.show==='function');
        row.actual=await task(page);
        row.status='Đạt';
    } catch (error) {
        row.status='Không đạt';
        row.actual=error.message;
        row.trace=error.stack?.split('\n').find(line=>line.includes('actions.mjs:'));
    }
    row.screenshot=await screenshot(id,page).catch(()=>null);
    results.push(row);
    const report = process.env.UI_CASE ? 'actions-'+process.env.UI_CASE : 'actions';
    await fs.writeFile('qa/ui-redesign/'+report+'.json',JSON.stringify(results,null,2));
    await page.close();
}

const focused = (page, sel) => page.locator(sel).evaluate(node=>document.activeElement===node);
const closeAndRestore = async (page, panel, trigger) => {
    await page.locator(panel).waitFor({state:'visible'});
    await page.keyboard.press('Escape');
    await page.locator(panel).waitFor({state:'hidden'});
    assert.ok(await focused(page,trigger));
};
const mobile = [320,568], desktop=[1440,900], phone=[390,844];
try {
    for (const role of ['Guest','Customer','Admin']) {
        contexts[role] = await browser.newContext({baseURL,reducedMotion:'reduce',extraHTTPHeaders:{DNT:'1'}});
        if (!known[role]) continue;
        const html = await (await contexts[role].request.get('/dang-nhap')).text();
        const csrf = html.match(/name="csrf-token"\s+content="([^"]+)"/)?.[1];
        const reply = await contexts[role].request.post('/dang-nhap',{form:{email:known[role],password:'QA-ui-audit-2026',_token:csrf},maxRedirects:0});
        assert.equal(reply.status(),302);
        assert.ok(!reply.headers().location?.includes('/dang-nhap'));
    }
    await check('UI-MENU-01','Guest',desktop,'/','Điều hướng desktop','Đúng ba liên kết chính và truy cập Hỗ trợ.',async p=>{
        assert.deepEqual(await p.locator('.desktop-nav a').allInnerTexts(),['Trang chủ','Sản phẩm','Sale']);
        assert.ok(await p.locator('.announcement-links').getByRole('link',{name:'Hỗ trợ'}).isVisible());
        assert.ok(await p.getByRole('link',{name:'Đăng nhập',exact:true}).first().isVisible());
        return 'Trang chủ, Sản phẩm, Sale và Hỗ trợ hiện đúng.';
    });
    await check('UI-MENU-02','Customer',mobile,'/','Vòng focus drawer','Escape trả focus, Tab ở trong drawer và body khóa cuộn.',async p=>{
        const trigger='[data-mobile-menu-toggle]';
        await p.locator(trigger).focus();
        await p.keyboard.press('Enter');
        assert.equal(await p.evaluate(()=>getComputedStyle(document.body).overflow),'hidden');
        assert.ok(await focused(p,'[data-mobile-menu-close]'));
        await p.keyboard.press('Shift+Tab');
        assert.ok(await focused(p,'.mobile-nav form button'));
        await p.keyboard.press('Tab');
        assert.ok(await focused(p,'[data-mobile-menu-close]'));
        await closeAndRestore(p,'.mobile-nav',trigger);
        assert.notEqual(await p.evaluate(()=>getComputedStyle(document.body).overflow),'hidden');
        await p.locator('.account-menu__trigger').click();
        await closeAndRestore(p,'.account-menu__panel','.account-menu__trigger');
        return 'Focus đi vòng đúng và trở về cả menu lẫn tài khoản.';
    });
    await check('UI-MENU-03','Guest',mobile,'/','Tìm kiếm trên điện thoại','Tìm kiếm có tên, gửi đúng từ khóa và mở danh mục.',async p=>{
        await p.locator('[data-mobile-search-toggle]').click();
        assert.ok(await focused(p,'#mobile-search-input'));
        await p.locator('#mobile-search-input').fill('Pegasus');
        await p.locator('#mobile-search-input').press('Enter');
        await p.waitForURL(u=>u.pathname==='/san-pham' && u.searchParams.get('search')==='Pegasus');
        assert.ok(await p.locator('.product-card').count());
        return 'Tìm Pegasus và thấy kết quả trên danh mục.';
    });
    await check('UI-CATALOG-01','Guest',mobile,'/san-pham','Accordion và bộ lọc kết hợp','Hai nhóm mở cùng lúc. Bỏ thương hiệu giữ danh mục.',async p=>{
        const filter=p.locator('[data-catalog-filters]');
        await p.locator('[data-filter-open]').click();
        await filter.locator('summary').nth(0).click();
        await filter.locator('summary').nth(1).click();
        assert.equal(await filter.locator('details[open]').count(),2);
        await filter.locator('a[href*="category='+fixture.category+'"]').first().click();
        await p.waitForURL(u=>u.searchParams.get('category')===fixture.category);
        await p.locator('[data-filter-open]').click();
        await filter.locator('summary').nth(1).click();
        await filter.locator('a[href*="brand='+fixture.brand+'"]').first().click();
        await p.waitForURL(u=>u.searchParams.get('brand')===fixture.brand && u.searchParams.get('category')===fixture.category);
        const selections=p.locator('.catalog-selections a');
        assert.equal(await selections.count(),2);
        await selections.filter({hasText:/Nike/i}).click();
        await p.waitForURL(u=>!u.searchParams.has('brand') && u.searchParams.get('category')===fixture.category);
        return 'Kết hợp hai nhóm, sau đó bỏ Nike và giữ danh mục.';
    });
    await check('UI-PDP-01','Customer',phone,'/san-pham/'+fixture.product,'Chọn biến thể và ảnh chính','Lựa chọn cập nhật aria-pressed. Ảnh chính tải được và hướng dẫn nằm gần biến thể.',async p=>{
        const variant=p.locator('#add-to-cart-form');
        await variant.getByRole('button',{name:/Thêm vào giỏ hàng/}).click();
        assert.ok(await p.locator('#variant-error').isVisible());
        const size=p.locator('[data-size]:enabled').first();
        await size.click();
        assert.equal(await size.getAttribute('aria-pressed'),'true');
        await p.locator('[data-color-name]:enabled').first().click();
        assert.notEqual(await p.locator('#selected-variant').inputValue(),'');
        assert.ok(await p.locator('#variant-error').isHidden());
        assert.ok(await p.locator('#main-product-image').evaluate(async image=>{await image.decode();return image.naturalWidth>0;}));
        return 'Cảnh báo xuất hiện khi thiếu SKU. Chọn đủ biến thể cập nhật trạng thái và giữ ảnh chính.';
    });
    await check('UI-CART-01','Customer',mobile,'/gio-hang','Xác nhận xóa khỏi giỏ','Escape đóng modal và giữ giỏ hàng.',async p=>{
        const trigger='form[data-confirm] button';
        await p.locator(trigger).first().click();
        assert.ok(await p.locator('#confirm-modal').isVisible());
        await p.keyboard.press('Escape');
        assert.ok(await p.locator('#confirm-modal').isHidden());
        assert.ok(await focused(p,trigger));
        assert.ok(await p.locator('.cart-item').count());
        return 'Hủy thao tác xóa, trả focus về nút xóa và giữ dòng hàng.';
    });
    await check('UI-CHECKOUT-01','Customer',mobile,'/dat-hang','Validation hiển thị tại ô nhập','Ô họ tên báo lỗi bằng chữ và có focus. Không gửi yêu cầu.',async p=>{
        const form=p.locator('#checkout-form');
        await p.locator('#full_name').fill('');
        await form.getByRole('button',{name:/Đặt hàng/}).click();
        assert.ok(await p.locator('[data-error-for=full_name]').isVisible());
        assert.ok(await focused(p,'#full_name'));
        assert.equal(await form.getAttribute('aria-busy'),null);
        return 'Báo thiếu họ tên, nhận focus tại đúng ô nhập.';
    });
    await check('UI-CHECKOUT-02','Customer',phone,'/dat-hang','Chống gửi lặp trong lúc chờ','Hồ sơ thử nghiệm hợp lệ. Chặn submit thứ hai trong khi POST mô phỏng đang chờ.',async p=>{
        let sent=0;
        const form=p.locator('#checkout-form');
        const target=await form.evaluate(node=>node.action);
        await p.route(target,async route=>{
            if (route.request().method()!=='POST') return route.continue();
            sent++;
            await new Promise(resolve=>setTimeout(resolve, 500));
            await route.fulfill({status:204,body:''});
        });
        await p.locator('#phone').fill('0901234567');
            await p.locator('#address_detail').fill('12 Đường Số 1');
            const province=p.locator('#province_code');
            await province.locator('option[value]:not([value=""])').first().waitFor({state:'attached'});
            await province.selectOption({index:1});
            await p.locator('#ward_code option[value]:not([value=""])').first().waitFor({state:'attached'});
            await p.locator('#ward_code').selectOption({index:1});
            const posted = p.waitForResponse(response => response.url()===target && response.request().method()==='POST');
            await form.evaluate(node => {
                node.requestSubmit();
                node.requestSubmit();
            });
            await posted;
            await p.waitForFunction(()=>document.querySelector('#checkout-form').getAttribute('aria-busy')==='true');
            assert.ok(await form.locator('[type=submit]').isDisabled());
            assert.equal(await form.locator('[type=submit]').innerText(),'Đang đặt hàng…');
            assert.equal(sent,1);
        return 'Một POST bị giữ lại và chặn tại Playwright. Nút báo Đang đặt hàng và không gửi lần hai.';
    });
    await check('UI-ORDER-01','Customer',mobile,'/don-hang/'+fixture.orders.pending,'Hủy đơn qua hộp thoại','Chọn Khác yêu cầu nội dung. Escape đóng và trả focus.',async p=>{
        await p.locator('#open-order-cancel').click();
        await p.locator('#cancel-reason').selectOption('other');
        assert.equal(await p.locator('#cancel-details').getAttribute('required'),'');
        await closeAndRestore(p,'#order-cancel','#open-order-cancel');
        return 'Yêu cầu lý do bổ sung và có thể quay lại bằng Escape.';
    });
    await check('UI-ADMIN-01','Admin',mobile,'/admin','Menu và thông báo quản trị','Menu đầy đủ nhãn, thông báo vừa màn hình và đóng bằng Escape.',async p=>{
        const toggle='[data-admin-nav-toggle]';
        await p.locator(toggle).click();
        await p.locator('.sidebar').getByRole('link',{name:'Nhật ký hoạt động'}).waitFor({state:'visible'});
        await closeAndRestore(p,'.sidebar',toggle);
        await p.locator('#notification-bell').click();
        await p.locator('#notification-panel').waitFor({state:'visible'});
        const box=await p.locator('#notification-panel').boundingBox();
        assert.ok(box.x>=0 && box.x+box.width<=320);
        await closeAndRestore(p,'#notification-panel','#notification-bell');
        return 'Menu đọc được trên 320 px. Panel thông báo không bị cắt.';
    });
    await check('UI-ADMIN-02','Admin',mobile,'/admin/san-pham/tao','Nhãn biến thể sản phẩm','Biến thể mới có nhãn SKU, số lượng và giá. Có thể nhập tiếng Việt.',async p=>{
        await p.getByRole('button',{name:/Thêm biến thể/}).click();
        const row=p.locator('.variant-row').last();
        await row.getByLabel('Tên màu',{exact:true}).fill('Đỏ gạch – phiên bản thử nghiệm');
        assert.equal(await row.getByLabel('Tên màu',{exact:true}).inputValue(),'Đỏ gạch – phiên bản thử nghiệm');
        assert.ok(await row.getByLabel('SKU',{exact:true}).isVisible());
        assert.ok(await row.getByLabel('Tồn kho',{exact:true}).isVisible());
        assert.ok(await row.getByLabel('Giá',{exact:true}).isVisible());
        return 'Dòng thêm mới có đủ nhãn và không mất ký tự tiếng Việt.';
    });
    await check('UI-CHAT-01','Guest',mobile,'/ho-tro?mode=ai','Trợ lý trên điện thoại','Hộp thoại vừa viewport, hiển thị phản hồi từ endpoint thật và phục hồi focus.',async p=>{
        assert.ok(await p.locator('#sneaker-chat-box').isVisible());
        assert.ok(await p.locator('#sneaker-chat-send').evaluate(button => {
            const style=getComputedStyle(button);
            return style.backgroundColor !== 'rgba(0, 0, 0, 0)' && style.color !== style.backgroundColor;
        }));
        await p.locator('#sneaker-chat-text').fill('Chính sách đổi trả?');
        await p.locator('#sneaker-chat-send').click();
        await p.getByRole('link',{name:'Chuyển sang chat với nhân viên'}).waitFor();
        const box=await p.locator('#sneaker-chat-box').boundingBox();
        assert.ok(box.x>=0 && box.x+box.width<=320 && box.y>=0 && box.y+box.height<=568);
        await p.keyboard.press('Escape');
        await p.locator('#sneaker-chat-box').waitFor({state:'hidden'});
        assert.ok(await focused(p,'[data-ai-launch]'));
        return 'Nhận hướng dẫn chuyển sang nhân viên từ server QA và đóng được qua Escape.';
    });
    const reply='Phản hồi từ cửa hàng – QA '+new Date().toISOString();
    await check('UI-CHAT-02','Admin',phone,'/admin/ho-tro/'+fixture.conversation,'Phản hồi hội thoại QA','Gửi phản hồi thật và thấy tin nhắn phía cửa hàng.',async p=>{
        await p.locator('#support-message').fill(reply);
        await p.getByRole('button',{name:'Gửi',exact:true}).click();
        await p.locator('#support-messages .is-shop').getByText(reply,{exact:true}).waitFor();
        return 'Tin nhắn được lưu và hiển thị đúng vai trò.';
    });
    await check('UI-CHAT-03','Customer',phone,'/ho-tro/chat/'+fixture.conversation,'Khách đọc lại tin nhắn','Tài khoản khách thấy phản hồi đã gửi từ phiên admin riêng.',async p=>{
        assert.ok(await p.locator('#support-messages .is-shop').getByText(reply,{exact:true}).isVisible());
        return 'Khách nhận đúng nội dung từ phiên admin độc lập.';
    });
} finally { await browser.close(); }
console.log(results.length+' ca thao tác / '+results.filter(x=>x.status==='Đạt').length+' đạt');
if (results.some(x=>x.status!=='Đạt')) process.exitCode=1;
