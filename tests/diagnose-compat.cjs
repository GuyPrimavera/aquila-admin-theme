const { chromium } = require('playwright'),
    fs = require('node:fs'),
    path = require('node:path');
(async () => {
    const out = process.env.AQUILA_TEST_ARTIFACTS,
        base = process.env.AQUILA_TEST_URL,
        data = JSON.parse(fs.readFileSync(path.join(out, '.integrations.json'))),
        browser = await chromium.launch(),
        context = await browser.newContext({ storageState: process.env.AQUILA_TEST_STORAGE }),
        page = await context.newPage(),
        results = [];
    try {
        await page.setViewportSize({ width: 390, height: 1000 });
        for (const route of [
            'index.php',
            'plugins.php',
            'admin.php?page=wc-settings',
            'admin.php?page=pmxi-admin-manage'
        ]) {
            await page.goto(base + '/wp-admin/' + route, { waitUntil: 'networkidle' });
            results.push({
                route,
                width: await page.evaluate(() => document.documentElement.scrollWidth),
                overflow: await page.locator('body *').evaluateAll((nodes) =>
                    nodes
                        .filter((e) => {
                            const r = e.getBoundingClientRect();
                            return r.width > 0 && r.right > innerWidth + 1;
                        })
                        .slice(0, 22)
                        .map((e) => {
                            const r = e.getBoundingClientRect(),
                                s = getComputedStyle(e);
                            return {
                                tag: e.tagName,
                                id: e.id,
                                cls: e.className,
                                right: r.right,
                                width: r.width,
                                minWidth: s.minWidth,
                                position: s.position,
                                whiteSpace: s.whiteSpace,
                                text: e.innerText?.slice(0, 70)
                            };
                        })
                )
            });
        }
        await page.setViewportSize({ width: 1440, height: 1000 });
        await page.goto(base + '/wp-admin/upload.php?mode=grid', { waitUntil: 'networkidle' });
        const selectors = [
            '#wpcontent',
            '#wpbody-content',
            '.media-frame',
            '.media-frame-content',
            '.media-frame-toolbar',
            '.media-toolbar',
            '.attachments-wrapper',
            '.attachments-browser',
            '.attachments',
            '.media-sidebar'
        ];
        results.push({
            route: 'media-geometry',
            body: await page.locator('body').getAttribute('class'),
            styles: await page
                .locator('link[id*="aquila-compat"]')
                .evaluateAll((nodes) => nodes.map((e) => e.id)),
            frameChildren: await page
                .locator('.media-frame-content')
                .first()
                .evaluate((e) =>
                    Array.from(e.children).map((n) => ({
                        tag: n.tagName,
                        cls: n.className,
                        rect: n.getBoundingClientRect().toJSON()
                    }))
                ),
            boxes: await page.locator(selectors.join(',')).evaluateAll((nodes) =>
                nodes.slice(0, 18).map((e) => {
                    const r = e.getBoundingClientRect(),
                        s = getComputedStyle(e);
                    return {
                        tag: e.tagName,
                        id: e.id,
                        cls: e.className,
                        rect: r.toJSON(),
                        position: s.position,
                        top: s.top,
                        left: s.left,
                        bottom: s.bottom,
                        height: s.height,
                        z: s.zIndex
                    };
                })
            )
        });
        await page.goto(base + '/wp-admin/nav-menus.php?action=edit&menu=' + data.menu, {
            waitUntil: 'networkidle'
        });
        results.push({
            route: 'icons',
            url: page.url(),
            triggers: await page.locator('.menu-item-wpmi_open').count(),
            visible: await page.locator('.menu-item-wpmi_open').evaluateAll((nodes) =>
                nodes.map((e) => ({
                    html: e.outerHTML,
                    rect: e.getBoundingClientRect().toJSON(),
                    display: getComputedStyle(e).display
                }))
            )
        });
        if (await page.locator('.menu-item-wpmi_open:visible').count()) {
            await page.locator('.menu-item-wpmi_open:visible').first().click();
            await page.waitForTimeout(500);
            results.push({
                route: 'icons-open',
                modal: await page.locator('.wpmi__modal').count(),
                icons: await page.locator('.wpmi__icon-map .attachment').count(),
                body: await page
                    .locator('.wpmi__modal')
                    .innerText()
                    .catch(() => null),
                geometry: await page
                    .locator(
                        '.wpmi__modal,.wpmi__modal .media-toolbar,.wpmi__modal .attachments,.wpmi__modal .attachment'
                    )
                    .evaluateAll((nodes) =>
                        nodes.slice(0, 8).map((e) => ({
                            cls: e.className,
                            rect: e.getBoundingClientRect().toJSON(),
                            top: getComputedStyle(e).top,
                            height: getComputedStyle(e).getPropertyValue('--aq-icon-filter-height'),
                            ready: e.dataset.aqModalReady,
                            inline: e.getAttribute('style')
                        }))
                    )
            });
            await page.screenshot({ path: path.join(out, 'diagnose-icons.png') });
        }
    } finally {
        fs.writeFileSync(path.join(out, 'diagnostics.json'), JSON.stringify(results, null, 2));
        await browser.close();
    }
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
