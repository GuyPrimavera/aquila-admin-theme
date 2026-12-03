/* Real CAPTCHA validation and independent login customiser ownership. */
const { chromium } = require('playwright'),
    fs = require('node:fs'),
    path = require('node:path'),
    assert = require('node:assert/strict');
const base = process.env.AQUILA_TEST_URL,
    out = process.env.AQUILA_TEST_ARTIFACTS,
    data = JSON.parse(fs.readFileSync(path.join(out, '.integrations.json')));
(async () => {
    const browser = await chromium.launch(),
        admin = await browser.newContext({ storageState: process.env.AQUILA_TEST_STORAGE }),
        context = await browser.newContext(),
        page = await context.newPage(),
        settings = await admin.newPage(),
        results = [];
    async function check(name, run) {
        try {
            await run();
            results.push({ name, pass: true });
            console.log('PASS: ' + name);
        } catch (e) {
            results.push({ name, pass: false, error: e.stack });
            console.log('FAIL: ' + name + ': ' + e.message);
            await page.screenshot({
                path: path.join(out, 'security-failure-' + results.length + '.png')
            });
        }
    }
    async function login() {
        await page.goto(base + '/wp-login.php', { waitUntil: 'load' });
        await page.locator('.aiowps-captcha-answer').waitFor();
    }
    try {
        await check('Real AIO CAPTCHA remains visible at mobile sizes', async () => {
            for (const width of [390, 320]) {
                await page.setViewportSize({ width, height: 900 });
                await login();
                assert.ok(await page.locator('.aiowps-captcha-answer').isVisible());
                assert.ok(
                    await page.evaluate(
                        () => document.documentElement.scrollWidth <= innerWidth + 1
                    )
                );
                await page.screenshot({
                    path: path.join(out, 'captcha-' + width + '.png'),
                    fullPage: true
                });
            }
        });
        await check('AIO CAPTCHA rejects an incorrect answer', async () => {
            await login();
            await page.locator('#user_login').fill(data.admin_login);
            await page.locator('#user_pass').fill('Aquila-Compatibility-42!');
            await page.locator('.aiowps-captcha-answer').fill('999');
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
                page.locator('#wp-submit').click()
            ]);
            assert.ok(/captcha|answer/i.test(await page.locator('#login_error').innerText()));
        });
        await check('Correct CAPTCHA completes native authentication', async () => {
            await login();
            let equation = await page.locator('.aiowps-captcha-equation').innerText();
            const words = [
                'zero',
                'one',
                'two',
                'three',
                'four',
                'five',
                'six',
                'seven',
                'eight',
                'nine',
                'ten',
                'eleven',
                'twelve',
                'thirteen',
                'fourteen',
                'fifteen',
                'sixteen',
                'seventeen',
                'eighteen',
                'nineteen',
                'twenty'
            ];
            words.forEach(
                (word, n) =>
                    (equation = equation.replace(new RegExp('\\b' + word + '\\b', 'gi'), String(n)))
            );
            const m = equation.match(/(\d+)\s*([+−×])\s*(\d+)/);
            assert.ok(m, equation);
            const a = Number(m[1]),
                b = Number(m[3]),
                answer = m[2] === '+' ? a + b : m[2] === '−' ? a - b : a * b;
            await page.locator('#user_login').fill(data.admin_login);
            await page.locator('#user_pass').fill('Aquila-Compatibility-42!');
            await page.locator('.aiowps-captcha-answer').fill(String(answer));
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
                page.locator('#wp-submit').click()
            ]);
            const nonce = await (
                await context.request.get(base + '/wp-admin/admin-ajax.php?action=rest-nonce')
            ).text();
            const me = await context.request.get(base + '/?rest_route=/wp/v2/users/me', {
                headers: { 'X-WP-Nonce': nonce }
            });
            assert.equal(me.status(), 200);
            assert.equal((await me.json()).slug, data.admin_login);
        });
        await check('Login opt-out leaves LoginPress in control', async () => {
            await settings.goto(
                base + '/wp-admin/options-general.php?page=aquilaSettings&tab=generalsettings',
                { waitUntil: 'domcontentloaded' }
            );
            await settings.locator('#aquila_chk_loginDisable').check();
            await Promise.all([
                settings.waitForNavigation({ waitUntil: 'domcontentloaded' }),
                settings.locator('form.aq-settings-form [type=submit]').first().click()
            ]);
            const anon = await browser.newContext();
            try {
                const p = await anon.newPage();
                await p.goto(base + '/wp-login.php');
                assert.equal(await p.locator('#aquila-login-css,#aquila-controls-css').count(), 0);
                assert.ok(
                    (await p.locator('[href*="loginpress"],style[id*="loginpress"]').count()) > 0
                );
                assert.equal(await p.locator('.aq-login-heading').count(), 0);
            } finally {
                await anon.close();
            }
        });
    } finally {
        fs.writeFileSync(path.join(out, 'security.json'), JSON.stringify(results, null, 2));
        await browser.close();
    }
    if (results.some((x) => !x.pass)) process.exitCode = 1;
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
