/* Network forms and reviewed imports; disposable network only. */
const { chromium } = require('playwright'),
    fs = require('node:fs'),
    path = require('node:path'),
    assert = require('node:assert/strict');
const base = process.env.AQUILA_TEST_URL,
    out = process.env.AQUILA_TEST_ARTIFACTS;
if (!base || !out || !process.env.AQUILA_TEST_STORAGE)
    throw new Error('Use disposable network fixtures.');
(async () => {
    const browser = await chromium.launch(),
        context = await browser.newContext({
            storageState: process.env.AQUILA_TEST_STORAGE,
            viewport: { width: 1440, height: 1000 }
        }),
        page = await context.newPage(),
        results = [];
    page.on('dialog', (d) => d.accept());
    async function go() {
        const r = await page.goto(base + '/wp-admin/network/settings.php?page=aquilaNetwork', {
            waitUntil: 'networkidle'
        });
        assert.equal(r.status(), 200);
    }
    async function save() {
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('input[value="Save network settings"]').click()
        ]);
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
                path: path.join(out, 'network-failure-' + results.length + '.png')
            });
        }
    }
    const prefix = 'policy[rules][aquilaColourSettings][aquila_primary_colour]';
    try {
        await check('Network form includes picker scripts and completion marker', async () => {
            await go();
            assert.ok(await page.locator('[name="policy[enabled]"][type=checkbox]').isVisible());
            assert.ok((await page.locator('.wp-color-result').count()) > 20);
            assert.ok((await page.locator('input,select,textarea').count()) < 1000);
            assert.equal(await page.locator('[name=network_complete]').count(), 1);
        });
        await check('Network form locks palette while retaining site choices', async () => {
            await page.locator('[name="policy[enabled]"][type=checkbox]').check();
            await page
                .locator('.aq-network-section')
                .evaluateAll((nodes) => nodes.forEach((e) => (e.open = true)));
            await page.locator('[name="' + prefix + '[set]"][type=checkbox]').check();
            await page.locator('[name="' + prefix + '[lock]"][type=checkbox]').check();
            await page.locator('[name="' + prefix + '[value]"]').evaluate((e) => {
                e.value = '#346789';
                e.dispatchEvent(new Event('change', { bubbles: true }));
            });
            await save();
            assert.ok((await page.locator('body').innerText()).includes('Network settings saved'));
            await page.goto(
                base + '/wp-admin/options-general.php?page=aquilaSettings&tab=coloursettings',
                { waitUntil: 'networkidle' }
            );
            assert.equal(await page.locator('#aquila_primary_colour').inputValue(), '#346789');
            assert.ok(await page.locator('#aquila_primary_colour').isDisabled());
        });
        await check('Stale network form cannot overwrite a new save', async () => {
            await go();
            const stale = await context.newPage();
            try {
                await stale.goto(page.url(), { waitUntil: 'networkidle' });
                await page.locator('[name="policy[enabled]"][type=checkbox]').uncheck();
                await save();
                await Promise.all([
                    stale.waitForNavigation(),
                    stale.locator('input[value="Save network settings"]').click()
                ]);
                assert.ok(
                    (await stale.locator('body').innerText()).includes('Network settings changed')
                );
            } finally {
                await stale.close();
            }
        });
        await check('Network JSON import requires a reviewed preview', async () => {
            await go();
            const response = await context.request.get(
                await page.getByRole('link', { name: 'Export network JSON' }).getAttribute('href')
            );
            assert.equal(response.status(), 200);
            const document = await response.json();
            assert.equal(document.format, 'aquila-network-settings');
            document.policy.enabled = 1;
            document.policy.rules.aquilaColourSettings.aquila_primary_colour.value = '#568123';
            await page.locator('#network-import').setInputFiles({
                name: 'network.json',
                mimeType: 'application/json',
                buffer: Buffer.from(JSON.stringify(document))
            });
            await Promise.all([
                page.waitForNavigation(),
                page.locator('input[value="Preview network import"]').click()
            ]);
            assert.ok((await page.locator('.aq-json-review').innerText()).includes('#568123'));
            await Promise.all([
                page.waitForNavigation(),
                page.locator('input[value="Apply reviewed network import"]').click()
            ]);
            await page.goto(
                base + '/wp-admin/options-general.php?page=aquilaSettings&tab=coloursettings',
                { waitUntil: 'networkidle' }
            );
            assert.equal(await page.locator('#aquila_primary_colour').inputValue(), '#568123');
        });
        await check('Network reset restores site-editable fields', async () => {
            await go();
            await page.locator('[name=confirm_reset]').check();
            await Promise.all([
                page.waitForNavigation(),
                page.locator('input[value="Reset network configuration"]').click()
            ]);
            await page.goto(
                base + '/wp-admin/options-general.php?page=aquilaSettings&tab=coloursettings',
                { waitUntil: 'networkidle' }
            );
            assert.ok(await page.locator('#aquila_primary_colour').isEnabled());
            assert.notEqual(await page.locator('#aquila_primary_colour').inputValue(), '#568123');
        });
    } finally {
        fs.writeFileSync(path.join(out, 'network-browser.json'), JSON.stringify(results, null, 2));
        await browser.close();
    }
    if (results.some((x) => !x.pass)) process.exitCode = 1;
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
