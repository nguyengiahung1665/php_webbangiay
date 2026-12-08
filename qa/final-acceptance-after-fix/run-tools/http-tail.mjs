import assert from 'node:assert/strict';
import {execFileSync} from 'node:child_process';
import fs from 'node:fs/promises';
import { randomBytes } from 'node:crypto';
import {base,check,php,sql,sqlQuote,fixtures,request,chromium,browserOptions,newReq,signIn,loginAPI,bearer,htmlForm,pathOnly} from './shared.mjs';
const mock='http://127.0.0.1:8140';
const helper='qa/final-acceptance-after-fix/run-tools/fixture.php';
const A='CUSTOMER_A',B='CUSTOMER_B',D='ADMIN',G='GUEST';
const scope=(...actors)=>({actors,tool:'Playwright HTTP/Chromium + MySQL QA'});
const contexts=[];
async function rq(host=base){const c=await request.newContext({baseURL:host});contexts.push(c);return c}
const q=sqlQuote;
const html=async (c,path='/')=>{const r=await c.get(path);assert.equal(r.status(),200);return await r.text()};
function readCsrf(body){const t=body.match(/name="csrf-token"\s+content="([^"]+)"/)?.[1];if(!t)throw new Error('Csrf meta missing');return t;}
const mockSql=query=>execFileSync('C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe',['--no-defaults','--no-login-paths','--protocol=TCP','--default-character-set=utf8mb4','-h','127.0.0.1','-P','3307','-u','root','-N','-B','-D','sneakershop_qa_after_fix','-e',query],{encoding:'utf8',windowsHide:true});
const contents=(body,slug)=>body.includes('/san-pham/'+slug);
const uid=c=>php(helper,'user',c);
const stock=()=>sql('SELECT COUNT(*), SUM(status), SUM(featured) FROM products');
const admin=await rq(), fixture=uid(D); const adminCsrf=await signIn(admin,D,fixture);

