/* Audit painted navigation controls and open UI states, with protected local fixtures. */
const browsers = require('playwright');
const Axe = require('@axe-core/playwright').default;
const { choosePalette } = require('./helpers.cjs');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const base = process.env.AQUILA_TEST_URL;
const directory = process.env.AQUILA_TEST_ARTIFACTS;
const engine = process.env.AQUILA_BROWSER || 'chromium';
if (
    !base ||
    !directory ||
    !process.env.AQUILA_TEST_STORAGE ||
    !process.env.AQUILA_TEST_FIXTURE ||
    !['chromium', 'firefox', 'webkit'].includes(engine)
)
    throw new Error('Use a protected local browser fixture.');
const fixture = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_FIXTURE, 'utf8'));
(async () => {
    const browser = await browsers[engine].launch();
    const context = await browser.newContext({
        storageState: process.env.AQUILA_TEST_STORAGE,
        ignoreHTTPSErrors: true,
        reducedMotion: 'reduce',
        viewport: { width: 1440, height: 1000 }
    });
    const page = await context.newPage();
    const results = [];
    const errors = [];
    page.on('pageerror', (error) => errors.push(error.message));
    page.on('dialog', (dialog) => dialog.accept());
    async function go(route) {
        const r = await page.goto(base + '/wp-admin/' + route, { waitUntil: 'networkidle' });
        assert.ok(r.status() < 400);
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
        } catch (error) {
            results.push({ name, pass: false, error: error.message });
            console.log('FAIL: ' + name + ': ' + error.message);
            await page.screenshot({
                path: path.join(directory, engine + '-audit-failure-' + results.length + '.png')
            });
        }
    }
    async function display(mode, density) {
        await context.setExtraHTTPHeaders({});
        await page.setViewportSize({ width: 1440, height: 1000 });
        await choosePalette(page, base, mode);
        await go('index.php?page=aquilaWorkspace');

        await page.locator('[name="prefs[density]"]').selectOption(density);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('form.aq-settings-form [type=submit]').first().click()
        ]);
    }
    async function direction(dir) {
        await context.setExtraHTTPHeaders(
            dir === 'rtl' ? { 'X-Aquila-Test': fixture.token, 'X-Aquila-Case': 'rtl' } : {}
        );
    }
    async function fold(value) {
        if ((await page.locator('body').evaluate((e) => e.classList.contains('folded'))) !== value)
            await page.locator('#collapse-button').evaluate((e) => e.click());
        await page.locator('#collapse-button').scrollIntoViewIfNeeded();
    }
    async function glyphCentre(targetPage = page) {
        const icon = targetPage.locator('#collapse-button .collapse-button-icon');
        const colour = await icon.evaluate((e) => getComputedStyle(e).color);
        const png = (await icon.screenshot({ animations: 'disabled' })).toString('base64');
        return targetPage.evaluate(
            async ({ png, colour }) => {
                const image = new Image();
                image.src = 'data:image/png;base64,' + png;
                await image.decode();
                const c = document.createElement('canvas');
                c.width = image.width;
                c.height = image.height;
                const ctx = c.getContext('2d');
                ctx.drawImage(image, 0, 0);
                const pixels = ctx.getImageData(0, 0, c.width, c.height).data;
                const swatch = document.createElement('canvas').getContext('2d');
                swatch.fillStyle = colour;
                swatch.fillRect(0, 0, 1, 1);
                const ink = swatch.getImageData(0, 0, 1, 1).data;
                // The corner is clear, so each pixel's colour gives its ink coverage.
                const background = Array.from(pixels.slice(0, 3));
                const difference = background.map((component, i) => ink[i] - component);
                const distance = difference.reduce((sum, delta) => sum + delta * delta, 0);
                if (!distance) return null;
                const points = [];
                let inkArea = 0;
                for (let y = 0; y < c.height; y++)
                    for (let x = 0; x < c.width; x++) {
                        const i = (y * c.width + x) * 4;
                        const coverage =
                            difference.reduce(
                                (sum, delta, k) => sum + (pixels[i + k] - background[k]) * delta,
                                0
                            ) / distance;
                        inkArea += Math.max(0, Math.min(coverage, 1));
                        if (coverage >= 0.25) points.push([x, y]);
                    }
                if (!points.length) return null;
                const xs = points.map((p) => p[0]),
                    ys = points.map((p) => p[1]);
                return {
                    dx: (Math.min(...xs) + Math.max(...xs) + 1) / 2 - c.width / 2,
                    dy: (Math.min(...ys) + Math.max(...ys) + 1) / 2 - c.height / 2,
                    inkArea: Number(inkArea.toFixed(2))
                };
            },
            { png, colour }
        );
    }
    try {
        for (const mode of ['brand', 'dark'])
            for (const density of ['comfortable', 'compact']) {
                await display(mode, density);
                for (const dir of ['ltr', 'rtl']) {
                    await direction(dir);
                    await go('options-general.php?page=aquilaSettings');
                    for (const folded of [false, true])
                        await check(
                            [
                                mode,
                                density,
                                dir,
                                folded ? 'folded' : 'expanded',
                                'collapse control'
                            ].join(' '),
                            async () => {
                                await fold(folded);
                                const button = page.locator('#collapse-button');
                                await button.hover();
                                const icon = await page
                                    .locator('.collapse-button-icon')
                                    .boundingBox();
                                const box = await button.boundingBox();
                                assert.ok(
                                    Math.abs(icon.y + icon.height / 2 - box.y - box.height / 2) < 2
                                );
                                const glyph = await glyphCentre();
                                assert.ok(
                                    glyph &&
                                        glyph.inkArea > 20 &&
                                        Math.abs(glyph.dx) <= 2 &&
                                        Math.abs(glyph.dy) <= 2,
                                    JSON.stringify(glyph)
                                );
                                const flip = await page
                                    .locator('.collapse-button-icon')
                                    .evaluate((e) => {
                                        const svg = e.querySelector('svg');
                                        const t = svg
                                            ? getComputedStyle(svg).transform
                                            : getComputedStyle(e, '::after').transform;
                                        return t !== 'none' && new DOMMatrix(t).a < 0;
                                    });
                                assert.equal(flip, (dir === 'rtl') !== folded);
                                if (folded) {
                                    assert.equal(
                                        await page.locator('.collapse-button-label').isVisible(),
                                        false
                                    );
                                    assert.ok(
                                        Math.abs(icon.x + icon.width / 2 - box.x - box.width / 2) <
                                            2
                                    );
                                } else {
                                    const label = await page
                                        .locator('.collapse-button-label')
                                        .boundingBox();
                                    assert.ok(
                                        dir === 'rtl'
                                            ? label.x + label.width <= icon.x - 6
                                            : icon.x + icon.width <= label.x - 6
                                    );
                                }
                                await button.screenshot({
                                    path: path.join(
                                        directory,
                                        [
                                            engine,
                                            mode,
                                            density,
                                            dir,
                                            folded ? 'folded' : 'expanded'
                                        ].join('-') + '.png'
                                    )
                                });
                            }
                        );
                    await check(
                        [mode, density, dir, 'automatic collapse at 900px'].join(' '),
                        async () => {
                            await page.setViewportSize({ width: 900, height: 1000 });
                            await go('options-general.php?page=aquilaSettings');
                            await page.evaluate(() => {
                                document.body.classList.remove('folded');
                                document.body.classList.add('auto-fold');
                            });
                            await page.locator('#collapse-button').scrollIntoViewIfNeeded();
                            const glyph = await glyphCentre();
                            assert.ok(glyph && Math.abs(glyph.dy) <= 2);
                            assert.equal(
                                await page.locator('.collapse-button-label').isVisible(),
                                false
                            );
                            await page.setViewportSize({ width: 1440, height: 1000 });
                        }
                    );
                }
            }
        await display('brand', 'compact');
        await go('options-general.php?page=aquilaSettings');
        await check('Collapse control supports keyboard focus, Space and Enter', async () => {
            await fold(false);
            await page.keyboard.press('Tab');
            const button = page.locator('#collapse-button');
            await button.focus();
            assert.ok(await button.evaluate((e) => e.matches(':focus-visible')));
            assert.equal(await button.evaluate((e) => getComputedStyle(e).outlineStyle), 'solid');
            await page.keyboard.press('Space');
            await page.waitForFunction(() => document.body.classList.contains('folded'));
            assert.equal(await button.getAttribute('aria-expanded'), 'false');
            await page.keyboard.press('Enter');
            await page.waitForFunction(() => !document.body.classList.contains('folded'));
            assert.equal(await button.getAttribute('aria-expanded'), 'true');
        });
        await check('Collapse glyph stays centred at 150% display scaling', async () => {
            const scaled = await browser.newContext({
                storageState: process.env.AQUILA_TEST_STORAGE,
                ignoreHTTPSErrors: true,
                reducedMotion: 'reduce',
                deviceScaleFactor: 1.5,
                viewport: { width: 1440, height: 1000 }
            });
            try {
                const sp = await scaled.newPage();
                await sp.goto(base + '/wp-admin/options-general.php?page=aquilaSettings', {
                    waitUntil: 'networkidle'
                });
                await sp.locator('#collapse-button').scrollIntoViewIfNeeded();
                const glyph = await glyphCentre(sp);
                assert.ok(
                    glyph && Math.abs(glyph.dx) <= 2 && Math.abs(glyph.dy) <= 2,
                    JSON.stringify(glyph)
                );
            } finally {
                await scaled.close();
            }
        });
        await check('Long collapse label wraps without overlapping its icon', async () => {
            const label = page.locator('.collapse-button-label');
            const old = await label.textContent();
            try {
                await label.evaluate(
                    (e) =>
                        (e.textContent =
                            'Collapse the administration navigation menu with a longer translated label')
                );
                const box = await page.locator('#collapse-button').boundingBox();
                const text = await label.boundingBox();
                const icon = await page.locator('.collapse-button-icon').boundingBox();
                assert.ok(
                    text.x >= icon.x + icon.width + 6 && text.x + text.width <= box.x + box.width
                );
                assert.ok(Math.abs(text.y + text.height / 2 - icon.y - icon.height / 2) < 2);
            } finally {
                await label.evaluate((e, text) => (e.textContent = text), old);
            }
        });
        await display('dark', 'compact');
        for (const dir of ['ltr', 'rtl'])
            for (const width of [390, 320]) {
                await direction(dir);
                await page.setViewportSize({ width, height: 700 });
                await go('options-general.php?page=aquilaSettings&tab=coloursettings');
                await check(
                    'Open ' + dir + ' picker fits at ' + width + 'px and stays above Save Changes',
                    async () => {
                        const button = page.locator('.wp-color-result').last();
                        await button.scrollIntoViewIfNeeded();
                        await button.click();
                        const picker = page.locator('.wp-picker-active .wp-picker-holder');
                        await picker.locator('.iris-picker').waitFor({ state: 'visible' });
                        const rect = await picker.boundingBox();
                        assert.ok(
                            rect.x >= 0 && rect.x + rect.width <= width + 1,
                            JSON.stringify(rect)
                        );
                        assert.ok(
                            await page.evaluate(
                                () => document.documentElement.scrollWidth <= innerWidth + 1
                            )
                        );
                        const obscured = await picker.evaluate((el) => {
                            const r = el.getBoundingClientRect();
                            const hits = [];
                            for (
                                let y = Math.max(r.top + 10, 80);
                                y < Math.min(r.bottom - 5, innerHeight - 5);
                                y += 15
                            ) {
                                const node = document.elementFromPoint(r.left + 50, y);
                                if (node && !el.contains(node))
                                    hits.push(node.tagName + '.' + node.className);
                            }
                            return hits;
                        });
                        assert.deepEqual(obscured, []);
                        await page.screenshot({
                            path: path.join(
                                directory,
                                engine + '-picker-' + dir + '-' + width + '.png'
                            )
                        });
                    }
                );
            }
        await direction('ltr');
        await page.setViewportSize({ width: 1440, height: 900 });
        await go('options-general.php?page=aquilaSettings&tab=logosettings');
        await check('Dark media dialog tabs have readable text', async () => {
            await page.locator('.aq-upload').first().click();
            await page.locator('.media-modal').waitFor();
            const scan = await new Axe({ page })
                .include('.media-modal')
                .withRules(['color-contrast'])
                .analyze();
            assert.deepEqual(
                scan.violations.map((v) => v.nodes.map((n) => n.target)),
                []
            );
            await page.screenshot({ path: path.join(directory, engine + '-dark-media.png') });
            await page.locator('.media-modal-close').click();
        });
        await check('Image removal updates preview and unsaved-change status', async () => {
            const input = page.locator('.aq-logo-field input').first();
            const original = await input.inputValue();
            if (!original) {
                await input.fill(
                    base + '/wp-content/plugins/aquila-admin-theme/images/aqlMini.png'
                );
                await input.dispatchEvent('change');
            }
            await page.locator('.aq-clear').first().click();
            assert.equal(await input.inputValue(), '');
            assert.equal(await page.locator('.aq-logo-preview').first().isVisible(), false);
            assert.equal(await page.locator('form.aq-form-dirty').count(), original ? 1 : 0);
            await input.fill(original);
            await input.dispatchEvent('change');
            assert.equal(await page.locator('form.aq-form-dirty').count(), 0);
        });
        for (const height of [420, 360])
            await check(
                'Toolbar menu and nested actions fit a ' + height + 'px-high window',
                async () => {
                    await page.setViewportSize({ width: 1440, height });
                    await go('index.php');
                    const trigger = page.locator('#wp-admin-bar-aquila-more > .ab-item');
                    if (!(await trigger.count())) return;
                    await trigger.focus();
                    await page.keyboard.press('Enter');
                    const menu = page.locator('#wp-admin-bar-aquila-more > .ab-sub-wrapper');
                    await menu.waitFor({ state: 'visible' });
                    const box = await menu.boundingBox();
                    assert.ok(box.y >= 0 && box.y + box.height <= height);
                    const parent = menu.locator('> .ab-submenu > li.menupop').last();
                    if (await parent.count()) {
                        await parent.locator('> .ab-item').hover();
                        const nested = parent.locator('> .ab-sub-wrapper');
                        await nested.waitFor({ state: 'visible' });
                        await nested.locator('.ab-item').last().focus();
                        const action = await nested.locator('.ab-item').last().boundingBox();
                        assert.ok(
                            action.y >= 0 && action.y + action.height <= height,
                            JSON.stringify(action)
                        );
                    }
                }
            );
        assert.deepEqual(errors, []);
    } finally {
        fs.writeFileSync(
            path.join(directory, 'ui-audit-' + engine + '.json'),
            JSON.stringify({ results, errors }, null, 2)
        );
        await browser.close();
    }
    console.log(
        results.filter((r) => r.pass).length +
            '/' +
            results.length +
            ' audit checks passed in ' +
            engine
    );
    assert.ok(results.every((r) => r.pass));
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
