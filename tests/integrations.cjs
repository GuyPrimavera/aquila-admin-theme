/* Actual interactions with public integrations; isolated copies and database only. */
const { chromium } = require('playwright'),
    fs = require('node:fs'),
    path = require('node:path'),
    assert = require('node:assert/strict');
const base = process.env.AQUILA_TEST_URL,
    out = process.env.AQUILA_TEST_ARTIFACTS;
const fixture = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_FIXTURE)),
    data = JSON.parse(fs.readFileSync(path.join(out, '.integrations.json')));
(async () => {
    const browser = await chromium.launch(),
        context = await browser.newContext({
            storageState: process.env.AQUILA_TEST_STORAGE,
            viewport: { width: 1440, height: 1000 },
            reducedMotion: 'reduce'
        }),
        page = await context.newPage(),
        results = [];
    page.on('dialog', (d) => d.accept());
    async function go(route) {
        const r = await page.goto(base + '/wp-admin/' + route, { waitUntil: 'domcontentloaded' });
        assert.ok(r.status() < 400);
        await page.waitForTimeout(350);
        assert.ok(!/Fatal error:/.test(await page.locator('body').innerText()));
    }
    async function check(name, run) {
        try {
            await run();
            results.push({ name, pass: true });
            console.log('PASS: ' + name);
        } catch (e) {
            results.push({ name, pass: false, error: e.stack });
            console.log('FAIL: ' + name + ': ' + e.message);
            await page.screenshot({
                path: path.join(out, 'integration-failure-' + results.length + '.png')
            });
        }
    }
    try {
        for (const width of [1440, 900, 390])
            for (const route of [
                'index.php',
                'plugins.php',
                'upload.php',
                'admin.php?page=wc-settings',
                'admin.php?page=pmxi-admin-manage',
                'admin.php?page=wpcode',
                'admin.php?page=wpforms-overview',
                'admin.php?page=WP-Optimize'
            ])
                await check(route + ' fits at ' + width, async () => {
                    await page.setViewportSize({ width, height: 1000 });
                    await go(route);
                    await page.waitForFunction(
                        () => document.documentElement.scrollWidth <= innerWidth + 1,
                        null,
                        { timeout: 4000 }
                    );
                });
        await page.setViewportSize({ width: 1440, height: 1000 });
        await check(
            'Permitted Add New and inactive-plugin Delete links remain usable',
            async () => {
                await go('plugins.php');
                assert.ok(
                    await page.locator('.page-title-action[href*="plugin-install.php"]').isVisible()
                );
                const row = page.locator('tr.inactive[data-plugin]').first();
                await row.hover();
                assert.ok(await row.locator('.delete a').isVisible());
            }
        );
        await check('WooCommerce SelectWoo opens, searches, selects and saves', async () => {
            await go('admin.php?page=wc-settings&tab=general');
            const field = page.locator('#woocommerce_currency');
            await field.waitFor();
            const selection = field.locator('..').locator('.select2-selection');
            await selection.click();
            await page.locator('.select2-container--open .select2-search__field').fill('GBP');
            await page
                .locator('.select2-results__option')
                .filter({ hasText: 'GBP' })
                .first()
                .click();
            assert.equal(await field.inputValue(), 'GBP');
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
                page.getByRole('button', { name: 'Save changes', exact: true }).click()
            ]);
            assert.equal(await page.locator('#woocommerce_currency').inputValue(), 'GBP');
        });
        await check('WooCommerce product controls save without being covered', async () => {
            await go('post.php?post=' + data.product + '&action=edit');
            await page.locator('#product-type').selectOption('simple');
            await page.locator('#_regular_price').fill('12.34');
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
                page.locator('#publish').click()
            ]);
            assert.equal(await page.locator('#_regular_price').inputValue(), '12.34');
        });
        await check('Enhanced Media Library scroll and selection remain usable', async () => {
            await go('upload.php?mode=grid');
            await page.locator('.attachments-browser').waitFor();
            const item = page.locator('.attachments .attachment').first();
            if (await item.count()) {
                await item.click();
                await page.locator('.media-sidebar:not(.hidden)').waitFor({ state: 'visible' });
                assert.equal(await item.getAttribute('aria-checked'), 'true');
            }
            assert.ok(await page.locator('.media-toolbar').first().isVisible());
        });
        await check('WP Menu Icons modal renders selectable previews', async () => {
            await go('nav-menus.php?action=edit&menu=' + data.menu);
            await page.locator('.menu-item-wpmi_open').first().click();
            await page.locator('.wpmi__modal').waitFor({ state: 'visible' });
            const icon = page.locator('.wpmi__icon-map .attachment').first();
            await icon.waitFor();
            assert.ok((await icon.boundingBox()).width > 20);
            await icon.click();
            await page.screenshot({ path: path.join(out, 'wp-menu-icons-open.png') });
            await page.locator('.wpmi__modal .media-modal-close').click();
        });
        await check('ACF metabox edits persist with the native Save control', async () => {
            await context.setExtraHTTPHeaders({
                'X-Aquila-Test': fixture.token,
                'X-Aquila-Case': 'integration-fields'
            });
            await go('post.php?post=' + data.post + '&action=edit');
            await page.locator('#acf-field_aquila_compat_text').fill('Saved compatibility value');
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
                page.locator('#publish').click()
            ]);
            assert.equal(
                await page.locator('#acf-field_aquila_compat_text').inputValue(),
                'Saved compatibility value'
            );
            await context.setExtraHTTPHeaders({});
        });
    } finally {
        fs.writeFileSync(path.join(out, 'integrations.json'), JSON.stringify(results, null, 2));
        await browser.close();
    }
    if (results.some((x) => !x.pass)) process.exitCode = 1;
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
