import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import { randomBytes } from 'node:crypto';
import { argv, chromium, base, second, fixtures as f, output, browserOptions, check, newReq, php, sql, sqlQuote, signIn, loginAPI, bearer, htmlForm, csrf, pathOnly } from './shared.mjs';

const helper='qa/final-acceptance-after-fix/run-tools/fixture.php';
const admin='ADMIN', A='CUSTOMER_A', G='GUEST';
const disposable=[];
const scope=(...actors)=>({actors,tool:'HTTP Playwright / MySQL QA'});
async function login(who){
    const a=php(helper,'user',who);
    const c=await newReq();disposable.push(c);
    return {c,t:await signIn(c,who,a),a};
}
const count=(table,clause)=>Number(sql('SELECT COUNT(*) FROM '+table+' WHERE '+clause));
const quote=sqlQuote;
const statusIndex={pending:['processing','cancelled'],processing:['completed','cancelled'],completed:[],cancelled:['processing']};
const adminURL=id=>'/admin/don-hang/'+id;
const json={Accept:'application/json'};
async function update(d,id,status,format='text/html',host=base){
    return d.c.post(host+adminURL(id)+'/cap-nhat',{...htmlForm(d.t,{status}),headers:{Accept:format},maxRedirects:0});
}
async function upload(d,url,multipart) {
    return d.c.post(url,{multipart:{...multipart,_token:d.t},maxRedirects:0,headers:json});
}
function orders(id) { return sql('SELECT status FROM orders WHERE id='+id); }
function orderFixture(owner,items,state='pending'){
    const unique='QAF-NEW-'+randomBytes(7).toString('hex');
    sql('INSERT INTO orders (user_id,order_code,full_name,email,phone,address,shipping_fee,total_price,status,payment_method,created_at,updated_at) VALUES ('+
        owner.a.id+','+[unique,'QA Receiver',owner.a.email,'0900009999','QA structured delivery'].map(quote).join(',')+',0,650000,'+quote(state)+",'cod',NOW(),NOW())");
    const id=Number(sql('SELECT id FROM orders WHERE order_code='+quote(unique)));
    for(const p of items){
        sql('INSERT INTO order_items (order_id,product_id,product_variant_id,product_name,product_price,quantity,variant_sku,variant_size,variant_color_name,created_at,updated_at) VALUES ('+
            [id,p.id,p.variant,quote('QA immutable name'),650000,p.qty||1,quote(p.sku||'QA-OLD-SKU'),'42',quote('White'),'NOW()','NOW()'].join(',')+')');
    }
    return {id,code:unique};
}
function snapshot(ids) {return sql('SELECT id,stock FROM product_variants WHERE id IN ('+ids.join(',')+') ORDER BY id').split(/\r?\n/).map(row=>row.split('\t').map(Number));}
const getCode=(res)=>res.status();
const random=()=>randomBytes(5).toString('hex');
const productPayload=(fx,extra={})=>({name:'QA test '+random(),category_id:fx.category.id,brand_id:fx.brand.id,price:500000,status:1,...extra});

