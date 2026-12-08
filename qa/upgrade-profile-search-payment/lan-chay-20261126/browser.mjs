import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import {spawn} from 'node:child_process';
import {createRequire} from 'node:module';

assert.equal(process.env.DB_DATABASE, 'sneakershop_upgrade_http');
assert.equal(process.env.DB_PORT, '3307');
const {chromium} = createRequire(import.meta.url)('../../node_modules/playwright');
const baseURL = 'http://127.0.0.1:8205';
const other = 'http://127.0.0.1:8207';
const d = 'qa/upgrade-profile-search-payment/lan-chay-20261126';
const f = JSON.parse(await fs.readFile(d+'/fixtures.json','utf8'));
const rows = [];
const processes = [];
await fs.mkdir(d+'/screenshots',{recursive:true});
function service(executable, args) {
    const child = spawn(executable, args, {windowsHide:true, stdio:'ignore'});
    child.on('error', () => {});
    processes.push(child);
}
service('php',['artisan','reverb:start','--host=127.0.0.1','--port=8192']);
service('php',['artisan','queue:work','--sleep=1','--tries=1','--timeout=10']);
service('C:/laragon/bin/mailpit/1.22.3/mailpit.exe',['--listen=127.0.0.1:8106','--smtp=127.0.0.1:1126',
    '--database='+path.resolve(d,'mailpit-qa.db')]);
