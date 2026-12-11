/* Real workflows for the opt-in workspace features. Local token fixtures are required. */
const engines = require('playwright');
const assert = require('node:assert/strict');
const { choosePalette } = require('./helpers.cjs');
const fs = require('node:fs');
const path = require('node:path');
const base = process.env.AQUILA_TEST_URL;
const engine = process.env.AQUILA_BROWSER || 'chromium';
// Let WordPress's native preferences requests finish before navigating again in Firefox.
const navigation = { waitUntil: engine === 'firefox' ? 'networkidle' : 'domcontentloaded' };
if (
    !base ||
    !process.env.AQUILA_TEST_STORAGE ||
    !process.env.AQUILA_TEST_FIXTURE ||
    !['chromium', 'firefox', 'webkit'].includes(engine)
)
    throw new Error('Provide a local URL, storage/fixture files and a supported browser engine.');
const state = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_FIXTURE, 'utf8'));
const directory = process.env.AQUILA_TEST_ARTIFACTS || path.join(__dirname, 'artifacts');
fs.mkdirSync(directory, { recursive: true });
(async () => {
    const browser = await engines[engine].launch();
    const headers = { 'X-Aquila-Test': state.token, 'X-Aquila-Case': 'workspace' };
    const context = await browser.newContext({
        ignoreHTTPSErrors: true,
        storageState: process.env.AQUILA_TEST_STORAGE,
        extraHTTPHeaders: headers,
        viewport: { width: 1440, height: 1000 },
        acceptDownloads: true,
        reducedMotion: 'reduce'
    });
    const page = await context.newPage();
    let errors = [],
        rejections = [],
        dialogs = 0;
    await page.addInitScript(() => {
        window.addEventListener('unhandledrejection', (event) => {
            const reason = event.reason;
            console.error(
                'AQUILA_REJECTION ' +
                    JSON.stringify({
                        message: reason?.message || String(reason),
                        code: reason?.code,
                        stack: reason?.stack
                    })
            );
        });
    });
    page.on('console', (message) => {
        if (message.text().startsWith('AQUILA_REJECTION '))
            rejections.push(JSON.parse(message.text().slice('AQUILA_REJECTION '.length)));
    });
    page.on('pageerror', (error) => errors.push(error.message));
    page.on('dialog', async (dialog) => {
        if (dialog.type() === 'beforeunload') dialogs++;
        await dialog.accept();
    });
    const results = [];
    async function test(name, run) {
        if (
            process.env.AQUILA_TEST_FILTER &&
            !new RegExp(process.env.AQUILA_TEST_FILTER).test(name)
        )
            return;
        errors = [];
        rejections = [];
        try {
            await run();
            assert.deepEqual(errors, []);
            results.push({ name, pass: true });
            console.log('PASS: ' + name);
        } catch (error) {
            results.push({ name, pass: false, error: error.message, rejections });
            console.log('FAIL: ' + name + ': ' + error.message);
            if (rejections.length)
                console.log('Unhandled rejections: ' + JSON.stringify(rejections));
            await page
                .screenshot({ path: path.join(directory, 'failure-' + results.length + '.png') })
                .catch(() => {});
        }
    }
    async function go(url) {
        const isDashboard = url.startsWith('index.php');
        // WordPress prefetches editor styles on the dashboard and post lists.
        const waitForPrefetch = engine === 'webkit' && (isDashboard || url.startsWith('edit.php'));
        const response = await page.goto(base + '/wp-admin/' + url, {
            waitUntil: engine === 'firefox' || waitForPrefetch ? 'networkidle' : 'domcontentloaded'
        });
        if (engine === 'webkit') {
            await page.waitForTimeout(180);
            if (isDashboard)
                await page
                    .waitForFunction(() => !window.jQuery || jQuery.active === 0, null, {
                        timeout: 10000
                    })
                    .catch(() => {});
        }
        assert.ok(response.status() < 400, 'HTTP ' + response.status() + ' for ' + url);
        assert.doesNotMatch(
            await page.locator('body').innerText(),
            /Fatal error:|Warning:.*aquila-admin-theme|Notice:.*aquila-admin-theme/
        );
    }
    async function save(selector = 'form.aq-settings-form input[type=submit]') {
        await Promise.all([
            page.waitForNavigation(navigation),
            page.locator(selector).first().click()
        ]);
    }
    async function pref(key, value) {
        await page.locator('[name="prefs[' + key + ']"]').selectOption(String(value));
    }
    async function fits(width) {
        assert.ok(
            await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1),
            'Page overflow at ' + width
        );
    }
    async function value(name) {
        return page.evaluate(
            (key) => getComputedStyle(document.documentElement).getPropertyValue(key).trim(),
            name
        );
    }
    async function markPixels(locator) {
        const encoded = (await locator.screenshot()).toString('base64');
        const colours = await locator.evaluate((el) => {
            const c = getComputedStyle(el);
            return [
                c.getPropertyValue('--aq-primary').trim(),
                c.getPropertyValue('--aq-active-text').trim()
            ];
        });
        return page.evaluate(
            async ({ data, colours }) => {
                const img = new Image();
                img.src = 'data:image/png;base64,' + data;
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
                return { accent, mark };
            },
            { data: encoded, colours }
        );
    }
    async function upload(document) {
        await go('options-general.php?page=aquilaSettings&tab=backups');
        await page.waitForLoadState('networkidle');
        await page.locator('#aquila_import').setInputFiles({
            name: 'settings.json',
            mimeType: 'application/json',
            buffer: Buffer.from(JSON.stringify(document))
        });
        const response = await Promise.all([
            page.waitForNavigation(navigation),
            page.getByRole('button', { name: 'Preview import', exact: true }).click()
        ]);
        return response[0];
    }
    try {
        await go('options-general.php?page=aquilaSettings');
        await test('Checkbox and radio selections paint visible marks in this browser', async () => {
            const box = page.locator('#enabled');
            await box.check();
            await box.evaluate((e) => e.blur());
            let pixels = await markPixels(box);
            assert.ok(pixels.accent > 20 && pixels.mark > 3, JSON.stringify(pixels));
            await page.evaluate(() => {
                const radio = document.createElement('input');
                radio.type = 'radio';
                radio.id = 'aq-engine-radio';
                radio.style.cssText =
                    'position:fixed;top:200px;left:320px;width:20px;height:20px;z-index:999999';
                document.body.appendChild(radio);
            });
            try {
                const radio = page.locator('#aq-engine-radio');
                await radio.check();
                await radio.evaluate((e) => e.blur());
                pixels = await markPixels(radio);
                assert.ok(pixels.accent > 10 && pixels.mark > 3, JSON.stringify(pixels));
            } finally {
                await page.locator('#aq-engine-radio').evaluate((e) => e.remove());
            }
        });
        await go('index.php');
        await test('Site palette is emitted once per admin document', async () => {
            const sources = await page.locator('style[id^=aquila-]').allTextContents();
            assert.equal(sources.filter((text) => text.includes('--aq-primary:')).length, 1);
        });
        await test('Compact mode toggles site spacing while retaining other workspace settings', async () => {
            await go('index.php?page=aquilaWorkspace');
            const density = page.locator('[name="prefs[density]"]');
            const previous = (await density.count()) ? await density.inputValue() : null;
            if (previous !== null) {
                await density.selectOption('inherit');
                await save();
            }
            await go('options-general.php?page=aquilaSettings&tab=workspace');
            const compact = page.locator('#default_density');
            assert.equal(await compact.getAttribute('type'), 'checkbox');
            const original = await compact.isChecked();
            const fontSize = await page.locator('#default_font_size').inputValue();
            assert.equal(await page.locator('#default_mode').count(), 0);
            await compact.check();
            await save();
            assert.equal(await compact.isChecked(), true);
            assert.equal(await page.locator('#default_font_size').inputValue(), fontSize);
            assert.equal(await page.locator('#default_mode').count(), 0);
            await go('edit.php');
            assert.ok(
                await page
                    .locator('body')
                    .evaluate((e) => e.classList.contains('aq-density-compact'))
            );
            assert.equal(
                await page
                    .locator('.wp-list-table tbody td')
                    .first()
                    .evaluate((e) => getComputedStyle(e).paddingTop),
                '7px'
            );
            await go('options-general.php?page=aquilaSettings&tab=workspace');
            await compact.uncheck();
            await save();
            assert.equal(await compact.isChecked(), false);
            assert.ok(
                await page
                    .locator('body')
                    .evaluate((e) => e.classList.contains('aq-density-comfortable'))
            );
            await compact.setChecked(original);
            await save();
            if (previous !== null) {
                await go('index.php?page=aquilaWorkspace');
                await density.selectOption(previous);
                await save();
            }
        });
        await test('Native command palette retains Ctrl/Cmd+K and receives Aquila commands', async () => {
            if (await page.locator('#wp-admin-bar-command-palette').count()) {
                await page.waitForFunction(
                    () =>
                        window.wp &&
                        wp.data &&
                        wp.data.select('core/commands') &&
                        wp.data
                            .select('core/commands')
                            .getCommands()
                            .some((command) => command.name === 'aquila/workspace')
                );
                await page.locator('h1').first().click();
                await page.keyboard.press('Control+k');
                await page.waitForFunction(() => wp.data.select('core/commands').isOpen());
                assert.equal(
                    await page.evaluate(() =>
                        wp.data
                            .select('core/commands')
                            .getCommands()
                            .some((command) => command.name === 'aquila/search-posts')
                    ),
                    false
                );
                await page.keyboard.press('Escape');
                await page.waitForFunction(() => !wp.data.select('core/commands').isOpen());
            }
            assert.equal(await page.locator('#aq-search, #wp-admin-bar-aquila-search').count(), 0);
            assert.equal(await page.locator('#search').count(), 0);
        });
        await go('index.php?page=aquilaWorkspace');
        await test('Personal spacing and text size retain the shared site palette', async () => {
            assert.equal(await page.locator('[name="prefs[mode]"]').count(), 0);
            const surface = await value('--aq-surface');
            await pref('density', 'compact');
            await pref('font_size', 16);
            await save();
            assert.equal(await value('--aq-surface'), surface);
            assert.equal(await value('--aq-font-size'), '16px');
            assert.equal(
                await page
                    .locator('#menu-posts .wp-menu-name')
                    .first()
                    .evaluate((e) => getComputedStyle(e).fontSize),
                '15px'
            );
            assert.match(await page.locator('body').getAttribute('class'), /aq-density-compact/);
        });
        await test('Device appearance leaves the single site palette unchanged', async () => {
            const surface = await value('--aq-surface');
            await page.emulateMedia({ colorScheme: 'dark' });
            assert.equal(await value('--aq-surface'), surface);
            await page.emulateMedia({ colorScheme: 'light' });
            assert.equal(await value('--aq-surface'), surface);
            await pref('density', 'inherit');
            await pref('font_size', 0);
            await save();
        });
        await test('Toolbar choices list accessible plugin items and omit policy-removed nodes', async () => {
            assert.ok(await page.locator('#aq-toolbar-pins input[value="aquila-demo-a"]').count());
            assert.equal(
                await page.locator('#aq-toolbar-pins input[value="aquila-demo-secret"]').count(),
                0
            );
            await page.locator('input[name="prefs[toolbar_custom]"][type=checkbox]').check();
            await page.locator('#aq-toolbar-pins input[value="aquila-demo-a"]').check();
            await save();
            await page.waitForFunction(
                () =>
                    document.querySelector('#wp-admin-bar-aquila-demo-a').parentElement.id ===
                    'wp-admin-bar-root-default'
            );
            assert.equal(await page.locator('#wp-admin-bar-aquila-demo-secret').count(), 0);
            await page.locator('#wp-admin-bar-aquila-demo-a > .ab-item').focus();
            await page.keyboard.press('Enter');
            await page.locator('#wp-admin-bar-aquila-demo-child').waitFor({ state: 'visible' });
            await page.keyboard.press('Escape');
            await page.setViewportSize({ width: 800, height: 1000 });
            await page.waitForFunction(() =>
                document
                    .querySelector('#wp-admin-bar-aquila-demo-a')
                    .closest('#wp-admin-bar-aquila-more')
            );
            await fits(800);
            await page.setViewportSize({ width: 1440, height: 1000 });
            await page.goto(base + '/', navigation);
            await page.waitForFunction(
                () =>
                    document.querySelector('#wp-admin-bar-aquila-demo-a').parentElement.id ===
                    'wp-admin-bar-root-default'
            );
            await go('index.php?page=aquilaWorkspace');
        });
        await test('Toolbar pins remain accessible without JavaScript', async () => {
            const nojs = await browser.newContext({
                ignoreHTTPSErrors: true,
                storageState: process.env.AQUILA_TEST_STORAGE,
                extraHTTPHeaders: headers,
                javaScriptEnabled: false
            });
            const np = await nojs.newPage();
            await np.goto(base + '/wp-admin/');
            assert.equal(
                await np
                    .locator('#wp-admin-bar-aquila-demo-a')
                    .evaluate((e) => !!e.closest('#wp-admin-bar-aquila-more')),
                true
            );
            await nojs.close();
        });
        await go('index.php?page=aquilaWorkspace');
        await test('Toolbar shortcut order saves through accessible move buttons', async () => {
            await page.locator('#aq-toolbar-pins input[value="aquila-demo-a"]').uncheck();
            const row = page
                .locator('#aq-toolbar-order li')
                .filter({ has: page.locator('input[value="aquila-demo-b"]') });
            for (let i = 0; i < 20 && (await row.evaluate((e) => !!e.previousElementSibling)); i++)
                await row.locator('.aq-move-up').click();
            await save();
            const first = await page
                .locator('#wp-admin-bar-aquila-more > .ab-sub-wrapper > .ab-submenu > li')
                .first()
                .getAttribute('id');
            assert.equal(first, 'wp-admin-bar-aquila-demo-b');
        });
        await test('Optional notice grouping preserves warnings and native notice actions', async () => {
            await pref('group_notices', 'on');
            await save();
            await go('index.php');
            await page.locator('.aq-notices-panel').waitFor();
            assert.equal(
                await page
                    .locator('#aquila-demo-critical')
                    .evaluate((e) => !!e.closest('.aq-notices-panel')),
                false
            );
            await page.waitForFunction(() =>
                document.querySelector('#aquila-demo-information')?.closest('.aq-notices-panel')
            );
            assert.equal(
                await page
                    .locator('#aquila-demo-information')
                    .evaluate((e) => !!e.closest('.aq-notices-panel')),
                true
            );
            await page.locator('.aq-notices-panel > summary').click();
            await page.getByRole('button', { name: 'Make fixture critical', exact: true }).click();
            await page.waitForFunction(
                () => !document.querySelector('#aquila-demo-promote').closest('.aq-notices-panel')
            );
            await page
                .getByRole('button', { name: 'Dismiss fixture information', exact: true })
                .click();
            await page.waitForFunction(() => !document.querySelector('#aquila-demo-information'));
        });
        await test('Colour presets, live preview and contrast warnings do not save automatically', async () => {
            await go('options-general.php?page=aquilaSettings&tab=coloursettings');
            const original = await page.locator('#aquila_primary_colour').inputValue();
            const before = await value('--aq-primary');
            const preset = original === '#007c91' ? ['forest', '#26734d'] : ['ocean', '#007c91'];
            await page.locator('[data-preset="' + preset[0] + '"]').click();
            assert.equal(await page.locator('#aquila_primary_colour').inputValue(), preset[1]);
            assert.equal(
                await page
                    .locator('#aq-colour-preview')
                    .evaluate((e) => getComputedStyle(e).getPropertyValue('--aq-primary').trim()),
                preset[1]
            );
            assert.equal(await value('--aq-primary'), before);
            await page
                .locator('.wp-picker-container')
                .filter({ has: page.locator('#aquila_text_colour') })
                .locator('.wp-color-result')
                .click();
            await page.locator('#aquila_text_colour').fill('#ffffff');
            await page.locator('#aquila_text_colour').dispatchEvent('change');
            await page.waitForFunction(() => document.querySelector('.aq-low-contrast'));
            await page.locator('#aq-preview-reset').click();
            assert.equal(await page.locator('#aquila_primary_colour').inputValue(), original);
            await page.waitForFunction(() => !document.querySelector('form.aq-form-dirty'));
            await page.screenshot({ path: path.join(directory, 'colours-preview.png') });
        });
        await test('Light and dark presets share one saved site palette', async () => {
            await choosePalette(page, base, 'dark');
            assert.equal(await page.locator('#aquila_surface_colour').inputValue(), '#242a3b');
            assert.equal(await page.locator('.nav-tab[href*="darkcolours"]').count(), 0);
            const input = page.locator('#aquila_surface_colour');
            await page
                .locator('.wp-picker-container')
                .filter({ has: input })
                .locator('.wp-color-result')
                .click();
            await input.fill('#1f2937');
            await input.dispatchEvent('change');
            await save();
            await go('index.php?page=aquilaWorkspace');
            assert.equal(await value('--aq-surface'), '#1f2937');
            await choosePalette(page, base, 'brand');
            await go('index.php?page=aquilaWorkspace');
            assert.equal(await value('--aq-surface'), '#ffffff');
        });
        await test('Supported long forms provide section links and unsaved-change warnings', async () => {
            await go('options-general.php?page=aquilaSettings');
            assert.ok((await page.locator('.aq-form-navigation a').count()) > 2);
            const before = dialogs;
            await page.locator('#welcome_title').fill('Unsaved workspace title');
            assert.ok(
                await page
                    .locator('.aq-save-status')
                    .getByText('You have unsaved changes.', { exact: true })
                    .isVisible()
            );
            await go('index.php');
            assert.ok(dialogs > before);
        });
        await test('Native list selections and sticky headings remain usable', async () => {
            await go('edit.php');
            const box = page
                .locator('.wp-list-table tbody .check-column input[type=checkbox]')
                .first();
            await box.check();
            await page.waitForFunction(() =>
                document.querySelector('.wp-list-table .aq-row-selected')
            );
            assert.match(await page.locator('.aq-selection-status').innerText(), /1/);
            assert.equal(
                await page
                    .locator('.wp-list-table thead th')
                    .first()
                    .evaluate((e) => getComputedStyle(e).position),
                'sticky'
            );
            await box.uncheck();
        });
        await test('Dashboard panels and favourites follow personal choices', async () => {
            await go('index.php?page=aquilaWorkspace');
            await page.locator('#aq-hidden_panels input[value=welcome]').check();
            await page.locator('#aq-favourites input[value=workspace]').check();
            const row = page
                .locator('#aq-panels_order li')
                .filter({ has: page.locator('input[value=stats]') });
            for (let i = 0; i < 12 && (await row.evaluate((e) => !!e.previousElementSibling)); i++)
                await row.locator('.aq-move-up').click();
            await save();
            await go('index.php');
            assert.equal(await page.locator('.aq-welcome').count(), 0);
            assert.match(
                await page
                    .locator('.aq-personal-dashboard > section')
                    .first()
                    .getAttribute('class'),
                /aq-stats/
            );
            assert.equal(await page.locator('#aquila-publishing.postbox').count(), 1);
            assert.ok(
                await page
                    .locator('.aq-favourites .aq-action-grid')
                    .getByText('My workspace', { exact: true })
                    .isVisible()
            );
        });
        await test('JSON export and reviewed import retain a settings recovery path', async () => {
            await go('options-general.php?page=aquilaSettings&tab=backups');
            let document;
            if (engine === 'webkit' && new URL(base).protocol === 'https:') {
                // WebKit's separate download transport does not accept a local self-signed CA.
                // Validate the authenticated bytes/attachment headers; HTTP CI also clicks the real download.
                const response = await context.request.get(
                    await page
                        .getByRole('link', { name: 'Download JSON export' })
                        .getAttribute('href')
                );
                assert.equal(response.status(), 200);
                assert.match(response.headers()['content-disposition'], /attachment/);
                document = await response.json();
            } else {
                const download = await Promise.all([
                    page.waitForEvent('download'),
                    page.getByRole('link', { name: 'Download JSON export' }).click()
                ]);
                const file = await download[0].path();
                document = JSON.parse(fs.readFileSync(file, 'utf8'));
            }
            assert.equal(document.format, 'aquila-settings');
            assert.equal(document.schema, 1);
            document.settings.aquilaColourSettings = {
                ...document.settings.aquilaColourSettings,
                aquila_primary_colour: '#123456'
            };
            assert.equal((await upload(document)).status(), 200);
            assert.ok(
                await page
                    .getByRole('heading', { name: 'Review settings import', exact: true })
                    .isVisible()
            );
            assert.ok(await page.getByText('#123456', { exact: false }).count());
            await Promise.all([
                page.waitForNavigation(navigation),
                page.getByRole('button', { name: 'Apply reviewed import', exact: true }).click()
            ]);
            assert.equal(await value('--aq-primary'), '#123456');
            assert.ok(await page.locator('.aq-backup-row').count());
            await Promise.all([
                page.waitForNavigation(navigation),
                page.locator('.aq-backup-row input[type=submit]').first().click()
            ]);
            assert.notEqual(await value('--aq-primary'), '#123456');
        });
        await test('Stale import previews cannot overwrite newer settings', async () => {
            const document = {
                format: 'aquila-settings',
                schema: 1,
                settings: { aquilaColourSettings: { aquila_primary_colour: '#334455' } }
            };
            assert.equal((await upload(document)).status(), 200);
            const other = await context.newPage();
            other.on('dialog', (dialog) => dialog.accept());
            await other.goto(base + '/wp-admin/options-general.php?page=aquilaSettings');
            const radius = await other.locator('#menu_width').inputValue();
            await other.locator('#menu_width').fill(radius === '232' ? '240' : '232');
            await Promise.all([
                other.waitForNavigation(navigation),
                other.locator('form.aq-settings-form input[type=submit]').first().click()
            ]);
            await other.close();
            const response = await Promise.all([
                page.waitForNavigation(navigation),
                page.getByRole('button', { name: 'Apply reviewed import', exact: true }).click()
            ]);
            assert.equal(response[0].status(), 409);
            assert.match(await page.locator('body').innerText(), /settings changed since preview/i);
        });
        await test('Invalid documents are rejected before any settings change', async () => {
            const response = await upload({
                format: 'aquila-settings',
                schema: 1,
                settings: { aquilaColourSettings: { aquila_primary_colour: '<script>' } }
            });
            assert.equal(response.status(), 400);
            await go('options-general.php?page=aquilaSettings&tab=coloursettings');
            assert.notEqual(await page.locator('#aquila_primary_colour').inputValue(), '<script>');
        });
        await test('Resetting a section keeps other sections and creates a backup', async () => {
            await go('options-general.php?page=aquilaSettings');
            const radius = await page.locator('#menu_width').inputValue();
            await go('options-general.php?page=aquilaSettings&tab=coloursettings');
            await page.locator('.aq-reset-form > summary').click();
            await page.locator('[name=confirm_reset]').check();
            await Promise.all([
                page.waitForNavigation(navigation),
                page.getByRole('button', { name: 'Reset this section', exact: true }).click()
            ]);
            await go('options-general.php?page=aquilaSettings');
            assert.equal(await page.locator('#menu_width').inputValue(), radius);
            assert.equal(await value('--aq-primary'), '#6545ff');
        });
        await test('Native styling can be selected per screen without disabling settings access', async () => {
            await go('options-general.php?page=aquilaSettings&tab=workspace');
            await page.locator('#excluded_screens input[value="edit-post"]').check();
            await save();
            await go('edit.php');
            assert.equal(
                await page.locator('body').evaluate((e) => e.classList.contains('aquila-admin')),
                false
            );
            assert.equal(await page.locator('#aquila-admin-css').count(), 0);
            await go('options-general.php?page=aquilaSettings&tab=workspace');
            await page.locator('#excluded_screens input[value="edit-post"]').uncheck();
            await save();
        });
        await test('Optional analytics shows its source and reporting period', async () => {
            await go('options-general.php?page=aquilaSettings&tab=workspace');
            await page.locator('#analytics_provider').selectOption('aquila-fixture');
            await save();
            await go('index.php');
            assert.ok(
                await page
                    .locator('.aq-analytics')
                    .getByText('Local test provider', { exact: true })
                    .isVisible()
            );
            assert.ok(
                await page
                    .locator('.aq-analytics')
                    .getByText('Fixture reporting period', { exact: true })
                    .isVisible()
            );
        });
        await test('Environment badge is optional and labelled', async () => {
            await go('options-general.php?page=aquilaSettings&tab=workspace');
            await page.locator('#environment_badge').check();
            await save();
            assert.match(
                await page.locator('#wp-admin-bar-aquila-environment').innerText(),
                /Local|Development|Staging|Production/
            );
            await page.locator('#environment_badge').uncheck();
            await save();
        });
        await test('Recovery settings remain readable with dark preferences and the theme disabled', async () => {
            await go('index.php?page=aquilaWorkspace');
            await choosePalette(page, base, 'dark');
            await go('index.php?page=aquilaWorkspace');
            await save();
            await go('options-general.php?page=aquilaSettings');
            await page.locator('#enabled').uncheck();
            await save();
            assert.equal(await page.locator('#aquila-admin-css').count(), 0);
            assert.equal(
                await page
                    .locator('.aq-settings')
                    .evaluate((e) => getComputedStyle(e).backgroundColor),
                'rgb(22, 26, 37)'
            );
            assert.equal(
                await page.locator('.aq-settings h1').evaluate((e) => getComputedStyle(e).color),
                'rgb(246, 247, 255)'
            );
            await page.locator('#enabled').check();
            await save();
            await go('index.php?page=aquilaWorkspace');
            await choosePalette(page, base, 'brand');
            await go('index.php?page=aquilaWorkspace');
            await save();
        });
        for (const width of [1440, 900, 390, 320]) {
            await page.setViewportSize({ width, height: 1000 });
            for (const [label, url] of [
                ['workspace', 'index.php?page=aquilaWorkspace'],
                ['colours', 'options-general.php?page=aquilaSettings&tab=coloursettings'],
                ['dashboard', 'index.php'],
                ['posts', 'edit.php'],
                ['profile', 'profile.php']
            ]) {
                await test(label + ' fits at ' + width + 'px', async () => {
                    await go(url);
                    await fits(width);
                    if (
                        label === 'posts' &&
                        width === 900 &&
                        (await page.locator('.aq-table-scroll').count())
                    ) {
                        assert.ok(
                            await page
                                .locator('.wp-list-table .column-primary')
                                .first()
                                .evaluate((e) => e.getBoundingClientRect().width >= 120)
                        );
                        const frame = page.locator('.aq-table-scroll');
                        assert.equal(await frame.getAttribute('tabindex'), '0');
                        await frame.focus();
                        await page.keyboard.press('ArrowRight');
                        await page.waitForFunction(
                            () => document.querySelector('.aq-table-scroll').scrollLeft > 0
                        );
                        await frame.evaluate((e) => {
                            e.scrollLeft = e.scrollWidth;
                        });
                        assert.ok(
                            await page.locator('.wp-list-table thead th').evaluateAll((nodes) => {
                                const visible = nodes
                                    .map((e) => e.getBoundingClientRect())
                                    .filter((r) => r.width);
                                return visible[visible.length - 1].right <= innerWidth;
                            })
                        );
                    }
                });
            }
        }
        await page.setViewportSize({ width: 1440, height: 1000 });
        await test('Users without manage_options cannot export settings or gain privileged actions', async () => {
            const user = state.users.subscriber;
            const restricted = await browser.newContext({
                ignoreHTTPSErrors: true,
                extraHTTPHeaders: headers
            });
            await restricted.addCookies([
                { name: user.cookie_name, value: user.cookie, url: base },
                { name: user.logged_in_name, value: user.logged_in_cookie, url: base }
            ]);
            const rp = await restricted.newPage();
            const response = await rp.goto(
                base + '/wp-admin/admin-post.php?action=aquila_settings_export'
            );
            assert.equal(response.status(), 403);
            await rp.goto(base + '/wp-admin/index.php?page=aquilaWorkspace');
            assert.equal(await rp.locator('#aq-quick_actions input[value=plugins]').count(), 0);
            assert.equal(await rp.locator('#aq-favourites input[value=updates]').count(), 0);
            assert.equal(await rp.locator('.aq-analytics').count(), 0);
            await restricted.close();
        });
        await test('Login authentication extensions and language controls fit on mobile', async () => {
            const login = await browser.newContext({
                ignoreHTTPSErrors: true,
                extraHTTPHeaders: headers,
                viewport: { width: 320, height: 850 }
            });
            const lp = await login.newPage();
            await lp.goto(base + '/wp-login.php');
            assert.ok(await lp.locator('#aquila-test-otp').isVisible());
            assert.ok(
                await lp.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)
            );
            await lp.locator('#rememberme').check();
            assert.equal(await lp.locator('#rememberme').isChecked(), true);
            await lp.screenshot({ path: path.join(directory, 'login-extensions.png') });
            await login.close();
        });
        fs.writeFileSync(
            path.join(directory, 'workspace-' + engine + '.json'),
            JSON.stringify(results, null, 2)
        );
        console.log(
            results.filter((item) => item.pass).length +
                '/' +
                results.length +
                ' ' +
                engine +
                ' workspace workflows passed.'
        );
        assert.equal(results.filter((item) => !item.pass).length, 0);
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
