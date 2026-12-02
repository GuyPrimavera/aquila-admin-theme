/* Capture real UI and a code-rendered directory banner; use a disposable network. */
const { chromium } = require('playwright'),
    path = require('node:path'),
    fs = require('node:fs');
(async () => {
    const base = process.env.AQUILA_TEST_URL,
        out = process.env.AQUILA_RELEASE_ASSETS;
    if (!base || !out || !process.env.AQUILA_TEST_STORAGE)
        throw new Error('Disposable capture environment required.');
    fs.mkdirSync(out, { recursive: true });
    const browser = await chromium.launch(),
        context = await browser.newContext({
            storageState: process.env.AQUILA_TEST_STORAGE,
            viewport: { width: 1440, height: 1000 },
            reducedMotion: 'reduce'
        }),
        page = await context.newPage();
    page.on('dialog', (d) => d.accept());
    const go = async (route) => {
        await page.goto(base + '/wp-admin/' + route, { waitUntil: 'networkidle' });
    };
    try {
        await go('index.php');
        await page.screenshot({ path: path.join(out, 'screenshot-1.png') });
        await go('options-general.php?page=aquilaSettings&tab=coloursettings');
        await page.screenshot({ path: path.join(out, 'screenshot-2.png') });
        await go('options-general.php?page=aquilaSettings&tab=logosettings');
        await page.screenshot({ path: path.join(out, 'screenshot-3.png') });
        await go('index.php?page=aquilaWorkspace');
        await page.screenshot({ path: path.join(out, 'screenshot-4.png') });
        await page.locator('[name="prefs[mode]"]').selectOption('dark');
        await Promise.all([
            page.waitForNavigation(),
            page.locator('form.aq-settings-form [type=submit]').first().click()
        ]);
        await go('options-general.php?page=aquilaSettings');
        await page.screenshot({ path: path.join(out, 'screenshot-5.png') });
        await go('network/settings.php?page=aquilaNetwork');
        await page
            .locator('.aq-network-section')
            .filter({
                has: page.locator(
                    '[name="policy[rules][aquilaColourSettings][aquila_primary_colour][value]"]'
                )
            })
            .evaluate((e) => (e.open = true));
        await page.screenshot({ path: path.join(out, 'screenshot-6.png') });
        const anon = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
        try {
            const login = await anon.newPage();
            await login.goto(base + '/wp-login.php', { waitUntil: 'networkidle' });
            await login.screenshot({ path: path.join(out, 'screenshot-7.png') });
        } finally {
            await anon.close();
        }
        const banner = await browser.newPage();
        for (const scale of [1, 2]) {
            await banner.setViewportSize({ width: 772 * scale, height: 250 * scale });
            await banner.setContent(
                `<!doctype html><html><head><meta charset="utf-8"><style>*{box-sizing:border-box}body{margin:0;background:#151831;font-family:Arial,sans-serif;color:white;overflow:hidden}.canvas{position:relative;width:772px;height:250px;overflow:hidden;transform:scale(${scale});transform-origin:0 0;background:radial-gradient(ellipse at 90% 100%,#6240f5 0,transparent 65%),#151831;padding:30px 36px}.eyebrow{font-size:12px;font-weight:700;letter-spacing:3px;color:#c4b8ff}.title{font-size:42px;font-weight:700;letter-spacing:-1px;margin:14px 0 10px}.copy{font-size:18px;line-height:1.4;color:#e5e1ff;width:430px}.chips{display:flex;gap:8px;margin-top:23px}.chips span{font-size:11px;padding:7px 10px;border:1px solid #8f7cd7;border-radius:20px;color:#f3f0ff}.preview{position:absolute;left:535px;top:34px;width:268px;height:202px;background:#f7f8ff;border:1px solid #c6bfff;border-radius:13px;box-shadow:0 12px 30px #080a1f66;transform:rotate(-5deg);padding:13px}.bar{border-bottom:1px solid #e1e4f5;height:21px;color:#24263e;font-size:10px;font-weight:bold}.grid{display:grid;grid-template-columns:62px 1fr;gap:10px;margin-top:12px}.nav{background:#151831;border-radius:7px;padding:8px;color:#eee;font-size:8px;line-height:24px}.active{display:block;background:#6545ff;border-radius:4px;padding-left:4px}.cards{display:grid;gap:8px}.card{border:1px solid #e1e4f5;border-radius:7px;background:white;padding:10px;color:#17182f;font-size:10px;line-height:1.5}.card small{display:block;color:#646881;font-size:8px}.badge{position:absolute;top:22px;right:25px;border:1px solid #aa9ee5;border-radius:20px;padding:6px 10px;font-size:11px}</style></head><body><main class="canvas"><div class="eyebrow">AQUILA ADMIN THEME</div><div class="title">A clearer workspace.</div><div class="copy">Your colours. Your layout.<br>Your WordPress, working beautifully.</div><div class="chips"><span>Custom branding</span><span>Compact mode</span><span>Network defaults</span></div><div class="preview" aria-hidden="true"><div class="bar">Your WordPress workspace</div><div class="grid"><div class="nav"><span class="active">Dashboard</span>Posts<br>Media<br>Settings</div><div class="cards"><div class="card">Make it yours<small>Colours, branding and layout</small></div><div class="card">Stay in control<small>Native WordPress controls</small></div></div></div></div></main></body></html>`
            );
            await banner.screenshot({
                path: path.join(out, `banner-${772 * scale}x${250 * scale}.png`)
            });
        }
        await banner.close();
    } finally {
        await browser.close();
    }
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
