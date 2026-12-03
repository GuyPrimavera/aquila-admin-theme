/* Automated WCAG checks for Aquila-owned interfaces; keyboard workflows are tested separately. */
const { chromium } = require('playwright');
const AxeBuilder = require('@axe-core/playwright').default;
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const { environment } = require('./helpers.cjs');
if (!process.env.AQUILA_TEST_URL || !process.env.AQUILA_TEST_STORAGE)
    throw new Error('Provide the local URL and browser storage fixture.');
(async () => {
    const browser = await chromium.launch();
    const context = await browser.newContext({
        ignoreHTTPSErrors: true,
        storageState: process.env.AQUILA_TEST_STORAGE,
        reducedMotion: 'reduce',
        viewport: { width: 1440, height: 1000 }
    });
    const page = await context.newPage();
    const results = [];
    try {
        for (const [name, url] of [
            ['layout', 'options-general.php?page=aquilaSettings'],
            ['colours', 'options-general.php?page=aquilaSettings&tab=coloursettings'],
            ['backups and reset', 'options-general.php?page=aquilaSettings&tab=backups'],
            ['workspace', 'index.php?page=aquilaWorkspace'],
            ['diagnostics', 'options-general.php?page=aquilaSettings&tab=help'],
            ['settings search', 'options-general.php?page=aquilaSettings']
        ]) {
            await page.goto(process.env.AQUILA_TEST_URL + '/wp-admin/' + url, {
                waitUntil: 'domcontentloaded'
            });
            await page.locator('.aq-settings').waitFor();
            await page.waitForTimeout(200);
            if (name === 'settings search') {
                await page.locator('#aq-settings-query').fill('compact');
                await page.locator('#aq-settings-results').waitFor({ state: 'visible' });
            }
            // WordPress inserts its own update notice into the settings wrapper.
            const scan = await new AxeBuilder({ page })
                .include('.aq-settings')
                .exclude('#aq-colour-preview')
                .exclude('a[aria-label="Please update WordPress now"]')
                .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
                .analyze();
            results.push({
                name,
                violations: scan.violations.map((item) => ({
                    id: item.id,
                    impact: item.impact,
                    targets: item.nodes.map((node) => node.target),
                    details: item.nodes.map((node) => node.failureSummary)
                })),
                passedRules: scan.passes.length
            });
            console.log(
                name + ': ' + scan.violations.length + ' automated accessibility violations'
            );
        }
        const { fixture } = environment();
        await page.setExtraHTTPHeaders({
            'X-Aquila-Test': fixture.token,
            'X-Aquila-Case': 'visual-compact'
        });
        await page.goto(
            process.env.AQUILA_TEST_URL +
                '/wp-admin/options-general.php?page=aquilaSettings&tab=coloursettings',
            { waitUntil: 'networkidle' }
        );
        const toggle = page.getByRole('checkbox', { name: /use custom page colou?rs/i });
        assert.ok(await toggle.isChecked());
        assert.ok(await toggle.getAttribute('aria-describedby'));
        const pickers = page.locator('.aq-page-colour-controls .wp-color-result');
        assert.equal(await pickers.count(), 5);
        await toggle.focus();
        await page.keyboard.press('Space');
        assert.equal(await toggle.isChecked(), false);
        for (const picker of await pickers.all()) assert.ok(await picker.isDisabled());
        await page.keyboard.press('Space');
        assert.ok(await toggle.isChecked());
        for (const picker of await pickers.all()) assert.equal(await picker.isDisabled(), false);
        const preset = page.getByRole('button', { name: 'Midnight', exact: true });
        await preset.focus();
        await page.keyboard.press('Space');
        assert.equal(await preset.getAttribute('aria-pressed'), 'true');
        const dashboard = page
            .locator('#adminmenu')
            .getByRole('link', { name: 'Dashboard', exact: true });
        await dashboard.focus();
        assert.ok(await dashboard.evaluate((link) => document.activeElement === link));
        results.push({
            name: 'compact navigation and colour controls via keyboard and accessible names',
            violations: []
        });
        console.log('Compact menu and colour controls expose names, focus and toggle states.');
        const directory = process.env.AQUILA_TEST_ARTIFACTS || path.join(__dirname, 'artifacts');
        fs.mkdirSync(directory, { recursive: true });
        fs.writeFileSync(
            path.join(directory, 'accessibility.json'),
            JSON.stringify(results, null, 2)
        );
        assert.equal(
            results.reduce((total, item) => total + item.violations.length, 0),
            0
        );
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
