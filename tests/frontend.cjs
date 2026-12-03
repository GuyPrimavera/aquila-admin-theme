/* Public theme offsets, progressive collapse and native-height compatibility. */
const { chromium } = require('playwright'),
    assert = require('node:assert/strict'),
    fs = require('node:fs'),
    path = require('node:path');
(async () => {
    const out = process.env.AQUILA_TEST_ARTIFACTS,
        base = process.env.AQUILA_TEST_URL,
        fixture = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_FIXTURE));
    const browser = await chromium.launch(),
        context = await browser.newContext({
            storageState: process.env.AQUILA_TEST_STORAGE,
            ignoreHTTPSErrors: true,
            extraHTTPHeaders: { 'X-Aquila-Test': fixture.token, 'X-Aquila-Case': 'native-front' }
        }),
        page = await context.newPage(),
        results = [];
    async function check(name, run) {
        try {
            await run();
            results.push({ name, pass: true });
            console.log('PASS: ' + name);
        } catch (e) {
            results.push({ name, pass: false, error: e.stack });
            console.log('FAIL: ' + name + ': ' + e.message);
        }
    }
    try {
        await context.setExtraHTTPHeaders({});
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto(base + '/wp-admin/', { waitUntil: 'domcontentloaded' });
        const adminHeight = (await page.locator('#wpadminbar').boundingBox()).height;
        await context.setExtraHTTPHeaders({
            'X-Aquila-Test': fixture.token,
            'X-Aquila-Case': 'native-front'
        });
        for (const width of [1440, 390]) {
            await check('Collapsed public toolbar removes theme offset at ' + width, async () => {
                await page.setViewportSize({ width, height: 900 });
                await page.goto(base + '/', { waitUntil: 'domcontentloaded' });
                await page.waitForFunction(() =>
                    document.documentElement.classList.contains('aq-toolbar-hidden')
                );
                assert.equal(await page.locator('body.admin-bar').count(), 0);
                assert.equal(
                    await page.locator('html').evaluate((e) => getComputedStyle(e).marginTop),
                    '0px'
                );
            });
            await check(
                'Open native-height toolbar fits and restores theme class at ' + width,
                async () => {
                    await page.locator('#aq-toolbar-toggle').click();
                    assert.equal(await page.locator('body.admin-bar').count(), 1);
                    const height = width > 782 ? 32 : 46;
                    assert.equal((await page.locator('#wpadminbar').boundingBox()).height, height);
                    assert.equal(
                        await page.locator('html').evaluate((e) => getComputedStyle(e).marginTop),
                        height + 'px'
                    );
                    const overflow = await page
                        .locator('#wpadminbar .ab-top-menu > li > .ab-item')
                        .evaluateAll((nodes) =>
                            nodes
                                .filter((e) => {
                                    const r = e.getBoundingClientRect();
                                    return (
                                        r.width &&
                                        getComputedStyle(e).visibility !== 'hidden' &&
                                        (r.top < 0 ||
                                            r.bottom >
                                                parseFloat(
                                                    getComputedStyle(
                                                        document.querySelector('#wpadminbar')
                                                    ).height
                                                ) +
                                                    1)
                                    );
                                })
                                .map((e) => e.parentElement.id)
                        );
                    assert.deepEqual(overflow, []);
                }
            );
        }
        await check('Public compatibility height leaves admin height unchanged', async () => {
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.goto(base + '/wp-admin/', { waitUntil: 'domcontentloaded' });
            assert.equal((await page.locator('#wpadminbar').boundingBox()).height, adminHeight);
        });
        await check(
            'Without JavaScript the complete native-height toolbar remains available',
            async () => {
                const nojs = await browser.newContext({
                    javaScriptEnabled: false,
                    storageState: process.env.AQUILA_TEST_STORAGE,
                    ignoreHTTPSErrors: true,
                    extraHTTPHeaders: {
                        'X-Aquila-Test': fixture.token,
                        'X-Aquila-Case': 'native-front'
                    }
                });
                try {
                    const p = await nojs.newPage();
                    await p.goto(base + '/');
                    assert.ok(await p.locator('#wpadminbar').isVisible());
                    assert.equal(await p.locator('body.admin-bar').count(), 1);
                    assert.equal(
                        await p.locator('html').evaluate((e) => getComputedStyle(e).marginTop),
                        '32px'
                    );
                } finally {
                    await nojs.close();
                }
            }
        );
    } finally {
        fs.writeFileSync(path.join(out, 'frontend.json'), JSON.stringify(results, null, 2));
        await browser.close();
    }
    if (results.some((r) => !r.pass)) process.exitCode = 1;
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
