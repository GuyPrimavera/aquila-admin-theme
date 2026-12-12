const assert = require('node:assert/strict');
const { session, writeResults } = require('./helpers.cjs');
(async () => {
    const test = await session();
    const { page, context, base, fixture, out, browser, errors } = test;
    const results = [];
    async function check(name, run) {
        try {
            await run();
            results.push({ name, pass: true });
            console.log('PASS: ' + name);
        } catch (error) {
            results.push({ name, pass: false, error: error.stack });
            console.log('FAIL: ' + name + ': ' + error.message);
        }
    }
    const go = (tab) =>
        page.goto(
            base + '/wp-admin/options-general.php?page=aquilaSettings' + (tab ? '&tab=' + tab : ''),
            { waitUntil: 'networkidle' }
        );
    try {
        await check('Search spans tabs without disabling or changing settings', async () => {
            await go('appearance');
            const before = await page
                .locator('.aq-settings-form input')
                .evaluateAll((nodes) => nodes.map((n) => [n.name, n.value, n.disabled, n.checked]));
            await page.locator('#aq-settings-query').fill('compact');
            const result = page
                .locator('#aq-settings-results li:not([hidden]) a')
                .filter({ hasText: 'Compact mode -' });
            assert.ok((await result.count()) > 0);
            assert.deepEqual(
                await page
                    .locator('.aq-settings-form input')
                    .evaluateAll((nodes) =>
                        nodes.map((n) => [n.name, n.value, n.disabled, n.checked])
                    ),
                before
            );
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                result.first().click()
            ]);
            assert.equal(
                await page
                    .locator('#default_density')
                    .evaluate((e) => e === document.activeElement),
                true
            );
            assert.equal(await page.locator('.aq-setting-source').count(), 0);
        });
        await check('No results, clearing and unusual search text are safe', async () => {
            await page.locator('#aq-settings-query').fill('<script>no-match-12345');
            await page.waitForFunction(
                () =>
                    document.getElementById('aq-search-status').textContent ===
                    'No matching settings.'
            );
            await page.locator('#aq-settings-query').fill('');
            assert.ok(await page.locator('#aq-settings-results').isHidden());
        });
        await check('Support report is allowlisted, read-only and manually copyable', async () => {
            await go('help');
            const report = JSON.parse(await page.locator('#aq-support-report').inputValue());
            assert.deepEqual(
                Object.keys(report).sort(),
                [
                    'aquila',
                    'wordpress',
                    'php',
                    'multisite',
                    'locale',
                    'environment',
                    'appearance',
                    'density',
                    'text_size',
                    'personal',
                    'custom_css',
                    'integrations'
                ].sort()
            );
            assert.equal(report.aquila, '4.0.2');
            assert.doesNotMatch(
                JSON.stringify(report),
                /https?:|\/var\/|user_login|cookie|nonce|password|welcome_title/
            );
            await page.locator('#aq-report-screen').selectOption('dashboard');
            assert.equal(
                JSON.parse(await page.locator('#aq-support-report').inputValue()).screen,
                'dashboard'
            );
            await page.evaluate(() =>
                Object.defineProperty(navigator, 'clipboard', {
                    value: undefined,
                    configurable: true
                })
            );
            await page.locator('.aq-copy-report').click();
            assert.match(await page.locator('#aq-copy-status').innerText(), /Select and copy/);
            assert.ok(
                await page
                    .locator('#aq-support-report')
                    .evaluate((e) => e.readOnly && e.selectionEnd === e.value.length)
            );
        });
        await check('Subscribers cannot open diagnostics', async () => {
            const user = fixture.users.subscriber;
            const denied = await browser.newContext({ ignoreHTTPSErrors: true });
            try {
                const domain = new URL(base).hostname;
                await denied.addCookies([
                    { name: user.cookie_name, value: user.cookie, domain, path: '/' },
                    { name: user.logged_in_name, value: user.logged_in_cookie, domain, path: '/' }
                ]);
                const response = await denied.request.get(
                    base + '/wp-admin/options-general.php?page=aquilaSettings&tab=help'
                );
                assert.equal(response.status(), 403);
                assert.doesNotMatch(await response.text(), /id="aq-support-report"/);
            } finally {
                await denied.close();
            }
        });
        await check('Forced colours retains native controls, focus and checked state', async () => {
            await page.emulateMedia({ forcedColors: 'active' });
            await go('appearance');
            const input = page.locator('#enabled');
            await input.focus();
            assert.equal(await input.evaluate((e) => e === document.activeElement), true);
            const checked = await input.isChecked();
            await input.press('Space');
            assert.equal(await input.isChecked(), !checked);
            await input.press('Space');
            if (await page.evaluate(() => matchMedia('(forced-colors: active)').matches)) {
                await input.check();
                assert.ok(
                    await input.evaluate((e) => {
                        const mark = getComputedStyle(e, '::before');
                        return (
                            mark.display !== 'none' &&
                            mark.borderTopColor !== getComputedStyle(e).backgroundColor
                        );
                    })
                );
                if (!checked) await input.uncheck();
            }
            await page.emulateMedia({ forcedColors: 'none' });
        });
        await check('Long translated labels and RTL reflow at 320px', async () => {
            await context.setExtraHTTPHeaders({
                'X-Aquila-Test': fixture.token,
                'X-Aquila-Case': 'translation-long'
            });
            await page.setViewportSize({ width: 320, height: 900 });
            await go('appearance');
            assert.equal(await page.locator('html').getAttribute('dir'), 'rtl');
            assert.ok((await page.locator('label[for=enabled]').innerText()).length > 70);
            assert.ok(
                await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)
            );
            await context.setExtraHTTPHeaders({});
        });
        await check('No-JavaScript settings and diagnostics remain usable', async () => {
            const plain = await browser.newContext({
                storageState: process.env.AQUILA_TEST_STORAGE,
                ignoreHTTPSErrors: true,
                javaScriptEnabled: false
            });
            try {
                const p = await plain.newPage();
                await p.goto(base + '/wp-admin/options-general.php?page=aquilaSettings&tab=help');
                assert.ok(await p.locator('#aq-support-report').isVisible());
                assert.ok(await p.locator('.aq-settings-search').isHidden());
                assert.ok(await p.locator('a[href*="aquila_native=1"]').isVisible());
            } finally {
                await plain.close();
            }
        });
        assert.deepEqual(errors, []);
    } finally {
        writeResults(out, 'improvements', results);
        await browser.close();
    }
    assert.ok(results.every((r) => r.pass));
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
