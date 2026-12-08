import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import {promisify} from 'node:util';
import {createHash} from 'node:crypto';
import {execFile} from 'node:child_process';
import {base,argv,runtime,output,check,php,sql,sqlQuote,newReq} from './shared.mjs';
const helper='qa/final-acceptance-after-fix/run-tools/fixture.php';
const opts={actors:['OPS_QA'],tool:'Artisan bảo vệ schema / HTTP Playwright / MySQL QA'};
const cmd=(name,args=[])=>promisify(execFile)('php',[path.join(runtime,'artisan-qa.php'),name,...args],{...argv,timeout:45000});

await check('ops','FA-217','Sinh biến thể từ size-only/color-only/mixed, chạy hai process và force giữ tham chiếu lịch sử',async seen=>{
    seen.cases=[];
    for(const mode of ['both','size','color']){
        const item=php(helper,'cli',mode);
        const args=['--product='+item.id,'--no-ansi'];
        if(mode==='both')await Promise.all([cmd('products:generate-variants',args),cmd('products:generate-variants',args)]);
        else await cmd('products:generate-variants',args);
        const read=()=>sql('SELECT id,sku,size,color_name,stock FROM product_variants WHERE product_id='+item.id);
        const row=read();const tuple=row.split('\t');
        assert.equal(row.split('\n').length,1);assert.equal(Number(tuple.at(-1)),mode==='size'?7:5);
        const owner=php(helper,'user','CUSTOMER_A');
        sql('UPDATE order_items SET product_id='+item.id+',product_variant_id='+tuple[0]+' WHERE order_id='+owner.order);
        if(mode!=='color')sql('UPDATE product_sizes SET stock=18 WHERE product_id='+item.id);
        if(mode!=='size')sql('UPDATE product_colors SET stock=18 WHERE product_id='+item.id);
        await cmd('products:generate-variants',[...args,'--force']);
        assert.equal(read(),row);
        assert.equal(sql('SELECT product_variant_id FROM order_items WHERE order_id='+owner.order),tuple[0]);
        seen.cases.push({mode,stock:Number(tuple.at(-1)),referencePreserved:true});
    }
    let invalid;
    try{await cmd('products:generate-variants',['--force','--product=zero','--no-ansi']);}catch(err){invalid=err.code;}
    assert.equal(invalid,2);seen.invalidExit=invalid;
},opts);

if(process.argv.includes('seed')){
    const sameDatabase=sql('SELECT DATABASE(),@@port');
    assert.equal(sameDatabase,'sneakershop_qa_after_fix\t3307');
    const legacyImage=sql("SELECT p.id FROM products p JOIN product_variants v ON v.product_id=p.id WHERE p.slug='skechers-uno-stand-on-air' AND v.sku LIKE 'QAF-MATRIX-%' LIMIT 1");
    if (legacyImage && /^[0-9]+$/.test(legacyImage)) {
        sql("UPDATE products SET slug='qa-retained-skechers-"+legacyImage+"' WHERE id="+legacyImage);
    }
    const runSeed=async()=>{for(const n of ['BrandSeeder','CategorySeeder','ProductSeeder'])await cmd('db:seed',['--class='+n,'--no-interaction','--no-ansi']);};
    const digest=txt=>createHash('sha256').update(txt).digest('hex');
    const getProducts=()=>sql("SELECT p.id,p.slug,p.thumbnail FROM products p WHERE EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id=p.id AND v.sku LIKE 'SNK-%') ORDER BY p.id");
    const snap=()=>sql("SELECT id,product_id,sku,stock,price FROM product_variants WHERE sku LIKE 'SNK-%' ORDER BY id");
    await check('ops','FA-381','Chạy ba seeder hai lần trên schema QA; đối chiếu 50 mẫu, SKU, stock, giá và ảnh đã nhập',async seen=>{
        await runSeed();
        const first=getProducts(),before=snap();
        const rows=first.split(/\r?\n/);
        assert.equal(rows.length,50);
        const variants=sql("SELECT COUNT(*),COUNT(DISTINCT sku),SUM(stock<0),SUM(price<0 OR sale_price>price) FROM product_variants WHERE sku LIKE 'SNK-%'").split('\t').map(Number);
        assert.equal(variants[0],variants[1]);assert.deepEqual(variants.slice(2),[0,0]);
        const invalid=rows.flatMap(line=>{const [,slug,thumb]=line.split('\t');return thumb!=='NULL'&&thumb!==('products/'+slug+'.jpg')?[slug]:[];});
        assert.deepEqual(invalid,[]);
        await runSeed();
        assert.equal(first,getProducts());assert.equal(before,snap());
        Object.assign(seen,{products:rows.length,variants:variants[0],invalidPriceOrStock:0,duplicateSkus:0,wrongAsset:0,identity:digest(before),matched:true});
    },opts);
    await check('ops','FA-383','So tập slug Nike, Adidas, Puma giữa landing, API và MySQL sau seeder',async seen=>{
        const c=await newReq();
        try{
            seen.brands=[];
            for(const brand of ['nike','adidas','puma']){
                const expected=sql("SELECT p.slug FROM products p JOIN brands b ON b.id=p.brand_id WHERE p.status=1 AND p.deleted_at IS NULL AND b.slug="+sqlQuote(brand)+" AND b.status=1").split(/\r?\n/).sort();
                const api=await c.get('/api/products?brand='+brand);
                const web=await c.get('/thuong-hieu/'+brand);
                assert.equal(api.status(),200);assert.equal(web.status(),200);assert.ok(expected.length>0);
                assert.deepEqual((await api.json()).data.map(x=>x.slug).sort(),expected);
                const cards=[...(await web.text()).matchAll(/product-card__name"><a href="[^"]*\/san-pham\/([^"]+)"/g)].map(x=>x[1]).sort();
                assert.deepEqual(cards,expected);seen.brands.push([brand,expected.length]);
            }
        }finally{await c.dispose();}
    },{...opts,actors:['GUEST','OPS_QA']});
}
