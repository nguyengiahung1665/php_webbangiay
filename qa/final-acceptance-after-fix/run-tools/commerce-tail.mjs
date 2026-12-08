import assert from 'node:assert/strict';
import fs from 'node:fs';
import {chromium,browserOptions,base,check,sql,sqlQuote,fixtures as f,php,signIn,bearer,loginAPI,htmlForm,pathOnly,newReq} from './shared.mjs';

const helper='qa/final-acceptance-after-fix/run-tools/fixture.php';
const A='CUSTOMER_A',B='CUSTOMER_B';
const scope=(...actors)=>({actors,tool:'Playwright Chromium / Laravel HTTP / MySQL QA'});
const p=php(helper,'catalog','1').products[0];
const actor=php(helper,'user',A);
const outsider=php(helper,'user',B);
const locations=JSON.parse(fs.readFileSync('resources/data/vietnam-addresses.json','utf8'));
const prov=locations.find(province=>province.code===f.province);
const ward=prov.wards.find(ward=>ward.code===f.ward);
const badWard=locations.find(x=>x.code!==f.province&&x.wards.length).wards[0];
const orderCount=()=>Number(sql('SELECT COUNT(*) FROM orders WHERE user_id='+actor.id));
const currentStock=()=>Number(sql('SELECT stock FROM product_variants WHERE id='+p.variant));
const browser=await chromium.launch(browserOptions);
const ctx=await browser.newContext({baseURL:base,viewport:{width:1440,height:900}});
const token=await signIn(ctx.request,A,actor);
const page=await ctx.newPage();
const product='/san-pham/'+p.slug;
const details={full_name:'QA independent order receiver',email:actor.email,phone:'0900000001',province_code:prov.code,ward_code:ward.code,address_detail:'QA independent district address',note:'QA order quantity 2'};
let order=null, observation={};

