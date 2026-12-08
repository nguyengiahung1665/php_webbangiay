import assert from 'node:assert/strict';
import {chromium,browserOptions,base,check,php,sql,signIn,htmlForm,pathOnly,csrf} from './shared.mjs';

const helper='qa/final-acceptance-after-fix/run-tools/fixture.php';
const roles=['CUSTOMER_A','CUSTOMER_B','ADMIN'];
const browser=await chromium.launch(browserOptions);
const ctx={};
try{
 await check('realtime','FA-215','Kết nối Reverb bằng context riêng, so auth theo role, gửi event thật rồi logout A và thử auth lại bằng session hiện tại',async seen=>{
    const guest=await browser.newContext({baseURL:base});
    for(const role of roles){
        const account=php(helper,'user',role);
        const c=await browser.newContext({baseURL:base});
        const t=await signIn(c.request,role,account);const page=await c.newPage();
        const route=role==='ADMIN'?'/admin':'/don-hang/'+account.order;
        const r=await page.goto(route,{waitUntil:'load'});assert.equal(r.status(),200);
        await page.waitForFunction(()=>window.Echo?.connector.pusher.connection.state==='connected');
        const socket=await page.evaluate(()=>window.Echo.socketId());assert.ok(socket);
        ctx[role]={account,c,t,page,socket};
    }
    const [a,b,d]=roles.map(role=>ctx[role]);
    const orderA=a.account.order;
    const chan='private-order.'+orderA;
    const toAuth=(r,channel,socket,t,headers={})=>r.post('/broadcasting/auth',{...htmlForm(t,{channel_name:channel,socket_id:socket}),headers});
    const checkChannels=async obj=>await Promise.all([chan,'private-admin.orders'].map(async n=>(await toAuth(obj.c.request,n,obj.socket,obj.t)).status()));
    const pre=Object.fromEntries(await Promise.all(roles.map(async role=>[role,await checkChannels(ctx[role])])));
    assert.deepEqual(pre,{CUSTOMER_A:[200,403],CUSTOMER_B:[403,403],ADMIN:[200,200]});
    const noGuest=await toAuth(guest.request,chan,a.socket,'',{Accept:'application/json'});assert.equal(noGuest.status(),401);
    const bOld=await b.page.locator('#order-status-badge').innerText();
    await a.page.waitForFunction(n=>window.Echo?.connector.pusher.channel(n)?.subscribed===true,chan);
    await a.page.evaluate(()=>{window.qaAcceptanceMarker=true});
    const update=await d.c.request.post('/admin/don-hang/'+orderA+'/cap-nhat',htmlForm(d.t,{status:'processing'}));assert.equal(update.status(),302);
    await a.page.waitForFunction(()=>document.getElementById('order-status-badge')?.textContent.includes('Đang xử lý'));
    assert.equal(await a.page.evaluate(()=>window.qaAcceptanceMarker),true);
    assert.equal(await b.page.locator('#order-status-badge').innerText(),bOld);
    assert.equal(sql('SELECT status FROM orders WHERE id='+orderA),'processing');
    const logout=await a.c.request.post('/dang-xuat',htmlForm(a.t,{}));assert.equal(logout.status(),302);
    await a.page.goto('/');const anonymous=await csrf(a.c.request,'/');
    const postLogout=await Promise.all([chan,'private-admin.orders'].map(async n=>(await toAuth(a.c.request,n,a.socket,anonymous,{Accept:'application/json'})).status()));
    assert.deepEqual(postLogout,[401,401]);
    const hidden=await a.c.request.get('/don-hang/'+orderA,{maxRedirects:0});assert.equal(pathOnly(hidden),'/dang-nhap');
    seen.before=pre;seen.guest=noGuest.status();seen.afterLogout=postLogout;seen.ownerUpdatedWithoutReload=true;seen.otherUnchanged=true;
 },{actors:['GUEST','CUSTOMER_A','CUSTOMER_B','ADMIN'],viewport:'1440×900',tool:'Chromium + Reverb + Laravel HTTP + MySQL QA'});
}finally{await browser.close()}
