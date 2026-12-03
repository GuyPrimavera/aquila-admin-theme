const assert = require('node:assert/strict');
const { session, writeResults } = require('./helpers.cjs');
(async () => {
    const { browser, context, page, base, out, errors } = await session();
    const results = [];
    const values = () =>
        page
            .locator('.aq-color')
            .evaluateAll((nodes) => Object.fromEntries(nodes.map((n) => [n.id, n.value])));
    page.on('dialog', (dialog) => dialog.accept());
    try {
        for (const [tab, chosen] of [
            ['coloursettings', 'rose'],
            ['coloursettings', 'midnight']
        ]) {
            const url = base + '/wp-admin/options-general.php?page=aquilaSettings&tab=' + tab;
            await page.goto(url, { waitUntil: 'networkidle' });
            const original = await values();
            const beforeHash = await page.locator('[name=aquila_expected]').inputValue();
            const palettes = await page.evaluate(() => aquilaSettings.presets);
            assert.equal(Object.keys(palettes).length, 20);
            assert.deepEqual(
                await page
                    .locator('.aq-preset-card')
                    .evaluateAll((nodes) => nodes.map((n) => n.dataset.preset)),
                Object.keys(palettes)
            );
            for (const [name, palette] of Object.entries(palettes)) {
                await page.locator('[data-preset="' + name + '"]').click();
                assert.deepEqual(await values(), palette, tab + ' ' + name);
                await page.waitForFunction(
                    () => document.querySelectorAll('.aq-contrast-list li').length === 9
                );
                assert.equal(
                    await page.locator('.aq-low-contrast').count(),
                    0,
                    tab + ' ' + name + ' preview contrast'
                );
                results.push({ name: tab + ' previews ' + name, pass: true });
            }
            const unchanged = await context.request.get(url);
            assert.equal(unchanged.status(), 200);
            assert.ok(
                (await unchanged.text()).includes(
                    'name="aquila_expected" value="' + beforeHash + '"'
                ),
                'Previews must not save settings.'
            );
            await page.locator('#aq-preview-reset').click();
            assert.deepEqual(
                await values(),
                original,
                'Revert restores existing custom/blank colours.'
            );
            results.push({
                name: tab + ' preview is read-only and revert restores saved choices',
                pass: true
            });
            await page.locator('[data-preset="' + chosen + '"]').click();
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                page.locator('.aq-settings-form [type=submit]').first().click()
            ]);
            const saved = await values();
            for (const [key, value] of Object.entries(palettes[chosen]))
                assert.equal(saved[key], value);
            results.push({ name: tab + ' selected scheme saves and reloads', pass: true });
        }
        assert.deepEqual(errors, []);
    } finally {
        writeResults(out, 'presets', results);
        await browser.close();
    }
    console.log(results.length + ' palette preview/revert/save checks passed.');
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
