/* Exercise the real offline Jetpack UI on a disposable installation. */
const browsers = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const base = process.env.AQUILA_TEST_URL;
const out = process.env.AQUILA_TEST_ARTIFACTS;
const engine = process.env.AQUILA_BROWSER || 'chromium';
const fixture = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_FIXTURE));
(async () => {
    const browser = await browsers[engine].launch();
    const context = await browser.newContext({
        storageState: process.env.AQUILA_TEST_STORAGE,
        viewport: { width: 1440, height: 1000 },
        reducedMotion: 'reduce'
    });
    const page = await context.newPage();
    const results = [];
    let failedAssets = [];
    page.on('response', (response) => {
        if (response.url().includes('/aquila-admin-theme/assets/') && response.status() >= 400)
            failedAssets.push({ url: response.url(), status: response.status() });
    });
    const app = page.locator('.jp-admin-page').first();
    const route = base + '/wp-admin/admin.php?page=my-jetpack&p=%2Ffeatures';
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
        } catch (error) {
            results.push({ name, pass: false, error: error.stack });
            console.log('FAIL: ' + name + ': ' + error.message);
            await page.screenshot({
                path: path.join(out, engine + '-failure-' + results.length + '.png')
            });
        }
    }
    async function open(profile) {
        failedAssets = [];
        await context.setExtraHTTPHeaders({
            'X-Aquila-Test': fixture.token,
            'X-Aquila-Case': profile === 'rtl' ? 'jetpack-rtl' : 'jetpack-compact'
        });
        await page.setViewportSize({ width: 1440, height: 1000 });
        await page.goto(route, { waitUntil: 'domcontentloaded', timeout: 60000 });
        assert.equal(
            new URL(page.url()).searchParams.get('page'),
            'my-jetpack',
            'The requested Jetpack page must not be redirected to another plugin'
        );
        await app.waitFor({ state: 'visible' });
        await page.getByText("You're working in Offline Mode", { exact: true }).waitFor();
        // Native controls, rather than a particular REST transport, define page readiness.
        // The checks below exercise real feature data, filters, search and view changes.
        await app.getByRole('button', { name: 'Learn more about Forms', exact: true }).waitFor();
        await app.getByRole('button', { name: /^All(?:\s*\d+)?$/ }).waitFor();
        await page.waitForTimeout(250);
        assert.deepEqual(failedAssets, [], 'Aquila assets must load from the installed plugin');
    }
    async function ink(locator) {
        const encoded = (await locator.screenshot()).toString('base64');
        return page.evaluate(async (png) => {
            const image = new Image();
            image.src = 'data:image/png;base64,' + png;
            await image.decode();
            const canvas = document.createElement('canvas');
            canvas.width = image.width;
            canvas.height = image.height;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(image, 0, 0);
            const bytes = ctx.getImageData(0, 0, canvas.width, canvas.height).data;
            let count = 0;
            for (let y = 6; y < canvas.height - 6; y++)
                for (let x = 8; x < canvas.width - 34; x++) {
                    const i = (y * canvas.width + x) * 4;
                    if (bytes[i] < 160 && bytes[i + 1] < 160 && bytes[i + 2] < 160) count++;
                }
            return count;
        }, encoded);
    }
    async function geometry(intro = false) {
        const values = await page.evaluate(() => {
            const rect = (id) => document.getElementById(id).getBoundingClientRect().toJSON();
            return {
                frame: rect('wpbody-content'),
                bar: rect('wpadminbar'),
                rail: rect('adminmenuback'),
                notice: rect('wf-onboarding-banner'),
                width: innerWidth,
                documentWidth: document.documentElement.scrollWidth,
                rtl: document.body.classList.contains('rtl')
            };
        });
        assert.ok(Math.abs(values.frame.top - values.bar.bottom) < 1, JSON.stringify(values));
        const edge =
            values.width <= 782
                ? values.rtl
                    ? values.width
                    : 0
                : values.rtl
                  ? values.rail.left
                  : values.rail.right;
        assert.ok(
            Math.abs((values.rtl ? values.frame.right : values.frame.left) - edge) < 1,
            JSON.stringify(values)
        );
        assert.ok(
            values.frame.left >= -1 && values.frame.right <= values.width + 1,
            JSON.stringify(values)
        );
        assert.ok(
            values.notice.left >= values.frame.left - 1 &&
                values.notice.right <= values.frame.right + 1 &&
                values.notice.top >= values.bar.bottom - 1,
            JSON.stringify(values)
        );
        assert.ok(values.documentWidth <= values.width + 1, JSON.stringify(values));
        const actions = await page
            .locator('#wf-onboarding-banner a:visible')
            .evaluateAll((nodes) => nodes.map((e) => e.getBoundingClientRect().toJSON()));
        for (const button of actions)
            assert.ok(
                button.left >= values.notice.left &&
                    button.right <= values.notice.right + 1 &&
                    button.top >= values.bar.bottom,
                JSON.stringify(button)
            );
        if (intro) {
            const title = await page
                .getByText("You're working in Offline Mode", { exact: true })
                .boundingBox();
            assert.ok(
                title.y >= values.notice.bottom - 1,
                'Offline message must clear the whole Wordfence notice'
            );
        }
    }
    try {
        for (const profile of ['compact', 'rtl']) {
            await open(profile);
            const expectedHeight = profile === 'compact' ? 32 : 64;
            await page.waitForFunction(
                (expected) =>
                    Math.abs(
                        document.getElementById('wpadminbar').getBoundingClientRect().height -
                            expected
                    ) < 1,
                expectedHeight
            );
            for (const state of [
                { width: 1440, height: 1000, folded: false },
                { width: 1440, height: 640, folded: true },
                { width: 900, height: 900, folded: false },
                { width: 900, height: 900, folded: true },
                { width: 390, height: 800, folded: false },
                { width: 320, height: 640, folded: false }
            ]) {
                await check(
                    profile +
                        ': Jetpack clears toolbar/sidebar at ' +
                        state.width +
                        'px ' +
                        (state.folded ? 'folded' : 'automatic/expanded'),
                    async () => {
                        await page.setViewportSize({ width: state.width, height: state.height });
                        // Core's stored folded state changes the real shell geometry without reloading the React app.
                        await page.evaluate(
                            (folded) => document.body.classList.toggle('folded', folded),
                            state.folded
                        );
                        await app.locator('.jp-admin-page__content').evaluate((e) => {
                            e.scrollTop = 0;
                        });
                        await page.waitForTimeout(150);
                        await geometry(true);
                        if (state.width === 1440 || state.width === 390)
                            await page.screenshot({
                                path: path.join(
                                    out,
                                    engine +
                                        '-' +
                                        profile +
                                        '-' +
                                        state.width +
                                        '-' +
                                        state.folded +
                                        '.png'
                                )
                            });
                    }
                );
            }
            if (profile === 'compact') {
                await page.setViewportSize({ width: 1440, height: 1000 });
                await page.evaluate(() => document.body.classList.add('folded'));
                fs.writeFileSync(
                    path.join(out, engine + '-controls.json'),
                    JSON.stringify(
                        await app.locator('button,input').evaluateAll((nodes) =>
                            nodes.map((e) => ({
                                tag: e.tagName,
                                text: e.textContent,
                                label: e.getAttribute('aria-label'),
                                role: e.getAttribute('role'),
                                type: e.getAttribute('type'),
                                pressed: e.getAttribute('aria-pressed'),
                                title: e.getAttribute('title')
                            }))
                        ),
                        null,
                        2
                    )
                );
                await check('Native feature filters remain clickable', async () => {
                    const inactive = app.getByRole('button', { name: /^Inactive(?:\s*\d+)?$/ });
                    await inactive.click();
                    await inactive.and(page.locator('[aria-pressed=true]')).waitFor();
                    await app.getByRole('button', { name: /^All(?:\s*\d+)?$/ }).click();
                    await app
                        .getByRole('button', { name: /^All(?:\s*\d+)?$/ })
                        .and(page.locator('[aria-pressed=true]'))
                        .waitFor();
                });
                await check('Native feature search remains editable', async () => {
                    const search = app
                        .locator('input[type=search],input[type=text],input:not([type])')
                        .first();
                    await search.fill('Forms');
                    assert.equal(await search.inputValue(), 'Forms');
                    assert.ok(
                        (await ink(search)) > 60,
                        'Search text must be painted above its backdrop'
                    );
                    await app
                        .getByRole('button', { name: 'Learn more about Forms', exact: true })
                        .waitFor();
                    await app
                        .getByRole('button', { name: 'Learn more about Activity Log', exact: true })
                        .waitFor({ state: 'hidden' });
                    await search.fill('');
                    await app
                        .getByRole('button', { name: 'Learn more about Activity Log', exact: true })
                        .waitFor();
                });
                await check('Native grid and list controls remain usable', async () => {
                    await app.getByRole('button', { name: 'List view', exact: true }).click();
                    await app
                        .getByRole('button', { name: 'List view', exact: true })
                        .and(page.locator('[aria-pressed=true]'))
                        .waitFor();
                    await geometry();
                    await app.getByRole('button', { name: 'Grid view', exact: true }).click();
                    await app
                        .getByRole('button', { name: 'Grid view', exact: true })
                        .and(page.locator('[aria-pressed=true]'))
                        .waitFor();
                });
                await check('Jetpack content remains scrollable in a short window', async () => {
                    await page.setViewportSize({ width: 900, height: 640 });
                    const distance = await app.evaluate((root) => {
                        const area = [...root.querySelectorAll('*')].find(
                            (e) =>
                                /auto|scroll/.test(getComputedStyle(e).overflowY) &&
                                e.scrollHeight > e.clientHeight + 40
                        );
                        if (!area) return -1;
                        area.scrollTop = 150;
                        return area.scrollTop;
                    });
                    assert.ok(distance > 0, 'Native Jetpack scroll container must remain usable');
                });
                await check('Mobile sidebar drawer still opens and closes', async () => {
                    await page.setViewportSize({ width: 390, height: 800 });
                    await page.locator('#wp-admin-bar-menu-toggle > a').click();
                    await page.waitForFunction(() =>
                        document.getElementById('wpwrap').classList.contains('wp-responsive-open')
                    );
                    await page.locator('#wp-admin-bar-menu-toggle > a').click();
                    await page.waitForFunction(
                        () =>
                            !document
                                .getElementById('wpwrap')
                                .classList.contains('wp-responsive-open')
                    );
                    await geometry();
                });
                await check('Mobile filter label is visible and selection works', async () => {
                    const select = app.locator('select').first();
                    await select.scrollIntoViewIfNeeded();
                    assert.equal(await select.inputValue(), 'all');
                    assert.ok(
                        (await ink(select)) > 60,
                        'Selected filter label must be painted above its backdrop'
                    );
                    await select.selectOption('inactive');
                    await select
                        .locator('option[value="inactive"]:checked')
                        .waitFor({ state: 'attached' });
                    await select.selectOption('all');
                    await select
                        .locator('option[value="all"]:checked')
                        .waitFor({ state: 'attached' });
                });
                await check('Full-screen onboarding keeps its native layout', async () => {
                    await page.evaluate(() =>
                        document.body.classList.add('jetpack-admin-full-screen')
                    );
                    assert.notEqual(
                        await page
                            .locator('#wpbody-content')
                            .evaluate((e) => getComputedStyle(e).position),
                        'fixed'
                    );
                    await page.evaluate(() =>
                        document.body.classList.remove('jetpack-admin-full-screen')
                    );
                });
            }
        }
        await check('Legacy Jetpack modules still fit on mobile', async () => {
            await context.setExtraHTTPHeaders({});
            await page.setViewportSize({ width: 390, height: 900 });
            await page.goto(base + '/wp-admin/admin.php?page=jetpack_modules', {
                waitUntil: 'domcontentloaded',
                timeout: 60000
            });
            await page.locator('#jp-plugin-container').waitFor();
            assert.ok(
                await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)
            );
        });
        await check('Jetpack adapter is absent from unrelated admin screens', async () => {
            await page.goto(base + '/wp-admin/options-general.php', {
                waitUntil: 'domcontentloaded',
                timeout: 60000
            });
            assert.equal(await page.locator('#aquila-compat-jetpack-css').count(), 0);
        });
    } catch (error) {
        results.push({
            name: 'Jetpack page initialization or navigation',
            pass: false,
            error: error.stack
        });
        await page.screenshot({ path: path.join(out, engine + '-navigation-failure.png') });
        throw error;
    } finally {
        fs.writeFileSync(
            path.join(out, 'jetpack-' + engine + '.json'),
            JSON.stringify(results, null, 2)
        );
        await browser.close();
    }
    console.log(
        results.length + ' Jetpack checks; ' + results.filter((r) => !r.pass).length + ' failed.'
    );
    if (results.some((r) => !r.pass)) process.exitCode = 1;
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
