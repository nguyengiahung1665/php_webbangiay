import assert from 'node:assert/strict';
import {base,check,chromium,browserOptions,php,sql,sqlQuote,newReq,htmlForm,signIn,loginAPI,bearer} from './shared.mjs';
import {randomBytes} from 'node:crypto';
const helper='qa/final-acceptance-after-fix/run-tools/fixture.php';
const D='ADMIN',A='CUSTOMER_A';
const web=[];
const browser=await chromium.launch(browserOptions);
const opts=(...actors)=>({actors,tool:'Chromium/HTTP Playwright / MySQL QA'});
async function open(role) {
    const user=php(helper,'user',role),c=await newReq();
    web.push(c);return {c,user,csrf:await signIn(c,role,user),token:await loginAPI(c,role,user)};
}
try{
for(const [route,table,fk,caseId] of [['danh-muc','categories','category_id','FA-108'],['thuong-hieu','brands','brand_id','FA-115']]){
    await check('finalflows',caseId,'Tạo taxonomy đang bán, gắn sản phẩm QA, kiểm phản hồi admin và landing/bộ lọc thực',async seen=>{
        const {c,csrf}=await open(D);
        const label='QA storefront '+randomBytes(6).toString('hex'),slug=label.toLowerCase().replaceAll(' ','-');
        const p=php(helper,'catalog','1').products[0];
        const r=await c.post('/admin/'+route,htmlForm(csrf,{name:label,status:1}));
        assert.equal(r.status(),302);
        const id=Number(sql('SELECT id FROM '+table+' WHERE slug='+sqlQuote(slug)+' AND status=1'));
        assert.ok(id>0);
        const admin=await c.get('/admin/'+route);
        assert.equal(admin.status(),200);
        assert.ok((await admin.text()).includes(label));
        // Use the normal admin update route to populate a nonempty storefront facet.
        const original=sql('SELECT name,category_id,brand_id,price FROM products WHERE id='+p.id).split('\t');
        const payload={name:original[0],category_id:original[1],brand_id:original[2],price:original[3],status:1,[fk]:String(id)};
        assert.equal((await c.post('/admin/san-pham/'+p.id+'/sua',htmlForm(csrf,payload))).status(),302);
        const shop=await c.get('/'+route+'/'+slug);
        assert.equal(shop.status(),200);
        const text=await shop.text();
        assert.ok(text.includes('/san-pham/'+p.slug));
        assert.ok(text.includes(slug));
        seen.create=r.status();seen.admin=admin.status();seen.shop=shop.status();seen.skuVisible=true;
    },opts(D));
}
await check('finalflows','FA-093','Tạo hai đơn hôm nay bằng fixture QA, chỉ hoàn tất một đơn, so tổng, biểu đồ và số theo trạng thái',async seen=>{
    const buyer1=await open(A),buyer2=await open(A),admin=await open(D);
    const sent=[];
    for(const [price,buyer] of [[600000,buyer1],[700000,buyer2]]){
        const p=php(helper,'catalog','1').products[0];
        sql('UPDATE product_variants SET price='+price+' WHERE id='+p.variant);
        assert.equal((await buyer.c.post('/api/cart',{headers:bearer(buyer.token),data:{product_id:p.id,product_variant_id:p.variant,quantity:1}})).status(),201);
        const placed=await buyer.c.post('/api/orders',{headers:bearer(buyer.token),data:{full_name:'QA dashboard',email:buyer.user.email,phone:'0900000021',address:'QA address'}});
        assert.equal(placed.status(),201);sent.push((await placed.json()).data.id);
    }
    const stateChange=async status=>admin.c.post('/admin/don-hang/'+sent[0]+'/cap-nhat',htmlForm(admin.csrf,{status}));
    assert.equal((await stateChange('processing')).status(),302);assert.equal((await stateChange('completed')).status(),302);
    const snapshot=sql("SELECT status,total_price FROM orders WHERE id IN ("+sent.join(',')+") ORDER BY id").split(/\r?\n/);
    assert.deepEqual(snapshot,['completed\t600000','pending\t700000']);
    const aggregate=Number(sql("SELECT COALESCE(SUM(total_price),0) FROM orders WHERE status='completed'"));
    const totals=Number(sql('SELECT COUNT(*) FROM orders'));
    const chart=await admin.c.get('/admin');
    assert.equal(chart.status(),200);
    const doc=await chart.text();
    assert.ok(doc.includes(new Intl.NumberFormat('en-US').format(aggregate)));
    const data=JSON.parse(doc.match(/data:\s*(\[[^\]]+\])/)[1]).map(Number);
    assert.equal(data.length,7);
    const today=Number(sql("SELECT COALESCE(SUM(total_price),0) FROM orders WHERE status='completed' AND DATE(created_at)=CURRENT_DATE"));
    assert.equal(data.at(-1),today);
    assert.ok(doc.includes('>'+totals+'</div>'));
    seen.revenue=aggregate;seen.todayValue=today;seen.totalOrders=totals;seen.lineCheck=snapshot;
},opts(D));
await check('finalflows','FA-194','So ảnh guest và customer ở desktop/390/320; giả lập mất một file ảnh bằng chặn mạng Chromium và bấm thẻ mở đúng PDP, đối chiếu gallery',async seen=>{
    const item=php(helper,'catalog','1').products[0];
    sql("UPDATE products SET thumbnail='products/qa-final-main.jpg' WHERE id="+item.id);
    const proof=[];
    for(const [width,height] of [[1440,900],[390,844],[320,568]]){
        const paths=[];
        for(const role of ['GUEST','CUSTOMER_A']){
            const c=await browser.newContext({baseURL:base,viewport:{width,height}});
            try{
                if(role!== 'GUEST')await signIn(c.request,role,php(helper,'user',role));
                const p=await c.newPage();
                await p.goto('/san-pham?search='+encodeURIComponent(item.slug.split('-')[2]),{waitUntil:'load'});
                const card=p.locator('a.product-card__image-link[href$="/'+item.slug+'"]');
                const img=card.locator('img');
                await img.scrollIntoViewIfNeeded();
                const source=new URL(await img.getAttribute('src'),base).pathname;
                assert.equal(source,'/storage/products/qa-final-main.jpg');paths.push(source);
                if(role==='GUEST'){
                    let observed=0;
                    await c.route('**/storage/products/qa-final-main.jpg',route=>{observed++;return route.abort('failed');});
                    await p.reload({waitUntil:'load'});
                    await card.scrollIntoViewIfNeeded();
                    await img.evaluate(el=>{el.loading='eager';});
                    await p.waitForFunction(slug=>Array.from(document.querySelectorAll('a.product-card__image-link')).filter(link=>link.href.endsWith('/'+slug)).some(link=>{
                        const i=link.querySelector('img');return i?.currentSrc.endsWith('product-placeholder.svg')&&i.complete&&i.naturalWidth>0;
                    }),item.slug,{timeout:10000});
                    assert.ok(observed>0&&observed<10);
                    await card.click();await p.waitForURL('**/'+item.slug);
                    const gallery=p.locator('[data-gallery-thumb]').last();
                    const gallerySource=await gallery.getAttribute('data-src');
                    assert.ok(gallerySource.includes('qa-final-gallery.jpg'));
                    await gallery.click();assert.equal(await p.locator('#main-product-image').getAttribute('src'),gallerySource);
                }
            }finally{await c.close();}
        }
        assert.equal(paths[0],paths[1]);proof.push([width,height,true]);
    }
    seen.sizes=proof;seen.imageUrl='/storage/products/qa-final-main.jpg';seen.fallback=true;seen.galleryWorks=true;
},opts('GUEST',A));
}finally{await browser.close();for(const c of web)await c.dispose();}
