/* Actual WordPress pointer widget and Admin Menu Editor's legacy updated notice. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { session, writeResults } = require('./helpers.cjs');
const contrast = require('./contrast.cjs');
(async () => {
    const { browser, context, page, base, fixture, out, errors } = await session();
    const results = [];
    async function check(name, run) {
        await run();
        results.push({ name, pass: true });
        console.log('PASS: ' + name);
    }
    await context.route('**/*', (route) =>
        new URL(route.request().url()).origin === new URL(base).origin
            ? route.continue()
            : route.abort()
    );
    await context.setExtraHTTPHeaders({
        'X-Aquila-Test': fixture.token,
        'X-Aquila-Case': 'dark-surfaces-brand-midnight'
    });
    try {
        const user = page.waitForResponse(
            (r) => decodeURIComponent(r.url()).includes('/wp/v2/users/me'),
            { timeout: 90000 }
        );
        await page.goto(base + '/wp-admin/plugins.php', {
            waitUntil: 'domcontentloaded',
            timeout: 90000
        });
        await page.locator('.wp-pointer-content').waitFor({ state: 'visible' });
        await page.locator('#ame-plugin-menu-notice').waitFor({ state: 'visible' });
        const response = await user;
        assert.equal(response.status(), 200);
        await response.finished();
        const presets = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_PALETTES, 'utf8'));
        for (const [id, css] of Object.entries(presets)) {
            await page.evaluate((css) => {
                document.documentElement.style.cssText = css;
            }, css);
            await check(
                id + ': pointer body/header/links and legacy notice text remain readable',
                async () => {
                    await contrast(page, [
                        '.wp-pointer-content h3',
                        '.wp-pointer-content p',
                        '.wp-pointer-content p a',
                        '.wp-pointer-buttons a.close',
                        '#ame-plugin-menu-notice p',
                        '#ame-plugin-menu-notice a'
                    ]);
                    const icons = await page.locator('.wp-pointer-content h3').evaluate((e) => {
                        const a = getComputedStyle(e, '::before'),
                            b = getComputedStyle(e);
                        return [a.color, a.backgroundColor, b.backgroundColor, b.color];
                    });
                    assert.equal(icons[0], icons[2]);
                    assert.equal(icons[1], icons[3]);
                }
            );
        }
        await page.evaluate((css) => {
            document.documentElement.style.cssText = css;
        }, presets.midnight);
        for (const [edge, side, role] of [
            ['top', 'Bottom', '--aq-primary'],
            ['bottom', 'Top', '--aq-surface'],
            ['left', 'Right', '--aq-surface'],
            ['right', 'Left', '--aq-surface']
        ]) {
            await check(edge + ': pointer arrow matches its owning surface', async () => {
                await page.evaluate((edge) => {
                    window
                        .jQuery('#menu-settings .wp-has-submenu')
                        .pointer('option', 'position', { edge, align: 'center' });
                }, edge);
                const colours = await page.locator('.wp-pointer-arrow-inner').evaluate(
                    (e, { side, role }) => {
                        const probe = document.createElement('span');
                        probe.style.color = 'var(' + role + ')';
                        document.body.append(probe);
                        const pair = [
                            getComputedStyle(e)['border' + side + 'Color'],
                            getComputedStyle(probe).color
                        ];
                        probe.remove();
                        return pair;
                    },
                    { side, role }
                );
                assert.equal(colours[0], colours[1]);
            });
        }
        await check('Core keeps pointers hidden at mobile widths', async () => {
            await page.setViewportSize({ width: 390, height: 844 });
            assert.ok(await page.locator('.wp-pointer').isHidden());
            await page.setViewportSize({ width: 1440, height: 1000 });
        });
        await page.evaluate(() => {
            document.querySelector('#menu-settings').scrollIntoView();
            window
                .jQuery('#menu-settings .wp-has-submenu')
                .pointer('option', 'position', { edge: 'left', align: 'center' });
        });
        await page.screenshot({
            path: path.join(out, 'pointer-and-menu-notice.png'),
            fullPage: true
        });
        await check('Pointer dismiss uses its actual keyboard/AJAX handler', async () => {
            const dismissed = page.waitForResponse(
                (r) =>
                    r.url().includes('admin-ajax.php') &&
                    (r.request().postData() || '').includes('dismiss-wp-pointer')
            );
            await page.locator('.wp-pointer-buttons a.close').focus();
            await page.locator('.wp-pointer-buttons a.close').press('Enter');
            const r = await dismissed;
            assert.equal(r.status(), 200);
            await r.finished();
            assert.ok(await page.locator('.wp-pointer').isHidden());
        });
        await check('Menu Editor tip keeps its actual hide-message link', async () => {
            const target = await page.locator('#ame-hide-plugin-menu-notice').getAttribute('href');
            assert.equal(new URL(target, base).searchParams.get('ame-plugin-menu-notice'), 'hide');
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle', timeout: 90000 }),
                page.locator('#ame-hide-plugin-menu-notice').click()
            ]);
            assert.equal(await page.locator('#ame-plugin-menu-notice').count(), 0);
        });
        assert.deepEqual(errors, []);
    } finally {
        writeResults(out, 'dark-notices', results);
        writeResults(out, 'dark-notices-runtime', errors);
        await browser.close();
    }
    console.log(results.length + ' real pointer and legacy-notice checks passed.');
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
