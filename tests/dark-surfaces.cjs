/* Real core/plugin/theme markup: test the painted foreground against its actual surface. */
const assert = require('node:assert/strict');
const path = require('node:path');
const fs = require('node:fs');
const { session, writeResults } = require('./helpers.cjs');
(async () => {
    const { browser, context, page, base, fixture, out, errors } = await session();
    const results = [],
        failedAssets = [],
        runtimeDetails = [];
    await context.addInitScript(() => {
        window.addEventListener('unhandledrejection', (event) => {
            const reason = event.reason || {};
            console.error(
                'AQUILA_RUNTIME ' +
                    JSON.stringify({
                        code: reason.code,
                        message: reason.message,
                        stack: reason.stack
                    })
            );
        });
    });
    page.on('console', (message) => {
        if (message.text().startsWith('AQUILA_RUNTIME ')) runtimeDetails.push(message.text());
    });
    page.on('pageerror', (error) =>
        runtimeDetails.push({ message: error.message, stack: error.stack })
    );
    await context.route('**/*', (route) =>
        new URL(route.request().url()).origin === new URL(base).origin
            ? route.continue()
            : route.abort()
    );
    page.on('response', (response) => {
        if (response.url().includes('/aquila-admin-theme/assets/') && response.status() >= 400)
            failedAssets.push(response.status() + ' ' + response.url());
    });
    async function check(name, run) {
        try {
            await run();
            results.push({ name, pass: true });
            console.log('PASS: ' + name);
        } catch (error) {
            results.push({ name, pass: false, error: error.stack });
            console.log('FAIL: ' + name + ': ' + error.message);
            await page.screenshot({
                path: path.join(out, 'failure-' + results.length + '.png'),
                fullPage: true
            });
        }
    }
    async function open(mode, preset, rtl = false, width = 1440) {
        await context.setExtraHTTPHeaders({
            'X-Aquila-Test': fixture.token,
            'X-Aquila-Case': 'dark-surfaces-' + mode + '-' + preset + (rtl ? '-rtl' : '')
        });
        await page.setViewportSize({ width, height: 1000 });
        const user = page.waitForResponse(
            (response) => decodeURIComponent(response.url()).includes('/wp/v2/users/me'),
            { timeout: 90000 }
        );
        await page.goto(base + '/wp-admin/plugins.php', {
            waitUntil: 'domcontentloaded',
            timeout: 90000
        });
        await page.locator('.plugins tbody tr').first().waitFor({ state: 'visible' });
        await page.locator('#wf-onboarding-plugin-header-content').waitFor({ state: 'visible' });
        // All relevant CSS is blocking and local; do not wait on unrelated telemetry/background queues.
        await page.evaluate(() => document.fonts.ready);
        const response = await user;
        assert.equal(
            response.status(),
            200,
            'Native command-palette user lookup must finish before navigating again.'
        );
        await response.finished();
    }
    const contrast = (selectors, threshold = 4.5, visibleOnly = false) =>
        require('./contrast.cjs')(page, selectors, threshold, visibleOnly);
    const table = [
        '.plugins tbody tr.inactive .plugin-title strong',
        '.plugins tbody tr.active .plugin-title strong',
        '.plugins tbody .plugin-description p',
        '.plugins tbody .plugin-version-author-uri',
        '.plugins tbody .plugin-version-author-uri a',
        '.plugins tbody .row-actions a',
        '.plugins tbody .column-auto-updates a',
        '.plugins thead th',
        '.plugins tfoot th',
        '.plugins .plugin-update-tr .update-message p',
        '.plugins .plugin-update-tr .update-message a',
        '.subsubsub a .count',
        '#footer-left',
        '#footer-upgrade'
    ];
    const publicOnly = process.env.AQUILA_PUBLIC_SURFACES === '1';
    const notices = [
        ...(publicOnly ? [] : ['.us-core-notice h2', '.us-core-notice a']),
        '.akismet-activate__description',
        '#duplicate-post-notice h1',
        '#duplicate-post-notice p',
        '#duplicate-post-notice a',
        '#wf-onboarding-banner > li:first-child',
        '#wf-onboarding-banner .wf-onboarding-btn',
        '#wf-onboarding-plugin-header-title',
        '#wf-onboarding-plugin-header-content p',
        '#wf-onboarding-plugin-header-content .wf-btn-primary',
        '#wf-onboarding-plugin-header-content .wf-onboarding-install-type-existing'
    ];
    try {
        const presets = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_PALETTES, 'utf8'));
        assert.equal(Object.keys(presets).length, 20);
        await open('brand', 'midnight');
        for (const [preset, css] of Object.entries(presets)) {
            // Use CSS emitted by the real PHP palette resolver on the actual vendor/core DOM.
            await page.evaluate((css) => {
                document.documentElement.style.cssText = css;
            }, css);
            await check(
                preset +
                    ': native plugin rows, metadata, filters and table footers remain readable',
                () => contrast(table)
            );
            await check(
                preset +
                    ': ' +
                    (publicOnly ? 'public plugin' : 'real Zephyr and plugin') +
                    ' notices remain readable',
                () => contrast(notices)
            );
            await check(
                preset + ': native control surface and caret follow the effective palette',
                async () => {
                    const scheme = await page
                        .locator('html')
                        .evaluate((e) => getComputedStyle(e).colorScheme);
                    assert.equal(
                        scheme,
                        [
                            'dark',
                            'midnight',
                            'deep-ocean',
                            'pine',
                            'burgundy',
                            'aubergine',
                            'graphite'
                        ].includes(preset)
                            ? 'dark'
                            : 'light'
                    );
                    await contrast(['#wf-onboarding-plugin-header-dismiss'], 3);
                    const select = page.locator('#bulk-action-selector-top');
                    assert.equal(
                        await select.evaluate((e) => getComputedStyle(e).backgroundImage),
                        'none'
                    );
                    assert.equal(
                        await select.evaluate((e) => getComputedStyle(e).appearance),
                        'auto'
                    );
                    const box = await select.boundingBox();
                    assert.ok(box.height >= 32);
                }
            );
        }
        for (const mode of ['dark', 'system']) {
            await page.emulateMedia({ colorScheme: 'dark' });
            await open(mode, 'midnight');
            await check(
                mode + ': dedicated dark/system mode follows the same foreground and surface rules',
                async () => {
                    await contrast(table);
                    await contrast(notices);
                }
            );
        }
        for (const width of [1440, 390, 320])
            for (const rtl of [false, true]) {
                await open('brand', 'midnight', rtl, width);
                await check(
                    (rtl ? 'RTL' : 'LTR') +
                        ' ' +
                        width +
                        ': notices and native controls fit without clipping',
                    async () => {
                        assert.ok(
                            await page.evaluate(
                                () => document.documentElement.scrollWidth <= innerWidth + 1
                            )
                        );
                        for (const selector of [
                            ...(publicOnly ? [] : ['.us-core-notice']),
                            '.akismet-activate',
                            '#duplicate-post-notice',
                            '#wf-onboarding-banner',
                            '#wf-onboarding-plugin-header'
                        ]) {
                            const b = await page.locator(selector).boundingBox();
                            assert.ok(
                                b && b.x >= -1 && b.x + b.width <= width + 1,
                                selector + ' ' + JSON.stringify(b)
                            );
                        }
                        await contrast(notices, 4.5, true);
                        await page.screenshot({
                            path: path.join(out, (rtl ? 'rtl' : 'ltr') + '-' + width + '.png'),
                            fullPage: true
                        });
                    }
                );
            }
        await open('brand', 'midnight');
        await check(
            'Plugin selection and bulk-action controls retain native state and keyboard behaviour',
            async () => {
                const checkbox = page.locator('input[name="checked[]"][value="hello.php"]');
                await checkbox.focus();
                await checkbox.press('Space');
                assert.ok(await checkbox.isChecked());
                await checkbox.press('Space');
                assert.ok(!(await checkbox.isChecked()));
                await page.locator('#bulk-action-selector-top').selectOption('activate-selected');
                assert.equal(
                    await page.locator('#bulk-action-selector-top').inputValue(),
                    'activate-selected'
                );
                assert.ok(await page.locator('#doaction').isEnabled());
            }
        );
        await check(
            'The actual Duplicate Post and Wordfence dismiss handlers still work',
            async () => {
                await page.locator('#duplicate-post-notice .notice-dismiss').click();
                await page.locator('#duplicate-post-notice').waitFor({ state: 'hidden' });
                await page.locator('#wf-onboarding-plugin-header-dismiss').click();
                await page.locator('#wf-onboarding-plugin-header').waitFor({ state: 'hidden' });
            }
        );
        assert.deepEqual(failedAssets, []);
        assert.deepEqual(errors, []);
    } finally {
        writeResults(out, 'dark-surfaces', results);
        writeResults(out, 'dark-surfaces-runtime', { errors, failedAssets, runtimeDetails });
        await browser.close();
    }
    assert.ok(results.every((r) => r.pass));
    console.log(results.length + ' real dark-surface checks passed.');
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
