import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import fs from 'node:fs/promises';
import { chromium } from 'playwright';

const phase = process.argv[2];
assert.ok(['before', 'after'].includes(phase), 'Choose before or after');
const out = new URL('./evidence/', import.meta.url);
const base = 'http://127.0.0.1:8095';
const live = 'http://127.0.0.1:8000';
const password = randomBytes(18).toString('hex');
const fixture = JSON.parse(execFileSync('php', ['qa/acceptance-retest-20261121/fixture.php'], {
    encoding: 'utf8',
    env: {
        ...process.env, APP_URL: base, DB_PORT: '3307', DB_DATABASE: 'sneakershop_qa_retest_20261121_web',
        DB_PASSWORD: '(empty)', CACHE_STORE: 'database', SNEAKERSHOP_RETEST_PASSWORD: password,
    },
}));
const { web, api, hidden } = fixture.products;
const browser = await chromium.launch({ executablePath: process.env.SNEAKERSHOP_CHROMIUM_PATH });
const rows = [];
const errors = [];
const viewports = [{ width: 1440, height: 900 }, { width: 390, height: 844 }, { width: 320, height: 568 }];

async function check(id, page, test) {
    const row = { id, viewport: page.viewportSize(), observed: {} };
    try {
        await test(row.observed);
        row.passed = true;
    } catch (error) {
        row.passed = false;
        row.error = String(error.message).split('\n').slice(0, 12).join('\n');
    }
    rows.push(row);
    await save();
}

async function save() {
    await fs.writeFile(new URL('browser-' + phase + '.json', out), JSON.stringify({ rows, errors }, null, 2));
}

async function newContext(viewport) {
    const context = await browser.newContext({ viewport });
    const page = await context.newPage();
    page.setDefaultTimeout(4000);
    page.on('pageerror', error => errors.push({ path: new URL(page.url()).pathname, message: error.message }));
    return [context, page];
}

async function shot(target, name) {
    await target.screenshot({ animations: 'disabled', path: new URL(phase + '-' + name + '.png', out).pathname.replace(/^\/(?=[A-Za-z]:)/, '') });
}

async function go(page, path, status = 200) {
    const response = await page.goto(base + path, { waitUntil: 'domcontentloaded', timeout: 15000 });
    assert.equal(response.status(), status, path);
}

function paths(page) {
    return page.locator('.product-card__name a').evaluateAll(links => links.map(link => new URL(link.href).pathname));
}

function imageState(card) {
    return card.evaluate(async element => {
        const image = element.querySelector('img[data-product-image]');
        await image.decode();
        const wishlist = element.querySelector('.product-card__wishlist');
        const frame = element.querySelector('.product-card__media').getBoundingClientRect();
        const box = wishlist.getBoundingClientRect();
        return {
            src: new URL(image.currentSrc).pathname,
            width: image.naturalWidth,
            height: image.naturalHeight,
            opacity: getComputedStyle(image).opacity,
            filter: getComputedStyle(image).filter,
            media: [Math.round(frame.width), Math.round(frame.height)],
            wishlist: [Math.round(box.width), Math.round(box.height)],
        };
    });
}

async function login(page, email) {
    await go(page, '/dang-nhap');
    await page.locator('input[name="email"]').fill(email);
    await page.locator('input[name="password"]').fill(password);
    await page.locator('form button[type="submit"]').filter({ hasText: 'Đăng nhập' }).click();
    await page.waitForURL(url => !url.pathname.endsWith('/dang-nhap'));
}

