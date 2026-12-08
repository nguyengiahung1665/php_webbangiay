
import fs from 'node:fs/promises';
import {execFileSync} from 'node:child_process';
const run='qa/acceptance-20261121',out=run+'/evidence/',base='http://127.0.0.1:8091';
const env={...process.env};for(const m of (await fs.readFile('qa/acceptance-20261121/env-private.ps1','utf8')).matchAll(/\$env:(\w+)='([^']*)'/g))env[m[1]]=m[2];
const db=(...args)=>JSON.parse(execFileSync('php',[run+'/final-db-check.php',...args],{env,encoding:'utf8'}));
const rows=[];
const price=JSON.parse(await fs.readFile(out+'price.json','utf8')).find(r=>r.id==='AUDIT_SKU_PRICE_ORDER').actual;
const order=db('order',String(price.orderId));
rows.push({id:'TC_CHK_006',steps:'Đọc MySQL cho đơn thành công 126 sau browser COD; đối chiếu địa chỉ, giỏ, SKU/trạng thái',actual:order,status:order.addressSaved&&order.cartRows===0&&order.stock===3&&order.quantity===2&&order.payment==='cod'&&order.status==='pending'?'Đạt':'Chưa chạy'});
for(const entry of JSON.parse(await fs.readFile(out+'review-gallery.json','utf8')).filter(r=>r.id.includes('AUDIT_REVIEW_CACHE'))){
 const url=base+'/san-pham/'+entry.actual.slug;
 if(!entry.actual.slug)continue;
 const text='QA new review '+(entry.id.includes('TC_AR_001')?'api':'web');
 const first=await fetch(url).then(r=>r.text()), flush=db('review',entry.actual.slug), after=await fetch(url).then(r=>r.text());
 const beforeShows=first.includes(text),afterShows=after.includes(text);
 rows.push({id:'AUDIT_REVIEW_CACHE_POST_CLEAR',steps:'GET PDP, xóa duy nhất cache key PDP của fixture, GET lại',actual:{slug:entry.actual.slug,beforeShows,afterShows,...flush},status:!beforeShows&&afterShows&&flush.cacheRemoved?'Đạt':'Chưa chạy'});
}
await fs.writeFile(out+'final-db-check.json',JSON.stringify(rows,null,2));console.log(JSON.stringify(rows));
