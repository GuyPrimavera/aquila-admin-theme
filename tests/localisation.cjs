/* Bundled translation, spelling, fallback, live-preview and responsive-layout checks. */
const assert = require('node:assert/strict');
const { session, writeResults } = require('./helpers.cjs');
(async () => {
    const { browser, context, page, base, fixture, out, errors } = await session();
    const results = [];
    try {
        for (const locale of ['en_US', 'en_GB', 'it_IT', 'ar']) {
            await context.setExtraHTTPHeaders({
                'X-Aquila-Test': fixture.token,
                'X-Aquila-Case': 'locale-' + locale
            });
            for (const width of locale === 'it_IT' ? [1440, 390, 320] : [1440, 390]) {
                await page.setViewportSize({ width, height: 1000 });
                for (const tab of [
                    'appearance',
                    'coloursettings',
                    'logosettings',
                    'workspace',
                    'generalsettings',
                    'customcss',
                    'backups',
                    'help'
                ]) {
                    await page.goto(
                        base + '/wp-admin/options-general.php?page=aquilaSettings&tab=' + tab,
                        { waitUntil: 'networkidle' }
                    );
                    assert.ok(
                        (await page.locator('html').getAttribute('lang')).startsWith(
                            locale.replace('_', '-')
                        )
                    );
                    assert.equal(
                        await page.locator('html').evaluate((e) => getComputedStyle(e).direction),
                        locale === 'ar' ? 'rtl' : 'ltr'
                    );
                    assert.ok(
                        await page.evaluate(
                            () => document.documentElement.scrollWidth <= innerWidth + 1
                        ),
                        locale + ' overflow in ' + tab
                    );
                    assert.ok(await page.locator('#aq-settings-query').isVisible());
                    assert.equal(
                        await page.locator('.aq-settings-heading h1').innerText(),
                        locale === 'it_IT'
                            ? 'La tua area di lavoro, a modo tuo.'
                            : 'Your workspace, your way.'
                    );
                    if (tab === 'coloursettings') {
                        const label =
                            locale === 'it_IT'
                                ? 'Usa i colori personalizzati delle pagine'
                                : locale === 'en_US'
                                  ? 'Use custom page colors'
                                  : 'Use custom page colours';
                        assert.equal(
                            await page.locator('label[for=full_color]').innerText(),
                            label
                        );
                        await page.locator('[data-preset=pine]').click();
                        assert.equal(
                            await page.locator('#aq-preset-status').innerText(),
                            locale === 'it_IT'
                                ? 'Combinazione selezionata: Pino'
                                : 'Selected preset: Pine'
                        );
                        assert.ok(
                            (await page.locator('#aq-contrast-results').innerText()).startsWith(
                                locale === 'it_IT' ? 'Verifiche del contrasto' : 'Contrast checks'
                            )
                        );
                        await page.locator('#aq-preview-reset').click();
                        await page.screenshot({
                            path: out + '/' + locale + '-colours-' + width + '.png'
                        });
                    }
                    if (tab === 'backups') {
                        const label =
                            locale === 'it_IT'
                                ? 'Crea un backup e ripristina tutte le impostazioni predefinite'
                                : 'Back up and restore all defaults';
                        assert.equal(await page.locator('#aq-reset-all').innerText(), label);
                    }
                    if (tab === 'help')
                        assert.equal(
                            JSON.parse(await page.locator('#aq-support-report').inputValue())
                                .locale,
                            locale
                        );
                    results.push({ name: locale + ' ' + tab + ' ' + width, pass: true });
                }
                console.log('PASS: ' + locale + ' all 8 tabs at ' + width + 'px');
            }
        }
        assert.deepEqual(errors, []);
    } catch (error) {
        await page.screenshot({ path: out + '/localisation-failure.png', fullPage: true });
        console.error(
            await page.evaluate(() =>
                Array.from(document.querySelectorAll('.aq-settings *'))
                    .filter((e) => e.getBoundingClientRect().right > innerWidth + 1)
                    .map((e) => e.tagName + '#' + e.id + '.' + e.className)
            )
        );
        throw error;
    } finally {
        writeResults(out, 'localisation', results);
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
