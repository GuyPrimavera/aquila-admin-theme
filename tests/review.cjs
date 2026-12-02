/* Real form cancellation, native saves and reviewed imports on a disposable site. */
const browsers = require('playwright'),
    assert = require('node:assert/strict'),
    fs = require('node:fs'),
    path = require('node:path');
const base = process.env.AQUILA_TEST_URL,
    out = process.env.AQUILA_TEST_ARTIFACTS,
    engine = process.env.AQUILA_BROWSER || 'chromium';
if (!base || !out || !process.env.AQUILA_TEST_STORAGE || !process.env.AQUILA_TEST_FIXTURE)
    throw new Error('Use protected local browser fixtures.');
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
        failedAssets = [];
    let dialogs = 0,
        protectNavigation = false;
    page.on('pageerror', (e) => errors.push(e.message));
    page.on('response', (r) => {
        if (r.url().includes('/aquila-admin-theme/assets/') && r.status() >= 400)
            failedAssets.push({ url: r.url(), status: r.status() });
    });
    page.on('dialog', async (d) => {
        if (d.type() === 'beforeunload') {
            dialogs++;
            if (protectNavigation) {
                await d.dismiss();
                return;
            }
        }
        await d.accept();
    });
    await page.addInitScript(() => {
        document.addEventListener(
            'submit',
            (e) => {
                if (window.reviewCapture && e.target.matches('form.aq-settings-form'))
                    e.preventDefault();
            },
            true
        );
    });
    async function go(route) {
        const r = await page.goto(base + '/wp-admin/' + route, { waitUntil: 'networkidle' });
        assert.ok(r.status() < 400, route);
    }
    async function check(name, run) {
        if (
            process.env.AQUILA_TEST_FILTER &&
            !new RegExp(process.env.AQUILA_TEST_FILTER).test(name)
        )
            return;
        try {
            await run();
            results.push({ name, pass: true });
            console.log('PASS: ' + name);
        } catch (e) {
            results.push({ name, pass: false, error: e.message });
            console.log('FAIL: ' + name + ': ' + e.message);
            await page.screenshot({
                path: path.join(out, engine + '-review-failure-' + results.length + '.png')
            });
        }
    }
    async function save() {
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('form.aq-settings-form [type=submit]').first().click()
        ]);
    }
    async function preview(colour) {
        await go('options-general.php?page=aquilaSettings&tab=backups');
        await page.locator('#aquila_import').setInputFiles({
            name: 'review.json',
            mimeType: 'application/json',
            buffer: Buffer.from(
                JSON.stringify({
                    format: 'aquila-settings',
                    schema: 1,
                    settings: { aquilaColourSettings: { aquila_primary_colour: colour } }
                })
            )
        });
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('form:has(#aquila_import) [type=submit]').click()
        ]);
        await page.getByRole('heading', { name: 'Review settings import', exact: true }).waitFor();
    }
    try {
        for (const phase of ['capture', 'bubble'])
            await check(
                'Cancelled ' + phase + ' submission retains the unsaved-change warning',
                async () => {
                    await go('options-general.php?page=aquilaSettings');
                    assert.ok(await page.evaluate(() => window.aquilaWorkspace.trackForms));
                    // Keep this navigation test independent of optional browser page-transition animations.
                    await page.addStyleTag({ content: '@view-transition { navigation: none; }' });
                    const input = page.locator('#brand_name'),
                        original = await input.inputValue();
                    await input.fill('Unsaved ' + phase + ' review');
                    await page.evaluate((phase) => {
                        if (phase === 'capture') window.reviewCapture = true;
                        else {
                            window.reviewBubble = (e) => e.preventDefault();
                            document
                                .querySelector('form.aq-settings-form')
                                .addEventListener('submit', window.reviewBubble);
                        }
                    }, phase);
                    await page.locator('form.aq-settings-form [type=submit]').first().click();
                    await page.waitForTimeout(20);
                    assert.equal(await page.locator('form.aq-form-dirty').count(), 1);
                    const old = page.url(),
                        count = dialogs;
                    protectNavigation = true;
                    try {
                        await page.goto(base + '/wp-admin/plugins.php', {
                            waitUntil: 'domcontentloaded',
                            timeout: 2000
                        });
                    } catch (e) {
                        if (dialogs !== count + 1 || page.url() !== old) throw e;
                    } finally {
                        protectNavigation = false;
                    }
                    assert.equal(
                        dialogs,
                        count + 1,
                        'A cancelled submit must still protect navigation'
                    );
                    assert.equal(page.url(), old);
                    await input.fill(original);
                    await input.dispatchEvent('change');
                    await page.evaluate(() => {
                        window.reviewCapture = false;
                        if (window.reviewBubble)
                            document
                                .querySelector('form.aq-settings-form')
                                .removeEventListener('submit', window.reviewBubble);
                    });
                }
            );
        await check('Native Save Changes completes without an unsaved-change prompt', async () => {
            await go('options-general.php?page=aquilaSettings');
            await page.locator('#brand_name').fill('Saved review brand');
            const count = dialogs;
            await save();
            assert.equal(dialogs, count);
            assert.equal(await page.locator('#brand_name').inputValue(), 'Saved review brand');
        });
        await check(
            'JSON upload, review and apply preserves native settings workflow',
            async () => {
                await preview('#123abc');
                assert.ok((await page.locator('.aq-settings').innerText()).includes('#123abc'));
                await Promise.all([
                    page.waitForNavigation({ waitUntil: 'networkidle' }),
                    page.getByRole('button', { name: 'Apply reviewed import', exact: true }).click()
                ]);
                await go('options-general.php?page=aquilaSettings&tab=coloursettings');
                assert.equal(await page.locator('#aquila_primary_colour').inputValue(), '#123abc');
                await go('options-general.php?page=aquilaSettings');
                assert.equal(await page.locator('#brand_name').inputValue(), 'Saved review brand');
            }
        );
        await check(
            'A settings change after import review produces HTTP 409 and keeps current values',
            async () => {
                await preview('#789abc');
                const editor = await context.newPage();
                try {
                    await editor.goto(base + '/wp-admin/options-general.php?page=aquilaSettings', {
                        waitUntil: 'networkidle'
                    });
                    await editor.locator('#welcome_title').fill('A later change');
                    await Promise.all([
                        editor.waitForNavigation({ waitUntil: 'networkidle' }),
                        editor.locator('form.aq-settings-form [type=submit]').first().click()
                    ]);
                } finally {
                    await editor.close();
                }
                const response = page.waitForResponse(
                    (r) => r.url().includes('/admin-post.php') && r.request().method() === 'POST'
                );
                await Promise.all([
                    page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
                    page.getByRole('button', { name: 'Apply reviewed import', exact: true }).click()
                ]);
                assert.equal((await response).status(), 409);
                await page.waitForLoadState('networkidle');
                await go('options-general.php?page=aquilaSettings&tab=coloursettings');
                assert.equal(await page.locator('#aquila_primary_colour').inputValue(), '#123abc');
            }
        );
        await check(
            'Notice grouping safely ignores an ancestor containing its own panel',
            async () => {
                const probe = await context.newPage(),
                    probeErrors = [];
                probe.on('pageerror', (e) => probeErrors.push(e.message));
                try {
                    await probe.setContent(
                        '<div id="wpbody-content"><div class="review-root"><div data-aquila-notice="information" id="review-offer">Offer</div></div></div>'
                    );
                    await probe.evaluate(() => {
                        window.aquilaWorkspace = {
                            groupNotices: true,
                            noticeSelectors: ['[data-aquila-notice]'],
                            labels: { notices: 'Information' }
                        };
                    });
                    await probe.addScriptTag({
                        content: fs.readFileSync(
                            path.join(__dirname, '../assets/workspace.js'),
                            'utf8'
                        )
                    });
                    await probe.evaluate(() => {
                        aquilaWorkspace.noticeSelectors.push('.review-root');
                        document
                            .querySelector('.review-root')
                            .appendChild(document.querySelector('.aq-notices-panel'));
                    });
                    await probe.waitForTimeout(250);
                    assert.deepEqual(probeErrors, []);
                    assert.equal(await probe.locator('.aq-notices-panel #review-offer').count(), 1);
                } finally {
                    await probe.close();
                }
            }
        );
        await check(
            'Notice grouping restores a critical notice after its original area disappears',
            async () => {
                const probe = await context.newPage(),
                    probeErrors = [];
                probe.on('pageerror', (e) => probeErrors.push(e.message));
                try {
                    await probe.setContent(
                        '<div id="wpbody-content"><div class="review-root"><div data-aquila-notice="information" id="review-critical">Important update</div></div></div>'
                    );
                    await probe.evaluate(
                        () =>
                            (window.aquilaWorkspace = {
                                groupNotices: true,
                                noticeSelectors: ['[data-aquila-notice]'],
                                labels: { notices: 'Information' }
                            })
                    );
                    await probe.addScriptTag({
                        content: fs.readFileSync(
                            path.join(__dirname, '../assets/workspace.js'),
                            'utf8'
                        )
                    });
                    await probe.evaluate(() => {
                        document.querySelector('.review-root').remove();
                        document.querySelector('#review-critical').classList.add('notice-error');
                    });
                    await probe.waitForTimeout(250);
                    assert.deepEqual(probeErrors, []);
                    assert.ok(
                        await probe.locator('#wpbody-content > #review-critical').isVisible()
                    );
                    assert.equal(
                        await probe.locator('.aq-notices-panel #review-critical').count(),
                        0
                    );
                } finally {
                    await probe.close();
                }
            }
        );
        for (const removed of ['action', 'menu'])
            await check(
                'Toolbar pins tolerate a removed ' + removed + ' without restoring it',
                async () => {
                    const probe = await context.newPage(),
                        probeErrors = [];
                    probe.on('pageerror', (e) => probeErrors.push(e.message));
                    try {
                        await probe.setContent(
                            '<div id="wpadminbar"><ul id="wp-admin-bar-root-default" style="width:1000px"><li id="wp-admin-bar-aquila-more"><ul class="ab-submenu"><li id="wp-admin-bar-review-action">Action</li></ul></li></ul></div>'
                        );
                        await probe.evaluate(
                            () => (window.aquilaToolbar = { pins: ['review-action'] })
                        );
                        await probe.addScriptTag({
                            content: fs.readFileSync(
                                path.join(__dirname, '../assets/toolbar-pins.js'),
                                'utf8'
                            )
                        });
                        await probe.evaluate((removed) => {
                            document
                                .querySelector(
                                    removed === 'action'
                                        ? '#wp-admin-bar-review-action'
                                        : '#wp-admin-bar-aquila-more'
                                )
                                .remove();
                            window.dispatchEvent(new Event('resize'));
                        }, removed);
                        await probe.waitForTimeout(100);
                        assert.deepEqual(probeErrors, []);
                        assert.equal(await probe.locator('#wp-admin-bar-review-action').count(), 0);
                    } finally {
                        await probe.close();
                    }
                }
            );
        assert.deepEqual(errors, []);
        assert.deepEqual(failedAssets, []);
    } finally {
        fs.writeFileSync(
            path.join(out, 'review-' + engine + '.json'),
            JSON.stringify({ results, errors, failedAssets }, null, 2)
        );
        await browser.close();
    }
    console.log(
        results.filter((r) => r.pass).length +
            '/' +
            results.length +
            ' code-review browser checks passed in ' +
            engine
    );
    assert.ok(results.every((r) => r.pass));
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
