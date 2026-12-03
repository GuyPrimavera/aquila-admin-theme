/* Edge cases beyond the standard settings and geometry suites. */
const assert = require('node:assert/strict');
const { session, writeResults } = require('./helpers.cjs');
(async () => {
    const { browser, context, page, base, out, engine, fixture, errors } = await session();
    page.setDefaultTimeout(10000);
    page.setDefaultNavigationTimeout(30000);
    const results = [];
    page.on('dialog', (d) => d.accept());
    const go = (route) => page.goto(base + '/wp-admin/' + route, { waitUntil: 'networkidle' });
    async function check(name, run) {
        try {
            await run();
            results.push({ name, pass: true });
            console.log('PASS: ' + name);
        } catch (error) {
            results.push({ name, pass: false, error: error.message });
            console.log('FAIL: ' + name + ': ' + error.message);
            await page.screenshot({
                path: out + '/' + engine + '-failure-' + results.length + '.png',
                fullPage: true
            });
        }
    }
    async function save() {
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('form.aq-settings-form [type=submit]').first().click()
        ]);
    }
    const colourValues = () =>
        page
            .locator('.aq-color')
            .evaluateAll((nodes) => Object.fromEntries(nodes.map((n) => [n.id, n.value])));
    async function fits() {
        const overflow = await page.evaluate(() =>
            Array.from(document.querySelectorAll('.aq-settings *'))
                .filter((e) => {
                    const r = e.getBoundingClientRect();
                    return (
                        r.width &&
                        getComputedStyle(e).position !== 'absolute' &&
                        (r.right > innerWidth + 1 || r.left < -1)
                    );
                })
                .map((e) => e.tagName + '#' + e.id)
        );
        assert.ok(
            await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1),
            overflow.join(', ')
        );
    }
    try {
        await check('Personal shortcut labels show the accessible comment count once', async () => {
            await go('index.php');
            await go('index.php?page=aquilaWorkspace');
            const expected = await page
                .locator('#wp-admin-bar-comments .comments-in-moderation-text')
                .textContent();
            const label = page
                .locator('[name="prefs[toolbar_pins][]"][value=comments]')
                .locator('xpath=parent::label');
            assert.equal((await label.innerText()).trim(), expected.trim());
        });
        for (const width of [320, 390])
            for (const size of [13, 18]) {
                await check(
                    'Italian personal workspace fits at ' + width + 'px with ' + size + 'px text',
                    async () => {
                        await context.setExtraHTTPHeaders({
                            'X-Aquila-Test': fixture.token,
                            'X-Aquila-Case': 'locale-it_IT'
                        });
                        await page.setViewportSize({ width, height: 900 });
                        await go('index.php?page=aquilaWorkspace');
                        await page.evaluate(
                            (size) =>
                                document.documentElement.style.setProperty(
                                    '--aq-font-size',
                                    size + 'px'
                                ),
                            size
                        );
                        await fits();
                        if (width === 320 && size === 18)
                            await page.screenshot({
                                path: out + '/' + engine + '-mobile-workspace.png',
                                fullPage: true
                            });
                    }
                );
            }
        await check('Long translated dropdown options stay inside the personal form', async () => {
            await page.setViewportSize({ width: 320, height: 900 });
            await go('index.php?page=aquilaWorkspace');
            const field = page.locator('#aq-pref-group_notices');
            // Stress native option sizing independently of the runner's fonts and widget theme.
            await field.locator('option[value=off]').evaluate((option) => {
                option.textContent = Array(4).fill(option.textContent).join(' ');
            });
            await field.selectOption('off');
            assert.equal(await field.inputValue(), 'off');
            const bounds = await field.evaluate((element) => {
                const form = element.closest('form');
                const box = form.getBoundingClientRect();
                const style = getComputedStyle(form);
                const control = element.getBoundingClientRect();
                return {
                    left: control.left,
                    right: control.right,
                    innerLeft: box.left + parseFloat(style.paddingLeft),
                    innerRight: box.right - parseFloat(style.paddingRight)
                };
            });
            assert.ok(
                bounds.left >= bounds.innerLeft - 1 && bounds.right <= bounds.innerRight + 1,
                JSON.stringify(bounds)
            );
            await fits();
            await field.selectOption('inherit');
        });
        await context.setExtraHTTPHeaders({});
        await page.setViewportSize({ width: 1440, height: 1000 });
        await check(
            'Reverting unsaved colours also restores temporarily disabled surfaces',
            async () => {
                await go('options-general.php?page=aquilaSettings&tab=coloursettings');
                await page.locator('#full_color').check();
                const original = await colourValues();
                const choice =
                    original.aquila_surface_colour.toLowerCase() === '#242a3b' ? 'light' : 'dark';
                await page.locator('[data-preset="' + choice + '"]').click();
                await page.locator('#full_color').uncheck();
                await page.locator('#aq-preview-reset').click();
                await page.locator('#full_color').check();
                assert.deepEqual(await colourValues(), original);
            }
        );
        await check('The sidebar site menu remains keyboard accessible', async () => {
            await go('options-general.php?page=aquilaSettings&tab=logosettings');
            await page.locator('#logo_destination').selectOption('none');
            await save();
            const logo = page.locator('.aq-brand-toggle');
            await logo.focus();
            assert.ok(await logo.evaluate((e) => document.activeElement === e));
            await page.keyboard.press('Enter');
            await page.locator('#wp-admin-bar-aquila-settings a').waitFor({ state: 'visible' });
            await page.locator('#wp-admin-bar-aquila-settings a').focus();
            assert.ok(
                await page
                    .locator('#wp-admin-bar-aquila-settings a')
                    .evaluate((e) => document.activeElement === e)
            );
            await page.keyboard.press('Escape');
            assert.ok(await logo.evaluate((e) => document.activeElement === e));
        });
        await check('An unavailable sidebar logo falls back to the visible site name', async () => {
            await go('options-general.php?page=aquilaSettings&tab=logosettings');
            await page.locator('#aquila_new_logo').fill(base + '/missing-brand-image.svg');
            await save();
            await page.locator('.aq-brand .aq-brand-full.dashicons').waitFor({ state: 'visible' });
            const label = page.locator('.aq-brand .aq-brand-name');
            assert.equal(await label.count(), 1);
            assert.ok(await label.isVisible());
            assert.equal(await label.innerText(), fixture.site_name);
            await page.screenshot({ path: out + '/' + engine + '-logo-fallback.png' });
        });
        await check(
            'Italian personal reset remains usable without JavaScript at 320px',
            async () => {
                const nojs = await browser.newContext({
                    storageState: process.env.AQUILA_TEST_STORAGE,
                    ignoreHTTPSErrors: true,
                    javaScriptEnabled: false,
                    viewport: { width: 320, height: 900 },
                    extraHTTPHeaders: {
                        'X-Aquila-Test': fixture.token,
                        'X-Aquila-Case': 'locale-it_IT'
                    }
                });
                try {
                    const target = await nojs.newPage();
                    await target.goto(base + '/wp-admin/index.php?page=aquilaWorkspace', {
                        waitUntil: 'networkidle'
                    });
                    assert.ok(
                        await target.evaluate(
                            () => document.documentElement.scrollWidth <= innerWidth + 1
                        )
                    );
                    const button = target.locator('[name=aq-pref-reset]');
                    assert.ok(await button.isVisible());
                    const response = await Promise.all([
                        target.waitForNavigation({ waitUntil: 'networkidle' }),
                        button.click()
                    ]);
                    assert.ok(response[0].status() < 400);
                } finally {
                    await nojs.close();
                }
            }
        );
        await check(
            'Save actions do not cover focused fields in narrow or short windows',
            async () => {
                for (const viewport of [
                    { width: 320, height: 568 },
                    { width: 1440, height: 400 }
                ]) {
                    await page.setViewportSize(viewport);
                    await go('index.php?page=aquilaWorkspace');
                    const field = page.locator('[name="prefs[density]"]');
                    assert.ok(
                        await field.evaluate((e) => {
                            e.focus();
                            e.scrollIntoView({ block: 'end', behavior: 'instant' });
                            const r = e.getBoundingClientRect();
                            return (
                                document.elementFromPoint(
                                    r.left + r.width / 2,
                                    r.top + r.height / 2
                                ) === e
                            );
                        }),
                        'The focused spacing control must not be hidden by the save actions at ' +
                            viewport.width +
                            'x' +
                            viewport.height
                    );
                }
            }
        );
        assert.deepEqual(errors, []);
    } finally {
        writeResults(out, 'deep-audit-' + engine, results);
        await browser.close();
    }
    assert.ok(
        results.every((r) => r.pass),
        'Deep audit has failures.'
    );
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
