import assert from 'node:assert/strict';
import { base, newReq, check, php } from './shared.mjs';
const helper='qa/final-acceptance-after-fix/run-tools/fixture.php',req=await newReq();
const observations={};
const actor=['OPS_QA','GUEST'];
const scope={actors:actor,tool:'HTTP Playwright / Laravel Filesystem QA'};
try{
const form=php(helper,'signed');
await check('storage','FA-346','Lấy ảnh QA qua HEAD/GET và file private QA bằng URL ký, hết hạn, unsigned. Router đã khóa LARAVEL_STORAGE_PATH.',async seen=>{
    const publicRes=await req.get(base+'/storage/products/qa-final-main.jpg');
    const h=await req.head(base+'/storage/products/qa-final-main.jpg');
    const good=await req.get(form.get), expired=await req.get(form.expired), unsigned=await req.get(base+'/storage/'+form.privatePath);
    Object.assign(seen,{http:publicRes.status(),head:h.status(),signed:good.status(),expired:expired.status(),unsigned:unsigned.status()});
    assert.equal(publicRes.status(),200);assert.match(publicRes.headers()['content-type'],/image\/jpeg/);
    assert.equal(h.status(),200);assert.equal((await h.body()).length,0);
    assert.equal(good.status(),200);assert.equal(await good.text(),'QA signed download');
    assert.equal(expired.status(),403);assert.equal(unsigned.status(),403);
    observations.get=seen;
},scope);
await check('storage','FA-347','PUT URL có chữ ký vào kho private QA, thử unsigned/hết hạn, rồi kiểm nội dung bằng Storage CLI cùng disk',async seen=>{
    const good=await req.put(form.put,{data:'QA signed upload'});
    const expired=await req.put(form.expiredPut,{data:'QA expired'});
    const unsigned=await req.put(base+'/storage/'+form.writePath,{data:'QA unsigned'});
    const body=php(helper,'storage-check',form.writePath).content;
    Object.assign(seen,{signed:good.status(),expired:expired.status(),unsigned:unsigned.status(),bytes:body?.length});
    assert.equal(good.status(),204);assert.equal(expired.status(),403);assert.equal(unsigned.status(),403);assert.equal(body,'QA signed upload');
    observations.put=seen;
},scope);
await check('storage','FA-221','So file public/private và xác nhận bytes tải lên trên đúng disk QA sau URL signed/expired/unsigned',async seen=>{
    assert.ok(observations.get);assert.ok(observations.put);Object.assign(seen,observations);
},scope);
}finally{await req.dispose();}
