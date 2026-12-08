import assert from 'node:assert/strict';
import path from 'node:path';
import fs from 'node:fs/promises';
import { promisify } from 'node:util';
import { execFile } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { chromium, browserOptions, base, second, runtime, fixtures as f, sql, sqlQuote, php, argv, signIn, loginAPI, csrf, htmlForm, bearer, newReq, check, pathOnly } from './shared.mjs';

const A='CUSTOMER_A',B='CUSTOMER_B',D='ADMIN';
const helper='qa/final-acceptance-after-fix/run-tools/fixture.php';
const reqs=[];
const headers={Accept:'application/json'};
const plan=JSON.parse(await fs.readFile(path.join(runtime,'execution/plan.json'),'utf8'));
async function user(actor){
    const account=php(helper,'user',actor),c=await newReq();reqs.push(c);
    const web=await signIn(c,actor,account),token=await loginAPI(c,actor,account);
    return {actor,account,c,web,token,id:account.id};
}
const stock=id=>Number(sql('SELECT stock FROM product_variants WHERE id='+id));
const ct=(table,where)=>Number(sql('SELECT count(*) FROM '+table+' WHERE '+where));
const call=(s,verb,url,data,origin=base)=>s.c.fetch(origin+url,{method:verb,headers:bearer(s.token),data,maxRedirects:0});
const ship=s=>({full_name:'QA order validation',email:s.account.email,phone:'0900000101',address:'QA synthetic address',
    province_code:f.province,ward_code:f.ward,address_detail:'QA card',note:'QA note'});
