/* Real screen geometry, pointer paths and saved preferences on a disposable site. */
const browsers = require('playwright');
const { choosePalette } = require('./helpers.cjs');
const { version } = require('../package.json');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const base = process.env.AQUILA_TEST_URL,
    out = process.env.AQUILA_TEST_ARTIFACTS;
const engine = process.env.AQUILA_BROWSER || 'chromium';
if (
    !base ||
    !out ||
    !process.env.AQUILA_TEST_STORAGE ||
    !process.env.AQUILA_TEST_FIXTURE ||
    !['chromium', 'firefox', 'webkit'].includes(engine)
)
    throw new Error('Use a protected local fixture.');
const fixture = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_FIXTURE, 'utf8'));
(async () => {
    const browser = await browsers[engine].launch();
    const context = await browser.newContext({
        storageState: process.env.AQUILA_TEST_STORAGE,
        ignoreHTTPSErrors: true,
        viewport: { width: 1440, height: 1000 },
        reducedMotion: 'reduce'
    });
    const page = await context.newPage(),
        results = [],
        errors = [],
        metrics = {};
    page.on('pageerror', (e) => errors.push(e.message));
    page.on('dialog', (d) => d.accept());
    async function go(route) {
        // WordPress can schedule prefetches after networkidle. Finish them before leaving.
        if (engine === 'webkit')
            await page.waitForFunction(() =>
                Array.from(document.querySelectorAll('link[rel~="prefetch"][href]')).every((link) =>
                    performance
                        .getEntriesByName(link.href, 'resource')
                        .some((entry) => entry.responseEnd > 0)
                )
            );
        const r = await page.goto(base + '/wp-admin/' + route, { waitUntil: 'networkidle' });
        assert.ok(r.status() < 400, route);
        // WooCommerce schedules its React toolbar API queue after the initial page load.
        if (route === 'admin.php?page=wc-settings') {
            await page.waitForTimeout(500);
            await page.waitForLoadState('networkidle');
        }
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
                path: path.join(out, engine + '-spacing-failure-' + results.length + '.png')
            });
        }
    }
    const box = (s) => page.locator(s).first().boundingBox();
    const cy = (b) => b.y + b.height / 2;
    async function save() {
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('.aq-settings-form [type=submit]').first().click()
        ]);
    }
    async function display(density, mode = 'brand') {
        await context.setExtraHTTPHeaders({});
        await page.setViewportSize({ width: 1440, height: 1000 });
        await choosePalette(page, base, mode);
        await go('index.php?page=aquilaWorkspace');
        await page.locator('[name="prefs[density]"]').selectOption(density);

        await save();
    }
    async function fold(value) {
        if ((await page.locator('body').evaluate((e) => e.classList.contains('folded'))) !== value)
            await page.locator('#collapse-button').evaluate((e) => e.click());
    }
    async function fit() {
        assert.ok(
            await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1),
            'Horizontal document overflow'
        );
    }
    try {
        for (const density of ['comfortable', 'compact']) {
            await display(density);
            await go('plugins.php');
            await fold(false);
            await check(
                density + ': sidebar branding aligns with toolbar and menu icons with labels',
                async () => {
                    assert.ok(
                        Math.abs(
                            cy(await box('.aq-brand .aq-brand-toggle')) -
                                cy(await box('#wpadminbar'))
                        ) < 1
                    );
                    assert.ok(
                        Math.abs(
                            cy(await box('#menu-dashboard .wp-menu-image')) -
                                cy(await box('#menu-dashboard .wp-menu-name'))
                        ) < 1
                    );
                    assert.deepEqual(
                        await page
                            .locator('#adminmenu .count-0')
                            .evaluateAll((nodes) =>
                                nodes
                                    .filter((e) => getComputedStyle(e).display !== 'none')
                                    .map((e) => e.className)
                            ),
                        [],
                        'Zero-count badges must stay hidden'
                    );
                    metrics[density] = {
                        menu: (await box('#menu-dashboard')).height,
                        toolbar: (await box('#wpadminbar')).height,
                        font: await page
                            .locator('#menu-dashboard .wp-menu-name')
                            .evaluate((e) => getComputedStyle(e).fontSize)
                    };
                }
            );
            for (const dir of ['ltr', 'rtl'])
                for (const folded of [false, true]) {
                    await context.setExtraHTTPHeaders(
                        dir === 'rtl'
                            ? { 'X-Aquila-Test': fixture.token, 'X-Aquila-Case': 'rtl' }
                            : {}
                    );
                    await go('plugins.php');
                    await fold(folded);
                    await check(
                        [
                            density,
                            dir,
                            folded ? 'folded' : 'expanded',
                            'flyout spacing and pointer path'
                        ].join(' '),
                        async () => {
                            const parent = page.locator('#menu-dashboard > a');
                            await parent.hover();
                            const submenu = page.locator('#menu-dashboard > .wp-submenu');
                            await submenu.waitFor({ state: 'visible' });
                            await page.waitForTimeout(350);
                            const rail = await box('#adminmenuback'),
                                menu = await submenu.boundingBox(),
                                a = await parent.boundingBox();
                            const gap =
                                dir === 'rtl'
                                    ? rail.x - menu.x - menu.width
                                    : menu.x - rail.x - rail.width;
                            assert.ok(Math.abs(gap - 8) < 1, 'Flyout gap: ' + gap);
                            assert.ok(
                                menu.y >= 0 && menu.y + menu.height <= 1000,
                                'Flyout outside window'
                            );
                            const start = dir === 'rtl' ? a.x + 1 : a.x + a.width - 1,
                                finish = dir === 'rtl' ? menu.x + menu.width - 5 : menu.x + 5;
                            await page.mouse.move(start, cy(a));
                            await page.mouse.move(finish, cy(a), { steps: 20 });
                            await page.waitForTimeout(350);
                            assert.ok(
                                await submenu.isVisible(),
                                'Flyout closed across pointer bridge'
                            );
                            await submenu.locator('a').first().click();
                            await page.waitForURL(/\/wp-admin\/(index.php)?(\?.*)?$/);
                            await page.waitForLoadState('networkidle');
                        }
                    );
                }
            await context.setExtraHTTPHeaders({});
            await go('edit.php');
            await fold(false);
            await check(
                density + ': list bulk actions, filters, search and pagination align',
                async () => {
                    const heading = await box('.wrap > h1.wp-heading-inline'),
                        titleAction = await box('.wrap > .page-title-action');
                    assert.ok(
                        Math.abs(cy(heading) - cy(titleAction)) < 1,
                        'Page heading and Add Post button centres'
                    );
                    for (const selectors of [
                        ['#bulk-action-selector-top', '#doaction'],
                        ['#filter-by-date', '#post-query-submit'],
                        ['#post-search-input', '#search-submit']
                    ]) {
                        const a = await box(selectors[0]),
                            b = await box(selectors[1]);
                        assert.ok(a && b, selectors.join(' '));
                        assert.ok(Math.abs(cy(a) - cy(b)) < 2, selectors.join(' ') + ' centres');
                        assert.ok(
                            Math.abs(a.height - b.height) < 2,
                            selectors.join(' ') + ' heights'
                        );
                    }
                    const input = await box('.tablenav.top .current-page'),
                        next = await box('.tablenav.top .next-page');
                    assert.ok(
                        input && next && Math.abs(cy(input) - cy(next)) < 2,
                        'Pagination centres'
                    );
                    const inset = await page
                        .locator('#menu-posts .wp-submenu a')
                        .first()
                        .evaluate((e) => getComputedStyle(e).paddingInlineStart);
                    assert.equal(
                        inset,
                        density === 'compact' ? '10px' : '48px',
                        'Inline submenu label inset'
                    );
                    metrics[density].listRow = (await box('#the-list tr')).height;
                    await fit();
                    await page.screenshot({
                        path: path.join(out, engine + '-spacing-' + density + '-posts.png')
                    });
                }
            );
            await go('options-general.php?page=aquilaSettings');
            await check(density + ': checkbox row and form columns are balanced', async () => {
                assert.equal(
                    await page.locator('.aq-settings-heading .notice').count(),
                    0,
                    'Notices must not split the settings heading and introduction'
                );
                assert.equal(
                    await page.locator('.aq-settings-heading + .wp-header-end').count(),
                    1
                );
                const a = await box('#enabled'),
                    b = await box('label[for=enabled]');
                assert.ok(Math.abs(cy(a) - cy(b)) < 2);
                const label = await box('tr:has(#enabled) th'),
                    table = await box('.aq-settings .form-table');
                assert.ok(label.width < table.width * 0.4, 'Label column uses half the form');
                metrics[density].settingRow = await page
                    .locator('#enabled')
                    .evaluate((e) => e.closest('tr').getBoundingClientRect().height);
            });
            await go('options-general.php?page=aquilaSettings&tab=logosettings');
            await check(
                density + ': image controls align and empty previews reserve no blank space',
                async () => {
                    const input = page.locator('.aq-logo-field input').first(),
                        original = await input.inputValue();
                    const a = await input.boundingBox();
                    for (const selector of ['.aq-upload', '.aq-clear']) {
                        const b = await box(selector);
                        assert.ok(Math.abs(cy(a) - cy(b)) < 1 && Math.abs(a.height - b.height) < 1);
                    }
                    await input.fill('');
                    assert.equal(await page.locator('.aq-logo-preview').first().isVisible(), false);
                    const row = await input.evaluate(
                        (e) => e.closest('tr').getBoundingClientRect().height
                    );
                    const sourceHeight = await input.evaluate((e) => {
                        const source = e.closest('td').querySelector('.aq-setting-source');
                        if (!source) return 0;
                        const style = getComputedStyle(source);
                        return (
                            source.getBoundingClientRect().height +
                            parseFloat(style.marginTop) +
                            parseFloat(style.marginBottom)
                        );
                    });
                    assert.ok(
                        row - sourceHeight <= (density === 'compact' ? 60 : 80),
                        'Empty image row excluding visible source text: ' + row
                    );
                    assert.ok(
                        (await page.locator('.aq-logo-field').first().boundingBox()).height <=
                            a.height + 1,
                        'Hidden preview still reserves a grid row'
                    );
                    await input.fill(original);
                    await input.dispatchEvent('change');
                    await page.screenshot({
                        path: path.join(out, engine + '-spacing-' + density + '-branding.png')
                    });
                }
            );
        }
        await check('Compact mode reduces rows and slightly reduces menu text', async () => {
            assert.ok(
                metrics.compact.menu <= metrics.comfortable.menu - 8,
                JSON.stringify(metrics)
            );
            assert.ok(
                metrics.compact.settingRow < metrics.comfortable.settingRow * 0.8,
                JSON.stringify(metrics)
            );
            assert.equal(metrics.compact.toolbar, 32);
            assert.equal(metrics.comfortable.toolbar, 64);
            assert.equal(
                parseFloat(metrics.compact.font),
                Math.max(12, parseFloat(metrics.comfortable.font) - 1)
            );
        });
        await check(
            'An image URL can be typed and saved with one click, without blur moving Save',
            async () => {
                const input = page.locator('.aq-logo-field input').first(),
                    original = await input.inputValue();
                await input.fill('');
                await save();
                assert.equal(await page.locator('.aq-logo-field input').first().inputValue(), '');
                await page.locator('.aq-logo-field input').first().fill(original);
                await save();
                assert.equal(
                    await page.locator('.aq-logo-field input').first().inputValue(),
                    original
                );
            }
        );
        await check('Settings stylesheet loads directly with a content version', async () => {
            const href = await page.locator('link#aquila-settings-css').getAttribute('href');
            assert.match(
                href,
                new RegExp(
                    'settings\\.css\\?ver=' + version.replaceAll('.', '\\.') + '-[a-f0-9]{12}$'
                )
            );
            const response = await context.request.get(href);
            assert.equal(response.status(), 200);
            const css = await (
                await context.request.get(
                    await page.locator('link#aquila-admin-css').getAttribute('href')
                )
            ).text();
            assert.ok(!css.includes('@import'));
        });
        for (const density of ['comfortable', 'compact'])
            for (const dir of ['ltr', 'rtl'])
                for (const folded of [false, true]) {
                    await display(density);
                    await context.setExtraHTTPHeaders(
                        dir === 'rtl'
                            ? { 'X-Aquila-Test': fixture.token, 'X-Aquila-Case': 'rtl' }
                            : {}
                    );
                    await page.setViewportSize({ width: 1440, height: 600 });
                    await go('plugins.php');
                    await fold(folded);
                    await check(
                        [
                            density,
                            dir,
                            folded ? 'folded' : 'expanded',
                            'low sidebar flyout fits short window'
                        ].join(' '),
                        async () => {
                            // Scrolling pins a tall native sidebar; wait for its new position before aiming the pointer.
                            await page.locator('#menu-settings > a').scrollIntoViewIfNeeded();
                            await page.waitForTimeout(300);
                            await page.locator('#menu-settings > a').hover();
                            await page.locator('#menu-settings.opensub').waitFor();
                            const sub = page.locator('#menu-settings > .wp-submenu');
                            const rect = await sub.boundingBox();
                            assert.ok(
                                rect.y >= 0 && rect.y + rect.height <= 601,
                                JSON.stringify(rect)
                            );
                            await sub.locator('a').last().focus();
                            const last = await sub.locator('a').last().boundingBox();
                            assert.ok(last.y >= 0 && last.y + last.height <= 601);
                        }
                    );
                }
        await display('compact');
        await check(
            'Large saved text keeps image controls and wrapped menu labels aligned',
            async () => {
                const font = page.locator('[name="prefs[font_size]"]'),
                    original = await font.inputValue();
                await font.selectOption('18');
                await save();
                await go('options-general.php?page=aquilaSettings&tab=logosettings');
                const input = await box('.aq-logo-field input'),
                    upload = await box('.aq-upload');
                assert.ok(Math.abs(cy(input) - cy(upload)) < 1);
                await fit();
                const label = page.locator('#menu-dashboard .wp-menu-name');
                await label.evaluate(
                    (e) => (e.textContent = 'Dashboard with a longer translated navigation label')
                );
                const icon = await box('#menu-dashboard .wp-menu-image');
                assert.ok(Math.abs(cy(await label.boundingBox()) - cy(icon)) < 1);
                await go('index.php?page=aquilaWorkspace');
                await page.locator('[name="prefs[font_size]"]').selectOption(original);
                await save();
            }
        );
        for (const mode of ['brand', 'dark']) {
            await display('compact', mode);
            for (const route of [
                'index.php',
                'edit.php',
                'edit.php?post_type=page',
                'upload.php?mode=list',
                'plugins.php',
                'themes.php',
                'users.php',
                'profile.php',
                'options-general.php',
                'options-writing.php',
                'options-discussion.php',
                'options-permalink.php',
                'nav-menus.php',
                'tools.php',
                'site-health.php',
                'admin.php?page=wc-settings',
                'edit.php?post_type=product'
            ]) {
                if (
                    (!fixture.has_woocommerce && /wc-settings|post_type=product/.test(route)) ||
                    (!fixture.has_classic_menus && route === 'nav-menus.php')
                ) {
                    console.log('SKIP: ' + route + ' is unavailable in this test installation');
                    results.push({
                        name: mode + ': screen fits: ' + route,
                        pass: true,
                        skipped: true
                    });
                    continue;
                }
                await check(mode + ': screen fits: ' + route, async () => {
                    await go(route);
                    await fit();
                    assert.equal(await page.locator('body.aquila-admin').count(), 1);
                });
            }
            await page.setViewportSize({ width: 390, height: 800 });
            for (const route of [
                'edit.php',
                'plugins.php',
                'options-general.php',
                'users.php',
                'upload.php?mode=list'
            ]) {
                await check(mode + ': mobile screen fits: ' + route, async () => {
                    await go(route);
                    await fit();
                });
            }
            for (const dir of ['ltr', 'rtl'])
                for (const width of [320, 390, 900]) {
                    await context.setExtraHTTPHeaders(
                        dir === 'rtl'
                            ? { 'X-Aquila-Test': fixture.token, 'X-Aquila-Case': 'rtl' }
                            : {}
                    );
                    await page.setViewportSize({ width, height: 800 });
                    await check(
                        [mode, dir, width, 'responsive settings controls'].join(' '),
                        async () => {
                            await go('options-general.php?page=aquilaSettings&tab=logosettings');
                            await fit();
                            const a = await box('.aq-upload'),
                                b = await box('.aq-clear');
                            assert.ok(Math.abs(cy(a) - cy(b)) < 1);
                            const input = await box('.aq-logo-field input');
                            assert.ok(input.x >= 0 && input.x + input.width <= width + 1);
                            if (width < 783) {
                                assert.ok(a.height >= 44);
                                assert.ok(a.y >= input.y + input.height);
                            } else {
                                assert.ok(Math.abs(cy(a) - cy(input)) < 1);
                                await page.locator('#menu-dashboard > a').hover();
                                const sub = page.locator('#menu-dashboard > .wp-submenu');
                                await sub.waitFor({ state: 'visible' });
                                const rail = await box('#adminmenuback'),
                                    menu = await sub.boundingBox();
                                assert.ok(
                                    Math.abs(
                                        (dir === 'rtl'
                                            ? rail.x - menu.x - menu.width
                                            : menu.x - rail.x - rail.width) - 8
                                    ) < 1
                                );
                            }
                            await page.screenshot({
                                path: path.join(
                                    out,
                                    [engine, 'spacing', mode, dir, width].join('-') + '.png'
                                )
                            });
                        }
                    );
                }
        }
        assert.deepEqual(errors, []);
    } finally {
        fs.writeFileSync(
            path.join(out, 'spacing-' + engine + '.json'),
            JSON.stringify({ results, errors, metrics }, null, 2)
        );
        await browser.close();
    }
    const exercised = results.filter((r) => !r.skipped);
    console.log(
        exercised.filter((r) => r.pass).length +
            '/' +
            exercised.length +
            ' spacing checks passed in ' +
            engine +
            ' (' +
            (results.length - exercised.length) +
            ' unavailable routes skipped)'
    );
    assert.ok(results.every((r) => r.pass));
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
