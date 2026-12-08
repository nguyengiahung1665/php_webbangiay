import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import { randomBytes } from 'node:crypto';
import { base, mail, runtime, fixtures as f, check, newReq, signIn, loginAPI, bearer, csrf, htmlForm, pathOnly, php, sql, sqlQuote } from './shared.mjs';

const plan=JSON.parse(await fs.readFile(path.join(runtime,'execution/plan.json'),'utf8'));
const helper='qa/final-acceptance-after-fix/run-tools/fixture.php';
const actors=['CUSTOMER_A','CUSTOMER_B','ADMIN'];
const actor={};
const browser={};
const tokens={};
const label='QA Contract '+randomBytes(5).toString('hex');
const jsonHeaders={Accept:'application/json'};
const fixture=php(helper,'catalog','1').products[0];
sql("UPDATE products SET name='QA Final shipping-exact · isolated',price=500000 WHERE id="+fixture.id);
sql('UPDATE product_variants SET stock=120,price=500000 WHERE id='+fixture.variant);
const product={id:fixture.id,slug:fixture.slug};
const variant={id:fixture.variant};
const categoryID=Number(sql("SELECT id FROM categories WHERE slug='qa-final-cat-running'"));
const brandID=Number(sql("SELECT id FROM brands WHERE slug='qa-final-brand-running'"));
const guest=await newReq();
const contexts=[guest];
const extraCtx=async()=>{const c=await newReq();contexts.push(c);return c;};
const scopedUid=who=>actor[who].id;
const count=(table,where)=>Number(sql('SELECT COUNT(*) FROM '+table+' WHERE '+where));
const qaTax={};
const orderPath='/don-hang/';
const cartId={};
const newCode=()=>randomBytes(5).toString('hex');
const html=(await import('./shared.mjs')).htmlForm;

