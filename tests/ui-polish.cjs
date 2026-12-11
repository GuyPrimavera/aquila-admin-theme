/* Regression checks for real branding, colour schemes, alignment and density. Uses protected local fixtures. */
const { chromium, firefox, webkit } = require('playwright');
const { choosePalette } = require('./helpers.cjs');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const AxeBuilder = require('@axe-core/playwright').default;
const base = process.env.AQUILA_TEST_URL;
const directory = process.env.AQUILA_TEST_ARTIFACTS;
const engine = process.env.AQUILA_BROWSER || 'chromium';
if (
    !base ||
    !directory ||
    !process.env.AQUILA_TEST_STORAGE ||
    !['chromium', 'firefox', 'webkit'].includes(engine)
)
    throw new Error('Use a protected local browser fixture.');
(async () => {
    const browser = await { chromium, firefox, webkit }[engine].launch();
    const context = await browser.newContext({
        storageState: process.env.AQUILA_TEST_STORAGE,
        ignoreHTTPSErrors: true,
        viewport: { width: 1440, height: 1000 },
        reducedMotion: 'reduce'
    });
    const page = await context.newPage();
    const results = [];
    const errors = [];
    const metrics = {};
    page.on('pageerror', (error) => errors.push(error.message));
    page.on('dialog', (dialog) =>
        dialog.type() === 'beforeunload' ? dialog.accept() : dialog.dismiss()
    );
    async function go(route) {
        const r = await page.goto(base + '/wp-admin/' + route, {
            // Finish Firefox's native preferences requests before leaving the editor again.
            waitUntil:
                engine !== 'firefox' && route.startsWith('post.php')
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
        } catch (error) {
            results.push({ name, pass: false, error: error.message });
            console.log('FAIL: ' + name + ': ' + error.message);
            await page.screenshot({
                path: path.join(directory, engine + '-failure-' + results.length + '.png')
            });
        }
    }
    async function save() {
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('form.aq-settings-form [type=submit]').first().click()
        ]);
    }
    async function display(mode, density) {
        await choosePalette(page, base, mode);
        await go('index.php?page=aquilaWorkspace');

        await page.locator('[name="prefs[density]"]').selectOption(density);
        await save();
    }
    async function contrast(selector) {
        return page
            .locator(selector)
            .first()
            .evaluate((el) => {
                function rgb(colour) {
                    const canvas = document.createElement('canvas');
                    canvas.width = canvas.height = 1;
                    const c = canvas.getContext('2d');
                    c.fillStyle = colour;
                    c.fillRect(0, 0, 1, 1);
                    return Array.from(c.getImageData(0, 0, 1, 1).data);
                }
                function lum(c) {
                    return c
                        .slice(0, 3)
                        .map((x) => {
                            x /= 255;
                            return x <= 0.04045 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4;
                        })
                        .reduce((sum, x, i) => sum + x * [0.2126, 0.7152, 0.0722][i], 0);
                }
                let parent = el,
                    background;
                while (parent) {
                    background = rgb(getComputedStyle(parent).backgroundColor);
                    if (background[3] === 255) break;
                    parent = parent.parentElement;
                }
                const foreground = rgb(getComputedStyle(el).color);
                const a = lum(foreground),
                    b = lum(background || [255, 255, 255, 255]);
                return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
            });
    }
    async function ratio(selector) {
        const r = await contrast(selector);
        assert.ok(r >= 4.5, selector + ' contrast ' + r.toFixed(2));
    }
    async function bounds(selector) {
        return page.locator(selector).first().boundingBox();
    }
    try {
        for (const mode of ['brand', 'dark']) {
            await display(mode, 'comfortable');
            await go('options-general.php?page=aquilaSettings');
            await check(mode + ': checkbox marks and labels share a centre line', async () => {
                const box = await bounds('#enabled');
                const label = await bounds('label[for=enabled]');
                assert.ok(Math.abs(box.y + box.height / 2 - label.y - label.height / 2) < 3);
                assert.equal(
                    await page
                        .locator('#enabled')
                        .evaluate((e) => getComputedStyle(e, '::before').display),
                    'block'
                );
                await ratio('#enabled');
                const expected = await page.evaluate(() =>
                    getComputedStyle(document.documentElement)
                        .getPropertyValue('--aq-primary')
                        .trim()
                );
                assert.equal(
                    await page.locator('#enabled').evaluate((e) => {
                        const c = document.createElement('span');
                        c.style.color = getComputedStyle(e).backgroundColor;
                        return getComputedStyle(e).backgroundColor;
                    }),
                    await page.evaluate((colour) => {
                        const el = document.createElement('span');
                        el.style.color = colour;
                        document.body.appendChild(el);
                        const rgb = getComputedStyle(el).color;
                        el.remove();
                        return rgb;
                    }, expected)
                );
            });
            await check(
                mode + ': active tabs, buttons and section links remain readable when hovered',
                async () => {
                    for (const selector of [
                        '.nav-tab-active',
                        '#submit',
                        '.aq-form-navigation a'
                    ]) {
                        await ratio(selector);
                        await page.locator(selector).first().hover();
                        await ratio(selector);
                    }
                    assert.equal(
                        await page
                            .locator('.aq-form-navigation a')
                            .first()
                            .evaluate((e) => getComputedStyle(e).textDecorationLine),
                        'none'
                    );
                    metrics[mode] = {
                        row: (await bounds('#enabled')).height,
                        settingsRow: await page
                            .locator('#enabled')
                            .evaluate((e) => e.closest('tr').getBoundingClientRect().height),
                        toolbar: (await bounds('#wpadminbar')).height,
                        menu: (await bounds('#menu-dashboard > a')).height
                    };
                }
            );
            await go('options-general.php?page=aquilaSettings&tab=coloursettings');
            await check(
                mode + ': preset select and secondary buttons have sufficient contrast',
                async () => {
                    await ratio('.aq-preset-card');
                    await ratio('#aq-preview-reset');
                    const scan = await new AxeBuilder({ page })
                        .include('.aq-settings')
                        .exclude('#aq-colour-preview')
                        .withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa'])
                        .analyze();
                    assert.deepEqual(
                        scan.violations.map((v) => ({
                            id: v.id,
                            targets: v.nodes.map((n) => n.target)
                        })),
                        []
                    );
                }
            );
            await go('options-general.php?page=aquilaSettings&tab=logosettings');
            await check(mode + ': image buttons align with the URL field', async () => {
                const input = await bounds('.aq-logo-field input');
                for (const selector of ['.aq-upload', '.aq-clear']) {
                    const button = await bounds(selector);
                    assert.ok(Math.abs(input.y - button.y) < 2);
                    assert.ok(Math.abs(input.height - button.height) < 2);
                    await ratio(selector);
                }
                await page.screenshot({
                    path: path.join(directory, engine + '-' + mode + '-branding.png')
                });
            });
            await check(
                mode + ': sidebar site links and toolbar More flyouts use the surface palette',
                async () => {
                    await page.locator('.aq-brand-toggle').hover();
                    await ratio('#wp-admin-bar-about > a');
                    await ratio('#wp-admin-bar-wporg > a');
                    const colours = await page.evaluate(() =>
                        ['#wp-admin-bar-wp-logo-external', '#aq-brand-menu'].map(
                            (s) => getComputedStyle(document.querySelector(s)).backgroundColor
                        )
                    );
                    assert.equal(colours[0], 'rgba(0, 0, 0, 0)');
                    if (await page.locator('#wp-admin-bar-aquila-more').count()) {
                        await page.locator('#wp-admin-bar-aquila-more').hover();
                        await page
                            .locator('#wp-admin-bar-aquila-more > .ab-sub-wrapper')
                            .waitFor({ state: 'visible' });
                        await ratio('#wp-admin-bar-aquila-more .ab-submenu .ab-item');
                    }
                }
            );
            await check(mode + ': toolbar hover keeps the rounded link corners clear', async () => {
                await go('index.php');
                const link = page.locator('#wp-admin-bar-site-name > .ab-item');
                const dropdown = page.locator('#wp-admin-bar-site-name > .ab-sub-wrapper');
                await link.hover();
                await dropdown.waitFor({ state: 'visible' });
                assert.equal(
                    await link.evaluate((el) => getComputedStyle(el.parentElement).backgroundColor),
                    'rgba(0, 0, 0, 0)'
                );
                assert.equal(
                    await link.evaluate((el) => getComputedStyle(el).backgroundColor),
                    await dropdown.evaluate((el) => getComputedStyle(el).backgroundColor)
                );
                await ratio('#wp-admin-bar-site-name > .ab-item');
            });
            await check(
                mode + ': folded current sidebar flyouts retain palette colours',
                async () => {
                    await go('index.php');
                    if (
                        !(await page
                            .locator('body')
                            .evaluate((e) => e.classList.contains('folded')))
                    ) {
                        await page.locator('#collapse-button').evaluate((e) => e.click());
                        await page.waitForFunction(() =>
                            document.body.classList.contains('folded')
                        );
                    }
                    await page.locator('#menu-dashboard > a').hover();
                    const flyout = page.locator('#menu-dashboard > .wp-submenu');
                    await flyout.waitFor({ state: 'visible' });
                    assert.equal(
                        await flyout.evaluate((e) => getComputedStyle(e).backgroundColor),
                        await page.evaluate(() => {
                            const el = document.createElement('i');
                            el.style.color = 'var(--aq-menu-hover)';
                            document.body.appendChild(el);
                            const c = getComputedStyle(el).color;
                            el.remove();
                            return c;
                        })
                    );
                    await ratio('#menu-dashboard .wp-submenu a');
                    await page.screenshot({
                        path: path.join(directory, engine + '-' + mode + '-flyout.png')
                    });
                    await page.locator('#collapse-button').evaluate((e) => e.click());
                }
            );
        }
        await display('brand', 'compact');
        await go('options-general.php?page=aquilaSettings');
        await check(
            'Compact mode measurably reduces the toolbar, sidebar and settings rows',
            async () => {
                const toolbar = (await bounds('#wpadminbar')).height;
                const menu = (await bounds('#menu-dashboard > a')).height;
                const row = await page
                    .locator('#enabled')
                    .evaluate((e) => e.closest('tr').getBoundingClientRect().height);
                assert.equal(toolbar, 32);
                assert.ok(toolbar < metrics.brand.toolbar);
                assert.ok(
                    menu <= metrics.brand.menu - 6,
                    JSON.stringify({ menu, before: metrics.brand.menu })
                );
                assert.ok(
                    row <= metrics.brand.settingsRow * 0.8,
                    JSON.stringify({ row, before: metrics.brand.settingsRow })
                );
                assert.equal(
                    await page.evaluate(() => document.body.getBoundingClientRect().top),
                    toolbar
                );
                metrics.compact = { toolbar, menu, settingsRow: row };
                await page.screenshot({
                    path: path.join(directory, engine + '-compact-settings.png')
                });
            }
        );
        await check('Compact dashboard cards use less space', async () => {
            await go('index.php');
            const compact = await page
                .locator('.aq-overview-grid')
                .evaluate((e) => getComputedStyle(e).gap);
            await page.screenshot({
                path: path.join(directory, engine + '-compact-dashboard.png')
            });
            await display('brand', 'comfortable');
            await go('index.php');
            const normal = await page
                .locator('.aq-overview-grid')
                .evaluate((e) => getComputedStyle(e).gap);
            assert.ok(parseFloat(compact) < parseFloat(normal));
            await page.screenshot({
                path: path.join(directory, engine + '-comfortable-dashboard.png')
            });
        });
        await display('dark', 'compact');
        await check('Compact editor chrome clears the toolbar', async () => {
            const fixture = JSON.parse(
                fs.readFileSync(
                    process.env.AQUILA_TEST_FIXTURE || path.join(directory, '.fixture.json'),
                    'utf8'
                )
            );
            await context.setExtraHTTPHeaders({
                'X-Aquila-Test': fixture.token,
                'X-Aquila-Case': 'block'
            });
            try {
                await go('post.php?post=1&action=edit');
                await page.locator('.interface-interface-skeleton').waitFor();
                const bar = await bounds('#wpadminbar');
                const editor = await bounds('.interface-interface-skeleton');
                assert.ok(
                    !bar || editor.y >= bar.y + bar.height - 1,
                    JSON.stringify({ bar, editor })
                );
                await page.evaluate(() => {
                    const mount = document.createElement('div');
                    mount.id = 'aq-react-control-probe';
                    mount.style.cssText =
                        'position:fixed;top:100px;right:40px;z-index:999999;padding:20px;background:var(--aq-surface)';
                    document.body.appendChild(mount);
                    const control = wp.element.createElement(wp.components.CheckboxControl, {
                        label: 'Contrast probe',
                        checked: true,
                        onChange() {}
                    });
                    if (wp.element.createRoot) wp.element.createRoot(mount).render(control);
                    else wp.element.render(control, mount);
                });
                await page.locator('#aq-react-control-probe svg path').waitFor();
                const contrast = await page.locator('#aq-react-control-probe').evaluate((el) => {
                    const canvas = document.createElement('canvas');
                    canvas.width = canvas.height = 1;
                    const context = canvas.getContext('2d');
                    function luminance(colour) {
                        if (!CSS.supports('color', colour)) {
                            throw new Error('Expected a checkbox paint colour, got ' + colour);
                        }
                        context.clearRect(0, 0, 1, 1);
                        context.fillStyle = colour;
                        context.fillRect(0, 0, 1, 1);
                        const rgba = Array.from(context.getImageData(0, 0, 1, 1).data);
                        if (rgba[3] !== 255) {
                            throw new Error('Expected opaque checkbox paint, got ' + colour);
                        }
                        return rgba
                            .slice(0, 3)
                            .map((v) => {
                                v /= 255;
                                return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
                            })
                            .reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i], 0);
                    }
                    const mark = getComputedStyle(el.querySelector('svg path'));
                    const paint = mark.fill === 'none' ? mark.stroke : mark.fill;
                    const foreground = paint === 'currentcolor' ? mark.color : paint;
                    const background = getComputedStyle(el.querySelector('input')).backgroundColor;
                    const a = luminance(foreground);
                    const b = luminance(background);
                    const ratio = (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
                    return { foreground, background, ratio };
                });
                assert.ok(
                    contrast.ratio >= 4.5,
                    'Dark React checkbox contrast ' + JSON.stringify(contrast)
                );
            } finally {
                await context.setExtraHTTPHeaders({});
            }
        });
        for (const width of [900, 390, 320]) {
            await page.setViewportSize({ width, height: 1000 });
            for (const tab of ['appearance', 'logosettings', 'coloursettings']) {
                await go('options-general.php?page=aquilaSettings&tab=' + tab);
                await check('Dark compact ' + tab + ' fits at ' + width + 'px', async () => {
                    assert.ok(
                        await page.evaluate(
                            () => document.documentElement.scrollWidth <= innerWidth + 1
                        )
                    );
                    if (width < 783) {
                        assert.equal((await bounds('#wpadminbar')).height, 46);
                        assert.ok((await bounds('#submit')).height >= 40);
                    }
                });
            }
        }
        assert.deepEqual(errors, []);
    } finally {
        fs.writeFileSync(
            path.join(directory, 'ui-polish-' + engine + '.json'),
            JSON.stringify({ results, metrics, errors }, null, 2)
        );
        await browser.close();
    }
    assert.equal(results.filter((r) => !r.pass).length, 0);
    console.log(results.length + ' UI polish checks passed in ' + engine + '.');
})().catch((e) => {
    console.error(e);
    process.exit(1);
});
