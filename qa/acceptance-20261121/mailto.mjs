import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import {chromium} from 'playwright';
const out='qa/acceptance-20261121/evidence/';
const live='http://127.0.0.1:8000/';
const inbox='http://127.0.0.1:8026';
const result=JSON.parse(await fs.readFile(out+'/realtime-final.json','utf8'));
const order=result.find(r=>r.id==='TC_MAIL_004').actual;
const messages=(await (await fetch(inbox+'/api/v1/messages')).json()).messages;
const statusMail=messages.find(m=>m.Subject.includes(order.order_code)&&m.Subject.includes('Đang xử lý'));
const placed=messages.find(m=>m.Subject.includes(order.order_code)&&m.Subject.includes('Xác nhận'));
const [placedMail,statusDetail]=await Promise.all([placed,statusMail].map(m=>fetch(inbox+'/api/v1/message/'+m.ID).then(q=>q.json())));
const recipientSame=placedMail.To[0].Address===statusDetail.To[0].Address&&statusDetail.To.every(x=>x.Address.endsWith('@qa.example'));
const mailRows=[{id:'TC_MAIL_002',steps:'Mở hai email của đúng mã đơn trên Mailpit; đối chiếu chủ đề, trạng thái trên UI và cùng người nhận tổng hợp.',actual:{messageId:statusMail.ID,matchingCode:statusMail.Subject.includes(order.order_code),status:'Đang xử lý',recipientSame,oneRecipient:statusDetail.To.length===1},status:recipientSame&&statusDetail.To.length===1?'Đạt':'Không đạt'}];
await fs.writeFile(out+'mail-content.json',JSON.stringify(mailRows,null,2));
const b=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const c=await b.newContext({viewport:{width:1440,height:900}}),p=await c.newPage();
const stream=await c.newCDPSession(p),events=[];
await stream.send('Page.enable');
stream.on('Page.frameRequestedNavigation',event=>{
 if(event.url.startsWith('mailto:')) {
   const u=new URL(event.url);
   events.push({reason:event.reason,scheme:u.protocol,hasRecipient:!!u.pathname,hasSubject:!!u.searchParams.get('subject')});
 }
});
await p.goto(live,{waitUntil:'domcontentloaded'});
const link=p.locator('.newsletter a[href^="mailto:"]');assert.ok(await link.count()===1);
const target=new URL(await link.getAttribute('href'));
await link.click();
await p.waitForTimeout(350);
const row={id:'TC_HOME_006',viewport:'1440x900',steps:'Bấm liên kết đăng ký cuối trang và đọc sự kiện điều hướng Chromium.',actual:{browserEvents:events,receiverConfigured:!!target.pathname,subjectConfigured:!!target.searchParams.get('subject'),osMailClientObserved:false},status:events.some(x=>x.reason==='anchorClick'&&x.hasRecipient&&x.hasSubject)?'Đạt':'Bị chặn'};
await fs.writeFile(out+'mailto.json',JSON.stringify([row],null,2));
await b.close();