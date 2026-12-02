/* Persist a real SEO metabox value through WordPress's native update action. */
const { chromium } = require('playwright'),
    assert = require('node:assert/strict'),
    fs = require('node:fs'),
    path = require('node:path');
(async () => {
    const base = process.env.AQUILA_TEST_URL,
        out = process.env.AQUILA_TEST_ARTIFACTS,
        kind = process.env.AQUILA_SEO,
        fixture = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_FIXTURE)),
        data = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_DATA));
    const selectors =
        kind === 'seopress'
            ? ['#seopress_cpt', '#seopress_titles_title_meta']
            : ['#tsf-inpost-box', '#autodescription_title'];
    const browser = await chromium.launch(),
        context = await browser.newContext({
            storageState: process.env.AQUILA_TEST_STORAGE,
            extraHTTPHeaders: { 'X-Aquila-Test': fixture.token, 'X-Aquila-Case': 'seo-legacy' }
        }),
        page = await context.newPage(),
        results = [];
    try {
        for (const width of [1440, 390]) {
            const name = kind + ' real metabox edit/save at ' + width;
            try {
                await page.setViewportSize({ width, height: 1000 });
                await page.goto(base + '/wp-admin/post.php?post=' + data.post + '&action=edit', {
                    waitUntil: 'domcontentloaded'
                });
                if (await page.getByText('Skip for now', { exact: true }).count()) {
                    await Promise.all([
                        page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
                        page.getByText('Skip for now', { exact: true }).click()
                    ]);
                    await page.goto(
                        base + '/wp-admin/post.php?post=' + data.post + '&action=edit',
                        { waitUntil: 'domcontentloaded' }
                    );
                }
                const box = page.locator(selectors[0]);
                await box.waitFor();
                const input = page.locator(selectors[1]);
                await input.fill('Aquila SEO verification ' + width);
                await Promise.all([
                    page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
                    page.locator('#publish').click()
                ]);
                assert.equal(
                    await page.locator(selectors[1]).inputValue(),
                    'Aquila SEO verification ' + width
                );
                assert.ok(
                    await page.evaluate(
                        () => document.documentElement.scrollWidth <= innerWidth + 1
                    )
                );
                if (kind === 'seopress' && width < 783) {
                    const help = box.locator('.sp-tooltip').first();
                    await help.hover();
                    const hint = await help.locator('.sp-tooltiptext').boundingBox();
                    assert.ok(hint.x >= 0 && hint.x + hint.width <= width + 1);
                }
                const rect = await box.boundingBox();
                assert.ok(rect.x >= 0 && rect.x + rect.width <= width + 1);
                results.push({ name, pass: true });
                console.log('PASS: ' + name);
            } catch (e) {
                results.push({ name, pass: false, error: e.stack });
                console.log('FAIL: ' + name + ': ' + e.message);
                console.log(
                    JSON.stringify(
                        await page.locator('body *').evaluateAll((nodes) =>
                            nodes
                                .filter((e) => {
                                    const r = e.getBoundingClientRect();
                                    return r.width > 0 && r.right > innerWidth + 1;
                                })
                                .slice(0, 12)
                                .map((e) => ({
                                    tag: e.tagName,
                                    id: e.id,
                                    cls: e.className,
                                    visibility: getComputedStyle(e).visibility,
                                    rect: e.getBoundingClientRect().toJSON()
                                }))
                        )
                    )
                );
                await page.screenshot({
                    path: path.join(out, kind + '-' + width + '-failure.png'),
                    fullPage: true
                });
            }
        }
    } finally {
        fs.writeFileSync(path.join(out, kind + '.json'), JSON.stringify(results, null, 2));
        await browser.close();
    }
    if (results.some((r) => !r.pass)) process.exitCode = 1;
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
