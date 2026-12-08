import assert from 'node:assert/strict';
import {base,chromium,browserOptions,check,sql} from './shared.mjs';
const br=await chromium.launch(browserOptions);
try{
 await check('http-tail','FA-223','Chromium kích hoạt mailto/tel trên trang QA không có client, theo dõi CDP, network và số bản ghi MySQL trước/sau',async seen=>{
    const c=await br.newContext({viewport:{width:1440,height:900}});
    try{
      const p=await c.newPage();const dev=await c.newCDPSession(p);const schemes=[];
      dev.on('Page.frameRequestedNavigation',event=>{
         const parsed=new URL(event.url);
         if(['mailto:','tel:'].includes(parsed.protocol))schemes.push({scheme:parsed.protocol,anchorClick:event.reason==='anchorClick'});
      });
      await dev.send('Page.enable');
      const mutating=[];p.on('request',r=>{if(['POST','PATCH','PUT','DELETE'].includes(r.method()))mutating.push(r.method())});
      const before=sql('SELECT (SELECT COUNT(*) FROM users),(SELECT COUNT(*) FROM orders),(SELECT COUNT(*) FROM jobs)');
      await p.goto(base+'/',{waitUntil:'load'});
      const newsletter=p.getByRole('link',{name:'Đăng ký nhận tin',exact:true});
      const mail=new URL(await newsletter.getAttribute('href'));
      assert.equal(mail.protocol,'mailto:');assert.ok(mail.pathname.length>4);assert.equal(mail.searchParams.get('subject'),'Đăng ký nhận tin SneakerShop');
      await newsletter.click();
      const telephone=p.locator('footer a[href^="tel:"]');assert.equal(await telephone.getAttribute('href'),'tel:0987654321');await telephone.click();
      let attempt=0;while(schemes.length<2&&attempt++<15)await new Promise(r=>setTimeout(r,150));
      seen.protocols=schemes;seen.urlUnchanged=p.url()===base+'/';seen.mutatingRequests=mutating;
      assert.deepEqual(schemes,[{scheme:'mailto:',anchorClick:true},{scheme:'tel:',anchorClick:true}]);
      assert.equal(seen.urlUnchanged,true);assert.deepEqual(mutating,[]);
      assert.equal(sql('SELECT (SELECT COUNT(*) FROM users),(SELECT COUNT(*) FROM orders),(SELECT COUNT(*) FROM jobs)'),before);
      assert.equal(await p.getByText(/đăng ký nhận tin thành công/i).count(),0);
    }finally{await c.close()}
 },{actors:['GUEST'],tool:'Chromium CDP / Playwright / MySQL QA'});
} finally {await br.close()}
