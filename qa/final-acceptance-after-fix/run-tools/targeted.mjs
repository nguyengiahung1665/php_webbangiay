import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import {base,second,runtime,output,browserOptions,chromium,check,php,sql,sqlQuote,newReq,signIn,loginAPI,bearer,htmlForm,fixtures as f} from './shared.mjs';

const helper='qa/final-acceptance-after-fix/run-tools/fixture.php';
const roles={A:'CUSTOMER_A',B:'CUSTOMER_B',D:'ADMIN'};
const pool=[];
const scope=(...actors)=>({actors,tool:'Playwright HTTP + MySQL QA'});
async function login(role){
    const a=php(helper,'user',role), c=await newReq();
    pool.push(c);
    return {a,c,t:await signIn(c,role,a),api:await loginAPI(c,role,a)};
}
const readStock=id=>Number(sql('SELECT stock FROM product_variants WHERE id='+id));
const count=(table,clause)=>Number(sql('SELECT COUNT(*) FROM '+table+' WHERE '+clause));
const json={Accept:'application/json'};
try{
    await check('targeted','FA-195','Phục dựng slug Skechers cùng đường dẫn Samba đã thấy trong báo cáo cũ, chỉ trên QA; kiểm API, HTML và file fallback',async seen=>{
        const name='skechers-uno-stand-on-air';
        const foreign='products/adidas-samba-og.jpg';
        const existing=Number(sql('SELECT id FROM products WHERE slug='+sqlQuote(name)));
        const p=existing?{id:existing}:php(helper,'catalog','1').products[0];
        if(!existing){
            sql('DELETE FROM product_images WHERE product_id='+p.id);
            sql('UPDATE products SET slug='+sqlQuote(name)+',thumbnail='+sqlQuote(foreign)+' WHERE id='+p.id);
        }
        const file=path.join(runtime,'storage/app/public/products/adidas-samba-og.jpg');
        await fs.copyFile('storage/app/public/products/adidas-samba-og.jpg',file);
        const c=await newReq();pool.push(c);
        const originalAsset=await c.get('/storage/'+foreign);assert.equal(originalAsset.status(),200);
        const d=await c.get('/api/products/'+name);assert.equal(d.status(),200);
        const thumb=new URL((await d.json()).data.thumbnail_url).pathname;
        assert.ok(thumb.endsWith('product-placeholder.svg'));
        assert.equal((await c.get(thumb)).status(),200);
        const r=await c.get('/san-pham/'+name);assert.equal(r.status(),200);
        assert.ok((await r.text()).includes('product-placeholder.svg'));
        assert.equal(sql('SELECT thumbnail FROM products WHERE id='+p.id),foreign);
        seen.scopedToQA=true;seen.inputImage=foreign;seen.originalAsset=originalAsset.status();seen.api=d.status();seen.web=r.status();seen.served=thumb;
    },scope('GUEST','OPS_QA'));

    await check('targeted','FA-196','Kiểm shape mảng, object, chuỗi, số, rỗng, tham số lặp và filter hợp lệ của API',async seen=>{
        const c=await newReq();pool.push(c);
        const invalid=[['search[]=sku-price','search'],['search[shape]=size','search'],['size[]=42','size'],['brand[]=qa-final-brand-running','brand'],['min_price=no','min_price'],['page=-1','page'],['sale[flag]=1','sale']];
        seen.invalid=[];
        for(const [value,field] of invalid){
            const r=await c.get('/api/products?'+value,{headers:json});
            const item=await r.json();
            seen.invalid.push([value,r.status(),Object.keys(item.errors||{})]);
            assert.equal(r.status(),422);assert.ok(Array.isArray(item.errors[field]));
            assert.ok(!/SQLSTATE|stack trace|APP_KEY|DB_PASSWORD/i.test(await r.text()));
        }
        const p=f.products['sku-price'];
        const wanted=[['search=&size=',false],['search=unknown&search=sku-price&size=42',true],['min_price=1&max_price=9999999999',false]];
        seen.valid=[];
        for(const [value,filtered] of wanted){
            const r=await c.get('/api/products?'+value,{headers:json});
            assert.equal(r.status(),200);const j=await r.json();
            if(filtered)assert.ok(j.data.some(x=>x.id===p.id));
            seen.valid.push([value,r.status(),j.data.length]);
        }
    },scope('GUEST'));

    await check('targeted','FA-382','Thử dữ liệu rỗng, chữ, thiếu/thừa số và số +84 qua checkout web/API; xác nhận lượng và số đơn trước/sau',async seen=>{
        const a=await login(roles.A), b=await login(roles.B);
        seen.channels={};
        for(const [kind,buyer] of [['web',a],['api',b]]){
            const p=php(helper,'catalog','1').products[0];
            const cart=await buyer.c.post('/api/cart',{headers:bearer(buyer.api),data:{product_id:p.id,product_variant_id:p.variant,quantity:1}});
            assert.equal(cart.status(),201);
            const before=count('orders','user_id='+buyer.a.id);
            const stock=readStock(p.variant);
            const body={full_name:'QA phone check',email:buyer.a.email,province_code:f.province,ward_code:f.ward,address_detail:'QA address',address:'QA address'};
            const send=(phone)=>kind==='api'?buyer.c.post('/api/orders',{headers:bearer(buyer.api),data:{...body,phone},maxRedirects:0}):buyer.c.post('/dat-hang',{...htmlForm(buyer.t,{...body,phone}),headers:json});
            const failed=[];
            for(const [label,phone] of [['rỗng',''],['chữ','not-a-phone'],['ngắn','0912'],['dài','090123456789012345678']]){
                const r=await send(phone);
                const result=await r.json();
                failed.push([label,r.status(),Boolean(result.errors?.phone?.[0])]);
                assert.equal(r.status(),422);
                assert.match(result.errors.phone[0],/số điện thoại/i);
                assert.equal(readStock(p.variant),stock);
                assert.equal(count('orders','user_id='+buyer.a.id),before);
            }
            const good=await send(kind==='web'?'0901234567':'+84901234567');
            assert.equal(good.status(),kind==='web'?302:201);
            assert.equal(readStock(p.variant),stock-1);
            assert.equal(count('orders','user_id='+buyer.a.id),before+1);
            seen.channels[kind]={invalid:failed,valid:good.status(),invalidOrdersDelta:0,invalidStockDelta:0,validStockDelta:-1,totalNewOrders:1};
        }
    },scope(roles.A,roles.B));

    await check('targeted','FA-202','Hai yêu cầu toggle đồng thời của A và một của B; xóa mềm sản phẩm rồi kiểm web/API',async seen=>{
        const a=await login(roles.A),b=await login(roles.B),d=await login(roles.D);
        const p=php(helper,'catalog','1').products[0];
        const res=await Promise.all([
            a.c.post(base+'/api/wishlist/'+p.id,{headers:bearer(a.api)}),
            a.c.post(second+'/yeu-thich/toggle/'+p.id,{...htmlForm(a.t,{}),headers:json}),
            b.c.post(second+'/api/wishlist/'+p.id,{headers:bearer(b.api)}),
        ]);
        const replies=await Promise.all(res.map(x=>x.json()));
        const codes=res.map(x=>x.status());
        seen.codes=codes;seen.toggles=replies.map(x=>x.wished);
        assert.deepEqual(codes,[200,200,200]);
        assert.deepEqual(replies.slice(0,2).map(x=>x.wished).sort(),[false,true]);
        assert.equal(count('wishlists','product_id='+p.id+' AND user_id='+a.a.id),0);
        assert.equal(count('wishlists','product_id='+p.id+' AND user_id='+b.a.id),1);
        assert.equal((await d.c.post('/admin/san-pham/'+p.id+'/xoa',htmlForm(d.t,{}))).status(),302);
        const detail=await b.c.get('/san-pham/'+p.slug);
        const list=await b.c.get('/yeu-thich');
        const wishlist=await b.c.get('/api/wishlist',{headers:bearer(b.api)});
        assert.deepEqual([detail.status(),list.status(),wishlist.status()],[404,200,200]);
        assert.ok(!(await list.text()).includes(p.slug));
        assert.ok((await wishlist.json()).data.every(item=>item.id!==p.id));
        seen.afterDelete=[detail.status(),list.status(),wishlist.status()];seen.roleIsolation=true;
    },scope(roles.A,roles.B));

    await check('targeted','FA-212','Kiểm menu chuyển trạng thái, thử mọi chuyển đổi ngoài quy tắc bằng POST, thử PATCH và so trạng thái/tồn',async seen=>{
        const admin=await login(roles.D),buyer=await login(roles.A),p=php(helper,'catalog','1').products[0];
        const id=buyer.a.order;
        const endpoint='/admin/don-hang/'+id+'/cap-nhat';
        const states={pending:['processing','cancelled'],processing:['completed','cancelled'],completed:[],cancelled:['processing']};
        const snapshot=()=>sql('SELECT status FROM orders WHERE id='+id);
        const itemStock=()=>sql('SELECT stock FROM product_variants WHERE id=(SELECT product_variant_id FROM order_items WHERE order_id='+id+' LIMIT 1)');
        seen.rejected=[];seen.ui={};
        for(const [current,allowed] of Object.entries(states)){
            sql('UPDATE orders SET status='+sqlQuote(current)+' WHERE id='+id);
            const before=itemStock();
            const page=await admin.c.get('/admin/don-hang/'+id);
            assert.equal(page.status(),200);
            const opts=Array.from((await page.text()).matchAll(/<option value="(pending|processing|completed|cancelled)">/g),x=>x[1]);
            assert.deepEqual(opts,allowed);seen.ui[current]=opts;
            for(const target of Object.keys(states).filter(x=>x!==current&&!allowed.includes(x))){
                const request=await admin.c.post(endpoint,{...htmlForm(admin.t,{status:target}),headers:json});
                assert.equal(request.status(),422);assert.ok((await request.json()).errors.status);
                assert.equal(snapshot(),current);assert.equal(itemStock(),before);
                seen.rejected.push([current,target,request.status()]);
            }
        }
        const stateBefore=snapshot(), stockBefore=itemStock();
        const patch=await admin.c.patch(endpoint,{...htmlForm(admin.t,{status:'pending'}),headers:json});
        assert.equal(patch.status(),405);assert.equal(snapshot(),stateBefore);assert.equal(itemStock(),stockBefore);
        seen.patch=patch.status();
    },scope(roles.D));
}finally{for(const c of pool)await c.dispose();}
