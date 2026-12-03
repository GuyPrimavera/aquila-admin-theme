const assert = require('node:assert/strict');
const Axe = require('@axe-core/playwright').default;
const { session, writeResults } = require('./helpers.cjs');
(async () => {
    const { browser, context, page, base, out, fixture, errors } = await session();
    const results = [];
    const route = (tab) => base + '/wp-admin/options-general.php?page=aquilaSettings&tab=' + tab;
    const go = (tab) => page.goto(route(tab), { waitUntil: 'networkidle' });
    const values = () =>
        page
            .locator('.aq-color')
            .evaluateAll((nodes) => Object.fromEntries(nodes.map((n) => [n.id, n.value])));
    const submit = async (target) =>
        Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), target.click()]);
    page.on('dialog', (dialog) => dialog.accept());
    try {
        await go('appearance');
        assert.equal(await page.locator('#radius, #show_brand, .aq-setting-source').count(), 0);
        assert.equal(await page.locator('.nav-tab[href*="darkcolours"]').count(), 0);
        assert.equal(await page.locator('#brand_name').inputValue(), fixture.site_name);
        const badgeGap = await page.locator('#menu-plugins .wp-menu-name').evaluate((label) => {
            label.innerHTML =
                'Plugins<span class="update-plugins"><span class="plugin-count">8</span></span>';
            const text = document.createRange();
            text.selectNodeContents(label.firstChild);
            return (
                label.querySelector('.update-plugins').getBoundingClientRect().left -
                text.getBoundingClientRect().right
            );
        });
        assert.ok(badgeGap >= 6, 'The notification badge needs a gap after the menu label.');
        await page.locator('#adminmenu').screenshot({ path: out + '/menu-badge-spacing.png' });
        await page.locator('#enabled').check();
        const tick = await page.locator('#enabled').evaluate((e) => {
            const p = getComputedStyle(e, '::before');
            return {
                mask: p.maskImage,
                transform: p.transform,
                left: parseFloat(p.left),
                top: parseFloat(p.top),
                width: e.clientWidth,
                height: e.clientHeight
            };
        });
        assert.ok(tick.mask.includes('svg'));
        assert.ok(
            Math.abs(tick.left - tick.width / 2) <= 1 && Math.abs(tick.top - tick.height / 2) <= 1
        );
        await page.screenshot({ path: out + '/settings-checkboxes.png' });
        await page.locator('.aq-brand-toggle').hover();
        await page
            .locator('#wp-admin-bar-aquila-settings a')
            .waitFor({ state: 'visible', timeout: 5000 });
        assert.equal(
            await page.locator('#wp-admin-bar-about').evaluate((e) => e.nextElementSibling.id),
            'wp-admin-bar-aquila-settings'
        );
        await page.screenshot({ path: out + '/wordpress-menu.png' });
        await go('workspace');
        assert.equal(await page.locator('#default_mode, #toolbar_order').count(), 0);
        await page.goto(base + '/wp-admin/index.php?page=aquilaWorkspace', {
            waitUntil: 'networkidle'
        });
        assert.equal(await page.locator('[name="prefs[mode]"]').count(), 0);
        results.push({
            name: 'Removed settings, centred tick and WordPress dropdown shortcut',
            pass: true
        });
        await go('coloursettings');
        const original = await values();
        assert.equal(
            await page.locator('[data-preset="light"]').getAttribute('aria-pressed'),
            'true',
            'Factory colours should select the default card, including inherited icon colours.'
        );
        const palettes = await page.evaluate(() => aquilaSettings.presets);
        assert.equal(await page.locator('.aq-preset-card:visible').count(), 20);
        const hash = await page.locator('[name=aquila_expected]').inputValue();
        for (const [id, palette] of Object.entries(palettes)) {
            await page.locator('[data-preset="' + id + '"]').click();
            assert.deepEqual(await values(), palette);
            assert.equal(await page.locator('.aq-preset-card[aria-pressed=true]').count(), 1);
            assert.equal(
                await page.locator('[data-preset="' + id + '"]').getAttribute('aria-pressed'),
                'true'
            );
        }
        const unchanged = await context.request.get(route('coloursettings'));
        assert.ok((await unchanged.text()).includes('name="aquila_expected" value="' + hash + '"'));
        await page.locator('#aq-preview-reset').click();
        assert.deepEqual(await values(), original);
        await page.locator('[data-preset="midnight"]').click();
        await page.screenshot({ path: out + '/preset-cards.png', fullPage: true });
        await submit(page.locator('.aq-settings-form #submit'));
        assert.deepEqual(await values(), palettes.midnight);
        assert.equal(
            await page.locator('[data-preset="midnight"]').getAttribute('aria-pressed'),
            'true'
        );
        await page.locator('#aquila_primary_colour').evaluate((e) => {
            jQuery(e).wpColorPicker('color', '#bbccff');
            e.value = '#bbccff';
            e.dispatchEvent(new Event('change', { bubbles: true }));
        });
        assert.equal(await page.locator('.aq-preset-card[aria-pressed=true]').count(), 0);
        await submit(page.locator('.aq-settings-form #submit'));
        assert.equal(await page.locator('#aquila_primary_colour').inputValue(), '#bbccff');
        results.push({
            name: 'All 20 presets preview without saving; selected and custom palettes persist',
            pass: true
        });
        for (const width of [1440, 390, 320]) {
            await page.setViewportSize({ width, height: 1000 });
            await page.screenshot({
                path: out + '/preset-cards-' + width + '.png',
                fullPage: true
            });
            assert.ok(
                await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1),
                'No horizontal page overflow at ' + width
            );
        }
        await page.setViewportSize({ width: 1440, height: 1000 });
        const a11y = await new Axe({ page }).include('.aq-appearance-tools').analyze();
        assert.deepEqual(
            a11y.violations.filter((v) => ['serious', 'critical'].includes(v.impact)),
            []
        );
        results.push({
            name: 'Preset cards fit desktop/mobile and pass serious/critical automated accessibility checks',
            pass: true
        });
        await go('backups');
        const reset = page.locator('form').filter({ has: page.locator('[name=group][value=all]') });
        await reset.locator('[name=confirm_reset]').check();
        await submit(reset.locator('[type=submit]'));
        assert.ok(await page.locator('.notice-success').isVisible());
        const backup = page.locator('.aq-backup-row').first();
        assert.ok((await backup.textContent()).includes('Before restoring all defaults'));
        await go('coloursettings');
        assert.equal(await page.locator('#aquila_primary_colour').inputValue(), '#6545ff');
        assert.equal(
            await page.locator('[data-preset="light"]').getAttribute('aria-pressed'),
            'true'
        );
        await go('backups');
        await submit(page.locator('.aq-backup-row').first().locator('[type=submit]'));
        await go('coloursettings');
        assert.equal(await page.locator('#aquila_primary_colour').inputValue(), '#bbccff');
        results.push({
            name: 'Factory reset creates a backup and restoring it recovers the custom palette',
            pass: true
        });
        assert.deepEqual(errors, []);
        console.log(JSON.stringify(results, null, 2));
    } catch (error) {
        await page.screenshot({ path: out + '/settings-refresh-failure.png', fullPage: true });
        console.error('Failed at ' + page.url());
        throw error;
    } finally {
        writeResults(out, 'settings-refresh', results);
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
