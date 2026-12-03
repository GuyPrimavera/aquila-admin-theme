/* Native dashboard widget registration, persistence and capability checks. */
const assert = require('node:assert/strict');
const AxeBuilder = require('@axe-core/playwright').default;
const { session, writeResults, choosePalette } = require('./helpers.cjs');
(async () => {
    const { browser, context, page, base, out, engine, fixture, errors } = await session();
    const results = [];
    const ids = ['aquila-publishing', 'aquila-actions', 'aquila-favourites'];
    const go = (route) => page.goto(base + '/wp-admin/' + route, { waitUntil: 'networkidle' });
    async function save() {
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('.aq-settings-form [type=submit]').first().click()
        ]);
    }
    async function check(name, run) {
        await run();
        results.push({ name, pass: true });
        console.log('PASS: ' + name);
    }
    function ajax(action) {
        return page.waitForResponse(
            (response) =>
                response.url().includes('admin-ajax.php') &&
                new URLSearchParams(response.request().postData() || '').get('action') === action
        );
    }
    try {
        await choosePalette(page, base, 'light');
        await go('options-general.php?page=aquilaSettings&tab=appearance');
        for (const id of ['enabled', 'dashboard', 'performance', 'actions'])
            await page.locator('#' + id).check();
        await save();
        await go('index.php?page=aquilaWorkspace');
        for (const panel of ['performance', 'actions', 'favourites'])
            await page.locator('#aq-hidden_panels input[value=' + panel + ']').uncheck();
        await page.locator('#aq-favourites input[value=workspace]').check();
        await save();
        await go('index.php');
        await check(
            'Each panel is registered once in the native dashboard widget area',
            async () => {
                for (const id of ids) {
                    const widget = page.locator('#dashboard-widgets #' + id + '.postbox');
                    assert.equal(await widget.count(), 1);
                    assert.equal(await widget.locator('> .postbox-header h2').count(), 1);
                    assert.equal(await widget.locator('.inside h2, .inside .aq-card').count(), 0);
                    assert.equal(await widget.locator('.handlediv').count(), 1);
                    assert.equal(await widget.locator('.handle-order-higher').count(), 1);
                    assert.equal(await page.locator('#' + id + '-hide').count(), 1);
                }
                assert.equal(
                    await page.locator('.aq-personal-dashboard .aq-dashboard-widget').count(),
                    0
                );
                assert.ok(
                    await page
                        .locator('#aquila-favourites')
                        .getByText('My workspace', { exact: true })
                        .isVisible()
                );
            }
        );
        await check('Collapse state survives a reload', async () => {
            await Promise.all([
                ajax('closed-postboxes'),
                page.locator('#aquila-publishing .handlediv').click()
            ]);
            await go('index.php');
            assert.ok(
                await page
                    .locator('#aquila-publishing')
                    .evaluate((e) => e.classList.contains('closed'))
            );
            await Promise.all([
                ajax('closed-postboxes'),
                page.locator('#aquila-publishing .handlediv').click()
            ]);
        });
        await check('Screen Options visibility survives a reload', async () => {
            await page.locator('#show-settings-link').click();
            await Promise.all([
                ajax('closed-postboxes'),
                page.locator('#aquila-favourites-hide').uncheck()
            ]);
            await go('index.php');
            assert.equal(await page.locator('#aquila-favourites').isVisible(), false);
            await page.locator('#show-settings-link').click();
            await Promise.all([
                ajax('closed-postboxes'),
                page.locator('#aquila-favourites-hide').check()
            ]);
            await page.locator('#show-settings-link').click();
        });
        await check('Dragging saves the order alongside standard widgets', async () => {
            const source = page.locator('#aquila-favourites .hndle');
            const target = page.locator('#aquila-publishing .hndle');
            await Promise.all([
                ajax('meta-box-order'),
                source.dragTo(target, { targetPosition: { x: 70, y: 2 } })
            ]);
            await go('index.php');
            const order = await page
                .locator('#normal-sortables > .postbox')
                .evaluateAll((nodes) => nodes.map((e) => e.id));
            assert.ok(
                order.indexOf('aquila-favourites') < order.indexOf('aquila-publishing'),
                order.join(', ')
            );
            assert.ok(
                order.some((id) => !ids.includes(id)),
                'Native widgets remain in the same sortable area'
            );
        });
        await check(
            'Native keyboard ordering moves a widget between columns and persists',
            async () => {
                assert.equal(
                    await page.locator('#aquila-actions').evaluate((e) => e.parentElement.id),
                    'side-sortables'
                );
                await page.locator('#aquila-actions .handle-order-higher').focus();
                await Promise.all([ajax('meta-box-order'), page.keyboard.press('Enter')]);
                await go('index.php');
                assert.equal(
                    await page.locator('#aquila-actions').evaluate((e) => e.parentElement.id),
                    'normal-sortables'
                );
            }
        );
        for (const role of ['editor', 'subscriber']) {
            await check(
                role + ' receives its own layout and permitted widget contents',
                async () => {
                    const user = fixture.users[role];
                    const other = await browser.newContext({
                        ignoreHTTPSErrors: true,
                        viewport: { width: 1440, height: 1000 }
                    });
                    try {
                        await other.addCookies([
                            { name: user.cookie_name, value: user.cookie, url: base },
                            { name: user.logged_in_name, value: user.logged_in_cookie, url: base }
                        ]);
                        const member = await other.newPage();
                        await member.goto(base + '/wp-admin/index.php', {
                            waitUntil: 'networkidle'
                        });
                        assert.equal(
                            await member.locator('#aquila-publishing').count(),
                            role === 'editor' ? 1 : 0
                        );
                        assert.equal(
                            await member
                                .locator('#aquila-actions')
                                .evaluate((e) => e.parentElement.id),
                            'side-sortables'
                        );
                        assert.ok(await member.locator('#aquila-favourites').isVisible());
                        assert.equal(
                            await member
                                .locator(
                                    '#aquila-actions a[href*="plugin-install.php"], #aquila-actions a[href*="update-core.php"]'
                                )
                                .count(),
                            0
                        );
                        if (role === 'subscriber')
                            assert.equal(
                                await member
                                    .locator('#aquila-actions a[href*="post-new.php"]')
                                    .count(),
                                0
                            );
                    } finally {
                        await other.close();
                    }
                }
            );
        }
        for (const mode of ['light', 'dark', 'native']) {
            if (mode === 'native') {
                await go('options-general.php?page=aquilaSettings&tab=coloursettings');
                await page.locator('#full_color').uncheck();
                await save();
            } else await choosePalette(page, base, mode);
            for (const density of ['comfortable', 'compact']) {
                await go('index.php?page=aquilaWorkspace');
                await page.locator('[name="prefs[density]"]').selectOption(density);
                await save();
                for (const width of [1440, 390]) {
                    await check(
                        mode + ' ' + density + ' widgets fit at ' + width + 'px',
                        async () => {
                            await page.setViewportSize({ width, height: 1100 });
                            await go('index.php');
                            for (const id of ids) {
                                const box = await page.locator('#' + id).boundingBox();
                                assert.ok(box.x >= 0 && box.x + box.width <= width + 1);
                                const content = page.locator('#' + id + ' .aq-dashboard-widget');
                                assert.ok(
                                    await content.evaluate(
                                        (e) => e.scrollWidth <= e.clientWidth + 1
                                    )
                                );
                            }
                            assert.ok(
                                await page.evaluate(
                                    () => document.documentElement.scrollWidth <= innerWidth + 1
                                )
                            );
                            if (width === 1440) {
                                const audit = await new AxeBuilder({ page })
                                    .include('#aquila-publishing')
                                    .include('#aquila-actions')
                                    .include('#aquila-favourites')
                                    .analyze();
                                assert.deepEqual(
                                    audit.violations.map((v) => ({
                                        id: v.id,
                                        nodes: v.nodes.map((n) => n.target)
                                    })),
                                    []
                                );
                                await page.screenshot({
                                    path: out + '/' + engine + '-' + mode + '-' + density + '.png',
                                    fullPage: true
                                });
                            }
                        }
                    );
                }
                await page.setViewportSize({ width: 1440, height: 1000 });
            }
        }
        for (const locale of ['it_IT', 'ar']) {
            await check(
                locale + ' widget headers and contents fit translated layouts',
                async () => {
                    await context.setExtraHTTPHeaders({
                        'X-Aquila-Test': fixture.token,
                        'X-Aquila-Case': 'locale-' + locale
                    });
                    await page.setViewportSize({ width: 390, height: 1100 });
                    await go('index.php');
                    assert.equal(
                        await page.locator('#aquila-publishing .hndle').innerText(),
                        locale === 'it_IT' ? 'Attività di pubblicazione' : 'Publishing activity'
                    );
                    for (const id of ids) {
                        const box = await page.locator('#' + id).boundingBox();
                        assert.ok(box.x >= 0 && box.x + box.width <= 391);
                    }
                    assert.ok(
                        await page.evaluate(
                            () => document.documentElement.scrollWidth <= innerWidth + 1
                        )
                    );
                }
            );
        }
        await context.setExtraHTTPHeaders({});
        await page.setViewportSize({ width: 1440, height: 1000 });
        await check('Site and personal widget switches still control registration', async () => {
            await go('options-general.php?page=aquilaSettings&tab=appearance');
            await page.locator('#performance').uncheck();
            await page.locator('#actions').uncheck();
            await save();
            await go('index.php');
            assert.equal(await page.locator('#aquila-publishing, #aquila-actions').count(), 0);
            assert.equal(await page.locator('#aquila-favourites').count(), 1);
            await go('index.php?page=aquilaWorkspace');
            await page.locator('#aq-hidden_panels input[value=favourites]').check();
            await save();
            await go('index.php');
            assert.equal(await page.locator('#aquila-favourites').count(), 0);
            await go('options-general.php?page=aquilaSettings&tab=appearance');
            await page.locator('#dashboard').uncheck();
            await save();
            await go('index.php');
            assert.equal(await page.locator('.aq-dashboard, .aq-dashboard-widget').count(), 0);
        });
        assert.deepEqual(errors, []);
    } catch (error) {
        await page.screenshot({
            path: out + '/' + engine + '-metabox-failure.png',
            fullPage: true
        });
        throw error;
    } finally {
        writeResults(out, 'dashboard-metaboxes', results);
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
