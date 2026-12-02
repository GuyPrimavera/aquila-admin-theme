const assert = require('node:assert/strict');
const { session, writeResults } = require('./helpers.cjs');
(async () => {
    const { browser, context, page, base, out, fixture, errors } = await session();
    const results = [];
    const go = (tab) =>
        page.goto(base + '/wp-admin/options-general.php?page=aquilaSettings&tab=' + tab, {
            waitUntil: 'networkidle'
        });
    const save = async () =>
        Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('form.aq-settings-form #submit').click()
        ]);
    const colours = () =>
        page
            .locator('.aq-color')
            .evaluateAll((nodes) => Object.fromEntries(nodes.map((n) => [n.id, n.value])));
    page.on('dialog', (dialog) => dialog.accept());
    try {
        await go('appearance');
        assert.equal(await page.locator('#full_color').count(), 0);
        const comfortableFont = await page
            .locator('#menu-plugins .wp-menu-name')
            .evaluate((e) => parseFloat(getComputedStyle(e).fontSize));
        await go('coloursettings');
        assert.ok(await page.locator('#full_color').isChecked());
        assert.equal(
            await page.locator('#full_color').getAttribute('name'),
            'aquilaColourSettings[full_color]'
        );
        assert.equal(
            await page
                .locator('#full_color')
                .locator('xpath=ancestor::tr/preceding-sibling::tr[1]')
                .innerText(),
            'Page and surfaces'
        );
        await page.locator('[data-preset="pine"]').click();
        await save();
        const saved = await colours();
        const surfaceKeys = await page.evaluate(() => aquilaSettings.surfaceColours);
        await page.locator('#full_color').uncheck();
        for (const id of surfaceKeys) {
            assert.ok(await page.locator('#' + id).isDisabled());
            assert.ok(await page.locator('#' + id).evaluate((e) => e.readOnly));
        }
        assert.deepEqual(await colours(), saved);
        const submitted = await page
            .locator('form.aq-settings-form')
            .evaluate((form) => Array.from(new FormData(form).keys()));
        for (const id of surfaceKeys)
            assert.ok(!submitted.includes('aquilaColourSettings[' + id + ']'));
        await page.locator('[data-preset="ocean"]').click();
        const partial = await colours();
        for (const id of surfaceKeys)
            assert.equal(partial[id], saved[id], 'A preset must preserve disabled ' + id);
        assert.notEqual(partial.aquila_primary_colour, saved.aquila_primary_colour);
        await save();
        assert.ok(
            await page.locator('body').evaluate((e) => e.classList.contains('aq-content-native'))
        );
        const recovery = await context.newPage();
        await recovery.goto(page.url() + '&aquila_native=1', { waitUntil: 'networkidle' });
        const nativeBackground = await recovery
            .locator('body')
            .evaluate((e) => getComputedStyle(e).backgroundColor);
        assert.equal(
            await page.locator('body').evaluate((e) => getComputedStyle(e).backgroundColor),
            nativeBackground
        );
        await recovery.close();
        assert.deepEqual(await colours(), partial);
        for (const id of surfaceKeys) {
            assert.ok(await page.locator('#' + id).isDisabled());
            assert.ok(
                await page
                    .locator('#' + id)
                    .locator('xpath=ancestor::fieldset[1]')
                    .locator('.wp-color-result')
                    .isDisabled()
            );
        }
        for (const id of surfaceKeys) {
            const swatch = await page.locator('#' + id).evaluate((input) => {
                const button = input
                    .closest('.wp-picker-container')
                    .querySelector('.wp-color-result');
                const sample = document.createElement('span');
                sample.style.backgroundColor = input.value;
                document.body.appendChild(sample);
                const expected = getComputedStyle(sample).backgroundColor;
                sample.remove();
                return { actual: getComputedStyle(button).backgroundColor, expected };
            });
            assert.equal(
                swatch.actual,
                swatch.expected,
                'Disabled controls must still show the saved swatch for ' + id
            );
        }
        await page.locator('#full_color').scrollIntoViewIfNeeded();
        await page.screenshot({ path: out + '/page-colours-off.png' });
        const nativeContext = await browser.newContext({
            storageState: process.env.AQUILA_TEST_STORAGE,
            ignoreHTTPSErrors: true,
            javaScriptEnabled: false
        });
        const native = await nativeContext.newPage();
        await native.goto(page.url(), { waitUntil: 'networkidle' });
        for (const id of surfaceKeys) {
            assert.ok(await native.locator('#' + id).isDisabled());
            assert.equal(await native.locator('#' + id).inputValue(), saved[id]);
        }
        await nativeContext.close();
        await page.locator('#full_color').check();
        for (const id of surfaceKeys) assert.ok(await page.locator('#' + id).isEnabled());
        await save();
        assert.ok(
            await page.locator('body').evaluate((e) => !e.classList.contains('aq-content-native'))
        );
        for (const id of surfaceKeys) assert.equal((await colours())[id], saved[id]);
        results.push({
            name: 'Page colours default on; off restores WordPress styling and preserves disabled saved values, including without JavaScript',
            pass: true
        });
        await go('workspace');
        await page.locator('#default_density').check();
        await save();
        assert.ok(
            await page.locator('body').evaluate((e) => e.classList.contains('aq-density-compact'))
        );
        const compactFont = await page
            .locator('#menu-plugins .wp-menu-name')
            .evaluate((e) => parseFloat(getComputedStyle(e).fontSize));
        assert.ok(compactFont < comfortableFont);
        for (const dir of ['ltr', 'rtl']) {
            await context.setExtraHTTPHeaders(
                dir === 'rtl' ? { 'X-Aquila-Test': fixture.token, 'X-Aquila-Case': 'rtl' } : {}
            );
            await page.setViewportSize({ width: 1440, height: 1000 });
            await go('workspace');
            await page.evaluate(() => {
                document.querySelector('#menu-plugins .aq-menu-label').textContent =
                    'All-in-One WP Migration and Backups';
                document.querySelector('#menu-settings .wp-submenu a .aq-menu-label').textContent =
                    'Duplicate Page with an exceptionally long submenu label';
                const menuName = document.querySelector('#menu-plugins .wp-menu-name');
                menuName.querySelectorAll('.update-plugins').forEach((badge) => badge.remove());
                const counter = document.createElement('span');
                counter.className = 'update-plugins';
                counter.textContent = '12';
                menuName.appendChild(counter);
            });
            for (const selector of [
                '#menu-plugins .aq-menu-label',
                '#menu-settings .wp-submenu a .aq-menu-label'
            ]) {
                const shape = await page
                    .locator(selector)
                    .first()
                    .evaluate((e) => ({
                        height: e.getBoundingClientRect().height,
                        line: parseFloat(getComputedStyle(e).lineHeight),
                        textOverflow: getComputedStyle(e).textOverflow,
                        overflow: e.scrollWidth > e.clientWidth
                    }));
                assert.ok(shape.height <= shape.line + 1);
                assert.equal(shape.textOverflow, 'ellipsis');
                assert.ok(shape.overflow);
            }
            const indentation = await page
                .locator('#menu-settings .wp-submenu a')
                .first()
                .evaluate((e) => getComputedStyle(e).paddingInlineStart);
            assert.equal(indentation, '10px');
            const brand = await page.locator('.aq-brand').evaluate((e) => {
                const box = e.getBoundingClientRect();
                const icon = e.querySelector('.aq-brand-full').getBoundingClientRect();
                return { top: icon.top - box.top, bottom: box.bottom - icon.bottom };
            });
            assert.ok(brand.top >= 3 && brand.bottom >= 3);
            const count = await page
                .locator('#menu-plugins > a .update-plugins:not(.count-0)')
                .evaluate((e) => {
                    const b = e.getBoundingClientRect();
                    const parent = e.closest('a').getBoundingClientRect();
                    return b.left >= parent.left && b.right <= parent.right;
                });
            assert.ok(count);
            await page.screenshot({ path: out + '/compact-menu-' + dir + '.png' });
            await page.locator('#collapse-button').click();
            await page.locator('#menu-plugins > a').hover();
            await page.locator('#menu-plugins .wp-submenu').waitFor({ state: 'visible' });
            await page.screenshot({ path: out + '/compact-folded-' + dir + '.png' });
            await page.locator('#collapse-button').click();
            await page.setViewportSize({ width: 900, height: 1000 });
            await page.locator('#menu-plugins > a').hover();
            await page.locator('#menu-plugins .wp-submenu').waitFor({ state: 'visible' });
            await page.screenshot({ path: out + '/compact-auto-fold-' + dir + '.png' });
            await page.setViewportSize({ width: 390, height: 1000 });
            await go('workspace');
            await page.locator('#wp-admin-bar-menu-toggle > a').click();
            assert.ok(await page.locator('#menu-settings > a').isVisible());
            assert.ok((await page.locator('#menu-settings > a').boundingBox()).height >= 44);
            await page.screenshot({ path: out + '/compact-mobile-' + dir + '.png' });
        }
        results.push({
            name: 'Compact menu uses smaller single-line labels, shallow submenus, visible counts and padded branding in LTR/RTL, folded, automatic and mobile layouts',
            pass: true
        });
        assert.deepEqual(errors, []);
        console.log(JSON.stringify(results, null, 2));
    } catch (error) {
        await page.screenshot({ path: out + '/compact-colours-failure.png', fullPage: true });
        throw error;
    } finally {
        writeResults(out, 'compact-colours', results);
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
