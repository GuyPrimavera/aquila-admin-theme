/* Shared setup for isolated browser regressions. No production credentials. */
const fs = require('node:fs');
const path = require('node:path');
const browsers = require('playwright');
function environment() {
    const base = process.env.AQUILA_TEST_URL;
    const out = process.env.AQUILA_TEST_ARTIFACTS;
    const engine = process.env.AQUILA_BROWSER || 'chromium';
    if (
        !base ||
        !out ||
        !process.env.AQUILA_TEST_STORAGE ||
        !process.env.AQUILA_TEST_FIXTURE ||
        !['chromium', 'firefox', 'webkit'].includes(engine)
    )
        throw new Error('A protected disposable browser fixture is required.');
    const fixture = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_FIXTURE, 'utf8'));
    if (typeof fixture.token !== 'string' || fixture.token.length !== 64)
        throw new Error('Invalid fixture.');
    return { base, out, engine, fixture };
}
async function session(options = {}) {
    const env = environment();
    const browser = await browsers[env.engine].launch();
    try {
        const context = await browser.newContext({
            storageState: process.env.AQUILA_TEST_STORAGE,
            ignoreHTTPSErrors: true,
            viewport: { width: 1440, height: 1000 },
            reducedMotion: 'reduce',
            ...options
        });
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', (error) => errors.push(error.message));
        return { ...env, browser, context, page, errors };
    } catch (error) {
        await browser.close();
        throw error;
    }
}
function writeResults(out, name, results) {
    fs.mkdirSync(out, { recursive: true });
    fs.writeFileSync(path.join(out, name + '.json'), JSON.stringify(results, null, 2));
}
module.exports = { environment, session, writeResults };

/* Shared palette setup replaces the retired per-user appearance selector. */
async function choosePalette(page, base, mode) {
    await page.goto(base + '/wp-admin/options-general.php?page=aquilaSettings&tab=coloursettings', {
        waitUntil: 'networkidle'
    });
    await page.locator('#full_color').check();
    await page.locator('[data-preset="' + (mode === 'dark' ? 'dark' : 'light') + '"]').click();
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        page.locator('form.aq-settings-form [type=submit]').first().click()
    ]);
}
module.exports.choosePalette = choosePalette;
