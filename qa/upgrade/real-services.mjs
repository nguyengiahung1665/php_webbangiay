import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import {createRequire} from 'node:module';
import {randomUUID} from 'node:crypto';
import {spawn} from 'node:child_process';
import path from 'node:path';

const require = createRequire(import.meta.url);
const {chromium} = require('../node_modules/playwright');
const baseURL = 'http://127.0.0.1:8191';
const mail = 'http://127.0.0.1:8106';
const output = 'qa/upgrade/evidence/real-services.json';
const services = [];
function service(command, arguments_) {
    const child = spawn(command,arguments_,{windowsHide:true,stdio:'ignore'});
    services.push(child);
    return child;
}
const dedicated = process.argv.includes('--serve');
if (dedicated) {
    assert.equal(process.env.DB_DATABASE,'sneakershop_upgrade_http');
    assert.equal(process.env.DB_PORT,'3307');
    service('php',['artisan','reverb:start','--host=127.0.0.1','--port=8192']);
    service('C:/laragon/bin/mailpit/1.22.3/mailpit.exe',['--listen=127.0.0.1:8106','--smtp=127.0.0.1:1126',
        '--database='+path.join(process.env.TEMP,'sneakershop-upgrade-realtime.db')]);
    service('php',['artisan','queue:work','--sleep=1','--tries=1','--timeout=10']);
    await new Promise(resolve=>setTimeout(resolve,2300));
}
const results=[];
const browser = await chromium.launch({headless:true,
    executablePath:process.env.LOCALAPPDATA+'/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
let status = 'Đạt';
let actual;
async function token(ctx) {
    const reply=await ctx.request.get('/');
    assert.equal(reply.status(),200);
    const csrf=(await reply.text()).match(/name="csrf-token"\s+content="([^"]+)"/)?.[1];
    assert.ok(csrf);
    return csrf;
}
async function post(ctx,route,form) {
    return ctx.request.post(route,{maxRedirects:0,form:{_token:await token(ctx),...form}});
}
try {
    const admin = await browser.newContext({baseURL,viewport:{width:1440,height:900}});
    const owner = await browser.newContext({baseURL,viewport:{width:390,height:844}});
    const unique = randomUUID().slice(0,8);
    const email = 'notify-'+unique+'@example.test';
    const password = 'qa-notify-'+unique;
    assert.equal((await post(admin,'/dang-nhap',{email:'admin@webanhang.com',password:'12345678'})).status(),302);
    assert.equal((await post(owner,'/dang-ky',{name:'Thông báo QA',email,password,password_confirmation:password})).status(),302);
    const dashboard = await admin.newPage();
    assert.equal((await dashboard.goto('/admin',{waitUntil:'domcontentloaded'})).status(),200);
    await dashboard.waitForFunction(() => window.Echo?.connector.pusher.channel('private-admin.orders')?.subscribed,{},{timeout:15000});
    const login = await owner.request.post('/api/login',{data:{email,password},headers:{Accept:'application/json'}});
    assert.equal(login.status(),200);
    const headers={Authorization:'Bearer '+(await login.json()).token,Accept:'application/json'};
    const productList=await owner.request.get('/api/products',{headers});
    const productCard=(await productList.json()).data[0];
    const product=(await (await owner.request.get('/api/products/'+productCard.slug,{headers})).json()).data;
    const variant=product.variants.find(v=>v.stock>0);
    assert.ok(variant);
    const cart=await owner.request.post('/api/cart',{data:{product_id:product.id,product_variant_id:variant.id,quantity:1},headers});
    assert.equal(cart.status(),201);
    const placed=await owner.request.post('/api/orders',{headers,data:{full_name:'Thông báo QA',email,phone:'0912345678',address:'QA'}});
    assert.equal(placed.status(),201);
    const order=(await placed.json()).data;
    await dashboard.locator('#notification-bell').click();
    await dashboard.locator('#notification-list a[href$="/'+order.id+'"]').waitFor({state:'visible',timeout:18000});
    const customerPage = await owner.newPage();
    assert.equal((await customerPage.goto('/don-hang/'+order.id,{waitUntil:'domcontentloaded'})).status(),200);
    await customerPage.waitForFunction(
        id => window.Echo?.connector.pusher.channel('private-order.'+id)?.subscribed,order.id,{timeout:15000});
    for (const state of ['confirmed','processing','shipping','delivered']) {
        assert.equal((await post(admin,'/admin/don-hang/'+order.id+'/cap-nhat',{status:state})).status(),302);
    }
    await customerPage.waitForFunction(() => document.getElementById('order-status-badge')?.textContent.includes('Chờ khách xác nhận'),{},{timeout:18000});
    let deliveredMail = false;
    for (let attempt=0; attempt<20; attempt++) {
        const response = await fetch(mail+'/api/v1/search?query='+encodeURIComponent(order.order_code),{signal:AbortSignal.timeout(5000)});
        if (!response.ok) break;
        const messages = (await response.json()).messages ?? [];
        deliveredMail = messages.some(message=>message.Subject.includes(order.order_code) && /Chờ khách xác nhận/i.test(message.Subject))
            && messages.some(message=>message.Subject.includes(order.order_code) && /Xác nhận đơn/i.test(message.Subject));
        if (deliveredMail) break;
        await new Promise(resolve=>setTimeout(resolve,450));
    }
    assert.ok(deliveredMail,'Mailpit chưa ghi nhận đủ thư đặt đơn và thư shop ghi đã giao.');
    await customerPage.screenshot({path:'qa/upgrade/evidence/order-reverb-390.png',fullPage:true});
    actual = 'Reverb truyền sự kiện đặt đơn đến admin và trạng thái đã giao tới chủ đơn. Mailpit có thư đặt đơn và thư trạng thái.';
    const check = async (id, run) => {
        try { results.push({id,status:'Đạt',role:'QA',actual:await run()}); }
        catch (error) { results.push({id,status:'Không đạt',role:'QA',actual:String(error.message).split('\n').slice(0,6).join('\n')}); }
    };
    await check('FA-092', async () => {
        for (const width of [1440,390]) {
            const stats = await admin.newPage();
            await stats.setViewportSize({width,height:900});
            assert.equal((await stats.goto('/admin',{waitUntil:'domcontentloaded'})).status(),200);
            for (const label of ['Doanh thu hoàn thành','Tổng đơn hàng','Sản phẩm','Người dùng']) {
                assert.equal(await stats.locator('.stat-grid').first().getByText(label,{exact:true}).count(),1);
            }
            const chart = await stats.locator('#revenueChart').boundingBox();
            const table = await stats.locator('.main-content .table-wrap').last().boundingBox();
            assert.ok(chart.height>0 && chart.y+chart.height<table.y);
            assert.ok(await stats.evaluate(()=>document.documentElement.scrollWidth <= innerWidth+1));
            await stats.close();
        }
        return 'Bốn KPI, biểu đồ và bảng đọc được, không đè nhau ở 1440 px và 390 px.';
    });
    const guest = await browser.newContext({baseURL});
    const stranger = await browser.newContext({baseURL});
    await check('FA-215', async () => {
        const emailB='notify-b-'+unique+'@example.test';
        await post(stranger,'/dang-ky',{name:'Khách B QA',email:emailB,password,password_confirmation:password});
        const socketId = await customerPage.evaluate(()=>window.Echo.socketId());
        assert.ok(socketId);
        const listen = async (ctx, name) => ctx.request.post('/broadcasting/auth', {
            form:{_token:await token(ctx),socket_id:socketId,channel_name:name},
            headers:{Accept:'application/json'},maxRedirects:0,
        });
        const orderChannel='private-order.'+order.id;
        assert.equal((await listen(owner,orderChannel)).status(),200);
        assert.equal((await listen(owner,'private-admin.orders')).status(),403);
        assert.equal((await listen(stranger,orderChannel)).status(),403);
        assert.equal((await listen(stranger,'private-admin.orders')).status(),403);
        assert.equal((await listen(admin,'private-admin.orders')).status(),200);
        assert.equal((await listen(guest,orderChannel)).status(),401);
        assert.equal((await post(owner,'/dang-xuat',{})).status(),302);
        assert.equal((await listen(owner,orderChannel)).status(),401);
        return 'A có quyền kênh đơn của mình, B nhận 403, admin có kênh riêng, guest và A sau logout nhận 401.';
    });
    const messageList = async query => (await (await fetch(mail+'/api/v1/search?query='+encodeURIComponent(query))).json()).messages ?? [];
    const orderLetters = await messageList(order.order_code);
    const emailCases = [
        ['FA-271','reset',/đặt lại mật khẩu/i,async()=>{
            assert.equal((await post(guest,'/quen-mat-khau',{email})).status(),302);
            for (let i=0;i<20;i++) {
                const available=await messageList('to:'+email);
                if (available.some(item=>/đặt lại mật khẩu/i.test(item.Subject))) return available;
                await new Promise(resolve=>setTimeout(resolve,500));
            }
            return [];
        }],
        ['FA-272','placed',/xác nhận đơn/i,async()=>orderLetters],
        ['FA-273','status',/cập nhật đơn hàng/i,async()=>orderLetters],
    ];
    for (const [id, label, subject, getMessages] of emailCases) {
        await check(id, async () => {
            const item=(await getMessages()).find(entry=>subject.test(entry.Subject));
            assert.ok(item,'Thiếu thư QA.');
            const message=await (await fetch(mail+'/api/v1/message/'+item.ID)).json();
            assert.ok(message.HTML);
            const html=message.HTML.replace(/href="[^"]*\/dat-lai-mat-khau\/[^"]*"/gi,'href="#"');
            for (const [width,height] of [[1440,900],[1024,768],[768,1024],[390,844],[320,568]]) {
                const page=await guest.newPage();
                await page.setViewportSize({width,height});
                await page.setContent(html,{waitUntil:'domcontentloaded'});
                const text=await page.locator('body').innerText();
                assert.ok(text.trim().length>50);
                assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
                if(width===390) await page.screenshot({path:'qa/upgrade/evidence/mail-'+label+'-390.png',fullPage:true});
                await page.close();
            }
            return 'Thư lấy từ Mailpit, nội dung và bố cục đọc được ở cả năm viewport.';
        });
    }
} catch (error) {
    status = 'Không đạt';
    actual = String(error.message).split('\n')[0];
} finally {
    await browser.close();
    for (const child of services) child.kill();
    results.unshift({id:'UP-RT-01',role:'Admin / Customer A',status,actual});
    await fs.writeFile(output,JSON.stringify(results,null,2));
}
console.log(status+' · '+actual);
process.exitCode=Number(results.some(item=>item.status!=='Đạt'));
