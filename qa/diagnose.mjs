import {chromium} from 'playwright';
const browser=await chromium.launch({headless:true,executablePath:'C:/Users/ADMIN/AppData/Local/ms-playwright/chromium-1243/chrome-win64/chrome.exe'});
const page=await browser.newPage({viewport:{width:320,height:568}});
page.on('pageerror',e=>console.log('PAGEERROR',e.message));
page.on('requestfailed',r=>console.log('REQUESTFAILED',r.url(),r.failure()));
await page.goto('http://127.0.0.1:8091/dang-nhap');
await page.locator('[name=email]').fill('admin@qa.example');await page.locator('[name=password]').fill('QA-password-2026');
await Promise.all([page.waitForURL(u=>!u.pathname.includes('dang-nhap')),page.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
for(const path of ['/admin','/admin/san-pham/tao']) {
await page.goto('http://127.0.0.1:8091'+path);
console.log(path,await page.evaluate(()=>({chart:typeof window.Chart,overflow:[...document.querySelectorAll('body *')].map(e=>({tag:e.tagName,cls:e.className,style:e.getAttribute('style'),text:e.textContent.slice(0,35),right:e.getBoundingClientRect().right,width:e.getBoundingClientRect().width})).filter(x=>x.right>innerWidth+1&&x.width>0).slice(0,22)})));
}
await browser.close();