try{
 await check('http-tail','FA-089','Guest GET dashboard và tạo sản phẩm; kiểm redirect /dang-nhap và không có nội dung trang admin',async seen=>{
    const c=await rq(); const out=[];
    for(const u of ['/admin','/admin/san-pham/tao']){
      const r=await c.get(u,{maxRedirects:0});out.push([r.status(),pathOnly(r)]);
      assert.equal((await r.text()).includes('admin-shell'),false);
    }
    seen.responses=out;assert.deepEqual(out,[[302,'/dang-nhap'],[302,'/dang-nhap']]);
 },scope(G));
 await check('http-tail','FA-090','A/B GET dashboard, user list và POST xóa sản phẩm với CSRF phiên riêng; so snapshot MySQL trước/sau',async seen=>{
    const p=php(helper,'catalog','1').products[0];
    const before=sql('SELECT id,status,deleted_at FROM products WHERE id='+p.id);
    const outcome={};
    for(const actor of [A,B]){
      const c=await rq();const t=await signIn(c,actor,uid(actor));
      const items=await Promise.all([c.get('/admin',{maxRedirects:0}),c.get('/admin/nguoi-dung',{maxRedirects:0}),c.post('/admin/san-pham/'+p.id+'/xoa',htmlForm(t,{}))]);
      outcome[actor]=items.map(r=>r.status());assert.deepEqual(outcome[actor],[404,404,404]);
    }
    assert.equal(sql('SELECT id,status,deleted_at FROM products WHERE id='+p.id),before);seen.responses=outcome;seen.recordUnchanged=true;
 },scope(A,B));
 await check('http-tail','FA-104','Cập nhật Ẩn/Nổi bật bằng POST admin thực, kiểm PDP, tìm kiếm, homepage và danh sách nổi bật công khai',async seen=>{
    const fx=php(helper,'catalog','1');const p=fx.products[0];const guest=await rq();const path='/san-pham/'+p.slug;
    assert.equal((await guest.get(path)).status(),200);
    const payload={name:sql('SELECT name FROM products WHERE id='+p.id),category_id:fx.category.id,brand_id:fx.brand.id,price:500000};
    const change=(status,featured)=>admin.post('/admin/san-pham/'+p.id+'/sua',htmlForm(adminCsrf,{...payload,status,featured}));
    const search='/san-pham?search='+fx.key;
    assert.equal((await change(0,0)).status(),302);
    const h=await guest.get(path,{maxRedirects:0});assert.equal(h.status(),404);assert.equal(contents(await html(guest,search),p.slug),false);
    assert.equal((await change(1,1)).status(),302);
    const active=await guest.get(path,{maxRedirects:0});assert.equal(active.status(),200);
    assert.equal(contents(await html(guest,search+'&featured=1'),p.slug),true);assert.equal(contents(await html(guest),p.slug),true);
    assert.equal(sql('SELECT status,featured FROM products WHERE id='+p.id),'1\t1');
    seen.pdpStatuses=[h.status(),active.status()];seen.featuredLandingAndHome=true;
 },scope(D,G));
 for(const [id,kind,table,entry,col] of [['FA-111','danh-muc','categories','category','category_id'],['FA-118','thuong-hieu','brands','brand','brand_id']]) await check('http-tail',id,'POST xóa taxonomy đang liên kết sản phẩm; so flash thông báo và các bản ghi MySQL trước/sau',async seen=>{
    const fx=php(helper,'catalog','1');const record=fx[entry];const p=fx.products[0];const dest='/admin/'+kind;
    const before=sql('SELECT id,slug FROM '+table+' WHERE id='+record.id);
    const r=await admin.post(dest+'/'+record.id+'/xoa',{...htmlForm(adminCsrf,{}),headers:{Referer:base+dest}});
    assert.equal(r.status(),302);const after=await html(admin,dest);
    assert.ok(after.includes('Không thể xóa'));seen.status=r.status();
    assert.equal(sql('SELECT id,slug FROM '+table+' WHERE id='+record.id),before);
    assert.equal(Number(sql('SELECT '+col+' FROM products WHERE id='+p.id)),record.id);seen.recordsUnchanged=true;
 },scope(D));
 await check('http-tail','FA-170','Mở danh sách/chi tiết đơn đã có sản phẩm xóa mềm, đối chiếu bản lưu tên/giá/size/màu và SKU DB/API',async seen=>{
    const owner=uid(A);const c=await rq();await signIn(c,A,owner);
    const code='QAF-HISTORY-'+randomBytes(8).toString('hex');
    const retired=fixtures.products.retired.id, v=fixtures.variants.retired.id;
    assert.equal(Number(sql('SELECT COUNT(*) FROM products WHERE id='+retired+' AND deleted_at IS NOT NULL')),1);
    sql('UPDATE orders SET order_code='+q(code)+",address='QA structured delivery',shipping_fee=0,total_price=650000 WHERE id="+owner.order);
    sql("UPDATE order_items SET product_id="+retired+",product_variant_id="+v+",product_name='QA immutable name',product_price=650000,quantity=1,variant_size='42',variant_color_name='White',variant_sku='QAF-HISTORY-SNAPSHOT' WHERE order_id="+owner.order);
    const listing=await html(c,'/don-hang');const detail=await html(c,'/don-hang/'+owner.order);
    assert.ok(listing.includes(code));for(const marker of ['QA immutable name','650,000','QA structured delivery','Size 42','White'])assert.ok(detail.includes(marker),'Missing historical content '+marker);
    const bearerToken=await loginAPI(c,A,owner);
    const r=await c.get('/api/orders/'+owner.order,{headers:bearer(bearerToken)});assert.equal(r.status(),200);
    const data=(await r.json()).data;const i=data.items[0];
    const db=sql('SELECT variant_sku,product_price,variant_size,variant_color_name FROM order_items WHERE order_id='+owner.order).split('\t');
    assert.deepEqual([i.sku,i.product_price,i.size,i.color].map(String),[db[0],String(Number(db[1])),db[2],db[3]]);
    assert.equal(i.sku,'QAF-HISTORY-SNAPSHOT');assert.equal(data.total_price,650000);
    seen.sku=data.items[0].sku;seen.skuRenderedInCustomerUI=detail.includes(i.sku);seen.total=data.total_price;seen.productSoftDeleted=true;
 },scope(A));
 await check('http-tail','FA-181','Làm nóng PDP QA, POST đánh giá thật, xem xuất hiện trước/sau xóa đúng một cache key',async seen=>{
    const owner=uid(A), c=await rq(), guest=await rq();
    const t=await signIn(c,A,owner);const slug='qa-final-reviewed';const product=fixtures.products.reviewed.id;const path='/san-pham/'+slug;
    const message='QA visible cache '+randomBytes(7).toString('hex');
    const before=await html(guest,path);assert.equal(before.includes(message),false);
    const posted=await c.post(path+'/danh-gia',htmlForm(t,{rating:5,comment:message}));assert.equal(posted.status(),302);
    const after=await html(guest,path);seen.visibleAfterPost=after.includes(message);
    const cache=php(helper,'forget-pdp',slug);const rebuilt=await html(guest,path);seen.visibleAfterForget=rebuilt.includes(message);
    const avg=Number(sql('SELECT AVG(rating) FROM reviews WHERE product_id='+product));
    const scores=[after,rebuilt].map(body=>Number(body.match(/class="review-score">([^<]+)</)?.[1]));
    seen.scores=scores;seen.mySqlAverage=avg;seen.cache=cache;
    assert.equal(seen.visibleAfterPost,true);assert.equal(seen.visibleAfterForget,true);
    assert.equal(cache.existsAfter,false);for(const s of scores)assert.ok(Math.abs(s-avg)<=0.05);
 },scope(A,G,'OPS_QA'));
 await check('http-tail','FA-209','Hoàn tất ca ảnh bằng disk QA cố ý lỗi sau cập nhật trong transaction, so snapshot product/gallery và log HTTP',async seen=>{
    const c=await rq(mock);const token=readCsrf(await html(c,'/dang-nhap'));
    const cinfo=(await import('./shared.mjs')).credentials.ADMIN;
    const login=await c.post('/dang-nhap',htmlForm(token,cinfo));assert.equal(login.status(),302);
    const fresh=readCsrf(await html(c,'/admin'));
    const id=Number(mockSql("SELECT id FROM products WHERE slug='qa-final-sku-price'"));
    const row=mockSql('SELECT name,category_id,brand_id,price FROM products WHERE id='+id).trim().split('\t');
    const snapshot=()=>mockSql('SELECT name,thumbnail,status,featured FROM products WHERE id='+id+'; SELECT id,image,sort_order FROM product_images WHERE product_id='+id+' ORDER BY id;');
    const before=snapshot();
    const png={name:'qa-disk-fault.png',mimeType:'image/png',buffer:Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9ZQmcAAAAASUVORK5CYII=','base64')};
    const r=await c.post('/admin/san-pham/'+id+'/sua',{maxRedirects:0,headers:{Accept:'application/json','X-QA-Disk-Failure':'on'},multipart:{name:'QA rollback pending marker',category_id:row[1],brand_id:row[2],price:row[3],status:1,featured:1,'images[0]':png,_token:fresh}});
    seen.injectedDiskHttp=r.status();seen.sameDB=snapshot()===before;
    const previous=(await fs.readFile('qa/final-acceptance-after-fix/evidence/admin.ndjson','utf8')).trim().split('\n').map(x=>JSON.parse(x)).reverse().find(x=>x.id==='FA-209');
    seen.priorMultipart=previous?.actual;
    assert.equal(previous?.status,'Đạt');
    assert.equal(r.status(),500);assert.equal(seen.sameDB,true);
 },scope(D,'OPS_QA'));
 await check('http-tail','FA-086','Sau khi bucket cũ hết hạn, gửi 21 yêu cầu chatbot hợp lệ qua HTTP thật với Gemini fake cục bộ',async seen=>{
    const c=await rq(mock); const t=readCsrf(await html(c,'/'));const out=[];
    for(let i=0;i<21;i++){const r=await c.post('/chatbot/message',{data:{message:'Giày QA rate'},headers:{'X-CSRF-TOKEN':t,Accept:'application/json','X-QA-Provider':'ok'}});out.push(r.status());if(i===20)seen.retryAfter=Number(r.headers()['retry-after']);}
    seen.codes=out;assert.deepEqual(out,[...Array(20).fill(200),429]);
    assert.ok(seen.retryAfter>0);
 },scope(G,'OPS_QA'));
}finally{for(const c of contexts)await c.dispose()}
