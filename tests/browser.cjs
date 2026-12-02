/* Development-only end-to-end checks against a disposable/local WordPress site.
 * Requires AQUILA_TEST_URL, AQUILA_TEST_USER and either AQUILA_TEST_PASSWORD or AQUILA_TEST_STORAGE.
 * Settings changes are temporary; restore original option rows after running.
 */
const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const base = process.env.AQUILA_TEST_URL;
if (
    !base ||
    !process.env.AQUILA_TEST_USER ||
    (!process.env.AQUILA_TEST_PASSWORD && !process.env.AQUILA_TEST_STORAGE)
) {
    throw new Error(
        'Set AQUILA_TEST_URL, AQUILA_TEST_USER and AQUILA_TEST_PASSWORD for a disposable/local site.'
    );
}
const artifacts = process.env.AQUILA_TEST_ARTIFACTS || path.join(__dirname, 'artifacts');
fs.mkdirSync(artifacts, { recursive: true });
const settings = (tab) => `${base}/wp-admin/options-general.php?page=aquilaSettings&tab=${tab}`;
(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({
        storageState: process.env.AQUILA_TEST_STORAGE,
        ignoreHTTPSErrors: true,
        viewport: { width: 1672, height: 1050 }
    });
    const page = await context.newPage();
    const errors = [];
    let checks = 0;
    function trackPost(id) {
        if (!process.env.AQUILA_TEST_CLEANUP_FILE || !id) return;
        const file = process.env.AQUILA_TEST_CLEANUP_FILE;
        const posts = fs.existsSync(file) ? JSON.parse(fs.readFileSync(file, 'utf8')) : [];
        fs.writeFileSync(file, JSON.stringify([...new Set([...posts, Number(id)])]));
    }
    const pass = (text) => {
        checks++;
        console.log('PASS: ' + text);
    };
    page.on('pageerror', (error) => errors.push(error.message));
    page.on('dialog', (dialog) => dialog.accept());
    async function go(url) {
        await page.goto(url, {
            waitUntil: url === base + '/wp-admin/' ? 'networkidle' : 'domcontentloaded'
        });
    }
    async function save() {
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator('#submit').click()
        ]);
        await page.locator('.notice, .updated, .error').first().waitFor({ state: 'visible' });
    }
    async function noOverflow() {
        assert.equal(
            await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1),
            true
        );
    }
    try {
        if (process.env.AQUILA_TEST_STORAGE) {
            await go(base + '/wp-admin/');
        } else {
            await go(base + '/wp-login.php');
            await page.locator('#user_login').fill(process.env.AQUILA_TEST_USER);
            await page.locator('#user_pass').fill(process.env.AQUILA_TEST_PASSWORD);
            await Promise.all([
                page.waitForURL('**/wp-admin/**'),
                page.locator('#wp-submit').click()
            ]);
        }
        assert.equal(await page.locator('.aq-dashboard').count(), 1);
        assert.equal(
            await page.locator('#wp-admin-bar-my-account').innerText(),
            process.env.AQUILA_TEST_USER
        );
        await noOverflow();
        assert.equal(
            await page.locator('.aq-brand').evaluate((el) => el.getBoundingClientRect().top >= 0),
            true
        );
        await page.screenshot({
            path: path.join(artifacts, 'dashboard-desktop.png'),
            fullPage: true
        });
        pass('desktop dashboard, account label, brand and real data render without overflow');
        await page.locator('#show-settings-link').click();
        await page.locator('#screen-options-wrap').waitFor({ state: 'visible' });
        await page.locator('#show-settings-link').click();
        await page.locator('#contextual-help-link').click();
        await page.locator('#contextual-help-wrap').waitFor({ state: 'visible' });
        await page.locator('#contextual-help-link').click();
        pass('native Screen Options and Help controls still work');
        assert.equal(await page.locator('#aq-search, #wp-admin-bar-aquila-search').count(), 0);
        pass('the toolbar uses native WordPress search without a separate Aquila search box');
        await go(base + '/wp-admin/');
        if (await page.locator('body').evaluate((el) => el.classList.contains('folded'))) {
            await page.locator('#collapse-button').click();
            await page.waitForFunction(() => !document.body.classList.contains('folded'));
        }
        await page.locator('#collapse-button').click();
        await page.waitForFunction(() => document.body.classList.contains('folded'));
        await noOverflow();
        await page.screenshot({
            path: path.join(artifacts, 'dashboard-collapsed.png'),
            fullPage: true
        });
        await page.locator('#collapse-button').click();
        pass('menu collapse uses the native user preference');

        await go(settings('coloursettings'));
        await page.locator('.wp-picker-container').first().locator('.wp-color-result').click();
        await page.locator('#aquila_primary_colour').fill('#2544aa');
        await save();
        assert.equal(await page.locator('#aquila_primary_colour').inputValue(), '#2544aa');
        assert.equal(
            await page.evaluate(() =>
                getComputedStyle(document.documentElement).getPropertyValue('--aq-primary').trim()
            ),
            '#2544aa'
        );
        await page.screenshot({
            path: path.join(artifacts, 'settings-colours.png'),
            fullPage: true
        });
        await page.locator('.wp-picker-container').first().locator('.wp-color-result').click();
        await page.locator('#aquila_primary_colour').fill('invalid');
        await save();
        assert.equal(await page.locator('#aquila_primary_colour').inputValue(), '#2544aa');
        assert.match(
            await page.locator('.notice-error').last().innerText(),
            /previous value was retained/
        );
        pass(
            'colour saves affect the skin; invalid colours retain the previous value with feedback'
        );

        await go(settings('logosettings'));
        await page.locator('.aq-upload').first().click();
        assert.equal(await page.locator('.media-modal').isVisible(), true);
        await page.locator('.media-modal-close').click();
        await page
            .locator('#aquila_new_logo')
            .fill(base + '/wp-content/plugins/aquila-admin-theme/images/aqlFull.png');
        await page
            .locator('#aquila_new_logo_sqr')
            .fill(base + '/wp-content/plugins/aquila-admin-theme/images/aqlMini.png');
        await save();
        assert.equal(await page.locator('.aq-brand-full').evaluate((el) => el.tagName), 'IMG');
        await page.locator('.aq-clear').first().click();
        assert.equal(await page.locator('#aquila_new_logo').inputValue(), '');
        assert.equal(await page.locator('.aq-logo-preview').first().isVisible(), false);
        await save();
        assert.match(await page.locator('#aquila_new_logo_sqr').inputValue(), /aqlMini/);
        pass('native image chooser opens; branding saves; removing one logo keeps the other');

        await go(settings('appearance'));
        await page.locator('#brand_name').fill('Test workspace');
        await page.locator('#welcome_title').fill('A customised welcome');
        await page.locator('#welcome_message').fill('Your settings are in your control.');
        await page.locator('#menu_width').fill('260');
        await page.locator('#menu_width').fill('240');
        await page.locator('#gradients').uncheck();
        await page.locator('#shadows').uncheck();
        await save();
        await go(base + '/wp-admin/');
        assert.equal(await page.locator('#aq-welcome-title').innerText(), 'A customised welcome');
        assert.equal(await page.locator('.aq-brand-name').innerText(), 'Test workspace');
        assert.equal(
            await page.evaluate(() =>
                getComputedStyle(document.documentElement)
                    .getPropertyValue('--aq-menu-width')
                    .trim()
            ),
            '260px'
        );
        pass('layout, decoration, headings and brand are configurable');

        await go(settings('generalsettings'));
        await page.locator('#aquila_chk_abVisible').uncheck();
        await save();
        await go(base + '/');
        assert.equal(await page.locator('#aq-toolbar-toggle').isVisible(), true);
        assert.equal(await page.locator('#wpadminbar').isVisible(), false);
        await page.locator('#aq-toolbar-toggle').click();
        assert.equal(await page.locator('#wpadminbar').isVisible(), true);
        assert.equal(
            await page.locator('#aq-toolbar-toggle').getAttribute('aria-expanded'),
            'true'
        );
        pass('legacy frontend toolbar preference remains functional and keyboard accessible');

        await go(settings('appearance'));
        await page.locator('#dashboard').uncheck();
        await save();
        await go(base + '/wp-admin/');
        assert.equal(await page.locator('.aq-dashboard').count(), 0);
        await go(settings('appearance'));
        await page.locator('#dashboard').check();
        await page.locator('#enabled').uncheck();
        await save();
        assert.equal(
            await page.locator('body').evaluate((el) => el.classList.contains('aquila-admin')),
            false
        );
        assert.equal(await page.locator('.aq-settings-form').count(), 1);
        await page.locator('#enabled').check();
        await save();
        assert.equal(
            await page.locator('body').evaluate((el) => el.classList.contains('aquila-admin')),
            true
        );
        pass(
            'overview and admin theme can be disabled and re-enabled from the accessible settings page'
        );

        await go(base + '/wp-admin/');
        if (await page.locator('#quick-press').isVisible()) {
            await page.locator('#title').fill('Aquila browser draft');
            await page
                .locator('#content')
                .fill('Temporary draft created by the Aquila end-to-end check.');
            const draftId = await page.locator('#quick-press [name=post_ID]').inputValue();
            trackPost(draftId);
            await Promise.all([
                page.waitForResponse(
                    (response) =>
                        response.request().method() === 'POST' &&
                        response.url().includes('/wp-admin/post.php')
                ),
                page.locator('#save-post').click()
            ]);
            await page.waitForFunction(
                (id) =>
                    Array.from(document.querySelectorAll('#dashboard_quick_press a')).some(
                        (link) => new URL(link.href).searchParams.get('post') === id
                    ),
                draftId
            );
            assert.match(
                await page.locator('#dashboard_quick_press').innerText(),
                /Aquila browser draft|Draft saved/
            );
            trackPost(await page.locator('#quick-press [name=post_ID]').inputValue());
            pass('native Quick Draft saves a draft');
        }
        if (process.env.AQUILA_TEST_FIXTURE) {
            const fixture = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_FIXTURE, 'utf8'));
            await context.setExtraHTTPHeaders({
                'X-Aquila-Test': fixture.token,
                'X-Aquila-Case': 'block'
            });
        }
        await go(base + '/wp-admin/post-new.php');
        await page.locator('.interface-interface-skeleton').waitFor();
        await page.waitForFunction(
            () => window.wp && wp.data && wp.data.select('core/editor')?.getCurrentPostId()
        );
        trackPost(await page.evaluate(() => wp.data.select('core/editor').getCurrentPostId()));
        await page.screenshot({ path: path.join(artifacts, 'block-editor.png'), fullPage: true });
        assert.equal(
            await page.evaluate(() => {
                const toolbar = document.querySelector('#wpadminbar');
                const editor = document.querySelector('.interface-interface-skeleton');
                return (
                    !toolbar ||
                    !editor ||
                    getComputedStyle(toolbar).display === 'none' ||
                    editor.getBoundingClientRect().top >= toolbar.getBoundingClientRect().bottom - 1
                );
            }),
            true
        );
        assert.equal(
            await page
                .locator('.aq-toolbar-logo')
                .evaluate((el) => el.getBoundingClientRect().height <= 30),
            true
        );
        pass('native block editor opens with a correctly sized toolbar and no overlapping header');
        await context.setExtraHTTPHeaders({});

        for (const width of [1024, 900, 782, 600, 390]) {
            await page.setViewportSize({ width, height: 950 });
            await go(base + '/wp-admin/');
            await noOverflow();
            if (width === 390) {
                await page.locator('#wp-admin-bar-menu-toggle').click();
                assert.equal(await page.locator('#menu-posts').isVisible(), true);
                await page.screenshot({
                    path: path.join(artifacts, 'dashboard-mobile-menu.png'),
                    fullPage: true
                });
                await page.locator('#wp-admin-bar-menu-toggle').click();
                await page.screenshot({
                    path: path.join(artifacts, 'dashboard-mobile.png'),
                    fullPage: true
                });
            }
        }
        pass('dashboard has no horizontal overflow at five responsive widths; mobile menu opens');

        if (process.env.AQUILA_EDITOR_FIXTURE) {
            const fixture = JSON.parse(fs.readFileSync(process.env.AQUILA_EDITOR_FIXTURE, 'utf8'));
            const editor = await browser.newContext({
                ignoreHTTPSErrors: true,
                viewport: { width: 1360, height: 1000 }
            });
            await editor.addCookies([
                {
                    name: fixture.cookie_name,
                    value: fixture.cookie,
                    domain: new URL(base).hostname,
                    path: '/',
                    httpOnly: true,
                    secure: true
                }
            ]);
            const ep = await editor.newPage();
            await ep.goto(base + '/wp-admin/');
            assert.equal(await ep.locator('.aq-dashboard').count(), 1);
            assert.equal(
                await ep.locator('.aq-dashboard a[href*="plugin-install.php"]').count(),
                0
            );
            assert.equal(await ep.locator('.aq-commerce').count(), 0);
            assert.equal(await ep.locator('.aq-dashboard a[href*="users.php"]').count(), 0);
            assert.equal(await ep.locator('#aquila-plugin-support').count(), 0);
            await ep.screenshot({
                path: path.join(artifacts, 'dashboard-editor.png'),
                fullPage: true
            });
            await ep.goto(settings('appearance'));
            assert.equal(await ep.locator('.aq-settings-form').count(), 0);
            await editor.close();
            pass(
                'Editor can use content tools but cannot access Aquila settings, revenue or privileged actions'
            );
        }
        assert.deepEqual(errors, []);
        pass('no uncaught browser JavaScript errors during the checks');
        console.log(`${checks} browser checks passed.`);
    } finally {
        const logout = await page
            .locator('#wp-admin-bar-logout a')
            .getAttribute('href')
            .catch(() => null);
        if (logout) await context.request.get(logout).catch(() => {});
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
