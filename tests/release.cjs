/* Issue-specific release interactions on a disposable installation. */
const browsers = require('playwright');
const assert = require('node:assert/strict');
const { choosePalette } = require('./helpers.cjs');
const fs = require('node:fs');
const path = require('node:path');
const base = process.env.AQUILA_TEST_URL;
const out = process.env.AQUILA_TEST_ARTIFACTS;
const engine = process.env.AQUILA_BROWSER || 'chromium';
if (!base || !out || !process.env.AQUILA_TEST_STORAGE || !process.env.AQUILA_TEST_FIXTURE)
    throw new Error('Use disposable browser fixtures.');
const fixture = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_FIXTURE));
const data = JSON.parse(fs.readFileSync(path.join(out, '.release-data.json')));
(async () => {
    const browser = await browsers[engine].launch();
    const context = await browser.newContext({
        storageState: process.env.AQUILA_TEST_STORAGE,
        ignoreHTTPSErrors: true,
        viewport: { width: 1440, height: 1000 },
        reducedMotion: 'reduce'
    });
    const page = await context.newPage();
    const results = [];
    let errors = [];
    page.on('pageerror', (e) => errors.push(e.message));
    page.on('dialog', (d) => d.accept());
    async function go(route) {
        const r = await page.goto(base + '/wp-admin/' + route, { waitUntil: 'networkidle' });
        assert.ok(r.status() < 400);
    }
    async function save() {
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('form.aq-settings-form [type=submit]').first().click()
        ]);
    }
    async function check(name, run) {
        if (
            process.env.AQUILA_TEST_FILTER &&
            !new RegExp(process.env.AQUILA_TEST_FILTER).test(name)
        )
            return;
        errors = [];
        try {
            await run();
            assert.deepEqual(errors, []);
            results.push({ name, pass: true });
            console.log('PASS: ' + name);
        } catch (e) {
            results.push({ name, pass: false, error: e.stack });
            console.log('FAIL: ' + name + ': ' + e.message);
            await page.screenshot({
                path: path.join(out, engine + '-release-failure-' + results.length + '.png')
            });
        }
    }
    async function pref(mode) {
        await choosePalette(page, base, mode);
        await go('index.php?page=aquilaWorkspace');
    }
    function distance(a, b) {
        return Math.abs(a.y + a.height / 2 - b.y - b.height / 2);
    }
    try {
        await check('Collapse has no border in expanded and folded modes', async () => {
            await go('index.php');
            for (const folded of [false, true]) {
                if (
                    (await page.locator('body').evaluate((e) => e.classList.contains('folded'))) !==
                    folded
                )
                    await page.locator('#collapse-button').evaluate((e) => e.click());
                await page.locator('#collapse-button').scrollIntoViewIfNeeded();
                const styles = await page.locator('#collapse-button').evaluate((e) => {
                    const s = getComputedStyle(e);
                    return { border: s.borderTopWidth, shadow: s.boxShadow };
                });
                assert.equal(styles.border, '0px');
                assert.equal(styles.shadow, 'none');
            }
        });
        for (const mode of ['brand', 'dark'])
            await check('Filled action icon colour and centring in ' + mode, async () => {
                await pref(mode);
                await go('index.php');
                const button = page.locator('.aq-welcome .button-primary').first();
                const icon = button.locator('.dashicons');
                await button.scrollIntoViewIfNeeded();
                const styles = await button.evaluate((e) => ({
                    text: getComputedStyle(e).color,
                    icon: getComputedStyle(e.querySelector('.dashicons')).color,
                    expected: getComputedStyle(e).getPropertyValue('--aq-button-icon').trim()
                }));
                assert.equal(styles.icon, styles.text);
                assert.ok(distance(await button.boundingBox(), await icon.boundingBox()) < 2);
                await button.screenshot({
                    path: path.join(out, engine + '-button-' + mode + '.png')
                });
            });
        await check('Sidebar icon slots and labels align', async () => {
            await go('index.php');
            await page.evaluate(() => document.body.classList.remove('folded'));
            const issues = await page.locator('#adminmenu a.menu-top').evaluateAll((nodes) =>
                nodes.flatMap((a) => {
                    const i = a.querySelector('.wp-menu-image');
                    const n = a.querySelector('.wp-menu-name');
                    if (!i || !n) return [];
                    const ir = i.getBoundingClientRect(),
                        nr = n.getBoundingClientRect(),
                        ar = a.getBoundingClientRect();
                    return Math.abs(ir.y + ir.height / 2 - ar.y - ar.height / 2) > 2 ||
                        Math.abs(nr.y + nr.height / 2 - ar.y - ar.height / 2) > 2
                        ? [{ text: n.textContent, icon: ir.toJSON(), name: nr.toJSON() }]
                        : [];
                })
            );
            assert.deepEqual(issues, []);
        });
        await check('Checkbox and label have the same vertical centre', async () => {
            await go('options-general.php?page=aquilaSettings');
            const row = page.locator('tr').filter({ has: page.locator('#enabled') });
            assert.ok(
                distance(
                    await row.locator('th label').boundingBox(),
                    await row.locator('input[type=checkbox]').boundingBox()
                ) < 2
            );
        });
        await check('Image selection saves, reloads and removes cleanly', async () => {
            await go('options-general.php?page=aquilaSettings&tab=logosettings');
            await page.locator('.aq-upload').first().click();
            const library = page.locator('.media-modal #menu-item-browse');
            if (await library.count()) await library.click();
            const preview = page.locator(
                '.media-modal .attachment[data-id="' + data.attachment + '"]'
            );
            assert.ok(
                (
                    await preview
                        .locator('.thumbnail')
                        .evaluate((e) => getComputedStyle(e).backgroundImage)
                ).includes('linear-gradient')
            );
            await preview.click();
            await page.locator('.media-modal .media-button-select').click();
            assert.equal(await page.locator('#aquila_new_logo').inputValue(), data.image_url);
            await save();
            assert.equal(await page.locator('#aquila_new_logo').inputValue(), data.image_url);
            assert.equal(await page.locator('.aq-brand-full').getAttribute('src'), data.image_url);
            const field = page.locator('.aq-logo-field').first();
            const input = field.locator('input');
            const choose = field.locator('.aq-upload');
            assert.ok(distance(await input.boundingBox(), await choose.boundingBox()) < 2);
            await field.locator('.aq-clear').click();
            await save();
            assert.equal(await page.locator('#aquila_new_logo').inputValue(), '');
        });
        await check(
            'Extra login text defaults off, can be enabled, and remains saved',
            async () => {
                await go('options-general.php?page=aquilaSettings');
                assert.equal(await page.locator('#login_extra').isChecked(), false);
                const anon = await browser.newContext({ ignoreHTTPSErrors: true });
                const login = await anon.newPage();
                try {
                    await login.goto(base + '/wp-login.php');
                    assert.equal(await login.locator('.aq-login-heading').count(), 0);
                    assert.ok(await login.locator('#loginform').isVisible());
                    const title = await page.locator('#login_title').inputValue();
                    await page.locator('#login_extra').check();
                    await save();
                    await login.reload();
                    assert.equal(await login.locator('.aq-login-heading').count(), 1);
                    assert.ok(
                        (await login.locator('.aq-login-heading').innerText()).includes(title)
                    );
                    await page.locator('#login_extra').uncheck();
                    await save();
                    assert.equal(await page.locator('#login_title').inputValue(), title);
                    await login.reload();
                    assert.equal(await login.locator('.aq-login-heading').count(), 0);
                    await login.screenshot({
                        path: path.join(out, engine + '-login-default.png'),
                        fullPage: true
                    });
                } catch (error) {
                    await login.screenshot({ path: path.join(out, engine + '-login-failure.png') });
                    fs.writeFileSync(
                        path.join(out, engine + '-login-failure.json'),
                        JSON.stringify(
                            await login.evaluate(() => ({
                                url: location.href,
                                text: document.body.innerText,
                                fields: Array.from(document.querySelectorAll('input')).map((e) => ({
                                    name: e.name,
                                    type: e.type,
                                    valid: e.validity.valid,
                                    message: e.validationMessage,
                                    length: e.value.length
                                }))
                            })),
                            null,
                            2
                        )
                    );
                    throw error;
                } finally {
                    await anon.close();
                }
            }
        );
        await check('Stale settings form cannot overwrite a newer save', async () => {
            await go('options-general.php?page=aquilaSettings');
            const stale = await context.newPage();
            stale.on('dialog', (d) => d.accept());
            try {
                await stale.goto(base + '/wp-admin/options-general.php?page=aquilaSettings', {
                    waitUntil: 'networkidle'
                });
                await page.locator('#welcome_title').fill('Latest release test heading');
                await save();
                await stale.locator('#welcome_title').fill('Stale heading');
                await Promise.all([
                    stale.waitForNavigation(),
                    stale.locator('form.aq-settings-form [type=submit]').first().click()
                ]);
                assert.ok(
                    (await stale.locator('body').innerText()).includes(
                        'Settings changed since this form was opened'
                    )
                );
                await go('options-general.php?page=aquilaSettings');
                assert.equal(
                    await page.locator('#welcome_title').inputValue(),
                    'Latest release test heading'
                );
            } finally {
                await stale.close();
            }
        });
        await check('Toolbar Hide and More retain remaining actions', async () => {
            await context.setExtraHTTPHeaders({
                'X-Aquila-Test': fixture.token,
                'X-Aquila-Case': 'workspace'
            });
            await go('index.php');
            await go('index.php?page=aquilaWorkspace');
            await page.locator('[name="prefs[toolbar_custom]"][type=checkbox]').check();
            await page.locator('#aq-toolbar-hidden input[value="aquila-demo-a"]').check();
            await page.locator('#aq-toolbar-more input[value="new-content"]').check();
            await save();
            await go('index.php');
            assert.equal(await page.locator('#wp-admin-bar-aquila-demo-a').count(), 0);
            assert.equal(await page.locator('#wp-admin-bar-aquila-demo-b').count(), 1);
            assert.equal(
                await page.locator('#wp-admin-bar-aquila-more #wp-admin-bar-new-content').count(),
                1
            );
            assert.equal(await page.locator('#wp-admin-bar-my-account').count(), 1);
            await context.setExtraHTTPHeaders({});
        });
        await check('Classic Editor pencil and Link options opens a usable dialog', async () => {
            await context.setExtraHTTPHeaders({
                'X-Aquila-Test': fixture.token,
                'X-Aquila-Case': 'classic'
            });
            await go('post.php?post=' + data.post + '&action=edit');
            await page.waitForFunction(() => window.tinymce?.get('content')?.initialized);
            await page.locator('#post-format-video').check();
            await page.evaluate(() => {
                const e = tinymce.get('content');
                e.setContent('<p><a href="https://example.test/old">Release link</a></p>');
                e.focus();
                e.selection.select(e.dom.select('a')[0]);
                e.nodeChanged();
            });
            const pencil = page.locator('.mce-btn[aria-label="Edit"]:visible button').first();
            if (await pencil.isVisible()) await pencil.click();
            else await page.evaluate(() => tinymce.get('content').execCommand('WP_Link'));
            const gear = page.locator('.mce-btn[aria-label="Link options"]:visible button');
            await gear.click();
            await page.locator('#wp-link-wrap').waitFor({ state: 'visible' });
            const modal = await page.locator('#wp-link-wrap').boundingBox();
            assert.ok(modal.x >= 0 && modal.y >= 0);
            await page.locator('#wp-link-url').fill('https://example.test/updated');
            await page.locator('#wp-link-submit').click();
            await page.waitForFunction(() => !window.wpLink.modalOpen);
            await page.evaluate(() => tinymce.triggerSave());
            assert.ok(
                (await page.locator('#content').inputValue()).includes(
                    'https://example.test/updated'
                )
            );
            await Promise.all([page.waitForNavigation(), page.locator('#publish').click()]);
            await page.waitForFunction(() => window.tinymce?.get('content')?.initialized);
            assert.ok(
                (await page.locator('#content').inputValue()).includes(
                    'https://example.test/updated'
                )
            );
            assert.equal(await page.locator('#post-format-video').isChecked(), true);
            await context.setExtraHTTPHeaders({});
        });
        await check('Real valid-token reset completes and new password logs in', async () => {
            const anon = await browser.newContext({
                ignoreHTTPSErrors: true,
                reducedMotion: 'reduce'
            });
            const login = await anon.newPage();
            const password = 'Aquila-Disposable-Password-42!';
            try {
                await login.goto(
                    base +
                        '/wp-login.php?action=rp&key=' +
                        encodeURIComponent(data.reset_key) +
                        '&login=' +
                        encodeURIComponent(data.reset_user),
                    { waitUntil: 'networkidle' }
                );
                await login.locator('#pass1').fill(password);
                const repeat = login.locator('#pass2');
                if (await repeat.isVisible()) await repeat.fill(password);
                await Promise.all([
                    login.waitForNavigation({ waitUntil: 'domcontentloaded' }),
                    login.locator('#wp-submit').click()
                ]);
                await login.waitForLoadState('networkidle');
                assert.ok(/password has been reset/i.test(await login.locator('body').innerText()));
                await login.goto(base + '/wp-login.php', { waitUntil: 'networkidle' });
                await login.locator('#user_login').fill(data.reset_user);
                await login.locator('#user_pass').fill(password);
                await Promise.all([
                    login.waitForNavigation({ waitUntil: 'domcontentloaded' }),
                    login.locator('#wp-submit').click()
                ]);
                // WooCommerce may send Subscribers to My Account; verify the actual authenticated identity.
                const nonceResponse = await anon.request.get(
                    base + '/wp-admin/admin-ajax.php?action=rest-nonce'
                );
                const nonce = await nonceResponse.text();
                const me = await anon.request.get(base + '/?rest_route=/wp/v2/users/me', {
                    headers: { 'X-WP-Nonce': nonce }
                });
                assert.equal(me.status(), 200);
                assert.equal((await me.json()).slug, data.reset_user);
            } catch (error) {
                await login.screenshot({
                    path: path.join(out, engine + '-authentication-failure.png')
                });
                fs.writeFileSync(
                    path.join(out, engine + '-authentication-failure.json'),
                    JSON.stringify(
                        await login.evaluate(() => ({
                            url: location.href,
                            text: document.body.innerText,
                            fields: Array.from(document.querySelectorAll('input')).map((e) => ({
                                name: e.name,
                                type: e.type,
                                valid: e.validity.valid,
                                message: e.validationMessage,
                                length: e.value.length
                            }))
                        })),
                        null,
                        2
                    )
                );
                throw error;
            } finally {
                await anon.close();
            }
        });
        await check('Anonymous frontend adds no Aquila toolbar or assets', async () => {
            const anon = await browser.newContext({ ignoreHTTPSErrors: true });
            try {
                const p = await anon.newPage();
                for (let i = 0; i < 2; i++) {
                    await p.goto(base + '/');
                    assert.equal(
                        await p
                            .locator(
                                '#wpadminbar,#aq-toolbar-toggle,[id^="aquila-"][rel=stylesheet],script[src*="aquila-admin-theme/assets"]'
                            )
                            .count(),
                        0
                    );
                }
            } finally {
                await anon.close();
            }
        });
        await check('Opt-in frontend panel is scoped and remains private', async () => {
            await context.setExtraHTTPHeaders({
                'X-Aquila-Test': fixture.token,
                'X-Aquila-Case': 'front-panel'
            });
            await page.goto(base + '/');
            assert.ok(await page.locator('.aquila-admin-panel').isVisible());
            assert.equal(await page.locator('#aquila-frontend-panel-css').count(), 1);
            assert.equal(await page.locator('body.aquila-admin').count(), 0);
            await context.setExtraHTTPHeaders({});
        });
        await check('Native recovery view remains usable', async () => {
            await go('options-general.php?page=aquilaSettings&aquila_native=1');
            assert.equal(await page.locator('body.aquila-admin').count(), 0);
            assert.ok(await page.locator('#enabled').isVisible());
        });
    } finally {
        fs.writeFileSync(
            path.join(out, 'release-' + engine + '.json'),
            JSON.stringify(results, null, 2)
        );
        await browser.close();
    }
    const failed = results.filter((r) => !r.pass);
    console.log(results.length + ' release checks; ' + failed.length + ' failed.');
    if (failed.length) process.exitCode = 1;
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