try{
    await check('commerce-tail','FA-050','Chọn SKU 650.000 ở PDP trên Chromium, thêm 2, xem giỏ, checkout, rồi xác nhận đơn qua UI/API/MySQL',async seen=>{
        await page.goto(product,{waitUntil:'load'});
        assert.equal(Number(sql('SELECT price FROM products WHERE id='+p.id)),500000);
        await page.locator('[data-size="42"]').click();await page.locator('[data-color-name=Black]').click();
        assert.equal(Number(await page.locator('#selected-variant').inputValue()),p.variant);
        assert.ok(/650,000/.test(await page.locator('#selected-variant-price').innerText()));
        await page.locator('#qty-plus').click();assert.equal(await page.locator('#qty').inputValue(),'2');
        const add=page.waitForResponse(r=>r.url().endsWith('/gio-hang/them')&&r.request().method()==='POST');
        await page.locator('#add-to-cart-form button[type=submit]').first().click();assert.equal((await add).status(),302);
        for(const url of ['/gio-hang','/dat-hang']){
            const r=await page.goto(url,{waitUntil:'load'});assert.equal(r.status(),200);
            assert.ok(/1,300,000/.test(await page.locator('main').innerText()),'Giá không đồng nhất tại '+url);
        }
        const count=orderCount(),stock=currentStock();
        const errors=[];
        for(const [field,change] of [['province_code',{province_code:'ZZ999'}],['ward_code',{ward_code:badWard.code}]]){
            const r=await ctx.request.post('/dat-hang',{...htmlForm(token,{...details,...change}),headers:{Accept:'application/json'}});
            const body=await r.json();errors.push({field,status:r.status(),errors:Object.keys(body.errors||{})});
        }
        await check('commerce-tail','FA-053','Gửi checkout qua HTTP với mã tỉnh giả và cặp tỉnh/phường không khớp; đối chiếu số đơn và tồn',async observed=>{
            observed.validation=errors;observed.stockBefore=stock;observed.stockAfter=currentStock();
            assert.deepEqual(errors.map(x=>[x.status,...x.errors]),[[422,'province_code'],[422,'ward_code']]);
            assert.equal(orderCount(),count);assert.equal(currentStock(),stock);
        },scope(A));
        await page.locator('input[name=full_name]').fill(details.full_name);
        await page.locator('input[name=phone]').fill(details.phone);
        await page.locator('#province_code').selectOption(prov.code);
        await page.locator('#ward_code').selectOption(ward.code);
        await page.locator('#address_detail').fill(details.address_detail);
        const note=page.locator('textarea[name=note]');if(await note.count())await note.fill(details.note);
        const placing=page.waitForResponse(r=>r.url().endsWith('/dat-hang')&&r.request().method()==='POST');
        await page.locator('form[action$="/dat-hang"] button[type=submit]').click();
        const placed=await placing;assert.equal(placed.status(),302);
        const route=pathOnly(placed);assert.ok(route?.startsWith('/dat-hang/thanh-cong/'));
        await page.waitForURL('**'+route);
        const orderId=Number(route.split('/').pop());
        const line=sql('SELECT quantity,product_price,variant_sku,variant_size,variant_color_name FROM order_items WHERE order_id='+orderId).split('\t');
        const [code,status,payment,address,total,fee]=sql('SELECT order_code,status,payment_method,address,total_price,shipping_fee FROM orders WHERE id='+orderId).split('\t');
        const successful=await page.locator('main').innerText();
        assert.ok(successful.includes(code));order={route,id:orderId,code};
        await page.getByRole('link',{name:'Xem đơn hàng'}).click();await page.waitForURL('**/don-hang/'+orderId);
        assert.ok(/1,300,000/.test(await page.locator('main').innerText()));
        const access=await loginAPI(ctx.request,A,actor);
        const ap=await ctx.request.get('/api/orders/'+orderId,{headers:bearer(access)});
        assert.equal(ap.status(),200);const payload=(await ap.json()).data;
        assert.equal(payload.total_price,1300000);assert.equal(payload.shipping_fee,0);assert.equal(payload.items[0].product_price,650000);
        assert.deepEqual(line.map((v,i)=>i<2?Number(v):v),[2,650000,p.sku,'42','Black']);
        assert.equal(Number(total),1300000);assert.equal(Number(fee),0);
        observation={orderCode:code,status,payment,addressMatches:address===[details.address_detail,ward.name,prov.name].join(', '),stockBefore:stock,stockAfter:currentStock(),subtotal:1300000,ship:0,orderCount:orderCount(),ordersBefore:count};
        Object.assign(seen,observation,{unit:650000,parent:500000,quantity:2,sku:p.sku,apiCode:ap.status()});
    },scope(A));
    if(order){
        await check('commerce-tail','FA-056','Kiểm mã đơn đã đặt qua browser, trạng thái và phương thức COD, địa chỉ ghép, giỏ rỗng và kho giảm 2',async seen=>{
            Object.assign(seen,observation);
            assert.equal(seen.status,'pending');assert.equal(seen.payment,'cod');assert.equal(seen.addressMatches,true);
            assert.equal(seen.stockBefore-seen.stockAfter,2);assert.equal(seen.orderCount-seen.ordersBefore,1);
            const ra=await page.goto('/gio-hang',{waitUntil:'load'});assert.equal(ra.status(),200);
            assert.ok(/trống/i.test(await page.locator('main').innerText()));assert.equal(Number(sql('SELECT COUNT(*) FROM cart_items WHERE user_id='+actor.id)),0);
        },scope(A));
        await check('commerce-tail','FA-060','Truy cập URL thành công của A từ context B khác; theo dõi 404 và không lộ mã/người nhận',async seen=>{
            const b=await browser.newContext({baseURL:base});
            try{
                await signIn(b.request,B,outsider);
                const tab=await b.newPage();const ex=await tab.goto(order.route,{waitUntil:'load'});
                seen.status=ex.status();assert.equal(seen.status,404);
                const body=await tab.locator('body').innerText();
                assert.equal(body.includes(order.code),false);assert.equal(body.includes(details.full_name),false);
            }finally{await b.close()}
        },scope(A,B));
    }
    await check('commerce-tail','FA-198','Browser vận hành tổ hợp 42 Black/43 White và biên lượng; đổi tồn/trạng thái MySQL QA giữa render và submit',async seen=>{
        const q=php(helper,'catalog','1').products[0];const url='/san-pham/'+q.slug;
        const uid=actor.id;
        sql('INSERT INTO product_variants (product_id,sku,size,color_name,color_code,stock,price,status,created_at,updated_at) VALUES ('+[q.id,sqlQuote(q.sku+'-W'),43,sqlQuote('White'),sqlQuote('#ffffff'),1,620000,1,'NOW()','NOW()'].join(',')+')');
        const w=Number(sql('SELECT id FROM product_variants WHERE sku='+sqlQuote(q.sku+'-W')));
        await page.goto(url,{waitUntil:'load'});
        const size42=page.locator('[data-size="42"]'),size43=page.locator('[data-size="43"]'), white=page.locator('[data-color-name=White]'),black=page.locator('[data-color-name=Black]');
        const qty=page.locator('#qty'), chosen=page.locator('#selected-variant');
        await size42.click();assert.equal(await white.isDisabled(),true);await black.click();assert.equal(await chosen.inputValue(),String(q.variant));
        const amounts=[];
        for(const n of [0,1,3,4]){await qty.fill(String(n));amounts.push(Number(await qty.inputValue()))}
        assert.deepEqual(amounts,[1,1,3,3]);
        await qty.fill('1');
        let sent=page.waitForResponse(r=>r.url().endsWith('/gio-hang/them')&&r.request().method()==='POST');
        await page.locator('#add-to-cart-form button[type=submit]').first().click();assert.equal((await sent).status(),302);
        assert.equal(Number(sql('SELECT quantity FROM cart_items WHERE user_id='+uid+' AND product_variant_id='+q.variant)),1);
        await page.goto(url,{waitUntil:'load'});await size43.click();assert.equal(await black.isDisabled(),true);await white.click();
        assert.equal(await chosen.inputValue(),String(w));assert.equal(await qty.getAttribute('max'),'1');
        sql('UPDATE product_variants SET stock=0,status=0 WHERE id='+w);
        const rejected=await ctx.request.post('/gio-hang/them',{...htmlForm(token,{product_id:q.id,product_variant_id:w,quantity:1}),headers:{Accept:'application/json'}});
        assert.equal(rejected.status(),422);assert.equal(Number(sql('SELECT COUNT(*) FROM cart_items WHERE user_id='+uid+' AND product_variant_id='+w)),0);
        seen.clamped=amounts;seen.incompatiblePairsDisabled=true;seen.stockRaceResponse=rejected.status();
    },scope(A));
}finally{await browser.close()}