function variantState() {
    return Number(sql('SELECT stock FROM product_variants WHERE id='+variant.id));
}
const inUser=who=>'user_id='+scopedUid(who);
const inventory=who=>count('orders',inUser(who));
const ownLine=who=>Number(sql('SELECT id FROM cart_items WHERE '+inUser(who)+' ORDER BY id DESC LIMIT 1'));
const getOpt=(method)=>({method,maxRedirects:0});
async function callGet(client,url,seen,expect=200,useHead=true,opts={}) {
    const r=await client.get(url,{maxRedirects:0,...opts});seen.get=r.status();
    assert.equal(r.status(),expect,url);
    if(useHead) {
        const h=await client.head(url,{maxRedirects:0,...opts}); seen.head=h.status();
        assert.equal(h.status(),expect,'HEAD '+url);assert.equal((await h.body()).length,0);
    }
    return r;
}
async function webPost(client,url,token,data,seen,status=302,opts={}) {
    const r=await client.post(url,{...html(token,data),...opts});
    seen.status=r.status(); seen.destination=pathOnly(r);
    assert.equal(r.status(),status,url);
    if(status===302)assert.notEqual(seen.destination,'/dang-nhap','Bị đưa về đăng nhập');
    return r;
}
async function api(client,method,url,token,data,seen,status=200) {
    const r=await client.fetch(url,{method,data,headers:token?bearer(token):jsonHeaders,maxRedirects:0});
    seen.status=r.status();
    assert.equal(r.status(),status,method+' '+url);
    assert.match(r.headers()['content-type']||'',/json/);
    return r.json();
}
async function addAPI(who) {
    const r=await browser[who].post('/api/cart',{data:{product_id:product.id,product_variant_id:variant.id,quantity:1},headers:bearer(tokens[who])});
    assert.equal(r.status(),201);
    return (await r.json()).data;
}
const validProfile={name:'QA Updated',phone:'0900000099',gender:'other',province_code:f.province,ward_code:f.ward,address_detail:'QA local detail'};
const delivery=who=>({full_name:'QA Receiver',email:actor[who].email,phone:'0900000067',province_code:f.province,ward_code:f.ward,address_detail:'Acceptance local',note:'QA contract',address:'Acceptance local'});
function routeParts(value) { const [m,...u]=value.split(' '); return [m,u.join(' ')]; }
async function obtainReset(client,user) {
    const token=await csrf(client,'/quen-mat-khau');
    const reply=await client.post('/quen-mat-khau',htmlForm(token,{email:user.email}));
    assert.equal(reply.status(),302);
    for(let i=0;i<20;i++){
        const r=await (await fetch(mail+'/api/v1/search?query='+encodeURIComponent('to:'+user.email))).json();
        const m=(r.messages||[]).find(x=>/mật khẩu/i.test(x.Subject||''));
        if(m){
            const email=await (await fetch(mail+'/api/v1/message/'+m.ID)).json();
            const link=(email.HTML||'').match(/https?:\/\/[^" <]+\/dat-lai-mat-khau\/[^" <]+/)?.[0];
            assert.ok(link,'Email reset không có link');
            const url=new URL(link.replaceAll('&amp;','&'));
            assert.equal(url.origin,base);
            return url;
        }
        await new Promise(r=>setTimeout(r,250));
    }
    throw new Error('Chưa nhận email reset qua SMTP QA');
}
function newActor(who) {return php(helper,'user',who);}
const rec={};
const routeCase=async(id,method,uri,role,seen)=>{
    const client=role==='GUEST'||role==='OPS_QA'?guest:browser[role];
    const token=tokens[role];
    const web=rec[role];
    const alias=method+' '+uri;
    if(uri.startsWith('/api/')) {
        if(uri==='/api/login') { const c=actor.CUSTOMER_A; const j=await api(guest,'POST',uri,null,{email:c.email,password:c.password},seen); assert.equal(j.user.id,c.id); assert.match(j.token,/^\d+\|/);return; }
        if(uri==='/api/register') {
            const email='register-'+newCode()+'@qa.test',pass=randomBytes(16).toString('hex');
            const j=await api(guest,'POST',uri,null,{name:'QA registered',email,password:pass,password_confirmation:pass},seen,201);
            assert.equal(j.user.email,email);assert.equal(j.user.is_admin,false);assert.equal(count('users','email='+sqlQuote(email)),1);assert.match(j.token,/^\d+\|/);return;
        }
        if(uri==='/api/logout') {
            const throwaway=await loginAPI(client,role,actor[role]);
            await api(client,'POST',uri,throwaway,undefined,seen);
            await api(client,'GET','/api/profile',throwaway,undefined,{},401);
            assert.equal((await api(client,'GET','/api/profile',token,undefined,{})).data.id,scopedUid(role));return;
        }
        if(method==='GET') {
            let endpoint=uri.replace('{slug}',uri.includes('/categories')?'qa-final-cat-running':uri.includes('/brands')?'qa-final-brand-running':product.slug)
                .replace('{id}',actor[role]?.order||'');
            const r=await callGet(client,endpoint,seen,200,true,{headers:token?bearer(token):jsonHeaders});
            assert.match(r.headers()['content-type']||'',/json/); const result=await r.json();
            assert.ok(result.data!==undefined,'JSON thiếu data');
            if(uri==='/api/products'){assert.ok(result.links&&result.meta);assert.ok(result.data.every(row=>row.slug!==f.products.hidden.slug));}
            if(uri==='/api/products/{slug}') {assert.equal(result.data.slug,product.slug);assert.ok(result.related_products.length<=4);assert.ok(result.data.variants.some(v=>v.id===variant.id));}
            if(uri==='/api/orders/{id}') {assert.equal(result.data.id,actor[role].order);assert.ok(result.data.items.length>0);}
            if(uri==='/api/orders'){assert.ok(result.data.some(d=>d.id===actor[role].order));assert.ok(!result.data.some(d=>d.id===f.orders['PENDING-A']));}
            if(uri==='/api/profile'){assert.equal(result.data.id,scopedUid(role));assert.ok(!('password' in result.data));}
            if(uri==='/api/cart'){assert.equal(result.data.length,count('cart_items',inUser(role)));assert.equal(result.meta.subtotal,result.data.reduce((v,x)=>v+x.subtotal,0));}
            if(uri==='/api/wishlist')assert.equal(result.data.length,count('wishlists',inUser(role)));
            if(uri==='/api/categories/{slug}')assert.equal(result.data.id,categoryID);
            if(uri==='/api/brands/{slug}')assert.equal(result.data.id,brandID);
            seen.items=Array.isArray(result.data)?result.data.length:'resource';return;
        }
        if(alias==='POST /api/cart') {
            const j=await api(client,method,uri,token,{product_id:product.id,product_variant_id:variant.id,quantity:1},seen,201);
            cartId[role]=j.data.id;assert.equal(j.data.product_variant.id,variant.id);
            assert.equal(j.data.quantity,1);assert.equal(ownLine(role),j.data.id);return;
        }
        if(uri==='/api/cart/{id}') {
            const line=cartId[role]||ownLine(role);
            assert.ok(line);
            const j=await api(client,method,uri.replace('{id}',line),token,method==='PUT'?{quantity:2}:undefined,seen);
            if(method==='PUT') {
                assert.equal(j.data.quantity,2);assert.equal(Number(sql('SELECT quantity FROM cart_items WHERE id='+line)),2);
            }else assert.equal(count('cart_items','id='+line),0);
            return;
        }
        if(alias==='POST /api/orders') {
            await addAPI(role);
            const before=inventory(role),stock=variantState();
            const j=await api(client,method,uri,token,delivery(role),seen,201);
            assert.equal(j.data.status,'pending');assert.equal(j.data.total_price,500000);
            assert.equal(j.data.items[0].product_price,500000);assert.equal(inventory(role),before+1);
            assert.equal(stock-variantState(),1);assert.equal(count('cart_items',inUser(role)),0);
            seen.orderId=j.data.id;seen.stockDelta=-1;return;
        }
        if(alias==='PUT /api/profile') {
            await api(client,method,uri,token,{name:'QA '+role+' profile',phone:'0900000099',address:'QA legacy address'},seen);
            assert.equal((await api(client,'GET',uri,token,undefined,{})).data.address,'QA legacy address'); return;
        }
        if(alias==='PUT /api/profile/password') {
            const fresh=randomBytes(16).toString('hex');
            await api(client,method,uri,token,{current_password:actor[role].password,new_password:fresh,new_password_confirmation:fresh},seen);
            actor[role].password=fresh;
            const j=await api(client,'POST','/api/login',null,{email:actor[role].email,password:fresh},{});
            assert.equal(j.user.id,scopedUid(role)); return;
        }
        if(alias==='POST /api/products/{slug}/reviews') {
            const endpoint=uri.replace('{slug}',f.products.reviewed.slug);
            const j=await api(client,method,endpoint,token,{rating:5,comment:'QA API review'},seen,201);
            assert.equal(j.data.rating,5);assert.equal(j.data.comment,'QA API review');
            assert.equal(count('reviews',inUser(role)+' AND product_id='+f.products.reviewed.id),1);
            assert.match((await (await guest.get('/san-pham/'+f.products.reviewed.slug)).text()),/QA API review/);return;
        }
        if(alias==='POST /api/wishlist/{product}') {
            const j=await api(client,method,uri.replace('{product}',product.id),token,{},seen);
            assert.equal(j.wished,true);assert.equal(count('wishlists',inUser(role)+' AND product_id='+product.id),1);return;
        }
        throw new Error('Thiếu handler '+alias);
    }
    if(uri==='/broadcasting/auth') {
        const channel=method==='GET'?'private-order.'+actor.CUSTOMER_A.order:'private-admin.orders';
        const payload={channel_name:channel,socket_id:'1567.1837'};
        const r=method==='GET'?await client.get(uri,{params:payload,maxRedirects:0}):await client.post(uri,{form:{...payload,_token:web},maxRedirects:0});
        seen.status=r.status(); assert.equal(r.status(),200);
        assert.match((await r.json()).auth,/^[^:]+:[a-f0-9]{64}$/);
        const denied=await browser.CUSTOMER_B.post(uri,{form:{...payload,_token:rec.CUSTOMER_B},maxRedirects:0});
        seen.otherStatus=denied.status();assert.equal(denied.status(),403);return;
    }
    if(uri==='/storage/{path}') {
        const signed=php(helper,'signed');
        if(method==='GET'){
            const fixture=await callGet(guest,'/storage/products/qa-final-main.jpg',seen);
            assert.match(fixture.headers()['content-type']||'',/image/);
            const download=await guest.get(signed.get), expired=await guest.get(signed.expired),
                unsigned=await guest.get('/storage/'+signed.privatePath);
            seen.signed=download.status();seen.expired=expired.status();seen.unsigned=unsigned.status();
            assert.equal(download.status(),200);assert.equal(await download.text(),'QA signed download');
            assert.equal(expired.status(),403);assert.equal(unsigned.status(),403);return;
        }
        const payload='QA signed upload';
        const okay=await guest.put(signed.put,{data:payload});
        const expired=await guest.put(signed.expiredPut,{data:'QA expired'});
        const unsigned=await guest.put('/storage/'+signed.writePath,{data:'QA unsigned'});
        Object.assign(seen,{signed:okay.status(),expired:expired.status(),unsigned:unsigned.status()});
        assert.equal(okay.status(),204);assert.equal(expired.status(),403);assert.equal(unsigned.status(),403);
        assert.equal(php(helper,'storage-check',signed.writePath).content,payload);return;
    }
    if(uri==='/sanctum/csrf-cookie'){
        const r=await callGet(client,uri,seen,204);
        seen.xsrfCookie=r.headers()['set-cookie']?.includes('XSRF-TOKEN=')||false;assert.ok(seen.xsrfCookie);return;
    }
    if(method==='GET') {
        let target=uri.replace('{slug}',uri.startsWith('/danh-muc')?'qa-final-cat-running':uri.startsWith('/thuong-hieu')?'qa-final-brand-running':product.slug);
        target=target.replace('{id}',uri.includes('/admin/danh-muc')?categoryID:uri.includes('/admin/thuong-hieu')?brandID:uri.includes('/admin/san-pham')?product.id:actor[role]?.order||actor.ADMIN.order);
        let r;
        if(uri.includes('{token}')){
            const clientOwn=await extraCtx(), customer=newActor('CUSTOMER_A');
            const url=await obtainReset(clientOwn,customer);
            r=await callGet(clientOwn,url.toString(),seen);
        } else if(uri==='/dat-hang') {
            if(!ownLine(role))await addAPI(role);
            r=await callGet(client,target,seen);
        } else r=await callGet(client,target,seen);
        const html=await r.text();
        if(uri==='/up')assert.match(html,/Application up|UP|200|Laravel/);
        else assert.match(html,/<(?:!DOCTYPE html|html\b)/i);
        if(uri==='/')assert.match(html,/BƯỚC RA|BỨT PHÁ/);
        if(uri==='/dat-hang')assert.match(html,/checkout-form/);
        if(uri==='/don-hang/{id}'||uri==='/dat-hang/thanh-cong/{id}')assert.match(html,new RegExp(actor[role].code));
        if(uri==='/don-hang')assert.match(html,/Đơn hàng|đơn hàng/);
        if(uri==='/san-pham/{slug}')assert.match(html,/QA Final shipping-exact/);
        if(uri==='/danh-muc/{slug}')assert.match(html,/QA Category running/);
        if(uri==='/thuong-hieu/{slug}')assert.match(html,/QA Brand running/);
        if(uri==='/thong-tin')assert.match(html,/province_code/);
        if(uri==='/gio-hang')assert.match(html,/Giỏ hàng/);
        if(uri==='/yeu-thich')assert.match(html,/Yêu thích/);
        if(uri.startsWith('/admin'))assert.match(html,/SneakerShop|Quản lý/i);
        return;
    }
    if(uri.startsWith('/admin')) {
        if(uri.includes('/don-hang/')){
            const id=actor.ADMIN.order;
            await webPost(client,uri.replace('{id}',id),web,{status:'processing'},seen);
            assert.equal(sql('SELECT status FROM orders WHERE id='+id),'processing');return;
        }
        const t=uri.includes('/danh-muc')?'categories':uri.includes('/thuong-hieu')?'brands':'products';
        const productData={name:label+' product',price:450000,category_id:categoryID,brand_id:brandID,status:1,'variants[0][sku]':'QAF-CONTRACT-'+newCode(),'variants[0][stock]':5,'variants[0][price]':490000};
        const fixtureData=t==='products'?productData:{name:label+' '+t,status:1};
        if(uri.endsWith('/xoa')){
            const id=qaTax[t];assert.ok(id,'Thiếu fixture xóa');
            await webPost(client,uri.replace('{id}',id),web,{},seen);
            if(t==='products')assert.equal(count(t,'id='+id+' AND deleted_at IS NOT NULL'),1);
            else assert.equal(count(t,'id='+id),0);return;
        }
        if(uri.endsWith('/sua')){
            const id=qaTax[t];assert.ok(id,'Thiếu fixture sửa');
            const data={...fixtureData,name:fixtureData.name+' updated'};
            if(t==='products'){
                delete data['variants[0][sku]'];delete data['variants[0][stock]'];delete data['variants[0][price]'];
            }
            await webPost(client,uri.replace('{id}',id),web,data,seen);
            assert.equal(sql('SELECT name FROM '+t+' WHERE id='+id),data.name);return;
        }
        await webPost(client,uri,web,fixtureData,seen);
        qaTax[t]=Number(sql('SELECT id FROM '+t+' WHERE name='+sqlQuote(fixtureData.name)));
        assert.ok(qaTax[t]>0);seen.id=qaTax[t];return;
    }
    if(uri==='/dang-nhap'||uri==='/dang-ky'||uri==='/quen-mat-khau'||uri==='/dat-lai-mat-khau') {
        const c=await extraCtx();
        if(uri==='/quen-mat-khau'){await obtainReset(c,newActor('CUSTOMER_A'));seen.emailDelivered=true;return;}
        if(uri==='/dat-lai-mat-khau'){
            const user=newActor('CUSTOMER_A'),url=await obtainReset(c,user),tokenReset=url.pathname.split('/').at(-1);
            const ct=await csrf(c,url.pathname+url.search);
            const newPass=randomBytes(16).toString('hex');
            await webPost(c,uri,ct,{token:tokenReset,email:user.email,password:newPass,password_confirmation:newPass},seen);
            assert.equal(seen.destination,'/');
            assert.equal((await api(c,'POST','/api/login',null,{email:user.email,password:newPass},{})).user.id,user.id);
            assert.equal(count('password_reset_tokens','email='+sqlQuote(user.email)),0);return;
        }
        if(uri==='/dang-nhap'){
            const user=newActor('CUSTOMER_A'); await c.get('/thong-tin',{maxRedirects:0});const ct=await csrf(c);
            await webPost(c,uri,ct,{email:user.email,password:user.password},seen);
            assert.equal(seen.destination,'/thong-tin');assert.equal((await c.get('/thong-tin')).status(),200);return;
        }
        const ct=await csrf(c,'/dang-ky'),email='reg-'+newCode()+'@qa.test',pw=randomBytes(16).toString('hex');
        await webPost(c,uri,ct,{email,name:'QA contract registration',password:pw,password_confirmation:pw},seen);
        assert.equal(seen.destination,'/');assert.equal(count('users','email='+sqlQuote(email)+' AND is_admin=0'),1);
        assert.equal((await c.get('/thong-tin')).status(),200);return;
    }
    if(uri==='/dang-xuat'){
        const c=await extraCtx(),user=newActor(role), t=await signIn(c,role,user);
        await webPost(c,uri,t,{},seen);
        const after=await c.get('/thong-tin',{maxRedirects:0});assert.equal(after.status(),302);assert.equal(pathOnly(after),'/dang-nhap');return;
    }
    if(uri==='/dat-hang'){
        if(!ownLine(role))await addAPI(role);
        const prior=inventory(role); const current=variantState();
        await webPost(client,uri,web,delivery(role),seen);
        assert.match(seen.destination,/^\/dat-hang\/thanh-cong\/\d+$/);
        assert.equal(inventory(role),prior+1);assert.equal(count('cart_items',inUser(role)),0);assert.ok(variantState()<current);
        return;
    }
    if(uri==='/gio-hang/them'){
        await webPost(client,uri,web,{product_id:product.id,product_variant_id:variant.id,quantity:1},seen);
        assert.ok(ownLine(role)>0);return;
    }
    if(uri.startsWith('/gio-hang/')){
        if(!ownLine(role))await addAPI(role);
        const line=ownLine(role);await webPost(client,uri.replace('{id}',line),web,uri.includes('cap-nhat')?{quantity:2}:{},seen);
        if(uri.includes('cap-nhat'))assert.equal(Number(sql('SELECT quantity FROM cart_items WHERE id='+line)),2);
        else assert.equal(count('cart_items','id='+line),0);return;
    }
    if(uri==='/san-pham/{slug}/danh-gia'){
        const endpoint=uri.replace('{slug}',product.slug);
        await webPost(client,endpoint,web,{rating:5,comment:'QA web review contract'},seen);
        assert.equal(count('reviews',inUser(role)+' AND product_id='+product.id),1);
        return;
    }
    if(uri==='/thong-tin'){
        await webPost(client,uri,web,validProfile,seen);
        assert.equal(sql('SELECT phone FROM users WHERE id='+scopedUid(role)),validProfile.phone);return;
    }
    if(uri==='/thong-tin/doi-mat-khau'){
        const password=randomBytes(16).toString('hex');
        await webPost(client,uri,web,{current_password:actor[role].password,new_password:password,new_password_confirmation:password},seen);
        actor[role].password=password;
        const j=await api(client,'POST','/api/login',null,{email:actor[role].email,password},{});
        assert.equal(j.user.id,scopedUid(role));return;
    }
    if(uri==='/yeu-thich/toggle/{product}'){
        const target=uri.replace('{product}',f.products['parent-sale'].id);
        await webPost(client,target,web,{},seen);
        assert.equal(count('wishlists',inUser(role)+' AND product_id='+f.products['parent-sale'].id),1);
        const rr=await client.post(target,{headers:{Accept:'application/json','X-CSRF-TOKEN':web},data:{}});
        assert.equal(rr.status(),200);assert.equal((await rr.json()).wished,false);return;
    }
    throw new Error('Handler chưa hỗ trợ '+alias);
};

