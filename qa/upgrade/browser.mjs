import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import {createRequire} from 'node:module';

const require = createRequire(import.meta.url);
let playwright;
try { playwright = require('playwright'); } catch { playwright = require('../node_modules/playwright'); }
const {chromium} = playwright;
const browser = await chromium.launch({
    headless: true,
    executablePath: process.env.LOCALAPPDATA + '/ms-playwright/chromium-1243/chrome-win64/chrome.exe',
});
const baseURL = 'http://127.0.0.1:8191';
const evidence = 'qa/upgrade/evidence';
const results = [];
const phase = process.argv[2] || '1';
const sizes = [[1440,900],[1024,768],[768,1024],[390,844],[320,568]];

async function check(id, viewport, actor, run) {
    try {
        await run();
        results.push({id, viewport, actor, status:'Đạt'});
    } catch (error) {
        results.push({id, viewport, actor, status:'Không đạt', actual:String(error.message).split('\n')[0]});
    }
}

async function visit(page, path) {
    const response = await page.goto(path, {waitUntil:'domcontentloaded'});
    assert.equal(response.status(), 200, path);
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'Tràn ngang: '+path);
}

try {
    for (const [width,height] of sizes) {
        const viewport = width+'×'+height;
        const ctx = await browser.newContext({baseURL, viewport:{width,height}});
        const page = await ctx.newPage();
        await check('UP-UI-01', viewport, 'Guest', async () => {
            await visit(page, '/');
            const nav = page.locator(width <= 1120 ? '.mobile-nav nav' : '.desktop-nav');
            if (width <= 1120) await page.locator('[data-mobile-menu-toggle]').click();
            assert.deepEqual(await nav.locator('a').allTextContents(), ['Trang chủ','Sản phẩm','Sale']);
            assert.equal(await page.locator('.header-brand-filter').count(), 0);
            await page.screenshot({path:evidence+'/dot-'+phase+'-header-'+width+'.png'});
        });
        await check('UP-UI-02', viewport, 'Guest', async () => {
            await visit(page, '/san-pham');
            const panel = page.locator('[data-catalog-filters]');
            if (width <= 900) await page.locator('[data-filter-open]').click();
            assert.equal(await panel.locator('details').count(), 6);
            assert.equal(await panel.locator('details[open]').count(), 0);
            await panel.locator('summary').nth(0).click();
            await panel.locator('summary').nth(1).click();
            assert.equal(await panel.locator('details[open]').count(), 2);
            await page.screenshot({path:evidence+'/dot-'+phase+'-catalog-'+width+'.png'});
            if (width <= 900) {
                await page.keyboard.press('Escape');
                assert.equal(await page.locator('[data-filter-open]').getAttribute('aria-expanded'),'false');
            }
        });
        if (phase === 'final' && width === 390) {
            await check('UP-UI-06', viewport, 'Guest', async () => {
                await visit(page, '/san-pham?brand=nike&size=42&sale=1');
                await page.locator('[data-filter-open]').click();
                await page.locator('input[name=sale]').uncheck();
                await page.getByRole('button',{name:'Áp dụng',exact:true}).click();
                await page.waitForURL(address => !address.searchParams.has('sale'));
                const parameters = new URL(page.url()).searchParams;
                assert.equal(parameters.get('brand'),'nike');
                assert.equal(parameters.get('size'),'42');
            });
        }
        if (!['1','2'].includes(phase)) {
            await check('UP-UI-03', viewport, 'Guest', async () => {
                await visit(page, '/ho-tro');
                assert.ok(await page.getByRole('link',{name:'Chat với cửa hàng'}).isVisible());
                await page.screenshot({path:evidence+'/dot-'+phase+'-support-'+width+'.png'});
            });
        }
        await ctx.close();
    }
} finally {
    await browser.close();
    await fs.writeFile(evidence+'/dot-'+phase+'-browser.json',JSON.stringify(results,null,2)+'\n');
}
console.log(JSON.stringify({total:results.length,failed:results.filter(row=>row.status==='Không đạt')}));
process.exitCode = Number(results.some(row=>row.status==='Không đạt'));
