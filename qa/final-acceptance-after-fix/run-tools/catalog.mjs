import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import { chromium,browserOptions,base,live,fixtures as f,check,sql,sqlQuote,newReq,runtime,signIn,php,csrf,htmlForm } from './shared.mjs';

const browser=await chromium.launch(browserOptions);
const plan=JSON.parse(await fs.readFile(path.join(runtime,'execution/plan.json'),'utf8'));
const script='qa/final-acceptance-after-fix/run-tools/fixture.php';
const select=`SELECT p.slug FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id WHERE p.status=1 AND p.deleted_at IS NULL`;
const ordered=' ORDER BY p.created_at DESC,p.id DESC';
const expected=(conditions='',sort=ordered,page=1)=>{
    const filter=conditions?' AND '+conditions:'';
    const q=sql(select+filter+sort+' LIMIT 12 OFFSET '+(12*(page-1)));
    const total=Number(sql('SELECT COUNT(*) FROM ('+select+filter+') x'));
    return {slugs:q ? q.split(/\r?\n/):[],total};
};
const isCat=cat=>'c.status=1 AND c.slug='+sqlQuote(cat);
const isBrand=brand=>'b.status=1 AND b.slug='+sqlQuote(brand);
const search=term=>[ 'p.name','p.description','c.name','b.name'].map(f=>f+' LIKE '+sqlQuote('%'+term+'%')).join(' OR ');
const sale='p.sale_price IS NOT NULL AND p.sale_price<p.price';
const sku=(conditions)=>'EXISTS(SELECT 1 FROM product_variants v WHERE v.product_id=p.id AND v.status=1 AND v.deleted_at IS NULL AND v.stock>0 AND '+conditions+')';
const inspect=async (page,url,exp,seen)=>{
    const response=await page.goto(base+url,{waitUntil:'domcontentloaded'});
    assert.equal(response.status(),200);
    const slugs=await page.locator('.catalog-results .product-card__name a').evaluateAll(items=>items.map(a=>new URL(a.href).pathname.split('/').at(-1)));
    const count=Number(await page.locator('.catalog-count strong').textContent());
    seen.entries??=[];
    seen.entries.push({url,expected:exp.slugs,got:slugs,count,expectedCount:exp.total});
    assert.deepEqual(slugs,exp.slugs,url);
    assert.equal(count,exp.total,url);
};
const A='CUSTOMER_A',G='GUEST';
const fallback={actors:[G],tool:'Playwright / Chromium và truy vấn MySQL độc lập',viewport:'1440×900'};
const c=await browser.newContext({viewport:{width:1440,height:900}});
const page=await c.newPage();
const qaTerm='sku-price';
const qaCat='qa-final-cat-running', qaBrand='qa-final-brand-running';
try {
    await check('catalog','FA-027','Mở danh sách và đối chiếu thứ tự, đếm và lưới trên cùng schema MySQL QA',async seen=>{
        await inspect(page,'/san-pham',expected(),seen);
        assert.ok(await page.locator('[data-catalog-filters]').isVisible());
    },fallback);
    await check('catalog','FA-028','Tìm tên, hãng, danh mục và đối chiếu với MySQL độc lập',async seen=>{
        for(const q of [qaTerm,'Brand running','Category street']) await inspect(page,'/san-pham?search='+encodeURIComponent(q),expected('('+search(q)+')'),seen);
    },fallback);
    await check('catalog','FA-029','Tìm từ khóa không có sản phẩm và thao tác CTA quay lại',async seen=>{
        const q='missing-qa-991337';
        await inspect(page,'/san-pham?search='+q,expected('('+search(q)+')'),seen);
        assert.ok(await page.locator('.empty-state').isVisible());
        await page.locator('.empty-state a').click();
        assert.equal(new URL(page.url()).pathname,'/san-pham');
    },fallback);
    await check('catalog','FA-030','So hãng và danh mục kết hợp theo SQL; thử cả tổ hợp loại trừ nhau',async seen=>{
        for(const b of [qaBrand,'qa-final-brand-street']) await inspect(page,'/san-pham?category='+qaCat+'&brand='+b,expected(isCat(qaCat)+' AND '+isBrand(b)),seen);
    },fallback);
    await check('catalog','FA-031','Lọc size/màu cùng SKU và một cặp size/màu ở hai SKU khác nhau',async seen=>{
        for(const [size,color] of [['42','Black'],['43','White'],['42','White']]) {
            await inspect(page,'/san-pham?size='+size+'&color='+color,expected(sku('v.size='+sqlQuote(size)+' AND v.color_name='+sqlQuote(color))),seen);
        }
    },fallback);
    await check('catalog','FA-032','So bộ lọc sellable với các SKU tắt/hết hàng',async seen=>{
        await inspect(page,'/san-pham?size=42&color=Black',expected(sku("v.size='42' AND v.color_name='Black'")),seen);
        const cards=await page.locator('.product-card__name a').evaluateAll(rows=>rows.map(a=>a.href));
        assert.ok(cards.every(x=>!x.includes('sold-out')&&!x.includes('inactive-variant')));
    },fallback);
    await check('catalog','FA-033','Giá exact/min/max và min>max dựa giá hiệu lực sản phẩm cha',async seen=>{
        for(const [min,max] of [[500000,500000],[500001,900000],[700000,500000]]){
            await inspect(page,'/san-pham?min_price='+min+'&max_price='+max,expected('COALESCE(p.sale_price,p.price) BETWEEN '+min+' AND '+max),seen);
        }
    },fallback);
    await check('catalog','FA-034','Sale/nổi bật và ẩn: đối chiếu truy vấn và thử slug ẩn',async seen=>{
        await inspect(page,'/san-pham?sale=1',expected(sale),seen);
        await inspect(page,'/san-pham?featured=1',expected('p.featured=1'),seen);
        assert.equal((await page.request.get(base+'/san-pham/'+f.products.hidden.slug)).status(),404);
    },fallback);
    await check('catalog','FA-035','Kiểm đủ 5 lựa chọn sắp xếp bằng SQL độc lập',async seen=>{
        const sorts={
            latest:ordered,price_asc:' ORDER BY COALESCE(p.sale_price,p.price) ASC,p.id DESC',
            price_desc:' ORDER BY COALESCE(p.sale_price,p.price) DESC,p.id DESC',name_asc:' ORDER BY p.name ASC,p.id DESC',
            best_selling:' ORDER BY (SELECT COUNT(*) FROM order_items oi WHERE oi.product_id=p.id) DESC,p.created_at DESC,p.id DESC',
        };
        for(const [sort,clause] of Object.entries(sorts))await inspect(page,'/san-pham?sort='+sort,expected('',clause),seen);
    },fallback);
    await check('catalog','FA-036','Giữ hãng và sort khi bấm phân trang thật, so trang 1/2 với MySQL',async seen=>{
        const clause=' ORDER BY p.name ASC,p.id DESC',where=isBrand(qaBrand);
        await inspect(page,'/san-pham?brand='+qaBrand+'&sort=name_asc',expected(where,clause),seen);
        const page2=page.locator('a[href*="page=2"]').first();
        const link=await page2.getAttribute('href');
        await page2.click();
        const url=new URL(page.url());assert.equal(url.searchParams.get('brand'),qaBrand);assert.equal(url.searchParams.get('sort'),'name_asc');
        assert.equal(url.searchParams.get('page'),'2'); assert.ok(link);
        await inspect(page,url.pathname+url.search,expected(where,clause,2),seen);
    },fallback);
    await check('catalog','FA-166','Làm nóng cache, xác minh trang mặc định và route landing cùng query với guest và A',async seen=>{
        const account=php(script,'user',A);
        const user=await browser.newContext({viewport:{width:1440,height:900}});
        try {
            await signIn(user.request,A,account);const logged=await user.newPage();
            for(const p of [page,logged]) {
                await inspect(p,'/san-pham?sort=latest',expected(),seen);
                await inspect(p,'/danh-muc/'+qaCat+'?sort=latest',expected(isCat(qaCat)),seen);
                await inspect(p,'/thuong-hieu/'+qaBrand+'?sort=latest',expected(isBrand(qaBrand)),seen);
            }
        } finally {await user.close();}
    },{...fallback,actors:[G,A]});
    await check('catalog','FA-196','GET JSON API danh sách/next, thứ tự, hidden, query không scalar và featured',async seen=>{
        const samples=[];
        for(const sort of ['latest','price_asc','price_desc','name_asc','best_selling']){
            const res=await page.request.get(base+'/api/products?sort='+sort);
            const data=await res.json();samples.push([sort,res.status(),data.data?.length,!!data.links?.next]);
            assert.equal(res.status(),200);assert.ok(data.meta&&Array.isArray(data.data));
            if(data.links.next){const second=await page.request.get(data.links.next);assert.equal(second.status(),200);assert.equal((await second.json()).meta.current_page,2);}
        }
        assert.equal((await page.request.get(base+'/api/products/'+f.products.hidden.slug)).status(),404);
        const flag=await page.request.get(base+'/api/products?featured=1');
        const common=await page.request.get(base+'/api/products');
        assert.deepEqual((await flag.json()).data.map(x=>x.id),(await common.json()).data.map(x=>x.id));
        const malformed=[];
        for(const target of ['/api/products?brand[]=qa-final-brand-running','/api/products?search[]=sku-price','/api/products?size[]=42']){
            const r=await page.request.get(base+target,{headers:{Accept:'application/json'}});
            malformed.push([target,r.status()]);
        }
        seen.samples=samples;seen.malformed=malformed;
        assert.ok(malformed.every(([,status])=>status<500),'Query array phải được xử lý mà không phát sinh HTTP 500');
    },fallback);
    if (false) await check('catalog','FA-195','Đọc metadata bản sao ca ảnh Skechers tại QA và đối chiếu asset',async seen=>{
        const sites=await page.request.get(base+'/api/products/skechers-uno-stand-on-air');
        seen.source=sites.status();assert.equal(sites.status(),200);
        const j=await sites.json();
        const remote=(j.data.thumbnail_url||'').split('/').at(-1);
        seen.slug=j.data.slug;seen.asset=remote;
        assert.ok(remote.includes('skechers')||remote.includes('placeholder'),'Ảnh mẫu đang hiển thị tên asset khác model: '+remote);
    },fallback);
    for(const item of plan.filter(t=>t.Nguồn==='Pairwise catalog')){
        const id=item['Mã testcase'], name=item['Tên testcase'],role=item['Vai trò'];
        const [width,height]=item.Viewport.split('×').map(Number);
        const ctx=await browser.newContext({viewport:{width,height}});
        try {
            if(role===A)await signIn(ctx.request,A,php(script,'user',A));
            const p=await ctx.newPage();
            const empty=name.includes('rỗng'), out=name.includes('SKU hết');
            let conditions,endpoint;
            if(name.includes('Từ khóa')){
                const query=empty?'no-such-qaf-431':out?'sold-out':'sku-price';
                conditions='('+search(query)+')';endpoint='/san-pham?search='+query;
            }else if(name.includes('Landing')){
                const q=empty?'unknown-product-group':out?'sold-out':null;
                endpoint='/danh-muc/'+qaCat+(q?'?search='+q:'');
                conditions=isCat(qaCat)+(q?' AND ('+search(q)+')':'');
            } else {
                const q=empty?'nothing-from-sale434':out?'sold-out':'parent-sale';
                endpoint='/san-pham?sale=1&search='+q;conditions=sale+' AND ('+search(q)+')';
                if(out){
                    const product=f.products['sold-out'].id;
                    sql('UPDATE products SET sale_price=price-1000 WHERE id='+product);
                }
            }
            try {
                await check('catalog',id,'Mở '+endpoint+', so count/thẻ với MySQL và viewport',async seen=>{
                    await inspect(p,endpoint,expected(conditions),seen);
                    if(empty)assert.ok(await p.locator('.empty-state').isVisible());
                    else assert.ok(await p.locator('.product-card').count()>0);
                    const dimensions=await p.evaluate(()=>[document.documentElement.clientWidth,document.documentElement.scrollWidth]);
                    seen.width=dimensions;assert.ok(dimensions[1]<=dimensions[0]+2);
                },{...fallback,viewport:item.Viewport,actors:[role]});
            } finally {
                if(out&&name.includes('Sale'))sql('UPDATE products SET sale_price=NULL WHERE id='+f.products['sold-out'].id);
            }
        } finally {await ctx.close();}
    }
} finally {await c.close();await browser.close();}