const scope=(...actors)=>({actors,tool:'HTTP Playwright / MySQL QA'});
const spec=name=>({product:f.products[name].id,variant:f.variants[name].id,slug:f.products[name].slug,name});
async function cart(s,p,quantity=1,origin=base){
    const result=await call(s,'POST','/api/cart',{product_id:p.product||p.id,product_variant_id:p.variant,quantity},origin);
    return result;
}
const totals=[[499999,'parent-sale',30000],[500000,'shipping-exact',0],[500001,'shipping-over',0]];
async function orderCheck(s,p,qty,via,sub,fee,extras={}) {
    const count=ct('orders','user_id='+s.id),before=stock(p.variant);
    assert.equal((await cart(s,p,qty)).status(),201);
    const response=via==='api'?await call(s,'POST','/api/orders',{...ship(s),...extras}):
        await s.c.post('/dat-hang',htmlForm(s.web,{...ship(s),...extras}));
    assert.equal(response.status(),via==='api'?201:302);
    let id;
    if(via==='api'){
        const summary=(await response.json()).data;
        assert.equal(summary.total_price,sub+fee);assert.equal(summary.shipping_fee,fee);id=summary.id;
    }else{
        const loc=pathOnly(response);assert.match(loc,/^\/dat-hang\/thanh-cong\/\d+$/);id=Number(loc.split('/').at(-1));
        const final=await s.c.get(loc,{maxRedirects:0});assert.equal(final.status(),200);
    }
    assert.deepEqual(sql('SELECT shipping_fee,total_price,status,payment_method,user_id FROM orders WHERE id='+id).split('\t'),
        [String(fee),String(sub+fee),'pending','cod',String(s.id)]);
    assert.equal(stock(p.variant),before-qty);assert.equal(ct('orders','user_id='+s.id),count+1);
    assert.equal(ct('cart_items','user_id='+s.id),0);
    const line=sql('SELECT product_price,quantity,variant_sku FROM order_items WHERE order_id='+id).split('\t');
    assert.deepEqual(line.slice(0,2),[String(sub/qty),String(qty)]);
    return {via,id,sub,fee,total:sub+fee,stockDelta:-qty,sku:line[2]};
}
try{
    await check('commerce','FA-199','Hai POST cart cùng user/SKU tồn 3 trên hai PHP process, đối chiếu số dòng và stock',async seen=>{
        const s=await user(A), f=php(helper,'catalog','1').products[0];
        const responses=await Promise.all([cart(s,f,2,base),cart(s,f,2,second)]);
        seen.codes=responses.map(r=>r.status()).sort();
        seen.line=sql('SELECT quantity FROM cart_items WHERE user_id='+s.id+' AND product_variant_id='+f.variant);
        seen.stock=stock(f.variant);seen.ports=[8099,8183];
        assert.deepEqual(seen.codes,[201,422]);assert.equal(seen.line,'2');assert.equal(seen.stock,3);
    },scope(A));
    await check('commerce','FA-200','Kiểm phí 499999/500000/500001 thực lần lượt web/API với fixture cô lập mỗi kênh',async seen=>{
        const entries=[];seen.orders=entries;
        for(const [sub,name,fee] of totals){
            for(const [via,role] of [['web',A],['api',B]]) {
                const p=php(helper,'catalog','1').products[0];
                sql('UPDATE product_variants SET price='+sub+' WHERE id='+p.variant);
                entries.push(await orderCheck(await user(role),p,1,via,sub,fee));
            }
        }
    },scope(A,B));
    await check('commerce','FA-201','Gửi các trường total, ship, owner, payment/status ngoài hợp đồng trong checkout web và API',async seen=>{
        seen.orders=[];const extra={total_price:1,shipping_fee:1,user_id:f.accounts.CUSTOMER_B.id,payment_method:'online',status:'completed'};
        for(const via of ['web','api']){
            const p=php(helper,'catalog','1').products[0];
            sql('UPDATE product_variants SET price=500001 WHERE id='+p.variant);
            seen.orders.push(await orderCheck(await user(A),p,1,via,500001,0,extra));
        }
    },scope(A));
    await check('commerce','FA-202','Toggle wishlist đồng thời ở 8099/8183 rồi kiểm tách A/B và khi sản phẩm xóa mềm',async seen=>{
        const a=await user(A),b=await user(B),p=php(helper,'catalog','1').products[0],url='/api/wishlist/'+p.id;
        const r=await Promise.all([call(a,'POST',url,{},base),call(a,'POST',url,{},second),call(b,'POST',url,{},second)]);
        seen.codes=r.map(x=>x.status()); seen.a=ct('wishlists','user_id='+a.id+' AND product_id='+p.id);
        seen.b=ct('wishlists','user_id='+b.id+' AND product_id='+p.id);
        const roundOK=seen.codes.every(s=>s===200);
        sql('UPDATE products SET status=0, deleted_at=NOW() WHERE id='+p.id);
        const deleted=await call(a,'POST',url,{});const read=await call(b,'GET','/api/wishlist');
        seen.afterDelete=[deleted.status(),read.status()];
        assert.equal(roundOK,true);assert.ok(seen.a<=1);assert.equal(seen.b,1);
        assert.equal(deleted.status(),404);assert.equal(read.status(),200);
    },scope(A,B));
    await check('commerce','FA-203','Phát hai request review web/API độc lập giữ khóa MySQL fixture, đối chiếu số review và PROCESSLIST',async seen=>{
        const s=await user(A),p=spec('reviewed'),marker=randomBytes(6).toString('hex');
        const doc=path.join(runtime,'execution/review-race-ready.ndjson');
        const hold=promisify(execFile)('php',[helper,'hold-review',String(s.id),String(p.product),marker],argv);
        let lock;
        for(let i=0;i<50;i++){
            try{lock=(await fs.readFile(doc,'utf8')).split('\n').filter(Boolean).map(x=>JSON.parse(x)).find(x=>x.marker===marker);}catch{}
            if(lock)break;await new Promise(r=>setTimeout(r,45));
        }
        assert.ok(lock,'Không nhận được khóa từ fixture QA');
        const apiReq=call(s,'POST','/api/products/'+p.slug+'/reviews',{rating:4,comment:'qa race api'},second);
        const webReq=s.c.post(base+'/san-pham/'+p.slug+'/danh-gia',htmlForm(s.web,{rating:5,comment:'qa race web'}));
        await new Promise(r=>setTimeout(r,950));
        const sessions=sql('SHOW PROCESSLIST').split('\n').map(x=>x.split('\t')).filter(r=>r[3]==='sneakershop_qa_after_fix');
        const r=await Promise.all([apiReq,webReq]);await hold;
        seen.http=r.map(x=>x.status()); seen.count=ct('reviews','user_id='+s.id+' AND product_id='+p.product);
        seen.connections=sessions.filter(x=>['Query','Execute'].includes(x[4])).map(x=>Number(x[0]));
        seen.holder=lock.connection;seen.ports=[8099,8183];
        assert.ok(seen.connections.length>=2,'Chưa quan sát được hai câu lệnh HTTP đồng thời');
        assert.equal(seen.count,1);
    },scope(A));
    await check('commerce','FA-204','B gửi review khi chưa mua, kèm user_id của A và so dữ liệu A/PDP sau thử',async seen=>{
        const b=await user(B),id=f.accounts.CUSTOMER_A.id,p=spec('sku-price');
        const prior=sql('SELECT id,rating,comment FROM reviews WHERE user_id='+id+' AND product_id='+p.product);
        assert.ok(prior.length>0);
        const response=await call(b,'POST','/api/products/'+p.slug+'/reviews',{rating:2,comment:'QA should not persist',user_id:id});
        seen.http=response.status(); assert.equal(response.status(),403);
        assert.equal(sql('SELECT id,rating,comment FROM reviews WHERE user_id='+id+' AND product_id='+p.product),prior);
        assert.equal(ct('reviews','user_id='+b.id+' AND product_id='+p.product),0);
        const detail=await call(b,'GET','/api/products/'+p.slug);
        const j=await detail.json();assert.ok(j.data.reviews.length>0);
        assert.ok(j.data.reviews.every(r=>!('email' in r.user)&&!('phone' in r.user)));
    },scope(B));
    await check('commerce','FA-382','Đặt đơn COD qua web/API với số điện thoại có chữ rồi kiểm HTTP và số đơn đã ghi',async seen=>{
        for(const [via,role] of [['web',A],['api',B]]){
            const s=await user(role),p=php(helper,'catalog','1').products[0];
            assert.equal((await cart(s,p)).status(),201);const before=ct('orders','user_id='+s.id);
            const data={...ship(s),phone:'not-a-phone'};
            const response=via==='api'?await call(s,'POST','/api/orders',data):
                await s.c.post('/dat-hang',{...htmlForm(s.web,data),headers});
            seen[via]={http:response.status(),ordersDelta:ct('orders','user_id='+s.id)-before};
        }
        assert.deepEqual(seen.web,{http:422,ordersDelta:0});
        assert.deepEqual(seen.api,{http:422,ordersDelta:0});
    },scope(A,B));
    const browser=await chromium.launch(browserOptions);
    try {
        for(const item of plan.filter(t=>t.Nguồn==='Pairwise checkout')){
            const id=item['Mã testcase'],role=item['Vai trò'],label=item['Tên testcase'];
            const [width,height]=item.Viewport.split('×').map(Number);
            const c=await browser.newContext({viewport:{width,height}});
            try{
                await check('checkout-views',id,'Tạo hồ sơ và SKU tương ứng, dùng Chromium mở checkout, xác nhận địa chỉ và phí trên đúng viewport',async seen=>{
                    const account=php(helper,'user',role);
                    const token=await signIn(c.request,role,account);
                    if(label.includes('Hồ sơ cấu trúc')){
                        const res=await c.request.post(base+'/thong-tin',htmlForm(token,{name:'QA structured',phone:'0900000019',gender:'male',province_code:f.province,ward_code:f.ward,address_detail:'QA structured unit'}));
                        assert.equal(res.status(),302);
                    }else sql("UPDATE users SET address='QA legacy only' WHERE id="+account.id);
                    const amount=Number(label.match(/\d{6}$/)?.[0]);
                    const [subtotal,key,fee]=totals.find(t=>t[0]===amount);
                    const freshVariant=php(helper,'catalog','1').products[0];
                    sql('UPDATE product_variants SET price='+subtotal+' WHERE id='+freshVariant.variant);
                    const bearerToken=await loginAPI(c.request,role,account);
                    const added=await c.request.post(base+'/api/cart',{headers:bearer(bearerToken),data:{product_id:freshVariant.id,product_variant_id:freshVariant.variant,quantity:1}});
                    assert.equal(added.status(),201);
                    const p=await c.newPage();const page=await p.goto(base+'/dat-hang',{waitUntil:'domcontentloaded'});
                    assert.equal(page.status(),200);
                    await p.waitForFunction(()=>document.querySelector('#province_code')?.options.length>1);
                    const province=await p.locator('#province_code').inputValue();
                    const ward=await p.locator('#ward_code').inputValue();
                    if(label.includes('Hồ sơ cấu trúc')){assert.equal(province,f.province);assert.equal(ward,f.ward);}
                    else{assert.equal(province,'');assert.equal(ward,'');}
                    const selected=await p.locator('#province_code option').nth(1).getAttribute('value');
                    const selectedAlternative=await p.locator('#province_code option').nth(2).getAttribute('value');
                    await p.locator('#province_code').selectOption(String(province===selected?selectedAlternative:selected));
                    assert.equal(await p.locator('#ward_code').inputValue(),'');
                    assert.ok((await p.locator('#ward_code option').count())>1);
                    const body=await p.locator('main').innerText();
                    const money=n=>n.toLocaleString('en-US');
                    assert.ok(body.includes(money(subtotal)));
                    if(fee===0)assert.match(body,/Miễn phí/i);else assert.ok(body.includes(money(fee)));
                    assert.ok(body.includes(money(subtotal+fee)));assert.match(body,/COD|khi nhận hàng/i);
                    const dims=await p.evaluate(()=>[document.documentElement.clientWidth,document.documentElement.scrollWidth]);
                    seen.amount=subtotal;seen.fee=fee;seen.width=dims;seen.prefilled=!!province;
                    assert.ok(dims[1]<=dims[0]+2);
                },{...scope(role),viewport:item.Viewport,tool:'Playwright / Chromium và MySQL QA'});
            }finally{await c.close();}
        }
    }finally{await browser.close();}
} finally {for(const c of reqs)await c.dispose();}