try {
    const [guest, page] = await newContext(viewports[0]);
    await check('TC_HOME_003', page, async result => {
        await go(page, '/san-pham');
        const groups = [];
        result.groups = groups;
        for (const [selector, facet] of [['.category-grid .category-card', 'category'], ['.brand-grid .brand-card', 'brand']]) {
            await go(page, '/');
            const link = page.locator(selector).first();
            const landing = new URL(await link.getAttribute('href')).pathname;
            const slug = landing.split('/').at(-1);
            const expected = ['/san-pham/' + slug]; // Each QA category and brand has one named fixture.
            await link.click();
            const products = await paths(page);
            groups.push({ url: new URL(page.url()).pathname, facet, expected, products });
        }
        for (const group of groups) assert.deepEqual(group.products, group.expected);
    });
    await check('TC_UI_001', page, async result => {
        await go(page, '/san-pham');
        await go(page, '/');
        const trigger = page.locator('.nav-dropdown__trigger');
        await trigger.focus();
        await page.keyboard.press('Tab');
        result.keyboardReachedBrand = await page.evaluate(() => document.activeElement.closest('.nav-dropdown__panel') !== null);
        await page.keyboard.press('Escape');
        result.escapeCollapsed = (await trigger.getAttribute('aria-expanded')) === 'false';
        await trigger.hover();
        result.expanded = await trigger.getAttribute('aria-expanded');
        result.labelIconSeparate = await trigger.evaluate(button => {
            const range = document.createRange();
            range.selectNodeContents(button.firstChild);
            return range.getBoundingClientRect().right <= button.querySelector('svg').getBoundingClientRect().left;
        });
        const link = page.locator('.nav-dropdown__panel a[href$="/thuong-hieu/' + api.slug + '"]');
        await link.click();
        result.brandProducts = await paths(page);
        await page.locator('header .brand-logo').click();
        result.logoDestination = new URL(page.url()).pathname;
        assert.equal(result.logoDestination, '/');
        assert.equal(result.expanded, 'true');
        assert.equal(result.keyboardReachedBrand, true);
        assert.equal(result.escapeCollapsed, true);
        assert.equal(result.labelIconSeparate, true);
        assert.deepEqual(result.brandProducts, ['/san-pham/' + api.slug]);
    });
    await check('AUDIT_CATALOG_PATH_CACHE', page, async result => {
        for (const path of ['/san-pham?sort=price_asc', '/danh-muc/' + web.slug + '?sort=price_asc', '/thuong-hieu/' + api.slug + '?sort=price_asc']) {
            await go(page, path);
            result[path] = await paths(page);
        }
        assert.ok(result['/san-pham?sort=price_asc'].length >= 2);
        assert.deepEqual(result['/danh-muc/' + web.slug + '?sort=price_asc'], ['/san-pham/' + web.slug]);
        assert.deepEqual(result['/thuong-hieu/' + api.slug + '?sort=price_asc'], ['/san-pham/' + api.slug]);
        await page.getByRole('spinbutton', { name: 'Giá thấp nhất' }).fill('800000');
        await page.getByRole('button', { name: 'Áp dụng' }).click();
        const applied = new URL(page.url());
        assert.equal(applied.searchParams.get('brand'), api.slug);
        assert.equal(applied.searchParams.get('sort'), 'price_asc');
        assert.equal(applied.searchParams.get('min_price'), '800000');
        assert.deepEqual(await paths(page), ['/san-pham/' + api.slug]);
        await page.locator('.filter-group').filter({ has: page.getByText('Thương hiệu', { exact: true }) }).getByRole('link', { name: 'Tất cả', exact: true }).click();
        assert.ok((await paths(page)).length >= 2);
    });
    await go(page, '/san-pham/' + web.slug);
    await go(page, '/san-pham/' + api.slug);
    const [buyer, buyerPage] = await newContext(viewports[0]);
    await login(buyerPage, fixture.buyer);
    await check('GUEST_IMAGE_PARITY', page, async result => {
        for (const [role, rolePage] of [['guest', page], ['customer', buyerPage]]) {
            await go(rolePage, '/');
            const card = rolePage.locator('.product-card').filter({ has: rolePage.locator('h3 a[href$="/san-pham/' + web.slug + '"]') }).first();
            await card.scrollIntoViewIfNeeded();
            result[role] = await imageState(card);
            await shot(card, 'parity-' + role);
            await go(rolePage, '/san-pham/' + hidden.slug, 404);
            await go(rolePage, '/san-pham/' + web.slug);
            const mainImage = rolePage.locator('#main-product-image');
            result[role].detailSrc = await mainImage.evaluate(async image => {
                await image.decode();
                return new URL(image.currentSrc).pathname;
            });
            assert.equal(result[role].detailSrc, result[role].src);
        }
        assert.equal(result.guest.src, result.customer.src);
        assert.equal(result.guest.opacity, '1');
        assert.equal(result.guest.filter, 'none');
        assert.ok(result.guest.width > 0);
        assert.ok(result.guest.wishlist[0] <= 44);
    });
    await check('TC_REV_002', buyerPage, async result => {
        await go(buyerPage, '/san-pham/' + web.slug);
        const form = buyerPage.locator('form[action$="/danh-gia"]');
        await form.locator('label[for="star5"]').click();
        await form.locator('[name="comment"]').fill('Giày vừa chân');
        const posted = buyerPage.waitForResponse(response => response.request().method() === 'POST' && response.url().endsWith('/danh-gia'));
        await form.locator('button[type="submit"]').click();
        result.post = (await posted).status();
        await buyerPage.waitForLoadState();
        result.visible = await buyerPage.locator('#reviews').getByText('Giày vừa chân', { exact: true }).isVisible();
        result.thankYou = await buyerPage.getByText('Cảm ơn bạn đã đánh giá sản phẩm!', { exact: true }).isVisible();
        assert.equal(result.post, 302);
        assert.equal(result.thankYou, true);
        assert.equal(result.visible, true);
    });
    await check('TC_AR_001', page, async result => {
        const response = await guest.request.post(base + '/api/products/' + api.slug + '/reviews', {
            headers: { Authorization: 'Bearer ' + fixture.buyerToken, Accept: 'application/json' },
            data: { rating: 5, comment: 'Giày vừa' },
        });
        result.post = response.status();
        result.review = (await response.json()).data?.comment;
        await go(page, '/san-pham/' + api.slug);
        result.visible = await page.locator('#reviews').getByText('Giày vừa', { exact: true }).isVisible();
        assert.equal(result.post, 201);
        assert.equal(result.review, 'Giày vừa');
        assert.equal(result.visible, true);
    });
    await check('AUDIT_REVIEW_CACHE', page, async result => {
        for (const [product, comment] of [[web, 'Giày vừa chân'], [api, 'Giày vừa']]) {
            await go(page, '/san-pham/' + product.slug);
            result[product.slug] = {
                showsReview: await page.locator('#reviews').getByText(comment, { exact: true }).isVisible(),
                count: await page.locator('a[href="#reviews"]').first().innerText(),
            };
        }
        assert.ok(Object.values(result).every(review => review.showsReview && review.count.startsWith('1 ')));
    });
    if (phase === 'after') {
        await check('TC_ACART_003', page, async result => {
            const headers = token => ({ Authorization: 'Bearer ' + token, Accept: 'application/json' });
            const cartUrl = base + '/api/cart';
            const own = headers(fixture.buyerToken);
            const other = headers(fixture.otherToken);
            const added = await guest.request.post(cartUrl, {
                headers: own, data: { product_id: web.id, product_variant_id: web.variant, quantity: 1 },
            });
            assert.equal(added.status(), 201);
            const itemId = (await added.json()).data.id;
            result.put = (await guest.request.put(cartUrl + '/' + itemId, { headers: other, data: { quantity: 2 } })).status();
            result.delete = (await guest.request.delete(cartUrl + '/' + itemId, { headers: other })).status();
            const cart = await guest.request.get(cartUrl, { headers: own });
            assert.equal(cart.status(), 200);
            result.ownerQuantity = (await cart.json()).data.find(item => item.id === itemId)?.quantity;
            assert.deepEqual(result, { put: 404, delete: 404, ownerQuantity: 1 });
        });
        const statuses = {};
        await go(page, '/');
        const csrf = await page.locator('meta[name="csrf-token"]').getAttribute('content');
        for (const [key, message] of [['empty', ''], ['tooLong', 'x'.repeat(501)], ['noQaKey', 'Giày chạy bộ còn hàng?']]) {
            statuses[key] = (await guest.request.post(base + '/chatbot/message', {
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' }, data: { message },
            })).status();
        }
        await go(buyerPage, '/san-pham/' + web.slug);
        const echo = await buyerPage.evaluate(() => ({ loggedIn: document.querySelector('meta[name="app-user-logged-in"]').content === '1', echo: !!window.Echo }));
        await fs.writeFile(new URL('integration-checks.json', out), JSON.stringify({ gemini: { statuses, qaCredential: false }, realtime: { ...echo, asset: await buyerPage.locator('script[type="module"][src]').getAttribute('src') } }, null, 2));
        assert.deepEqual(statuses, { empty: 422, tooLong: 422, noQaKey: 503 });
        assert.equal(echo.loggedIn, true);
    }
    await buyer.close();
    await guest.close();

    for (const viewport of viewports) {
        const [context, page] = await newContext(viewport);
        await check('AUDIT_HOME_IMAGE_CLICK_QA', page, async result => {
            for (const origin of [base, live]) {
                assert.equal((await page.goto(origin + '/', { waitUntil: 'domcontentloaded', timeout: 15000 })).status(), 200);
                const card = page.locator('.product-card').first();
                await card.scrollIntoViewIfNeeded();
                const image = card.locator('.product-card__media img');
                result[origin] = await imageState(card);
                await shot(card, 'card-' + new URL(origin).port + '-' + viewport.width);
                const link = image.locator('xpath=ancestor::a[1]');
                const href = await link.getAttribute('href');
                try {
                    await link.click();
                    await page.waitForURL(href);
                    result[origin].destination = new URL(page.url()).pathname;
                } catch (error) {
                    result[origin].clickError = error.message.split('\n').find(line => line.includes('intercepts pointer'))?.trim() ?? error.message.split('\n')[0];
                }
            }
            assert.ok(Object.values(result).every(state => state.destination?.startsWith('/san-pham/')));
        });
        await check('AUDIT_ORDER_MODAL_A11Y', page, async result => {
            await login(page, fixture.admin);
            await go(page, '/admin/don-hang/' + api.order);
            const trigger = page.locator('#open-status-modal');
            const dialog = page.locator('#status-modal');
            await trigger.click();
            result.choices = await dialog.locator('option').evaluateAll(options => options.map(option => option.value));
            result.accessibleDialogs = await page.getByRole('dialog', { name: 'Cập nhật trạng thái' }).count();
            result.initialFocus = await page.evaluate(() => document.activeElement.id);
            result.ariaHidden = await dialog.getAttribute('aria-hidden');
            await shot(page, 'modal-' + viewport.width);
            await page.keyboard.press('Escape');
            result.closedWithEscape = !await dialog.isVisible();
            result.returnedFocus = await page.evaluate(() => document.activeElement.id);
            assert.deepEqual(result.choices, ['processing', 'cancelled']);
            assert.equal(result.accessibleDialogs, 1);
            assert.equal(result.initialFocus, 'status');
            assert.equal(result.closedWithEscape, true);
            assert.equal(result.returnedFocus, 'open-status-modal');

            await trigger.click();
            const activeDialog = page.getByRole('dialog', { name: 'Cập nhật trạng thái' });
            await activeDialog.locator('#review-status-change').focus();
            await page.keyboard.press('Tab');
            assert.equal(await activeDialog.getByRole('button', { name: 'Đóng' }).evaluate(el => el === document.activeElement), true);
            await page.keyboard.press('Shift+Tab');
            assert.equal(await page.evaluate(() => document.activeElement.id), 'review-status-change');
            await page.keyboard.press('Enter');
            assert.equal(await page.locator('#confirm-modal').isVisible(), true);
            await page.keyboard.press('Escape');
            assert.equal(await page.locator('#confirm-modal').isVisible(), false);
            await trigger.click();
            await activeDialog.getByRole('button', { name: 'Hủy', exact: true }).click();
            assert.equal(await dialog.isVisible(), false);
        });
        await context.close();
    }
} finally {
    await save();
    await browser.close();
}
process.exitCode = rows.some(row => !row.passed) || errors.length ? 1 : 0;
