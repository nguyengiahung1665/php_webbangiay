import assert from 'node:assert/strict';
import path from 'node:path';
import { chromium,base,mail,fixtures as f,php,sql,browserOptions,output,check,signIn,loginAPI,bearer,htmlForm } from './shared.mjs';

const a='CUSTOMER_A', b='CUSTOMER_B',d='ADMIN';
const helper='qa/final-acceptance/run-tools/fixture.php';
const browser=await chromium.launch(browserOptions);
const roles=[a,b,d],sessions={};
const v=f.variants['sku-price'], product=f.products['sku-price'];
let order=null;
const ops={actors:roles,viewport:'1440×900',tool:'Chromium + WebSocket Reverb + HTTP + MySQL QA'};
const connected=(p)=>p.waitForFunction(()=>window.Echo?.connector?.pusher?.connection?.state==='connected',{},{timeout:18000});
const sub=(p,name)=>p.waitForFunction(n=>window.Echo?.connector?.pusher?.channel(n)?.subscribed===true,name,{timeout:18000});
async function go(p,url) {
    const res=await p.goto(base+url,{waitUntil:'domcontentloaded'});
    assert.equal(res.status(),200,url);
}
async function mailList(email) {
    return (await (await fetch(mail+'/api/v1/search?query='+encodeURIComponent('to:'+email))).json()).messages||[];
}
async function findMail(email,pattern) {
    for(let i=0;i<25;i++){
        const match=(await mailList(email)).find(x=>pattern.test(x.Subject));
        if(match)return await (await fetch(mail+'/api/v1/message/'+match.ID)).json();
        await new Promise(r=>setTimeout(r,350));
    }
    assert.fail('Mailpit chưa nhận email theo mã đơn QA trong thời gian kiểm');
}
async function shot(p,name) {
    const file='realtime-'+name+'.png';
    await p.screenshot({path:path.join(output,file),animations:'disabled'});
    return 'evidence/'+file;
}
const pay=(acc,full='QA <em data-qa-notification>receiver</em>')=>({full_name:full,email:acc.email,phone:'0900000010',address:'QA receiver address'});
const channelAuth=async(session,channel)=>{
    const socket=await session.p.evaluate(()=>window.Echo?.socketId()||null);
    assert.ok(socket,'Thiếu socket id từ kết nối thật');
    return session.c.request.post(base+'/broadcasting/auth',{form:{socket_id:socket,channel_name:channel,_token:session.csrf},maxRedirects:0});
};
try{
    for(const role of roles) {
        const account=php(helper,'user',role), c=await browser.newContext({viewport:{width:1440,height:900}});
        const p=await c.newPage();
        const sockets=[];
        p.on('websocket',sock=>{
            if(new URL(sock.url()).port==='8098') {
                sockets.push({port:8098,records:[]});
                sock.on('framereceived',frame=>{
                    try {
                        const data=JSON.parse(frame.payload);
                        if(['order.placed','status.updated'].includes(data.event)){
                            const event=JSON.parse(data.data);
                            sockets.at(-1).records.push({event:data.event,orderId:event.id||null,status:event.status||null});
                        }
                    } catch {}
                });
            }
        });
        const csrf=await signIn(c.request,role,account);
        const token=await loginAPI(c.request,role,account);
        sessions[role]={account,c,p,csrf,token,sockets};
        await go(p,role===d?'/admin/don-hang':'/don-hang/'+account.order);
    }
    const admin=sessions[d],buyer=sessions[a],other=sessions[b];
    const wsCase=await check('realtime','FA-186','Kết nối bundle đang phục vụ tại QA, kiểm kênh private của admin và owner ở ba browser context',async seen=>{
        for(const s of [admin,buyer,other])await connected(s.p);
        await sub(admin.p,'private-admin.orders');
        await sub(buyer.p,'private-order.'+buyer.account.order);
        await sub(other.p,'private-order.'+other.account.order);
        seen.js=(await admin.p.locator('script[type=module][src]').first().getAttribute('src')).split('/').at(-1);
        seen.ports=roles.map(role=>sessions[role].sockets.map(x=>x.port));
        assert.ok(seen.ports.every(values=>values.includes(8098)));
    },ops);
    if(wsCase!=='Đạt')throw new Error('Kết nối socket QA không đủ để thực hiện ca liên quan');
    await check('realtime','FA-133','Kiểm authorization kênh admin và kênh order A từ mọi context đang nối socket và guest',async seen=>{
        const ids=['private-admin.orders','private-order.'+buyer.account.order,'private-order.'+other.account.order];
        const result={};
        for(const role of roles)result[role]=await Promise.all(ids.map(channel=>channelAuth(sessions[role],channel).then(r=>r.status())));
        const guest=await browser.newContext();
        try{
            const resp=await guest.request.post(base+'/broadcasting/auth',{form:{socket_id:'1567.1837',channel_name:ids[1]},maxRedirects:0});
            result.GUEST=resp.status();
        }finally{await guest.close();}
        seen.acl=result;
        assert.deepEqual(result.ADMIN,[200,200,200]);assert.deepEqual(result.CUSTOMER_A,[403,200,403]);
        assert.deepEqual(result.CUSTOMER_B,[403,403,200]);assert.ok([302,401].includes(result.GUEST));
    },{...ops,actors:['GUEST',...roles]});
    await check('realtime','FA-131','Tạo đơn COD A thực qua API, chờ chuông admin nhận thông báo WS, đối chiếu mã và kiểm nội dung HTML dạng text',async seen=>{
        const add=await buyer.c.request.post(base+'/api/cart',{headers:bearer(buyer.token),data:{product_id:product.id,product_variant_id:v.id,quantity:2}});
        assert.equal(add.status(),201);
        const before=Number(sql('SELECT stock FROM product_variants WHERE id='+v.id));
        const r=await buyer.c.request.post(base+'/api/orders',{headers:bearer(buyer.token),data:pay(buyer.account)});
        assert.equal(r.status(),201);
        order=(await r.json()).data;
        seen.order=order.id;seen.code=order.order_code;seen.total=order.total_price;
        assert.equal(order.total_price,1300000);assert.equal(order.shipping_fee,0);
        assert.equal(Number(sql('SELECT stock FROM product_variants WHERE id='+v.id)),before-2);
        await admin.p.locator('#notification-bell').click();
        const entry=admin.p.locator('#notification-list a[href$="/'+order.id+'"]');
        await entry.waitFor({state:'visible',timeout:16000});
        assert.match(await entry.innerText(),new RegExp(order.order_code));
        assert.match(await entry.innerText(),/<em data-qa-notification>/);
        assert.equal(await entry.locator('[data-qa-notification]').count(),0);
        seen.admitted=admin.sockets.flatMap(s=>s.records).some(e=>e.event==='order.placed'&&e.orderId===order.id);
        assert.equal(seen.admitted,true);
        seen.capture=await shot(admin.p,'admin-bell');
    },{...ops,actors:['CUSTOMER_A','ADMIN','SYSTEM']});
    if(!order)throw new Error('Không tạo được đơn QA cần thiết cho realtime/mail');
    await check('realtime','FA-130','Thao tác chuông, đánh dấu đã đọc và kiểm lưu sau reload trong context admin',async seen=>{
        assert.equal(await admin.p.locator('#notification-panel').isVisible(),true);
        await admin.p.locator('#notifications-mark-read').click();
        assert.equal(await admin.p.locator('#notification-count').isVisible(),false);
        await admin.p.reload({waitUntil:'domcontentloaded'});
        await admin.p.locator('#notification-bell').click();
        seen.present=await admin.p.locator('#notification-list a[href$="/'+order.id+'"]').count();
        assert.equal(seen.present,1);assert.equal(await admin.p.locator('#notification-count').isVisible(),false);
    },{...ops,actors:['ADMIN']});
    await check('realtime','FA-132','A đăng ký đơn mới, B đăng ký đơn riêng. Admin cập nhật trạng thái và đo DOM/frames không reload',async seen=>{
        await go(buyer.p,'/don-hang/'+order.id);
        await connected(buyer.p);await sub(buyer.p,'private-order.'+order.id);
        const tag='unchanged-order-document';
        await buyer.p.evaluate(t=>window.qaDocumentTag=t,tag);
        const oldB=await other.p.locator('#order-status-badge').innerText();
        const access=await channelAuth(other,'private-order.'+order.id);assert.equal(access.status(),403);
        const response=await admin.c.request.post(base+'/admin/don-hang/'+order.id+'/cap-nhat',htmlForm(admin.csrf,{status:'processing'}));
        assert.equal(response.status(),302);
        await buyer.p.waitForFunction(()=>document.getElementById('order-status-badge')?.textContent.includes('Đang xử lý'),{},{timeout:16000});
        assert.equal(await buyer.p.evaluate(()=>window.qaDocumentTag),tag);
        assert.equal(await other.p.locator('#order-status-badge').innerText(),oldB);
        assert.equal(other.sockets.flatMap(s=>s.records).some(e=>e.event==='status.updated'),false);
        const db=sql('SELECT status FROM orders WHERE id='+order.id);assert.equal(db,'processing');
        seen.ownerLabel=await buyer.p.locator('#order-status-badge').innerText();
        seen.otherUnchanged=true;seen.noReload=true;seen.capture=await shot(buyer.p,'customer-order');
    },{...ops,actors:['CUSTOMER_A','CUSTOMER_B','ADMIN','SYSTEM']});
    await check('realtime','FA-184','Đối chiếu socket QA, kênh riêng và bundle cổng 8000 chỉ bằng truy cập công khai',async seen=>{
        const r=await fetch('http://127.0.0.1:8000/');seen.liveHttp=r.status;
        assert.equal(r.status,200);const body=await r.text();
        seen.liveAsset=body.match(/\/build\/assets\/app-[^" >]+\.js/)?.[0];assert.ok(seen.liveAsset);
        for(const role of roles)await connected(sessions[role].p);
        const owner=await channelAuth(buyer,'private-order.'+order.id);
        const denied=await channelAuth(other,'private-order.'+order.id);
        seen.owner=owner.status();seen.other=denied.status();
        seen.liveAuthenticatedSocket='production-like 8000 outside QA write/session scope';
        assert.equal(owner.status(),200);assert.equal(denied.status(),403);
    },{...ops,actors:[...roles,'SYSTEM']});
    for(const id of ['FA-134','FA-185'])await check('mail',id,'Lấy email xác nhận thực từ Mailpit qua queue, xác minh người nhận, SKU, giá và tổng với MySQL',async seen=>{
        const doc=await findMail(buyer.account.email,new RegExp('Xác nhận đơn hàng.*'+order.order_code));
        assert.ok(doc.To?.some(entry=>entry.Address===buyer.account.email));
        const plain=(doc.HTML||'').replace(/<[^>]*>/g,' ');
        const itemPrice=sql('SELECT product_price FROM order_items WHERE order_id='+order.id);
        assert.equal(itemPrice,'650000');assert.match(plain,/650[.,]000/);assert.match(plain,/1[.,]300[.,]000/);
        assert.match(plain,new RegExp(v.sku));
        seen.order=order.order_code;seen.sku=v.sku;seen.location='Mailpit QA';seen.total=order.total_price;
    },{actors:['CUSTOMER_A','SYSTEM'],tool:'Laravel Queue worker / Mailpit / MySQL'});
    await check('mail','FA-135','Lấy email trạng thái trong Mailpit và đối chiếu trạng thái mới của DB và người nhận',async seen=>{
        const doc=await findMail(buyer.account.email,new RegExp('Cập nhật đơn hàng.*'+order.order_code));
        assert.match(doc.Subject,/Đang xử lý/);
        assert.ok(doc.To?.some(entry=>entry.Address===buyer.account.email));
        assert.equal(sql('SELECT status FROM orders WHERE id='+order.id),'processing');
        seen.order=order.order_code;seen.status='processing';
    },{actors:['ADMIN','SYSTEM'],tool:'Laravel Queue worker / Mailpit / MySQL'});
} finally {
    await browser.close();
}
