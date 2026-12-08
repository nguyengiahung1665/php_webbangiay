
import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import {randomBytes} from 'node:crypto';
import {chromium} from 'playwright';
const out='qa/acceptance-20261121/evidence/',base='http://127.0.0.1:8091';
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'}),rows=[];
const run=async(id,steps,fn)=>{
 try{rows.push({id,steps,viewport:'390x844',status:'Đạt',actual:await fn()});}catch(e){rows.push({id,steps,viewport:'390x844',status:'Không đạt',actual:e.message.split('\n')[0]});}
 await fs.writeFile(out+'cart-flows.json',JSON.stringify(rows,null,2));
};
const json={Accept:'application/json'};
const ctxs=await Promise.all([1,2,3].map(()=>browser.newContext({viewport:{width:390,height:844}})));
const [a,b,guest]=ctxs, pa=await a.newPage(),pb=await b.newPage();
pa.setDefaultTimeout(7000);pb.setDefaultTimeout(7000);
async function register(c,p){
 const email='cart-'+randomBytes(6).toString('hex')+'@qa.example',password=randomBytes(10).toString('hex');
 const r=await c.request.post(base+'/api/register',{headers:json,data:{name:'QA cart fixture',email,password,password_confirmation:password}});
 assert.equal(r.status(),201);const info=await r.json(),token=info.token??info.data?.token;
 assert.ok(token);await p.goto(base+'/dang-nhap');await p.locator('#email').fill(email);await p.locator('#password').fill(password);
 await Promise.all([p.waitForURL(base+'/'),p.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
 return {...json,Authorization:'Bearer '+token};
}
const ha=await register(a,pa), hb=await register(b,pb);
const qa=JSON.parse(await fs.readFile('qa/acceptance-20261121/fixture-private.json','utf8'));
const [p1,p2]=qa.products;
const cart=async(headers=ha)=>(await (await a.request.get(base+'/api/cart',{headers})).json()).data;
const cr=()=>pa.locator('.cart-item');
const csrf=p=>p.locator('meta[name=csrf-token]').getAttribute('content');
const csrfJson=async p=>({...json,'X-CSRF-TOKEN':await csrf(p)});
const add=async(size,color)=>{
 await pa.goto(base+'/san-pham/'+p1.slug);
 await pa.locator('[data-size="'+size+'"]').click();await pa.locator('[data-color-name="'+color+'"]').click();
 await Promise.all([pa.waitForURL('**/gio-hang'),pa.getByRole('button',{name:'Thêm vào giỏ hàng',exact:true}).click()]);
};
await run('TC_CART_002 TC_CART_003','Thêm cùng SKU hai lần rồi thêm SKU size 43/White từ PDP; đọc tên, nhãn, tổng và API giỏ',async()=>{
 await add('42','Black');const first=await cr().first().innerText(),notice=await pa.locator('#toast-container').innerText();assert.match(first,/Size 42\s*· Black/);assert.match(first,/QA shoe/);
 await add('42','Black');await add('43','White');
 const list=await cart(), quantities=list.map(i=>i.quantity).sort();assert.deepEqual(quantities,[1,2]);assert.equal(await cr().count(),2);
 const displayed=await pa.locator('.summary-total').innerText();
 assert.match(displayed,/1,499,998/);return {firstVariant:'42/Black',secondVariant:'43/White',quantities,displayed,notice};
});
await run('TC_CART_004','Chọn dòng 42/Black, cập nhật từ 2 lên 3 bằng form; đối chiếu dòng còn lại và tổng',async()=>{
 const item=cr().filter({hasText:'Black'});await item.locator('input[name=quantity]').fill('3');
 await Promise.all([pa.waitForNavigation(),item.getByRole('button',{name:'Cập nhật'}).click()]);
 const current=await cart(),q=current.map(x=>x.quantity).sort();assert.deepEqual(q,[1,3]);
 const subtotal=await item.locator('.cart-item__subtotal').innerText(),total=await pa.locator('.summary-total').innerText();
 assert.match(subtotal,/1,499,997/);assert.match(total,/1,999,997/);return {q,subtotal,total};
});
await run('TC_CART_005 TC_CART_006','Gửi web update số lượng 0 và 51, gửi add thiếu biến thể và ID SKU của sản phẩm khác với CSRF hợp lệ; đọc giỏ trước/sau',async()=>{
 const initial=await cart(),id=initial.find(x=>x.quantity===3)?.id;
 const headers=await csrfJson(pa),outcomes=[];
 for(const [endpoint,data] of [['/gio-hang/cap-nhat/'+id,{quantity:0}],['/gio-hang/cap-nhat/'+id,{quantity:51}],['/gio-hang/them',{product_id:p1.id,quantity:1}],['/gio-hang/them',{product_id:p1.id,product_variant_id:p2.variant_id,quantity:1}]]){
  const r=await a.request.post(base+endpoint,{headers,data,maxRedirects:0});const body=await r.json();
  assert.equal(r.status(),422);outcomes.push({endpoint,http:r.status(),errors:Object.keys(body.errors??{})});
 }
 assert.deepEqual(await cart(),initial);return {outcomes,rowsBefore:initial.length,rowsAfter:(await cart()).length};
});
await run('TC_CART_008 TC_ACART_003','B dùng token API và phiên web riêng thử cập nhật và xóa dòng A, khách GET giỏ; đọc lại dữ liệu A',async()=>{
 const initial=await cart(), id=initial[0].id, headers=await csrfJson(pb);
 const put=await b.request.put(base+'/api/cart/'+id,{headers:hb,data:{quantity:2}}), del=await b.request.delete(base+'/api/cart/'+id,{headers:hb});
 const webUpdate=await b.request.post(base+'/gio-hang/cap-nhat/'+id,{headers,data:{quantity:2},maxRedirects:0}),webDelete=await b.request.post(base+'/gio-hang/xoa/'+id,{headers,data:{},maxRedirects:0});
 const guestCart=await guest.request.get(base+'/gio-hang',{maxRedirects:0});
 assert.equal(guestCart.status(),302);assert.equal(new URL(guestCart.headers().location,base).pathname,'/dang-nhap');
 assert.equal(webUpdate.status(),404);assert.equal(webDelete.status(),404);assert.equal(put.status(),422);assert.equal(del.status(),404);assert.deepEqual(await cart(),initial);
 return {http:{guest:302,webUpdate:404,webDelete:404,apiPut:422,apiDelete:404},originalLines:initial.length,ownerUnchanged:true};
});
await run('TC_CART_007','Bấm xóa rồi xác nhận hộp thoại; theo dõi dòng còn lại và tổng',async()=>{
 const item=cr().filter({hasText:'Black'});await item.locator('button.remove-button').click();
 await Promise.all([pa.waitForNavigation(),pa.locator('#confirm-modal-submit').click()]);
 assert.equal(await cr().count(),1);assert.match(await cr().innerText(),/White/);
 const total=await pa.locator('.summary-total').innerText();assert.match(total,/500,000/);
 return {remaining:'43/White',lines:1,total};
});
await run('TC_PDP_003','Chọn size 42 rồi tìm màu White của size 43; kiểm không thể chọn tổ hợp và giỏ không đổi',async()=>{
 const before=await cart();await pa.goto(base+'/san-pham/'+p1.slug);
 await pa.locator('[data-size="42"]').click();const white=pa.locator('[data-color-name="White"]');
 assert.ok(await white.isDisabled());assert.deepEqual(await cart(),before);return {whiteDisabled:true,rowsBefore:before.length,rowsAfter:before.length};
});
await browser.close();console.log(JSON.stringify(rows.map(r=>[r.id,r.status,r.status==='Đạt'?null:r.actual])));
