/* Native access/nonce regressions, independent of third-party security products. */
const assert = require('node:assert/strict');
const { session, writeResults } = require('./helpers.cjs');
(async () => {
    const { browser, context, page, base, out, errors } = await session();
    const results = [];
    try {
        await page.goto(base + '/wp-admin/options-general.php?page=aquilaSettings', {
            waitUntil: 'networkidle'
        });
        const before = await page.locator('input[name=aquila_expected]').inputValue();
        const denied = await context.request.post(base + '/wp-admin/admin-post.php', {
            form: { action: 'aquila_workspace', _wpnonce: 'invalid', 'prefs[density]': 'compact' }
        });
        assert.equal(denied.status(), 403);
        results.push({ name: 'Invalid nonce rejects preference writes', pass: true });
        await page.reload({ waitUntil: 'networkidle' });
        assert.equal(await page.locator('input[name=aquila_expected]').inputValue(), before);
        results.push({ name: 'Rejected request preserves settings hash', pass: true });
        const anon = await browser.newContext();
        try {
            const response = await anon.request.get(
                base + '/wp-admin/options-general.php?page=aquilaSettings&tab=help'
            );
            assert.match(response.url(), /wp-login.php/);
            assert.doesNotMatch(await response.text(), /id="aq-support-report"/);
            results.push({ name: 'Anonymous users cannot read diagnostics', pass: true });
        } finally {
            await anon.close();
        }
        assert.deepEqual(errors, []);
    } finally {
        writeResults(out, 'auth-security', results);
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