try {
    for(const role of actors){
        actor[role]=newActor(role);browser[role]=await extraCtx();
        rec[role]=await signIn(browser[role],role,actor[role]);
        tokens[role]=await loginAPI(browser[role],role,actor[role]);
    }
    if(process.argv[2]!=='security-only'){
        for(const item of plan.filter(t=>t.Nguồn==='Laravel route:list')){
            const id=item['Mã testcase'];
            if(process.argv[2]==='case337'&&id!=='FA-337') continue;
            if(id==='FA-322')continue;
            const [method,uri]=routeParts(item.Endpoint);
            for(const role of item['Vai trò'].split(', ')) {
                await check('contracts',id,'Gửi '+method+' '+uri+', kiểm HTTP/HEAD, nội dung và DB QA theo hợp đồng',async seen=>{
                    await routeCase(id,method,uri,role,seen);
                },{actors:[role],tool:'HTTP Playwright request + MySQL QA'});
            }
        }
    }
    const substitute=uri=>uri.replace('{slug}',product.slug).replace('{token}','qa-invalid-reset')
        .replace('{product}',String(product.id)).replace('{id}',String(uri.startsWith('/admin/danh-muc')?categoryID:uri.startsWith('/admin/thuong-hieu')?brandID:uri.includes('don-hang')||uri.includes('orders')?f.orders['PENDING-A']:product.id));
    function dbDigest() {
        return sql('SELECT (SELECT COUNT(*) FROM products),(SELECT COUNT(*) FROM users),(SELECT COUNT(*) FROM categories),(SELECT COUNT(*) FROM brands),(SELECT COUNT(*) FROM orders),(SELECT COUNT(*) FROM cart_items),(SELECT COUNT(*) FROM reviews),(SELECT COUNT(*) FROM wishlists),(SELECT SUM(stock) FROM product_variants)');
    }
    for(let n=355;n<=361;n++){
        if(process.argv[2]==='case337')continue;
        const item=plan.find(t=>t['Mã testcase']==='FA-'+n);
        const targets=item.Endpoint.split(', ').map(routeParts);
        const id=item['Mã testcase'];
        await check('security',id,'Gọi từng method/route với quyền QA đã định và so snapshot dữ liệu trước/sau',async seen=>{
            const saved=dbDigest();
            const notes=[];
            const loops=n===358?['missing','invalid','revoked']:n===355||n===359?['GUEST']:n===356?['CUSTOMER_A']:n===357?['CUSTOMER_B']:n===360?['MIXED']:actors;
            let revoked;
            if(n===358){
                revoked=await loginAPI(browser.CUSTOMER_A,'CUSTOMER_A',actor.CUSTOMER_A);
                await api(browser.CUSTOMER_A,'POST','/api/logout',revoked,undefined,{});
            }
            const failures=[];
            for(const tag of loops){
                for(const [method,uri] of targets){
                    const role=tag==='MIXED'?(uri.startsWith('/admin')?'ADMIN':'CUSTOMER_A'):tag;
                    const c=browser[role]||guest;
                    const opts={method,maxRedirects:0};
                    if(n===358){
                        opts.headers=tag==='missing'?jsonHeaders:bearer(tag==='revoked'?revoked:'qa-invalid-token');
                        if(method!=='GET')opts.data={};
                    }else if(method!=='GET') {
                        opts.form=n===360?{name:'QA no-csrf'}:{_token:role==='GUEST'?await csrf(guest):rec[role],name:'QA blocked route'};
                    }
                    const r=await c.fetch(substitute(uri),opts);
                    const desired=n===358?401:n===360?419:n===356||n===357?404:302;
                    notes.push([role,method,uri,r.status()]);
                    if(r.status()!==desired) failures.push([role,method,uri,r.status(),desired]);
                    if((n===355||n===359)&&r.status()===302&&pathOnly(r)!=='/dang-nhap')failures.push([uri,'unexpected redirect',pathOnly(r)]);
                }
            }
            seen.responses=notes;seen.failures=failures;seen.writeSnapshotUnchanged=saved===dbDigest();
            assert.deepEqual(failures,[]);
            assert.equal(seen.writeSnapshotUnchanged,true);
        },{actors:item['Vai trò'].split(', '),tool:'HTTP Playwright request + MySQL QA'});
    }
    await check('security','FA-362','So các URL đơn khách và quản trị bằng session/Bearer admin với đơn A',async seen=>{
        const id=f.orders['PENDING-A'];
        for(const url of [orderPath+id,'/dat-hang/thanh-cong/'+id]){
            const response=await browser.ADMIN.get(url,{maxRedirects:0});assert.equal(response.status(),404);
        }
        const endpoint=await browser.ADMIN.get('/api/orders/'+id,{headers:bearer(tokens.ADMIN)});assert.equal(endpoint.status(),404);
        const readable=await browser.ADMIN.get('/admin/don-hang/'+id);assert.equal(readable.status(),200);
        assert.match(await readable.text(),/QAF-PENDING-A/);seen.customer=404;seen.api=404;seen.admin=200;
    },{actors:['ADMIN','CUSTOMER_A'],tool:'HTTP Playwright'});
} finally {
    for(const c of contexts)await c.dispose();
}
