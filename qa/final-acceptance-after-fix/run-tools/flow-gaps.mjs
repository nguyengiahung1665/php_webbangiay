import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import {randomBytes} from 'node:crypto';
import {base,check,php,sql,sqlQuote,chromium,browserOptions,newReq,signIn,csrf,htmlForm,fixtures as fx} from './shared.mjs';
const suite='qa/final-acceptance-after-fix/run-tools/fixture.php';
const G='GUEST',A='CUSTOMER_A',D='ADMIN';
const browser=await chromium.launch(browserOptions),contexts=[];
const cases=(...actors)=>({actors,tool:'Chromium/HTTP Playwright và MySQL QA'});
async function browserSession(role,w,h) {
    const con=await browser.newContext({baseURL:base,viewport:{width:w,height:h}});
    contexts.push(con);
    const fixture=role===G?null:php(suite,'user',role);
    const token=fixture?await signIn(con.request,role,fixture):null;
    return {con,p:await con.newPage(),fixture,token};
}
async function checkout(w,h) {
    const session=await browserSession(A,w,h);
    const item=php(suite,'catalog','1').products[0];
    const response=await session.con.request.post('/gio-hang/them',htmlForm(session.token,{product_id:item.id,product_variant_id:item.variant,quantity:1}));
    assert.equal(response.status(),302);assert.equal((await session.p.goto('/dat-hang',{waitUntil:'load'})).status(),200);
    session.item=item;
    return session;
}
try {
    await check('flows','FA-038','Chọn size và màu, đối chiếu ID biến thể, giá và stock, gửi giỏ thật',async seen=>{
        const {p}=await browserSession(A,390,844);
        const item=php(suite,'catalog','1').products[0];
        await p.goto('/san-pham/'+item.slug,{waitUntil:'load'});
        await p.locator('[data-size="42"]').click();await p.locator('[data-color-name="Black"]').click();
        assert.equal(await p.locator('#selected-variant').inputValue(),String(item.variant));
        assert.match(await p.locator('#selected-variant-price').innerText(),/650[,.]000/);
        assert.match(await p.locator('#variant-stock-note').innerText(),/3/);
        const task=p.waitForResponse(r=>r.url().endsWith('/gio-hang/them')&&r.request().method()==='POST');
        await p.locator('#add-to-cart-form button[type=submit]').first().click();
        const r=await task;assert.equal(r.status(),302);
        const data=new URLSearchParams(r.request().postData());
        assert.equal(data.get('product_variant_id'),String(item.variant));
        seen.selectedVariant=item.variant;seen.stock=3;seen.price=650000;
    },cases(A));
    await check('flows','FA-052','Chọn tỉnh/phường trên checkout, đổi tỉnh và so toàn bộ option với dữ liệu địa chỉ',async seen=>{
        const {p}=await checkout(390,844);
        const locations=JSON.parse(await fs.readFile('resources/data/vietnam-addresses.json','utf8'));
        const province=p.locator('#province_code'),ward=p.locator('#ward_code');
        const [first,second]=locations.slice(0,2);
        await province.selectOption(first.code);
        await ward.selectOption(first.wards[0].code);
        await province.selectOption(second.code);
        assert.equal(await ward.inputValue(),'');
        const displayed=await ward.locator('option').evaluateAll(res=>res.map(x=>x.value).filter(x=>x));
        assert.deepEqual(displayed,second.wards.map(x=>x.code));
        seen.wardCount=displayed.length;seen.previousCleared=true;
    },cases(A));
    await check('flows','FA-054','Gửi checkout web thiếu trường và email sai, giữ dữ liệu hợp lệ, xác minh số đơn và tồn không đổi',async seen=>{
        const {p,con,fixture,token,item}=await checkout(1440,900);
        const delivery={full_name:'QA preserve this name',email:'invalid-email',phone:'0900000021',province_code:fx.province,ward_code:fx.ward,address_detail:'QA keep value'};
        const read=()=>sql('SELECT (SELECT COUNT(*) FROM orders WHERE user_id='+fixture.id+'),(SELECT stock FROM product_variants WHERE id='+item.variant+')');
        const before=read();
        const badEmail=await con.request.post('/dat-hang',{...htmlForm(token,delivery),headers:{Referer:base+'/dat-hang'}});
        assert.equal(badEmail.status(),302);
        await p.goto('/dat-hang');
        assert.equal(await p.locator('[name=full_name]').inputValue(),delivery.full_name);
        assert.equal(await p.locator('[name=address_detail]').inputValue(),delivery.address_detail);
        assert.ok(await p.locator('[data-error-for=email]').isVisible()||await p.locator('[name=email][aria-invalid=true]').count()>0);
        const missing=await con.request.post('/dat-hang',{...htmlForm(token,{email:'qa-required@sneakershop.test'}),headers:{Accept:'application/json'}});
        assert.equal(missing.status(),422);
        const fields=Object.keys((await missing.json()).errors);assert.ok(fields.includes('full_name')&&fields.includes('phone')&&fields.includes('province_code'));
        assert.equal(before,read());seen.invalidEmail=badEmail.status();seen.required=fields;seen.noChanges=true;
    },cases(A));
    for(const [type,createId,editId] of [['danh-muc','FA-108','FA-109'],['thuong-hieu','FA-115','FA-116']]){
        const a=await browserSession(D,1440,900),c=a.con.request;
        const defaultPath='/admin/'+type;
        const db=type==='danh-muc'?'categories':'brands';
        const key=randomBytes(5).toString('hex');
        const name='QA after tax '+key,slug='qa-after-tax-'+key;
        let id=null;
        await check('flows',createId,'Tạo bằng admin; kiểm flash, edit form, hàng MySQL và lựa chọn lọc public',async seen=>{
            const r=await c.post(defaultPath,htmlForm(a.token,{name,status:1}));
            assert.equal(r.status(),302);
            id=Number(sql('SELECT id FROM '+db+' WHERE slug='+sqlQuote(slug)));
            assert.ok(id>0);
            const landing=await c.get('/'+type+'/'+slug);
            const view=await c.get(defaultPath+'/'+id+'/sua');
            assert.equal(landing.status(),200);assert.equal(view.status(),200);
            assert.ok((await view.text()).includes(name));
            assert.ok((await c.get('/san-pham').then(r=>r.text())).includes(slug));
            seen.redirect=r.status();seen.id=id;seen.public=landing.status();seen.listed=true;
        },cases(D));
        await check('flows',editId,'Sửa tên và tắt hoạt động, tải lại form và đối chiếu không còn mục lọc công khai',async seen=>{
            assert.ok(id);
            const changed=name+' updated';
            const newSlug=slug+'-updated';
            const resolved=await c.post(defaultPath+'/'+id+'/sua',htmlForm(a.token,{name:changed,status:0}));
            assert.equal(resolved.status(),302);
            assert.equal(sql('SELECT slug,status,name FROM '+db+' WHERE id='+id),newSlug+'\t0\t'+changed);
            const edit=await c.get(defaultPath+'/'+id+'/sua');assert.ok((await edit.text()).includes(changed));
            const catalog=await c.get('/san-pham');assert.equal(catalog.status(),200);
            assert.ok(!(await catalog.text()).includes(newSlug));
            seen.newSlug=newSlug;seen.status=0;seen.formReloaded=true;seen.publicInactive=true;
        },cases(D));
    }
}finally{await browser.close();}
