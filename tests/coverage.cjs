/* Read-only cross-screen/edge-case checks. Request fixtures must be installed on a local test site. */
const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const base = process.env.AQUILA_TEST_URL;
if (!base || !process.env.AQUILA_TEST_STORAGE || !process.env.AQUILA_TEST_FIXTURE)
    throw new Error(
        'Provide AQUILA_TEST_URL, AQUILA_TEST_STORAGE and AQUILA_TEST_FIXTURE for a local site.'
    );
const fixture = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_FIXTURE, 'utf8'));
const artifacts = process.env.AQUILA_TEST_ARTIFACTS || path.join(__dirname, 'artifacts');
fs.mkdirSync(artifacts, { recursive: true });
const routes = [
    ['dashboard', 'index.php'],
    ['posts', 'edit.php'],
    ['pages', 'edit.php?post_type=page'],
    ['media', 'upload.php'],
    ['menus', 'nav-menus.php'],
    ['widgets', 'widgets.php'],
    ['uploads', 'media-new.php'],
    ['updates', 'update-core.php'],
    ['import', 'import.php'],
    ['export', 'export.php'],
    ['new-user', 'user-new.php'],
    ['writing', 'options-writing.php'],
    ['media-settings', 'options-media.php'],
    ['privacy', 'options-privacy.php'],
    ['comments', 'edit-comments.php'],
    ['plugins', 'plugins.php'],
    ['plugin-install', 'plugin-install.php'],
    ['themes', 'themes.php'],
    ['users', 'users.php'],
    ['profile', 'profile.php'],
    ['tools', 'tools.php'],
    ['health', 'site-health.php'],
    ['general', 'options-general.php'],
    ['reading', 'options-reading.php'],
    ['discussion', 'options-discussion.php'],
    ['permalinks', 'options-permalink.php'],
    ['categories', 'edit-tags.php?taxonomy=category'],
    ['products', 'edit.php?post_type=product'],
    ['orders', 'admin.php?page=wc-orders'],
    ['woo-settings', 'admin.php?page=wc-settings'],
    ['analytics', 'admin.php?page=wc-admin&path=/analytics/overview'],
    ['editor-access', 'options-general.php?page=editorMenuWidgetAccess'],
    ['aquila', 'options-general.php?page=aquilaSettings']
];
(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({
        ignoreHTTPSErrors: true,
        storageState: process.env.AQUILA_TEST_STORAGE,
        viewport: { width: 1440, height: 1000 }
    });
    const page = await context.newPage();
    page.on('dialog', (dialog) => dialog.accept());
    let errors = [];
    page.on('pageerror', (error) => errors.push(error.message));
    const results = [];
    async function check(name, run) {
        if (
            process.env.AQUILA_TEST_FILTER &&
            !new RegExp(process.env.AQUILA_TEST_FILTER).test(name)
        )
            return;
        errors = [];
        try {
            await run();
            assert.deepEqual(errors, [], 'Uncaught page errors');
            results.push({ name, pass: true });
            if (results.length % 10 === 0)
                console.log(`${results.length} coverage checks completed.`);
        } catch (error) {
            results.push({ name, pass: false, error: error.message });
            console.log('FAIL: ' + name + ': ' + error.message);
        }
    }
    async function go(url) {
        const response = await page.goto(url.startsWith('http') ? url : base + '/wp-admin/' + url, {
            waitUntil: 'domcontentloaded'
        });
        assert.ok(response.status() < 400, `HTTP ${response.status()} for ${url}`);
        await page.waitForTimeout(120);
        assert.equal(
            await page
                .locator('body')
                .innerText()
                .then((text) =>
                    /Fatal error:|Warning:.*aquila-admin-theme|Notice:.*aquila-admin-theme/.test(
                        text
                    )
                ),
            false,
            'PHP runtime output'
        );
    }
    async function fits() {
        await page.waitForFunction(
            () => document.documentElement.scrollWidth <= innerWidth + 1,
            null,
            { timeout: 3000 }
        );
    }
    async function variant(name) {
        await context.setExtraHTTPHeaders({
            'X-Aquila-Test': fixture.token,
            'X-Aquila-Case': name
        });
    }
    try {
        for (const width of [1440, 390]) {
            await page.setViewportSize({ width, height: 1000 });
            for (const [name, url] of routes) {
                await check(`${name} at ${width}px`, async () => {
                    await go(url);
                    await fits();
                    assert.equal(
                        await page
                            .locator('body')
                            .evaluate((el) => el.classList.contains('aquila-admin')),
                        true
                    );
                    assert.equal(
                        await page
                            .locator('#wpadminbar')
                            .evaluate((el) => el.getBoundingClientRect().top),
                        0
                    );
                    if (
                        [
                            'posts',
                            'general',
                            'media',
                            'plugins',
                            'analytics',
                            'woo-settings'
                        ].includes(name)
                    )
                        await page.screenshot({
                            path: path.join(artifacts, `${name}-${width}.png`)
                        });
                });
            }
        }
        await page.setViewportSize({ width: 1440, height: 1000 });
        await check('Quick Edit and list filters remain usable', async () => {
            await go('edit.php');
            await page.locator('#post-1').hover();
            await page.locator('#post-1 .editinline').click();
            await page.locator('#edit-1').waitFor({ state: 'visible' });
            assert.equal(
                await page.locator('#edit-1 input[name="post_title"]').inputValue(),
                'Hello world!'
            );
            await page.locator('#edit-1 .cancel').click();
            await page.locator('#edit-1').waitFor({ state: 'hidden' });
            await page.locator('#post-search-input').fill('Hello');
            await Promise.all([page.waitForNavigation(), page.locator('#search-submit').click()]);
            assert.equal(await page.locator('#post-1').count(), 1);
        });
        await check('Media modal and keyboard dismissal', async () => {
            await go('options-general.php?page=aquilaSettings&tab=logosettings');
            await page.locator('.aq-upload').first().click();
            await page.locator('.media-modal').waitFor({ state: 'visible' });
            assert.equal(
                await page
                    .locator('.media-modal-content')
                    .evaluate((el) => getComputedStyle(el).borderRadius),
                '14px'
            );
            await page.keyboard.press('Escape');
            await page.locator('.media-modal').waitFor({ state: 'hidden' });
        });
        await check('Customizer controls are themed without styling preview content', async () => {
            await go('customize.php');
            assert.equal(await page.locator('#aquila-customizer-css').count(), 1);
            await page.locator('#customize-controls').waitFor({ state: 'visible' });
            await fits();
        });
        for (const name of [
            'malformed',
            'woo-failure',
            'woo-large',
            'no-woo',
            'dark',
            'compact',
            'rtl'
        ]) {
            await variant(name);
            for (const width of [1440, 390]) {
                await page.setViewportSize({ width, height: 1000 });
                await check(`${name} dashboard at ${width}px`, async () => {
                    await go('index.php');
                    await fits();
                    assert.equal(await page.locator('.aq-dashboard').count(), 1);
                    if (name === 'woo-failure')
                        assert.match(
                            await page.locator('.aq-commerce').innerText(),
                            /temporarily unavailable/
                        );
                    if (name === 'woo-large')
                        assert.match(
                            await page.locator('.aq-commerce').innerText(),
                            /complete revenue totals/
                        );
                    if (name === 'no-woo')
                        assert.equal(await page.locator('.aq-commerce').count(), 0);
                    if (name === 'malformed')
                        assert.equal(
                            await page.evaluate(() =>
                                getComputedStyle(document.documentElement)
                                    .getPropertyValue('--aq-menu-width')
                                    .trim()
                            ),
                            '232px'
                        );
                    if (name === 'rtl')
                        assert.equal(
                            await page
                                .locator('body')
                                .evaluate((el) => getComputedStyle(el).direction),
                            'rtl'
                        );
                    if (['dark', 'rtl'].includes(name))
                        await page.screenshot({
                            path: path.join(artifacts, `${name}-${width}.png`)
                        });
                });
            }
        }
        await variant('dark');
        await page.setViewportSize({ width: 1440, height: 1000 });
        for (const url of [
            'edit.php',
            'options-general.php',
            'upload.php',
            'admin.php?page=wc-settings',
            'admin.php?page=wc-admin&path=/analytics/overview'
        ]) {
            await check('Custom palette on ' + url, async () => {
                await go(url);
                await fits();
                const target =
                    url === 'edit.php'
                        ? '.wp-list-table'
                        : url === 'upload.php'
                          ? '.media-frame-content'
                          : url.includes('wc-settings')
                            ? '#mainform'
                            : url.includes('wc-admin')
                              ? '.woocommerce-summary__item'
                              : '.wrap>form';
                await page.waitForFunction(
                    (selector) => {
                        const element = document.querySelector(selector);
                        return (
                            element &&
                            getComputedStyle(element).backgroundColor === 'rgb(36, 42, 59)'
                        );
                    },
                    target,
                    { timeout: 5000 }
                );
            });
        }
        await variant('broken-logo');
        await check('Broken logo URLs fall back to native WordPress icons', async () => {
            await go('index.php');
            await page.waitForFunction(
                () => document.querySelectorAll('.aq-brand img, img.aq-toolbar-logo').length === 0
            );
            assert.equal(await page.locator('.aq-brand .dashicons-wordpress').count(), 2);
            assert.equal(await page.locator('#wp-admin-bar-wp-logo').count(), 0);
        });
        await variant('classic');
        await check('Classic editor keeps its native controls', async () => {
            await go('post.php?post=1&action=edit');
            assert.equal(await page.locator('#poststuff').isVisible(), true);
            assert.equal(await page.locator('#title').isVisible(), true);
            await fits();
        });
        await variant('disabled');
        await check('Disabled theme retains a usable recovery form', async () => {
            await go('options-general.php?page=aquilaSettings');
            assert.equal(await page.locator('#aquila-admin-css').count(), 0);
            assert.equal(await page.locator('#aquila-toolbar-css').count(), 0);
            assert.equal(await page.locator('.aq-settings-form').isVisible(), true);
        });
        await variant('block');
        await check('Block editor chrome keeps native layout', async () => {
            await go('post.php?post=1&action=edit');
            await page.locator('.interface-interface-skeleton').waitFor();
            assert.equal(
                await page.evaluate(() => {
                    const t = document.querySelector('#wpadminbar'),
                        e = document.querySelector('.interface-interface-skeleton');
                    return (
                        getComputedStyle(t).display === 'none' ||
                        e.getBoundingClientRect().top >= t.getBoundingClientRect().bottom - 1
                    );
                }),
                true
            );
            await page.screenshot({ path: path.join(artifacts, 'editor.png') });
        });
        await variant('');
        await check('Public toolbar uses the same palette and reserves space', async () => {
            await go(base + '/');
            assert.equal(
                await page
                    .locator('#wpadminbar')
                    .evaluate((el) => getComputedStyle(el).backgroundColor),
                'rgb(255, 255, 255)'
            );
            assert.equal(
                await page.evaluate(() => getComputedStyle(document.documentElement).marginTop),
                '64px'
            );
            assert.equal(
                await page
                    .locator('#wp-admin-bar-new-content .ab-label')
                    .evaluate((el) => getComputedStyle(el).color),
                'rgb(36, 38, 62)'
            );
            assert.equal(
                await page
                    .locator('#adminbarsearch')
                    .evaluate((el) => getComputedStyle(el, '::before').color),
                'rgb(36, 38, 62)'
            );
            await page.locator('#wp-admin-bar-my-account').hover();
            await page.screenshot({ path: path.join(artifacts, 'toolbar-public.png') });
        });
        await variant('collapsed');
        await check('Collapsed toolbar opens, reserves space, and closes with Escape', async () => {
            await go(base + '/');
            assert.equal(await page.locator('#wpadminbar').isVisible(), false);
            assert.equal(
                await page.evaluate(() => getComputedStyle(document.documentElement).marginTop),
                '0px'
            );
            await page.locator('#aq-toolbar-toggle').click();
            assert.equal(await page.locator('#wpadminbar').isVisible(), true);
            assert.equal(
                await page.evaluate(() => getComputedStyle(document.documentElement).marginTop),
                '64px'
            );
            await page.locator('#wp-admin-bar-site-name>.ab-item').focus();
            await page.keyboard.press('Escape');
            assert.equal(await page.locator('#wpadminbar').isVisible(), false);
        });
        await check('Toolbar and admin remain usable without JavaScript', async () => {
            const nojs = await browser.newContext({
                ignoreHTTPSErrors: true,
                javaScriptEnabled: false,
                storageState: process.env.AQUILA_TEST_STORAGE,
                extraHTTPHeaders: { 'X-Aquila-Test': fixture.token, 'X-Aquila-Case': 'collapsed' }
            });
            const np = await nojs.newPage();
            await np.goto(base + '/');
            assert.equal(await np.locator('#wpadminbar').isVisible(), true);
            assert.equal(await np.locator('#aq-toolbar-toggle').isVisible(), false);
            assert.equal(
                await np.evaluate(() => getComputedStyle(document.documentElement).marginTop),
                '64px'
            );
            await np.goto(base + '/wp-admin/edit.php');
            assert.equal(await np.locator('.wp-list-table').isVisible(), true);
            await nojs.close();
        });
        // Public login states use a separate unauthenticated browser context.
        const login = await browser.newContext({
            ignoreHTTPSErrors: true,
            viewport: { width: 390, height: 850 }
        });
        const lp = await login.newPage();
        for (const [name, query] of [
            ['login', ''],
            ['lost-password', '?action=lostpassword'],
            ['invalid-reset', '?action=rp&key=invalid&login=admin'],
            ['registration', '?action=register'],
            ['interim', '?interim-login=1']
        ]) {
            await check('Login screen: ' + name, async () => {
                await lp.goto(base + '/wp-login.php' + query);
                assert.equal(await lp.locator('#aquila-login-css').count(), 1);
                assert.equal(
                    await lp.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1),
                    true
                );
                assert.equal(await lp.locator('form').first().isVisible(), true);
                await lp.screenshot({ path: path.join(artifacts, name + '.png') });
            });
        }
        await check('Invalid login shows a styled, usable error', async () => {
            await lp.goto(base + '/wp-login.php');
            await lp.locator('#user_login').fill('aquila-unknown-user-for-testing');
            await lp.locator('#user_pass').fill('not-a-real-password');
            await Promise.all([lp.waitForNavigation(), lp.locator('#wp-submit').click()]);
            assert.equal(await lp.locator('#login_error').isVisible(), true);
            assert.equal(await lp.locator('#wp-submit').isEnabled(), true);
        });
        await login.setExtraHTTPHeaders({
            'X-Aquila-Test': fixture.token,
            'X-Aquila-Case': 'login-off'
        });
        await check('Legacy login styling opt-out remains intact', async () => {
            await lp.goto(base + '/wp-login.php');
            assert.equal(await lp.locator('#aquila-login-css').count(), 0);
            assert.equal(await lp.locator('.aq-login-heading').count(), 0);
        });
        await login.close();
        for (const [role, user] of Object.entries(fixture.users)) {
            await check(role + ' retains appropriate admin permissions', async () => {
                const uc = await browser.newContext({ ignoreHTTPSErrors: true });
                const cookies = [
                    {
                        name: user.cookie_name,
                        value: user.cookie,
                        domain: new URL(base).hostname,
                        path: '/',
                        secure: true,
                        httpOnly: true
                    }
                ];
                if (user.logged_in_name)
                    cookies.push({
                        name: user.logged_in_name,
                        value: user.logged_in_cookie,
                        domain: new URL(base).hostname,
                        path: '/',
                        secure: true,
                        httpOnly: true
                    });
                await uc.addCookies(cookies);
                const up = await uc.newPage();
                await up.goto(base + '/wp-admin/');
                if (role === 'editor') assert.equal(await up.locator('.aq-dashboard').count(), 1);
                else assert.match(up.url(), /my-account|profile.php|wp-admin/);
                assert.equal(await up.locator('.aq-commerce').count(), 0);
                assert.equal(
                    await up.locator('.aq-dashboard a[href*="plugin-install"]').count(),
                    0
                );
                if (role === 'subscriber')
                    assert.equal(await up.locator('.aq-dashboard a[href*="post-new"]').count(), 0);
                await up.goto(base + '/wp-admin/options-general.php?page=aquilaSettings');
                assert.equal(await up.locator('.aq-settings-form').count(), 0);
                await uc.close();
            });
        }
        fs.writeFileSync(path.join(artifacts, 'coverage.json'), JSON.stringify(results, null, 2));
        const failed = results.filter((r) => !r.pass);
        console.log(
            `${results.length - failed.length}/${results.length} cross-screen and edge-case checks passed.`
        );
        assert.equal(failed.length, 0, 'Some coverage checks failed; see coverage.json');
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
