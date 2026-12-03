/* Visual-state regressions: checked properties alone cannot detect invisible marks. */
const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const base = process.env.AQUILA_TEST_URL;
if (!base || !process.env.AQUILA_TEST_STORAGE || !process.env.AQUILA_TEST_FIXTURE)
    throw new Error('Provide local URL, browser storage and fixture files.');
const fixture = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_FIXTURE, 'utf8'));
const directory = process.env.AQUILA_TEST_ARTIFACTS || path.join(__dirname, 'artifacts');
fs.mkdirSync(directory, {
    recursive: true
});
(async () => {
    const browser = await chromium.launch();
    const context = await browser.newContext({
        ignoreHTTPSErrors: true,
        storageState: process.env.AQUILA_TEST_STORAGE,
        viewport: {
            width: 1440,
            height: 1000
        }
    });
    const page = await context.newPage();
    page.on('dialog', (dialog) => dialog.accept());
    let errors = [];
    page.on('pageerror', (e) => errors.push(e.message));
    const results = [];
    async function test(name, run) {
        if (
            process.env.AQUILA_TEST_FILTER &&
            !new RegExp(process.env.AQUILA_TEST_FILTER).test(name)
        )
            return;
        errors = [];
        try {
            await run();
            assert.deepEqual(errors, []);
            results.push({
                name,
                pass: true
            });
            console.log('PASS: ' + name);
        } catch (e) {
            results.push({
                name,
                pass: false,
                error: e.message
            });
            console.log('FAIL: ' + name + ': ' + e.message);
        }
    }
    async function go(url) {
        const response = await page.goto(
            base + (url.startsWith('/wp-login') || url === '/' ? url : '/wp-admin/' + url),
            {
                waitUntil: 'domcontentloaded'
            }
        );
        assert.ok(response.status() < 400, `HTTP ${response.status()} for ${url}`);
        await page.waitForTimeout(150);
    }
    async function headers(name) {
        await context.setExtraHTTPHeaders(
            name
                ? {
                      'X-Aquila-Test': fixture.token,
                      'X-Aquila-Case': name
                  }
                : {}
        );
    }
    async function fits() {
        await page.waitForFunction(
            () => document.documentElement.scrollWidth <= innerWidth + 1,
            null,
            {
                timeout: 3000
            }
        );
    }
    async function pixels(locator) {
        const data = (await locator.screenshot()).toString('base64');
        const colours = await locator.evaluate((el) => {
            const c = getComputedStyle(el);
            return [
                c.getPropertyValue('--aq-primary').trim(),
                c.getPropertyValue('--aq-active-text').trim()
            ];
        });
        return page.evaluate(
            async ({ encoded, colours }) => {
                const img = new Image();
                img.src = 'data:image/png;base64,' + encoded;
                await img.decode();
                const canvas = document.createElement('canvas');
                canvas.width = img.width;
                canvas.height = img.height;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0);
                const bytes = ctx.getImageData(0, 0, canvas.width, canvas.height).data;
                const palette = colours.map((colour) => {
                    const c = document.createElement('canvas').getContext('2d');
                    c.fillStyle = colour;
                    c.fillRect(0, 0, 1, 1);
                    return c.getImageData(0, 0, 1, 1).data;
                });
                let accent = 0,
                    mark = 0;
                for (let i = 0; i < bytes.length; i += 4) {
                    if (
                        [0, 1, 2].every(
                            (channel) => Math.abs(bytes[i + channel] - palette[0][channel]) < 12
                        )
                    )
                        accent++;
                    if (
                        [0, 1, 2].every(
                            (channel) => Math.abs(bytes[i + channel] - palette[1][channel]) < 12
                        )
                    )
                        mark++;
                }
                return {
                    accent,
                    mark
                };
            },
            { encoded: data, colours }
        );
    }
    async function probe() {
        await page.evaluate(() => {
            document.querySelector('#aq-state-probe')?.remove();
            const box = document.createElement('div');
            box.id = 'aq-state-probe';
            box.style.cssText =
                'position:fixed;top:160px;left:50%;z-index:999999;background:var(--aq-surface);padding:20px;display:flex;gap:24px;align-items:center';
            box.innerHTML =
                '<label><input id="aq-probe-check" type="checkbox">Check</label><label><input id="aq-probe-radio" type="radio" name="aq-probe">Radio</label>';
            document.body.append(box);
        });
    }
    async function folded(value) {
        const active = await page.locator('body').evaluate((e) => e.classList.contains('folded'));
        if (active !== value) await page.locator('#collapse-button').evaluate((e) => e.click());
        await page.evaluate(() => scrollTo(0, 0));
        await page.waitForTimeout(100);
    }
    try {
        await go('options-general.php?page=aquilaSettings');
        await test('Saved enabled checkboxes have a visible coloured fill and checkmark', async () => {
            const box = page.locator('#enabled');
            assert.equal(await box.isChecked(), true);
            await box.evaluate((e) => e.blur());
            const image = await pixels(box);
            assert.ok(image.accent > 30 && image.mark > 5, JSON.stringify(image));
            await page.screenshot({
                path: path.join(directory, 'settings-checked.png')
            });
        });
        for (const width of [1440, 900, 390]) {
            await page.setViewportSize({
                width,
                height: 1000
            });
            await go('options-general.php?page=aquilaSettings');
            await probe();
            await test(`Checkbox, indeterminate and radio marks render at ${width}px`, async () => {
                const box = page.locator('#aq-probe-check');
                await box.check();
                await box.evaluate((e) => e.blur());
                let image = await pixels(box);
                assert.ok(image.accent > 20 && image.mark > 3);
                await box.uncheck();
                await box.evaluate((e) => e.blur());
                assert.equal((await pixels(box)).accent, 0);
                await box.evaluate((e) => {
                    e.indeterminate = true;
                });
                image = await pixels(box);
                assert.ok(image.accent > 20 && image.mark > 3);
                const radio = page.locator('#aq-probe-radio');
                await radio.check();
                await radio.evaluate((e) => e.blur());
                image = await pixels(radio);
                assert.ok(image.accent > 10 && image.mark > 3, JSON.stringify(image));
            });
            await test(`Keyboard toggles checkbox state at ${width}px`, async () => {
                const box = page.locator('#aq-probe-check');
                await box.evaluate((e) => {
                    e.indeterminate = false;
                    e.checked = false;
                });
                await box.focus();
                await page.keyboard.press('Space');
                assert.equal(await box.isChecked(), true);
                await page.keyboard.press('Space');
                assert.equal(await box.isChecked(), false);
            });
        }
        await page.setViewportSize({
            width: 1440,
            height: 1000
        });
        for (const variant of ['dark', 'rtl']) {
            await headers(variant);
            await go('options-general.php?page=aquilaSettings');
            await probe();
            await test(`${variant} checkbox marks stay visible`, async () => {
                const box = page.locator('#aq-probe-check');
                await box.check();
                await box.evaluate((e) => e.blur());
                const image = await pixels(box);
                assert.ok(image.accent > 20 && image.mark > 3);
            });
        }
        await headers('');
        await go('options-general.php?page=aquilaSettings');
        await probe();
        await test('Disabled checked controls stay marked and disabled', async () => {
            const box = page.locator('#aq-probe-check');
            await box.check();
            await box.evaluate((e) => {
                e.disabled = true;
                e.blur();
            });
            assert.equal(await box.isEnabled(), false);
            assert.equal(await box.isChecked(), true);
            assert.equal(
                await box.evaluate((e) => getComputedStyle(e, '::before').display),
                'block'
            );
        });
        await test('System high-contrast mode preserves visible checked marks', async () => {
            await page.emulateMedia({
                forcedColors: 'active'
            });
            const box = page.locator('#aq-probe-check');
            const info = await box.evaluate((e) => ({
                background: getComputedStyle(e).backgroundColor,
                mark: getComputedStyle(e, '::before').borderBottomColor
            }));
            assert.notEqual(info.background, info.mark);
            await page.emulateMedia({
                forcedColors: 'none'
            });
        });
        await test('Checked marks remain visible at 150% display scaling', async () => {
            const scaled = await browser.newContext({
                ignoreHTTPSErrors: true,
                storageState: process.env.AQUILA_TEST_STORAGE,
                deviceScaleFactor: 1.5,
                viewport: {
                    width: 1440,
                    height: 1000
                }
            });
            const sp = await scaled.newPage();
            await sp.goto(base + '/wp-admin/options-general.php?page=aquilaSettings');
            const image = await pixels(sp.locator('#enabled'));
            assert.ok(image.accent > 30 && image.mark > 5);
            await scaled.close();
        });
        await headers('');
        await go('index.php');
        await test('Screen Options checked states remain visible and toggle widgets', async () => {
            await page.locator('#show-settings-link').click();
            await page.locator('#screen-options-wrap').waitFor({
                state: 'visible'
            });
            const boxes = page.locator('#screen-options-wrap input[type=checkbox]');
            const available = await boxes.count();
            assert.ok(available > 0);
            const box = boxes.first();
            const original = await box.isChecked();
            await box.setChecked(true);
            await box.evaluate((e) => e.blur());
            const image = await pixels(box);
            assert.ok(image.accent > 20 && image.mark > 3);
            await box.setChecked(false);
            assert.equal(await box.isChecked(), false);
            await box.setChecked(original);
            await page.screenshot({
                path: path.join(directory, 'screen-options.png')
            });
            await page.locator('#show-settings-link').click();
        });
        for (const width of [1672, 1440, 1280, 1024, 900, 782, 600, 390, 320]) {
            await page.setViewportSize({
                width,
                height: 1000
            });
            await go('options-general.php?page=aquilaSettings');
            await test(`Crowded toolbar stays aligned at ${width}px`, async () => {
                await fits();
                const info = await page.evaluate(() => {
                    const bar = document.querySelector('#wpadminbar').getBoundingClientRect();
                    return [
                        ...document.querySelectorAll(
                            '#wp-admin-bar-root-default>li, #wp-admin-bar-top-secondary>li'
                        )
                    ]
                        .filter(
                            (e) =>
                                getComputedStyle(e).display !== 'none' &&
                                e.getBoundingClientRect().width
                        )
                        .map((e) => {
                            const r = e.getBoundingClientRect();
                            return {
                                id: e.id,
                                top: r.top,
                                bottom: r.bottom,
                                left: r.left,
                                right: r.right,
                                width: r.width,
                                bar: bar.toJSON()
                            };
                        });
                });
                for (const item of info) {
                    assert.ok(
                        item.top >= 0 && item.bottom <= item.bar.bottom + 1,
                        JSON.stringify(item)
                    );
                    if (width <= 782) assert.ok(item.width >= 44, JSON.stringify(item));
                    assert.ok(
                        item.left >= item.bar.left - 1 && item.right <= width + 1,
                        JSON.stringify(item)
                    );
                }
                assert.equal(
                    await page
                        .locator('#wp-admin-bar-updraft_admin_node')
                        .evaluate((e) => e.closest('#wp-admin-bar-aquila-more') !== null),
                    true
                );
            });
            if (width >= 783)
                await test(`Toolbar hover colours stay consistent at ${width}px`, async () => {
                    await page.locator('#wp-admin-bar-site-name').hover();
                    await page.waitForTimeout(200);
                    const colours = await page.locator('#wp-admin-bar-site-name').evaluate((e) => ({
                        anchor: getComputedStyle(e.querySelector('.ab-item')).backgroundColor,
                        panel: getComputedStyle(e.querySelector('.ab-sub-wrapper')).backgroundColor
                    }));
                    assert.equal(colours.anchor, 'rgb(255, 255, 255)');
                    assert.equal(colours.panel, 'rgb(255, 255, 255)');
                });
        }
        await page.setViewportSize({
            width: 1440,
            height: 1000
        });
        await go('index.php');
        await test('More toolbar menu supports keyboard focus, Enter and Escape', async () => {
            await page.mouse.move(1000, 900);
            const trigger = page.getByRole('menuitem', { name: 'More', exact: true });
            await trigger.focus();
            assert.equal(await trigger.evaluate((e) => e === document.activeElement), true);
            await page.keyboard.press('Enter');
            await page
                .locator('#wp-admin-bar-aquila-more > .ab-sub-wrapper')
                .waitFor({ state: 'visible' });
            await page.keyboard.press('Escape');
            assert.equal(
                await page
                    .locator('#wp-admin-bar-aquila-more')
                    .evaluate((e) => e.classList.contains('hover')),
                false
            );
        });
        await test('Expanded sidebar icons and text share one alignment', async () => {
            await folded(false);
            const values = await page.evaluate(() =>
                [...document.querySelectorAll('#adminmenu>li.menu-top>a')]
                    .filter((e) => e.getBoundingClientRect().width > 0)
                    .map((e) => {
                        const a = e.getBoundingClientRect(),
                            i = e.querySelector('.wp-menu-image').getBoundingClientRect();
                        return {
                            a: a.toJSON(),
                            i: i.toJSON()
                        };
                    })
            );
            for (const v of values)
                assert.ok(
                    Math.abs(v.i.top + v.i.height / 2 - (v.a.top + v.a.height / 2)) < 1,
                    JSON.stringify(v)
                );
        });
        for (const variant of ['', 'rtl']) {
            await headers(variant);
            await page.setViewportSize({
                width: 1440,
                height: 1000
            });
            await go('index.php');
            await folded(true);
            for (const id of [
                'menu-dashboard',
                'toplevel_page_googlesitekit-dashboard',
                'menu-posts'
            ]) {
                await test(`${variant || 'LTR'} collapsed flyout ${id} aligns and is clickable`, async () => {
                    await page.locator('#' + id).hover();
                    const sub = page.locator('#' + id + '>.wp-submenu');
                    await page.waitForFunction(
                        (selector) => {
                            const r = document.querySelector(selector).getBoundingClientRect();
                            return r.top >= 0 && r.bottom <= innerHeight;
                        },
                        '#' + id + '>.wp-submenu',
                        {
                            timeout: 3000
                        }
                    );
                    const sizes = await page.locator('#' + id).evaluate((e) => ({
                        a: e.querySelector('a').getBoundingClientRect().toJSON(),
                        i: e.querySelector('.wp-menu-image').getBoundingClientRect().toJSON(),
                        sub: e.querySelector('.wp-submenu').getBoundingClientRect().toJSON(),
                        rail: document
                            .querySelector('#adminmenuback')
                            .getBoundingClientRect()
                            .toJSON()
                    }));
                    assert.equal(sizes.a.width, 50);
                    assert.ok(Math.abs(sizes.a.left + 25 - (sizes.i.left + sizes.i.width / 2)) < 1);
                    assert.ok(
                        Math.abs(
                            variant === 'rtl'
                                ? sizes.sub.right - sizes.rail.left
                                : sizes.sub.left - sizes.rail.right
                        ) < 1,
                        JSON.stringify(sizes)
                    );
                    await sub.locator('a').first().hover();
                    assert.ok(await sub.locator('a').first().isVisible());
                    if (id === 'toplevel_page_googlesitekit-dashboard')
                        await page.screenshot({
                            path: path.join(directory, `flyout-${variant || 'ltr'}.png`)
                        });
                    const response = await Promise.all([
                        page.waitForNavigation({
                            waitUntil: 'domcontentloaded'
                        }),
                        sub.locator('a').first().click()
                    ]);
                    assert.ok(response[0].status() < 400);
                    assert.match(page.url(), /\/wp-admin\//);
                });
            }
            await folded(false);
        }
        await headers('');
        await page.setViewportSize({
            width: 900,
            height: 1000
        });
        await go('index.php');
        await test('Automatic collapse uses the same rail and flyouts', async () => {
            await page.locator('#menu-dashboard').hover();
            await page.waitForTimeout(250);
            const r = await page.locator('#menu-dashboard>a').boundingBox();
            assert.equal(r.width, 50);
            assert.equal(
                await page
                    .locator('#adminmenuback')
                    .evaluate((e) => e.getBoundingClientRect().width),
                64
            );
        });
        await page.setViewportSize({
            width: 390,
            height: 950
        });
        await go('index.php');
        await test('Mobile drawer expands a previously folded menu correctly', async () => {
            await page.locator('#wp-admin-bar-menu-toggle').click();
            await page.locator('#menu-dashboard').waitFor({
                state: 'visible'
            });
            assert.equal(
                await page.locator('#adminmenu').evaluate((e) => e.getBoundingClientRect().width),
                232
            );
            const name = page.locator('#menu-posts .wp-menu-name').first();
            assert.equal(await name.isVisible(), true);
            await page.screenshot({
                path: path.join(directory, 'mobile-drawer.png')
            });
            await page.locator('#wp-admin-bar-menu-toggle').click();
        });
        await test('Mobile More menu is visible and stays in the viewport', async () => {
            await page.getByRole('menuitem', { name: 'More', exact: true }).click();
            const sub = page.locator('#wp-admin-bar-aquila-more>.ab-sub-wrapper');
            await sub.waitFor({
                state: 'visible'
            });
            const r = await sub.boundingBox();
            assert.ok(r.x >= 0 && r.x + r.width <= 390);
            assert.ok(await page.locator('#wp-admin-bar-wpforms-menu').isVisible());
            assert.ok(await page.locator('#yoast-ab-icon .screen-reader-text').isVisible());
            const seoLabel = await page.locator('#yoast-ab-icon .screen-reader-text').boundingBox();
            assert.ok(seoLabel.width > 20 && seoLabel.height > 10);
            const rows = await page
                .locator(
                    '#wp-admin-bar-aquila-more > .ab-sub-wrapper > .ab-submenu > li > .ab-item'
                )
                .evaluateAll((elements) =>
                    elements.map((e) => e.getBoundingClientRect().toJSON()).filter((r) => r.width)
                );
            for (let i = 0; i < rows.length; i++) {
                assert.ok(rows[i].height >= 40);
                if (i) assert.ok(rows[i].top >= rows[i - 1].bottom - 1);
            }
            await page.screenshot({
                path: path.join(directory, 'mobile-more.png')
            });
        });
        for (const [name, url] of [
            ['wpforms', 'admin.php?page=wpforms-setup-checklist'],
            ['wpforms-settings', 'admin.php?page=wpforms-settings'],
            ['wpcode', 'admin.php?page=wpcode'],
            ['sitekit', 'admin.php?page=googlesitekit-dashboard'],
            ['seo', 'admin.php?page=wpseo_dashboard'],
            ['plugins', 'plugins.php'],
            ['profile', 'profile.php'],
            ['media', 'upload.php'],
            ['woo', 'admin.php?page=wc-settings']
        ]) {
            for (const width of [1440, 390]) {
                await page.setViewportSize({
                    width,
                    height: 1000
                });
                await test(`${name} has no page overflow at ${width}px`, async () => {
                    await go(url);
                    await fits();
                    assert.equal(
                        await page
                            .locator('body')
                            .evaluate((e) => e.classList.contains('aquila-admin')),
                        true
                    );
                    if (name === 'wpforms' && width === 1440) {
                        const rect = await page.locator('#wpforms-header').boundingBox();
                        assert.ok(Math.abs(rect.x + rect.width - width) < 1);
                        await page.screenshot({
                            path: path.join(directory, 'wpforms.png')
                        });
                    }
                });
            }
        }
        await page.setViewportSize({
            width: 1440,
            height: 1000
        });
        await go('options-general.php?page=aquilaSettings');
        await test('Checkbox values persist through a real save and restore', async () => {
            const box = page.locator('#welcome');
            const old = await box.isChecked();
            await box.setChecked(!old);
            await Promise.all([page.waitForNavigation(), page.locator('#submit').click()]);
            assert.equal(await page.locator('#welcome').isChecked(), !old);
            await page.locator('#welcome').setChecked(old);
            await Promise.all([page.waitForNavigation(), page.locator('#submit').click()]);
            assert.equal(await page.locator('#welcome').isChecked(), old);
        });
        const login = await browser.newContext({
            ignoreHTTPSErrors: true,
            viewport: {
                width: 390,
                height: 850
            }
        });
        const lp = await login.newPage();
        await lp.goto(base + '/wp-login.php');
        await test('Login checkbox uses the same visible active state', async () => {
            const box = lp.locator('#rememberme');
            await box.check();
            assert.equal((await pixels(box)).accent > 20, true);
            await lp.screenshot({
                path: path.join(directory, 'login-checked.png')
            });
        });
        await login.close();
        fs.writeFileSync(path.join(directory, 'ui-states.json'), JSON.stringify(results, null, 2));
        console.log(
            `${results.filter((r) => r.pass).length}/${results.length} UI state checks passed.`
        );
        assert.equal(results.filter((r) => !r.pass).length, 0);
    } finally {
        await browser.close();
    }
})().catch((e) => {
    console.error(e);
    process.exit(1);
});
