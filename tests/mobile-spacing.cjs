/* Check the native phone/tablet offset boundary, actual drawer and both editors. */
const browsers = require('playwright'),
    assert = require('node:assert/strict'),
    fs = require('node:fs'),
    path = require('node:path');
const base = process.env.AQUILA_TEST_URL,
    out = process.env.AQUILA_TEST_ARTIFACTS,
    engine = process.env.AQUILA_BROWSER || 'chromium';
if (!base || !out || !process.env.AQUILA_TEST_STORAGE || !process.env.AQUILA_TEST_FIXTURE)
    throw new Error('Protected local fixture required.');
const fixture = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_FIXTURE));
(async () => {
    const browser = await browsers[engine].launch(),
        context = await browser.newContext({
            storageState: process.env.AQUILA_TEST_STORAGE,
            ignoreHTTPSErrors: true,
            viewport: { width: 390, height: 800 },
            reducedMotion: 'reduce'
        });
    const page = await context.newPage(),
        results = [],
        errors = [],
        rejections = [];
    await page.addInitScript(() => {
        window.addEventListener('unhandledrejection', (event) => {
            const reason = event.reason;
            console.error(
                'AQUILA_REJECTION ' +
                    JSON.stringify({
                        message: reason?.message || String(reason),
                        code: reason?.code,
                        stack: reason?.stack
                    })
            );
        });
    });
    page.on('console', (message) => {
        if (message.text().startsWith('AQUILA_REJECTION '))
            rejections.push(JSON.parse(message.text().slice('AQUILA_REJECTION '.length)));
    });
    page.on('pageerror', (e) => errors.push(e.message));
    page.on('dialog', (d) => d.accept());
    async function go(route) {
        const r = await page.goto(base + '/wp-admin/' + route, {
            // Firefox rejects unfinished native preferences fetches when leaving an editor.
            waitUntil:
                engine !== 'firefox' && /post(?:-new)?\.php/.test(route)
                    ? 'domcontentloaded'
                    : 'networkidle'
        });
        assert.ok(r.status() < 400);
    }
    async function check(name, run) {
        try {
            await run();
            results.push({ name, pass: true });
            console.log('PASS: ' + name);
        } catch (e) {
            results.push({ name, pass: false, error: e.message });
            console.log('FAIL: ' + name + ': ' + e.message);
            await page.screenshot({
                path: path.join(out, engine + '-mobile-failure-' + results.length + '.png')
            });
        }
    }
    async function frame() {
        const data = await page.evaluate(() => {
            const body = document.getElementById('wpbody'),
                bar = document.getElementById('wpadminbar');
            return {
                padding: getComputedStyle(body).paddingTop,
                scroll: scrollY,
                body: body.getBoundingClientRect().top,
                bar: bar.getBoundingClientRect().bottom,
                width: document.documentElement.scrollWidth
            };
        });
        assert.equal(data.padding, '0px');
        assert.ok(Math.abs(data.body + data.scroll - data.bar) < 1, JSON.stringify(data));
        assert.ok(data.width <= (await page.viewportSize()).width + 1, JSON.stringify(data));
    }
    try {
        for (const dir of ['ltr', 'rtl'])
            for (const width of [320, 390, 600, 601, 782]) {
                await context.setExtraHTTPHeaders(
                    dir === 'rtl' ? { 'X-Aquila-Test': fixture.token, 'X-Aquila-Case': 'rtl' } : {}
                );
                await page.setViewportSize({ width, height: 900 });
                await check(
                    dir + ' ' + width + 'px: content and drawer reserve the toolbar exactly once',
                    async () => {
                        await go('options-general.php?page=aquilaSettings&tab=logosettings');
                        await frame();
                        await page.locator('#wp-admin-bar-menu-toggle > a').click();
                        await page.locator('.aq-brand').waitFor({ state: 'visible' });
                        const geometry = await page.evaluate(() => {
                            const r = (s) =>
                                document.querySelector(s).getBoundingClientRect().toJSON();
                            return {
                                bar: r('#wpadminbar'),
                                brand: r('.aq-brand'),
                                first: r('#menu-dashboard > a')
                            };
                        });
                        assert.ok(
                            Math.abs(geometry.brand.y - geometry.bar.bottom - 8) < 1,
                            JSON.stringify(geometry)
                        );
                        assert.ok(
                            Math.abs(geometry.first.y - geometry.brand.bottom - 8) < 1,
                            JSON.stringify(geometry)
                        );
                        assert.ok(geometry.first.height >= 44);
                        if (width === 390)
                            await page.screenshot({
                                path: path.join(out, engine + '-mobile-drawer-' + dir + '.png')
                            });
                        await page.locator('#wp-admin-bar-menu-toggle > a').click();
                        await page.locator('.aq-brand').waitFor({ state: 'hidden' });
                        await frame();
                        if (width === 390)
                            await page.screenshot({
                                path: path.join(out, engine + '-mobile-content-' + dir + '.png')
                            });
                    }
                );
            }
        await context.setExtraHTTPHeaders({});
        await page.setViewportSize({ width: 390, height: 800 });
        for (const route of [
            'edit.php',
            'plugins.php',
            'options-general.php',
            'users.php',
            'upload.php?mode=list'
        ])
            await check('Phone native page offset: ' + route, async () => {
                await go(route);
                await frame();
            });
        for (const editor of ['classic', 'block'])
            await check(
                'Phone ' + editor + ' editor clears toolbar without a blank strip',
                async () => {
                    await context.setExtraHTTPHeaders({
                        'X-Aquila-Test': fixture.token,
                        'X-Aquila-Case': editor
                    });
                    await go('post-new.php');
                    if (editor === 'classic') {
                        await page.locator('#title').waitFor();
                        await frame();
                    } else {
                        await page.locator('.interface-interface-skeleton__header').waitFor();
                        const a = await page
                                .locator('.interface-interface-skeleton__header')
                                .boundingBox(),
                            b = await page.locator('#wpadminbar').boundingBox();
                        assert.ok(Math.abs(a.y - b.y - b.height) < 2, JSON.stringify({ a, b }));
                    }
                }
            );
        if (rejections.length) console.log('Unhandled rejections: ' + JSON.stringify(rejections));
        assert.deepEqual(errors, []);
    } finally {
        fs.writeFileSync(
            path.join(out, 'mobile-spacing-' + engine + '.json'),
            JSON.stringify({ results, errors, rejections }, null, 2)
        );
        await browser.close();
    }
    console.log(
        results.filter((r) => r.pass).length +
            '/' +
            results.length +
            ' mobile spacing checks passed in ' +
            engine
    );
    assert.ok(results.every((r) => r.pass));
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
