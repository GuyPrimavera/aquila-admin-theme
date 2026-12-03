const { test, expect } = require('@playwright/test');
const { environment } = require('../helpers.cjs');
const { base, fixture } = environment();
const failedAssets = new WeakMap();
test.beforeEach(async ({ page }) => {
    const failures = [];
    failedAssets.set(page, failures);
    page.on('response', (response) => {
        if (response.url().includes('aquila-admin-theme/assets/') && response.status() >= 400)
            failures.push(response.status() + ' ' + response.url());
    });
});
test.afterEach(async ({ page }) => {
    expect(failedAssets.get(page)).toEqual([]);
});
for (const mode of ['light', 'dark', 'compact']) {
    test('settings and open controls: ' + mode, async ({ page }) => {
        await page.setExtraHTTPHeaders({
            'X-Aquila-Test': fixture.token,
            'X-Aquila-Case': 'visual-' + mode
        });
        await page.goto(base + '/wp-admin/options-general.php?page=aquilaSettings', {
            waitUntil: 'networkidle'
        });
        await expect(page.locator('html')).toHaveCSS(
            'color-scheme',
            mode === 'dark' ? 'dark' : 'light'
        );
        if (process.env.AQUILA_VISUAL_NEGATIVE === '1')
            await page.addStyleTag({
                content: '.aq-settings-form {background: #e00000 !important;}'
            });
        await page.locator('#enabled').focus();
        await page.addStyleTag({
            content:
                '#wpadminbar { visibility: hidden !important; } .aq-settings-form .submit { position: static !important; }'
        });
        await expect(page.locator('.aq-settings-form')).toHaveScreenshot(
            'settings-' + mode + '.png',
            { maxDiffPixelRatio: 0.001 }
        );
        await page.goto(
            base + '/wp-admin/options-general.php?page=aquilaSettings&tab=logosettings',
            { waitUntil: 'networkidle' }
        );
        await expect(page.locator('.aq-settings-form')).toHaveScreenshot(
            'branding-' + mode + '.png'
        );
        await page.goto(
            base + '/wp-admin/options-general.php?page=aquilaSettings&tab=coloursettings',
            { waitUntil: 'networkidle' }
        );
        await page.locator('.wp-color-result').first().click();
        await expect(page.locator('.wp-picker-holder').first()).toHaveScreenshot(
            'picker-' + mode + '.png'
        );
    });
}
test('mobile settings reflow', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.setExtraHTTPHeaders({
        'X-Aquila-Test': fixture.token,
        'X-Aquila-Case': 'visual-light'
    });
    await page.goto(base + '/wp-admin/options-general.php?page=aquilaSettings&tab=logosettings', {
        waitUntil: 'networkidle'
    });
    await page.addStyleTag({
        content: '.aq-settings-form .submit { position: static !important; }'
    });
    await expect(page.locator('.aq-settings')).toHaveScreenshot('mobile-branding.png');
});
for (const mode of ['light', 'dark']) {
    test('navigation and sidebar dropdowns: ' + mode, async ({ page }) => {
        await page.setExtraHTTPHeaders({
            'X-Aquila-Test': fixture.token,
            'X-Aquila-Case': 'visual-' + mode
        });
        await page.goto(base + '/wp-admin/options-general.php?page=aquilaSettings', {
            waitUntil: 'networkidle'
        });
        await page.locator('#menu-dashboard > a').hover();
        await expect(page.locator('#menu-dashboard > .wp-submenu')).toHaveScreenshot(
            'sidebar-flyout-' + mode + '.png'
        );
        await page.locator('#collapse-button').click();
        await page.locator('#menu-dashboard > a').hover();
        await expect(page.locator('#menu-dashboard > a')).toHaveScreenshot(
            'sidebar-folded-' + mode + '.png'
        );
        await expect(page.locator('#menu-dashboard > .wp-submenu')).toHaveScreenshot(
            'sidebar-folded-flyout-' + mode + '.png'
        );
        await page.locator('.aq-brand-toggle').hover();
        await expect(page.locator('#aq-brand-menu')).toHaveScreenshot(
            'sidebar-brand-dropdown-' + mode + '.png'
        );
    });
}