try{
    const d=await login(admin);
    await check('admin','FA-197','Làm nóng danh sách và landing, gửi đổi tên/tắt taxonomy qua admin rồi đọc public và query xung đột',async seen=>{
        const fx=php(helper,'catalog','2');
        const target='/danh-muc/'+fx.category.slug, other='qa-final-cat-running';
        const before=await d.c.get(target+'?category='+other);
        assert.equal(before.status(),200);
        for(const p of fx.products)assert.match(await before.text(),new RegExp(p.slug));
        const name='QA Moved '+fx.key;
        const modified=await d.c.post('/admin/danh-muc/'+fx.category.id+'/sua',htmlForm(d.t,{name,status:0}));
        assert.equal(modified.status(),302);assert.notEqual(pathOnly(modified),'/dang-nhap');
        const renamed=sql('SELECT slug FROM categories WHERE id='+fx.category.id);
        for(const url of [target,'/danh-muc/'+renamed,'/san-pham?category='+renamed]){
            const res=await d.c.get(url);assert.equal(res.status(),200);
            const output=await res.text();assert.match(output,/Không tìm thấy sản phẩm/);
            for(const p of fx.products)assert.doesNotMatch(output,new RegExp(p.slug));
        }
        seen.renamed=renamed;seen.landingInvalidated=true;seen.pathPriorityPreserved=true;
    },scope(G,'OPS_QA'));
    await check('admin','FA-206','Tạo 11 sản phẩm cùng danh mục QA, tìm/lọc trên trình duyệt admin rồi bấm trang 2',async seen=>{
        const fx=php(helper,'catalog','11');const browser=await chromium.launch(browserOptions);
        try{
            const ctx=await browser.newContext({viewport:{width:1440,height:900}});
            const user=php(helper,'user',admin);await signIn(ctx.request,admin,user);
            const p=await ctx.newPage();
            await p.goto(base+'/admin/san-pham?search='+encodeURIComponent(fx.key)+'&category_id='+fx.category.id,{waitUntil:'domcontentloaded'});
            const first=await p.locator('tbody tr').count();
            const next=p.locator('a[href*="page=2"]').first();
            await next.click();const actual=new URL(p.url());
            const secondPage=await p.locator('tbody tr').count();
            seen.pageRows=[first,secondPage];seen.category=actual.searchParams.get('category_id');seen.search=actual.searchParams.get('search');
            assert.deepEqual(seen.pageRows,[10,1]);assert.equal(seen.category,String(fx.category.id));assert.equal(seen.search,fx.key);
            await p.locator('tbody').getByText(/Sửa|✏/).first().click();
            const path=new URL(p.url()).pathname;
            assert.ok(fx.products.some(x=>path.endsWith('/'+x.id+'/sua')));
        }finally{await browser.close();}
    },{...scope(admin),viewport:'1440×900',tool:'Playwright / Chromium + MySQL QA'});
    await check('admin','FA-207','Thử giá DECIMAL 12/13 chữ số và hai request tạo cùng tên trên hai tiến trình, đọc sản phẩm và SKU đã ghi',async seen=>{
        const fx=php(helper,'catalog','1');
        const generated=productPayload(fx,{price:'999999999999'});
        const valid=await d.c.post('/admin/san-pham',{...htmlForm(d.t,generated),headers:json});
        const id=count('products','name='+quote(generated.name));
        assert.equal(valid.status(),302);assert.equal(id,1);
        const invalid=productPayload(fx,{price:'1000000000000'});
        const out=await d.c.post('/admin/san-pham',{...htmlForm(d.t,invalid),headers:json});
        const same=productPayload(fx);
        const res=await Promise.all([base,second].map(url=>d.c.post(url+'/admin/san-pham',{...htmlForm(d.t,same),headers:json})));
        seen.boundary=[valid.status(),out.status()];seen.countBad=count('products','name='+quote(invalid.name));
        seen.concurrent=res.map(x=>x.status());seen.countSame=count('products','name='+quote(same.name));
        assert.equal(seen.countBad,0);assert.ok(seen.boundary[1]<500,'Giá vượt precision bị trả 500 thay cho validation');
        assert.ok(seen.concurrent.every(x=>x<500),'Hai lần tạo cùng tên phát sinh lỗi 500');
    },scope(admin));
    await check('admin','FA-208','Sửa SKU giữ ID, thử SKU casing trùng/tổ hợp trùng, gửi variants_present rỗng và đọc DB sau mỗi lần',async seen=>{
        const fx=php(helper,'catalog','2'),[p,b]=fx.products;
        const url='/admin/san-pham/'+p.id+'/sua';
        const core=productPayload(fx,{name:'QA matrix update '+fx.key});
        const row=(sku='unique-'+random())=>({'variants[0][id]':p.variant,'variants[0][sku]':sku,'variants[0][size]':'42',
            'variants[0][color_name]':'Black','variants[0][stock]':5,'variants[0][price]':600000});
        const first=row();
        const saved=await d.c.post(url,{...htmlForm(d.t,{...core,...first}),headers:json});
        assert.equal(saved.status(),302);
        assert.equal(sql('SELECT sku FROM product_variants WHERE id='+p.variant),first['variants[0][sku]']);
        const dupe=await d.c.post(url,{...htmlForm(d.t,{...core,...row(b.sku.toLowerCase())}),headers:json});
        const combo=await d.c.post(url,{...htmlForm(d.t,{...core,...first,'variants[1][sku]':'new-'+random(),'variants[1][size]':'42','variants[1][color_name]':'Black','variants[1][stock]':1,'variants[1][price]':500000}),headers:json});
        seen.codes=[saved.status(),dupe.status(),combo.status()];
        seen.oneRow=count('product_variants','product_id='+p.id);
        const clear=await d.c.post(url,{...htmlForm(d.t,{...core,variants_present:1}),headers:json});
        assert.equal(clear.status(),302);
        assert.equal(sql('SELECT status FROM product_variants WHERE id='+p.variant),'0');
        assert.equal(sql('SELECT status FROM product_variants WHERE id='+b.variant),'1');
        assert.equal(dupe.status(),422);
        assert.equal(seen.oneRow,1);assert.ok(combo.status()<500,'Tổ hợp size/màu trùng trả 500 trước validation');
    },scope(admin));
    await check('admin','FA-209','Qua HTTP multipart thử PNG dung lượng biên/MIME lạ và ID gallery của sản phẩm khác',async seen=>{
        const fx=php(helper,'catalog','2'),[p,b]=fx.products;
        const source=await fs.readFile('qa/acceptance-20261121/upload-fixture.png');
        const payload=(kb)=>({name:'QA-'+kb+'.png',mimeType:'image/png',buffer:Buffer.concat([source,Buffer.alloc(kb*1024-source.length)])});
        const target='/admin/san-pham/'+p.id+'/sua';
        const core=productPayload(fx,{name:'QA image replacement '+fx.key});
        const big=await upload(d,target,{...core,thumbnail:payload(2049)});
        const bad=await upload(d,target,{...core,thumbnail:{name:'sample.txt',mimeType:'text/plain',buffer:Buffer.from('QA invalid mime')}});
        const valid=await upload(d,target,{...core,thumbnail:payload(2048),'delete_images[0]':b.image});
        const stayed=count('product_images','id='+b.image+' AND product_id='+b.id);
        const url=sql('SELECT thumbnail FROM products WHERE id='+p.id);
        seen.codes=[big.status(),bad.status(),valid.status()];seen.foreignImage=stayed;
        if(valid.status()===302)seen.served=(await d.c.get('/storage/'+url)).status();
        assert.deepEqual(seen.codes,[422,422,302]);assert.equal(stayed,1);
        assert.equal(seen.served,200);
        seen.note='Chưa tiêm lỗi vật lý disk ở ca HTTP này; rollback gallery có bài PHPUnit riêng.';
    },scope(admin));
    for(const [id,type,table,key] of [['FA-210','danh-muc','categories','category'],['FA-211','thuong-hieu','brands','brand']]){
        await check('admin',id,'Tạo và sửa hai tên chuẩn hóa cùng slug, sau đó xóa taxonomy đang có sản phẩm xóa mềm',async seen=>{
            const fixture=php(helper,'catalog','1'),p=fixture.products[0];
            const u='/admin/'+type,label='QA duplicate slug '+random();
            const valid=await d.c.post(u,{...htmlForm(d.t,{name:label,status:1}),headers:json});
            assert.equal(valid.status(),302);
            const dup=await d.c.post(u,{...htmlForm(d.t,{name:label.replace('duplicate slug','duplicate-slug'),status:1}),headers:json});
            const alternate=label+' 2';
            await d.c.post(u,{...htmlForm(d.t,{name:alternate,status:1}),headers:json});
            const altID=Number(sql('SELECT id FROM '+table+' WHERE name='+quote(alternate)));
            const dupeEdit=await d.c.post(u+'/'+altID+'/sua',{...htmlForm(d.t,{name:label,status:1}),headers:json});
            sql('UPDATE products SET status=0, deleted_at=NOW() WHERE id='+p.id);
            const deletion=await d.c.post(u+'/'+fixture[key].id+'/xoa',htmlForm(d.t,{}));
            seen.http=[valid.status(),dup.status(),dupeEdit.status(),deletion.status()];
            seen.parentPreserved=count('products','id='+p.id);seen.taxonomyPreserved=count(table,'id='+fixture[key].id);
            assert.equal(seen.parentPreserved,1);assert.equal(seen.taxonomyPreserved,1);
            assert.equal(dup.status(),422,'Slug trùng lúc tạo cần phản hồi validation');
            assert.equal(dupeEdit.status(),422,'Slug trùng lúc sửa cần phản hồi validation');
        },scope(admin));
    }
    await check('admin','FA-212','Đọc tùy chọn UI ở bốn trạng thái. Gửi POST trạng thái có enum hợp lệ nhưng UI không cho và quan sát DB/tồn',async seen=>{
        const who=await login(A), fx=php(helper,'catalog','1'),p=fx.products[0];
        const data={};
        for(const state of Object.keys(statusIndex)){
            const created=orderFixture(who,[p],state);
            const response=await d.c.get(adminURL(created.id));
            assert.equal(response.status(),200);
            const body=await response.text();
            const options=[...body.matchAll(/<option value="(pending|processing|completed|cancelled)">/g)].map(x=>x[1]);
            assert.deepEqual(options,statusIndex[state]);data[state]=options;
        }
        const completed=orderFixture(who,[p],'completed');
        const correction=await update(d,completed.id,'pending');
        seen.ui=data;seen.post=correction.status();seen.completedToPending=orders(completed.id);
        assert.equal(correction.status(),302);
        assert.notEqual(seen.completedToPending,'pending','POST cho đổi completed sang pending trong khi UI terminal không cho thao tác');
    },scope(admin));
    await check('admin','FA-213','Khôi phục nhiều dòng khi một SKU thiếu tồn, sau đó gửi hủy và khôi phục qua hai PHP process',async seen=>{
        const who=await login(A),fx=php(helper,'catalog','2'),[p,q]=fx.products;
        const order=orderFixture(who,[p,q],'cancelled');
        sql('UPDATE product_variants SET stock=0 WHERE id='+q.variant);
        const baseline=snapshot([p.variant,q.variant]);
        const rejected=await update(d,order.id,'processing');
        assert.equal(rejected.status(),302);
        assert.deepEqual(snapshot([p.variant,q.variant]),baseline);
        assert.equal(orders(order.id),'cancelled');
        sql('UPDATE product_variants SET stock=3 WHERE id='+q.variant);
        const responses=await Promise.all([update(d,order.id,'cancelled','text/html',base),update(d,order.id,'processing','text/html',second)]);
        seen.statuses=responses.map(r=>r.status());seen.before=baseline;seen.after=snapshot([p.variant,q.variant]);seen.final=orders(order.id);
        assert.deepEqual(seen.statuses,[302,302]);
        assert.deepEqual(seen.after.map(x=>x[1]),seen.final==='cancelled'?[3,3]:[2,2]);
    },scope(admin,'OPS_QA'));
    await check('admin','FA-123','Admin chuyển đơn pending qua processing rồi completed và đối chiếu kho',async seen=>{
        const buyer=await login(A), p=php(helper,'catalog','1').products[0], o=orderFixture(buyer,[p]);
        const before=snapshot([p.variant]);seen.states=[];
        for(const state of ['processing','completed']){
            const r=await update(d,o.id,state);assert.equal(r.status(),302);assert.equal(orders(o.id),state);seen.states.push(state);
        }
        assert.deepEqual(snapshot([p.variant]),before);
    },scope(admin));
    await check('admin','FA-125','Gửi POST khôi phục đơn cancelled đủ tồn, kiểm trừ lại stock',async seen=>{
        const buyer=await login(A), p=php(helper,'catalog','1').products[0], o=orderFixture(buyer,[p],'cancelled');
        const stock=snapshot([p.variant])[0][1];const r=await update(d,o.id,'processing');
        seen.status=r.status();seen.newStock=snapshot([p.variant])[0][1];seen.state=orders(o.id);
        assert.equal(r.status(),302);assert.equal(seen.state,'processing');assert.equal(seen.newStock,stock-1);
    },scope(admin));
    await check('admin','FA-127','Gửi status ngoài enum và ID không tồn tại, kiểm HTTP JSON và trạng thái cũ',async seen=>{
        const buyer=await login(A),p=php(helper,'catalog','1').products[0],o=orderFixture(buyer,[p]);
        const first=await update(d,o.id,'invalid','application/json'),other=await update(d,99999999,'processing','application/json');
        seen.codes=[first.status(),other.status()];seen.stayed=orders(o.id);
        assert.deepEqual(seen.codes,[422,404]);assert.equal(seen.stayed,'pending');
    },scope(admin));
    const owner=await login(A), token=await loginAPI(owner.c,A,owner.a);
    const p={id:f.products.retired.id,variant:f.variants.retired.id,sku:'QAF-HISTORY-SNAPSHOT'};
    const historic=orderFixture(owner,[p],'completed');
    const codes=[['FA-170','customer'],['FA-183','admin']];
    for(const [id,role] of codes)await check('history',id,'Mở đơn chứa sản phẩm đã xóa mềm, so giá/SKU lịch sử/địa chỉ với MySQL và API',async seen=>{
        assert.equal(count('products','id='+p.id+' AND deleted_at IS NOT NULL'),1);
        const html=await (role==='customer'?owner.c:d.c).get(role==='customer'?'/don-hang/'+historic.id:adminURL(historic.id));
        const body=await html.text();assert.equal(html.status(),200);if(role==='admin')assert.match(body,/QAF-HISTORY-SNAPSHOT/);
        else {assert.match(body,/42/);assert.match(body,/White/);}
        assert.match(body,/QA immutable name/);assert.match(body,/650,000/);assert.match(body,/QA structured delivery/);
        const api=await owner.c.get('/api/orders/'+historic.id,{headers:bearer(token)});
        const j=(await api.json()).data;assert.equal(j.items[0].sku,p.sku);
        assert.equal(j.items[0].product_price,650000);assert.equal(j.items[0].size,'42');assert.equal(j.items[0].color,'White');
        seen.order=historic.code;seen.productDeleted=true;seen.snapshot=j.items[0].sku;
    },scope(role==='customer'?A:admin));
} finally {for(const c of disposable)await c.dispose();}
