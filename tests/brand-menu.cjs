/* Sidebar site menu interaction, native links and responsive placement. */
const assert = require('node:assert/strict');
const AxeBuilder = require('@axe-core/playwright').default;
const { session, writeResults } = require('./helpers.cjs');
(async () => {
    const { browser, context, page, base, out, engine, fixture, errors } = await session();
    const results = [];
    const trigger = page.locator('.aq-brand-toggle');
    const menu = page.locator('#aq-brand-menu');
    async function check(name, run) {
        await run();
        results.push({ name, pass: true });
        console.log('PASS: ' + name);
    }
    async function go(mode = 'visual-light', path = 'index.php') {
        await context.setExtraHTTPHeaders({
            'X-Aquila-Test': fixture.token,
            'X-Aquila-Case': mode
        });
        await page.goto(base + '/wp-admin/' + path, { waitUntil: 'networkidle' });
    }
    async function placement() {
        const box = await menu.boundingBox();
        assert.ok(box && box.x >= 0 && box.y >= 0, JSON.stringify(box));
        const view = page.viewportSize();
        assert.ok(
            box.x + box.width <= view.width && box.y + box.height <= view.height,
            JSON.stringify(box)
        );
        const link = page.locator('#wp-admin-bar-aquila-settings a');
        await link.hover();
        assert.equal(await menu.isVisible(), true);
        assert.equal(
            await link.evaluate((e) => {
                const b = e.getBoundingClientRect();
                return e.contains(document.elementFromPoint(b.x + b.width / 2, b.y + b.height / 2));
            }),
            true,
            'A visible link must receive pointer events'
        );
    }
    try {
        for (const mode of ['visual-light', 'visual-dark', 'visual-compact', 'rtl']) {
            await go(mode);
            await check(
                mode + ': hover opens the sidebar menu and removes the toolbar logo',
                async () => {
                    assert.equal(
                        await page
                            .locator(
                                '#wp-admin-bar-wp-logo, #wp-admin-bar-aquila-brand-menu-source'
                            )
                            .count(),
                        0
                    );
                    assert.equal(await menu.isVisible(), false);
                    await trigger.hover();
                    assert.equal(await trigger.getAttribute('aria-expanded'), 'true');
                    await placement();
                    const names = await menu.locator('a').allTextContents();
                    assert.equal(names[0].trim(), 'About WordPress');
                    assert.equal(names[1].trim(), 'Aquila settings');
                    assert.ok(names.includes('Documentation'));
                    const scan = await new AxeBuilder({ page }).include('.aq-brand').analyze();
                    assert.deepEqual(scan.violations, []);
                    await page.screenshot({ path: out + '/brand-' + mode + '.png' });
                    await page.locator('h1').first().hover();
                    assert.equal(await menu.isVisible(), false);
                    assert.equal(await trigger.getAttribute('aria-expanded'), 'false');
                }
            );
            await check(mode + ': keyboard opens, navigates and dismisses the menu', async () => {
                await trigger.focus();
                await page.keyboard.press('ArrowUp');
                assert.ok(
                    await menu
                        .locator('a')
                        .last()
                        .evaluate((e) => e === document.activeElement)
                );
                await page.keyboard.press('Home');
                assert.ok(
                    await menu
                        .locator('a')
                        .first()
                        .evaluate((e) => e === document.activeElement)
                );
                await page.keyboard.press('ArrowDown');
                assert.ok(
                    await page
                        .locator('#wp-admin-bar-aquila-settings a')
                        .evaluate((e) => e === document.activeElement)
                );
                await page.keyboard.press('Escape');
                assert.ok(await trigger.evaluate((e) => e === document.activeElement));
                assert.equal(await menu.isVisible(), false);
                await page.keyboard.press('Enter');
                assert.equal(await menu.isVisible(), true);
                await page.keyboard.press('Enter');
                assert.equal(await menu.isVisible(), false);
                await page.keyboard.press('Space');
                await page.keyboard.press('Tab');
                assert.ok(
                    await menu
                        .locator('a')
                        .first()
                        .evaluate((e) => e === document.activeElement)
                );
                await page.keyboard.press('Escape');
            });
        }
        await go('visual-light');
        await check('Third-party links retain native IDs, addresses and metadata', async () => {
            await go('brand-links');
            await trigger.hover();
            const link = page.locator('#wp-admin-bar-aquila-test-brand-link a');
            assert.ok(await link.isVisible());
            assert.equal(await link.getAttribute('href'), 'https://example.test/help');
            assert.equal(await link.getAttribute('target'), '_blank');
            assert.equal(await link.getAttribute('rel'), 'noopener');
            assert.equal(await link.getAttribute('title'), 'Plugin help');
        });
        await check('Native page surfaces retain the styled sidebar site menu', async () => {
            await context.setExtraHTTPHeaders({});
            await page.goto(
                base + '/wp-admin/options-general.php?page=aquilaSettings&tab=coloursettings',
                { waitUntil: 'networkidle' }
            );
            await page.locator('#full_color').uncheck();
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                page.locator('.aq-settings-form #submit').click()
            ]);
            assert.ok(
                await page
                    .locator('body')
                    .evaluate((e) => e.classList.contains('aq-content-native'))
            );
            await trigger.hover();
            await placement();
            assert.equal(await page.locator('#wp-admin-bar-wp-logo').count(), 0);
        });
        for (const width of [1440, 900, 390, 320]) {
            await page.setViewportSize({ width, height: 600 });
            await go('visual-compact');
            await check(
                width + 'px: folded or mobile sidebar keeps the dropdown within view',
                async () => {
                    if (width > 960) await page.locator('#collapse-button').click();
                    if (width <= 782) await page.locator('#wp-admin-bar-menu-toggle > a').click();
                    await trigger.hover();
                    await placement();
                    await page.keyboard.press('Escape');
                }
            );
        }
        await check('Touch opens and closes the site menu inside the mobile drawer', async () => {
            const touchContext = await browser.newContext({
                ignoreHTTPSErrors: true,
                storageState: process.env.AQUILA_TEST_STORAGE,
                viewport: { width: 390, height: 750 },
                hasTouch: true
            });
            try {
                const touch = await touchContext.newPage();
                await touch.goto(base + '/wp-admin/index.php', { waitUntil: 'networkidle' });
                await touch.locator('#wp-admin-bar-menu-toggle > a').tap();
                await touch.locator('.aq-brand-toggle').tap();
                assert.equal(await touch.locator('#aq-brand-menu').isVisible(), true);
                await touch.locator('.aq-brand-toggle').tap();
                assert.equal(await touch.locator('#aq-brand-menu').isVisible(), false);
            } finally {
                await touchContext.close();
            }
        });
        await check('No-JavaScript fallback provides WordPress and Aquila links', async () => {
            const fallback = await browser.newContext({
                ignoreHTTPSErrors: true,
                storageState: process.env.AQUILA_TEST_STORAGE,
                javaScriptEnabled: false,
                viewport: { width: 1440, height: 1000 }
            });
            try {
                const plain = await fallback.newPage();
                await plain.goto(base + '/wp-admin/index.php', { waitUntil: 'networkidle' });
                await plain.locator('.aq-brand-toggle').hover();
                assert.equal(await plain.locator('#aq-brand-menu').isVisible(), true);
                assert.equal(await plain.locator('#wp-admin-bar-wp-logo').count(), 0);
                assert.equal(
                    await plain.locator('#wp-admin-bar-aquila-brand-menu-source').isVisible(),
                    false
                );
                const links = await plain.locator('#aq-brand-menu a').allTextContents();
                assert.deepEqual(links.slice(0, 3), [
                    'About WordPress',
                    'Aquila settings',
                    'Get Involved'
                ]);
            } finally {
                await fallback.close();
            }
        });
        await check(
            'Subscribers receive WordPress links without the administrator settings shortcut',
            async () => {
                const member = fixture.users.subscriber;
                const other = await browser.newContext({ ignoreHTTPSErrors: true });
                try {
                    await other.addCookies([
                        { name: member.cookie_name, value: member.cookie, url: base },
                        { name: member.logged_in_name, value: member.logged_in_cookie, url: base }
                    ]);
                    const screen = await other.newPage();
                    await screen.goto(base + '/wp-admin/profile.php', { waitUntil: 'networkidle' });
                    await screen.locator('.aq-brand-toggle').hover();
                    assert.ok(await screen.locator('#wp-admin-bar-about a').isVisible());
                    assert.equal(await screen.locator('#wp-admin-bar-aquila-settings').count(), 0);
                } finally {
                    await other.close();
                }
            }
        );
        await check(
            'The public toolbar retains its menu where no admin sidebar exists',
            async () => {
                await page.goto(base + '/', { waitUntil: 'networkidle' });
                assert.equal(await page.locator('.aq-brand').count(), 0);
                assert.equal(await page.locator('#wp-admin-bar-wp-logo').count(), 1);
            }
        );
        assert.deepEqual(errors, []);
        writeResults(out, 'brand-menu-' + engine, results);
    } catch (error) {
        await page.screenshot({ path: out + '/brand-menu-failure.png', fullPage: true });
        throw error;
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