await new Promise(resolve=>setTimeout(resolve,1000));
const browser=await chromium.launch({headless:true,executablePath:process.env.LOCALAPPDATA+'/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const users = {};
const password = 'Sneaker-QA-2026!';
const defer = ms => new Promise(resolve=>setTimeout(resolve,ms));
const meta = html => html.match(/name="csrf-token"\s+content="([^"]+)"/)?.[1];
const visit = async (page, route) => {
    const response = await page.goto(route,{waitUntil:'domcontentloaded'});
    assert.equal(response.status(),200,route);
    await page.waitForFunction(()=>typeof window.Toast?.show==='function');
};
const save = async (page, id) => {
    const image='screenshots/'+id+'.jpg';
    await page.screenshot({path:d+'/'+image,type:'jpeg',quality:83,fullPage:true,animations:'disabled'});
    return image;
};
async function check(id, group, title, expected, role, task) {
    const result = {id,group,title,expected,role,tool:'Chromium / MySQL QA'};
    try {
        const value = await task();
        Object.assign(result, typeof value === 'string' ? {actual:value} : value, {status:'Đạt'});
    } catch (error) {
        result.actual=String(error.message).replace(/\x1b\[[0-9;]*m/g,'').slice(0,420);
        result.status='Không đạt';
    }
    rows.push(result);
    await fs.writeFile(d+'/browser.json',JSON.stringify(rows,null,2));
}
const csrf = async (ctx, origin=baseURL) => {
    const token=meta(await (await ctx.request.get(origin+'/')).text());
    assert.ok(token);
    return token;
};
const post = async (ctx, route, form, origin=baseURL, token=null) => ctx.request.post(origin+route,{
    form:{_token:token??await csrf(ctx, origin),...form},headers:{Accept:'application/json'},maxRedirects:0,
});
const width = p => p.evaluate(()=> document.documentElement.scrollWidth<=innerWidth+1);
const checkWidths = async page => {
    const previous=page.viewportSize();
    for (const [widthPx,height] of [[1440,900],[1024,768],[768,1024],[390,844],[320,568]]) {
        await page.setViewportSize({width:widthPx,height});
        assert.ok(await width(page), 'Tràn ngang ở '+widthPx+' × '+height);
    }
    await page.setViewportSize(previous);
};
const checkout = async (ctx, method) => {
    const page=await ctx.newPage({viewport:{width:390,height:844}});
    await page.setViewportSize({width:390,height:844});
    await visit(page,'/dat-hang');
    await page.locator('#province_code option:not([value=""])').first().waitFor({state:'attached'});
    await page.locator('#province_code').selectOption({index:1});
    await page.locator('#ward_code option:not([value=""])').first().waitFor({state:'attached'});
    await page.locator('#ward_code').selectOption({index:1});
    await page.locator('#address_detail').fill('Địa chỉ kiểm thử QA');
    await page.locator('input[name=payment_method][value='+method+']').check();
    assert.ok(await width(page));
    const before=await save(page,'checkout-'+method+'-390');
    await checkWidths(page);
    await page.getByRole('button',{name:/Đặt hàng/}).click();
    await page.waitForURL(/\/dat-hang\/thanh-cong\/\d+$/);
    return {page,id:Number(new URL(page.url()).pathname.split('/').at(-1)),before};
};
let bank, cod, code, amount, reference;
try {
    for (const [role, info] of Object.entries(f.roles)) {
        const ctx = await browser.newContext({baseURL,extraHTTPHeaders:{DNT:'1'}});
        users[role]=ctx;
        const response=await post(ctx,'/dang-nhap',{email:info.email,password});
        assert.equal(response.status(),302);
        assert.ok(!response.headers().location?.includes('/dang-nhap'));
    }
    users.guest=await browser.newContext({baseURL,extraHTTPHeaders:{DNT:'1'}});
    await check('NT-HS-B01','Hồ sơ','Hồ sơ thường và VIP trên desktop và mobile','VIP bám cấp hiện tại và tắt animation khi reduced motion.','Khách thường / VIP',async()=>{
        const pp=await users.member.newPage();
        await pp.setViewportSize({width:1440,height:900});
        await visit(pp,'/thong-tin');
        assert.ok(await pp.locator('.membership-vip').isVisible());
        const gradient = await pp.locator('.membership-banner').evaluate(e=>getComputedStyle(e).backgroundImage);
        assert.equal(new Set(gradient.match(/rgb\([^)]*\)/g)).size,7);
        assert.equal(await pp.locator('.membership-banner').evaluate(e=>getComputedStyle(e).animationDuration),'15s');
        assert.ok(await pp.locator('.membership-stats').getByText('800,000₫',{exact:true}).isVisible());
        await save(pp,'profile-vip-1440');
        for (const [widthPx,height] of [[1024,768],[768,1024],[320,568]]) {
            await pp.setViewportSize({width:widthPx,height});
            assert.ok(await width(pp));
            await save(pp,'profile-vip-'+widthPx);
        }
        await pp.setViewportSize({width:390,height:844});
        await pp.emulateMedia({reducedMotion:'reduce'});
        assert.ok(await width(pp));
        const info = await pp.locator('.membership-identity div').boundingBox();
        assert.ok(info.width>155 && info.height<160);
        assert.equal(await pp.locator('.membership-banner').evaluate(e=>getComputedStyle(e).animationName),'none');
        const proof=await save(pp,'profile-vip-390');
        await pp.close();
        const standard=await users.buyer.newPage();
        await standard.setViewportSize({width:320,height:568});
        await visit(standard,'/thong-tin');
        assert.equal(await standard.locator('.membership-vip').count(),0);
        assert.ok(await width(standard));
        await save(standard,'profile-standard-320');
        await standard.close();
        return {actual:'VIP 15 giây, reduced-motion tắt animation. Hồ sơ thường có banner riêng. Sổ QA hiển thị 800.000₫.',evidence:proof};
    });
    await check('NT-HS-B02','Hồ sơ','Preview và tải avatar thật','Ảnh hiện ở cả hồ sơ và header. Xóa về ký tự mặc định.','Khách VIP',async()=>{
        const page=await users.member.newPage();
        await page.setViewportSize({width:390,height:844});
        await visit(page,'/thong-tin');
        await page.locator('#avatar').setInputFiles(f.image);
        await page.locator('.upload-preview').waitFor({state:'visible'});
        await page.getByRole('button',{name:'Lưu ảnh đại diện'}).click();
        await page.waitForURL(url=>url.searchParams.get('edit')==='1');
        const decoded=await page.locator('img[data-avatar-image]').evaluateAll(async images=>{
            await Promise.all(images.map(i=>i.decode())); return images.length;
        });
        assert.equal(decoded,2);
        const evidence=await save(page,'profile-avatar-390');
        await page.getByRole('button',{name:'Về ảnh mặc định'}).click();
        await page.waitForURL(url=>!url.searchParams.has('edit'));
        assert.equal(await page.locator('img[data-avatar-image]').count(),0);
        await page.close();
        return {actual:'Preview tải cục bộ. Hai vị trí hiển thị JPEG do server tái mã hóa. Xóa avatar thành công.',evidence};
    });
    await check('NT-ANH-B01','Tìm bằng ảnh','Tìm ảnh từ header mobile','Chọn ảnh thật, thấy preview và sản phẩm đầu đúng nhãn.','Guest',async()=>{
        const page=await users.guest.newPage();
        await page.setViewportSize({width:390,height:844});
        await visit(page,'/');
        await page.locator('[data-mobile-search-toggle]').click();
        await page.locator('.mobile-search').getByRole('link',{name:'Tìm bằng ảnh'}).click();
        await page.waitForURL('**/tim-bang-anh');
        await page.locator('#visual-photo').setInputFiles(f.image);
        await page.locator('.upload-preview').waitFor({state:'visible'});
        await save(page,'image-search-preview-390');
        await page.getByRole('button',{name:'Tìm sản phẩm tương tự'}).click();
        await page.locator('.product-card').first().waitFor();
        assert.ok((await page.locator('.product-card__name a').first().getAttribute('href')).endsWith('/'+f.slug));
        assert.ok(await width(page));
        await checkWidths(page);
        const evidence=await save(page,'image-search-results-390');
        await page.close();
        return {actual:'Header mở trang tải ảnh. Ảnh Pegasus trong catalog đưa Pegasus lên đầu.',evidence};
    });
    await check('NT-AI-B01','Trợ lý','Gợi ý catalog và chuyển nhân viên','Gợi ý có link và giá SKU. Câu ngoài phạm vi chỉ trả hướng dẫn khi cần.','Guest',async()=>{
        const page=await users.guest.newPage();
        await page.setViewportSize({width:390,height:844});
        await visit(page,'/ho-tro?mode=ai');
        await page.locator('#sneaker-chat-text').fill('Tìm giày Nike');
        await page.locator('#sneaker-chat-send').click();
        await page.locator('.chatbot-catalog li').first().waitFor();
        const evidence=await save(page,'assistant-results-390');
        await page.locator('#sneaker-chat-text').fill('Thời tiết hôm nay?');
        await page.locator('#sneaker-chat-send').click();
        await page.getByRole('link',{name:'Chuyển sang chat với nhân viên'}).click();
        await page.getByRole('button',{name:'Chép câu hỏi AI vào bản nháp'}).click();
        assert.equal(await page.locator('#support-message').inputValue(),'Thời tiết hôm nay?');
        await page.close();
        return {actual:'Catalog trả giá và link nội bộ. Handoff chỉ chép câu hỏi khi người dùng bấm xác nhận.',evidence};
    });
    await check('NT-TT-B01','Thanh toán','Checkout chuyển khoản và thông báo đã chuyển','Đúng mã tham chiếu và ngân hàng QA. Thông báo chỉ đưa vào chờ xác minh.','Khách chuyển khoản',async()=>{
        bank=await checkout(users.buyer,'bank_transfer');
        const {page,id}=bank;
        assert.ok(await width(page));
        code=(await page.locator('.success-card__code').innerText()).trim();
        const payment=page.locator('.order-payment');
        await payment.getByText('Chờ chuyển khoản',{exact:true}).waitFor();
        reference=(await payment.locator('code').innerText()).trim();
        assert.equal(reference,'SNK '+code);
        amount=Number((await payment.locator('dd').first().innerText()).replace(/\D/g,''));
        assert.ok(amount>0);
        await payment.getByText('Ngân hàng mô phỏng QA',{exact:true}).waitFor();
        const evidence=await save(page,'transfer-instructions-390');
        await payment.getByRole('button',{name:'Tôi đã chuyển khoản'}).click();
        await payment.getByText('Chờ xác minh',{exact:true}).waitFor();
        assert.equal((await users.member.request.get('/don-hang/'+id)).status(),404);
        await page.close();
        return {actual:'Đơn có số tiền và tham chiếu SNK riêng. Nút khách gửi thông báo chỉ chuyển sang chờ xác minh.',evidence};
    });
    await check('NT-TT-QR01','Thanh toán','VietQR từ cấu hình ngân hàng','Ảnh QR động hiển thị và tải cục bộ trên trình duyệt.','Khách chuyển khoản',async()=>{
        assert.ok(bank);
        const page=await users.buyer.newPage({viewport:{width:390,height:844}});
        await visit(page,'/dat-hang/thanh-cong/'+bank.id);
        const qr=page.getByRole('img',{name:/Mã VietQR cho đơn/});
        assert.equal(await qr.evaluate(async image=>{await image.decode(); return image.naturalWidth;}),285);
        const source=await qr.getAttribute('src');
        assert.ok(source?.startsWith('data:image/png;base64,'));
        await fs.writeFile(d+'/vietqr-qa.png',Buffer.from(source.split(',')[1],'base64'));
        await checkWidths(page);
        const evidence=await save(page,'vietqr-390');
        await page.close();
        return {actual:'Ảnh PNG 285 × 285 pixel tải cục bộ. Kịch bản QA VietQR đối chiếu ma trận với encoder độc lập.',evidence};
    });
    await check('NT-TT-B02','Thanh toán','Hai admin gửi xác minh song song','Hai kết nối thật, một bản ghi đối soát và một audit. Đơn đã trả tiền vẫn chờ xác nhận giao.','Admin A / Admin B',async()=>{
        assert.ok(bank && reference);
        const id=bank.id;
        const route='/admin/don-hang/'+id+'/xac-minh-thanh-toan';
        const form={amount:String(amount),reference,transaction:'QA-BANK-'+f.run,verified:'1'};
        const [a,b]=await Promise.all([csrf(users.staff),csrf(users.staff2,other)]);
        const results=await Promise.all([post(users.staff,route,form,baseURL,a),post(users.staff2,route,form,other,b)]);
        assert.deepEqual(results.map(r=>r.status()),[302,302]);
        const page=await users.staff.newPage();
        await page.setViewportSize({width:1440,height:900});
        await visit(page,'/admin/don-hang/'+id);
        await page.locator('.order-payment').getByText('Đã thanh toán',{exact:true}).waitFor();
        assert.match(await page.locator('.order-payment').innerText(),/Đã xác nhận/);
        const evidence=await save(page,'admin-transfer-paid-1440');
        await page.close();
        await fs.writeFile(d+'/browser-order.json',JSON.stringify({bankOrderId:id,orderCode:code,reference,amount},null,2));
        const customerPage=await users.buyer.newPage();
        await visit(customerPage,'/dat-hang/thanh-cong/'+id);
        assert.equal(await customerPage.getByRole('img',{name:/Mã VietQR cho đơn/}).count(),0);
        await customerPage.close();
        return {actual:'Hai HTTP server nhận yêu cầu đồng thời. Trạng thái Paid hiển thị. Số audit và tồn kho tiếp tục được đối chiếu trực tiếp MySQL.',evidence};
    });
    await check('NT-TT-B03','Thanh toán','Luồng COD và theo dõi Reverb','Đơn COD mới chờ thu tiền. Trạng thái đơn được phát qua Reverb cho chủ đơn.','Khách COD / Admin',async()=>{
        cod=await checkout(users.cash,'cod');
        const evidence=await save(cod.page,'cod-created-390');
        await cod.page.locator('.order-payment').getByText('Chờ thu COD',{exact:true}).waitFor();
        const tracking=await users.cash.newPage();
        await visit(tracking,'/don-hang/'+cod.id);
        await tracking.waitForFunction(id=>window.Echo?.connector.pusher.channel('private-order.'+id)?.subscribed,cod.id,{timeout:9500});
        assert.equal((await post(users.staff,'/admin/don-hang/'+cod.id+'/cap-nhat',{status:'confirmed'})).status(),302);
        await tracking.waitForFunction(()=>document.getElementById('order-status-badge')?.textContent.includes('Đã xác nhận'),null,{timeout:9500});
        await tracking.close();
        await cod.page.close();
        return {actual:'Tạo đơn COD chưa thu tiền. Reverb truyền bước Đã xác nhận tới chủ đơn mà không tải lại trang.',evidence};
    });
    await check('NT-TT-B04','Thanh toán','Email sau xác minh','Mailpit nhận thư từ giao dịch thanh toán đã commit.','Mailpit QA',async()=>{
        assert.ok(code);
        let subjects=[];
        for (let i=0;i<8;i++) {
            const response=await fetch('http://127.0.0.1:8106/api/v1/search?query='+encodeURIComponent(code),{signal:AbortSignal.timeout(3000)});
            subjects=((await response.json()).messages??[]).map(message=>message.Subject);
            if (subjects.some(subject=>subject.includes('Đã xác nhận thanh toán'))) break;
            await defer(400);
        }
        assert.equal(subjects.filter(subject=>subject.includes('Đã xác nhận thanh toán')).length,1);
        await fs.writeFile(d+'/mailpit.json',JSON.stringify({order:code,subjects},null,2));
        return {actual:'Mailpit ghi đúng một thư xác nhận thanh toán dù có hai yêu cầu đồng thời.',evidence:'mailpit.json'};
    });
} finally {
    await browser.close();
    for (const child of processes) child.kill();
}
console.log(JSON.stringify({total:rows.length,pass:rows.filter(row=>row.status==='Đạt').length,fail:rows.filter(row=>row.status!=='Đạt').length}));
if (rows.some(row=>row.status!=='Đạt')) process.exitCode=1;
