/* Small paired benchmark; results are local measurements, not production guarantees. */
const { chromium } = require('playwright'),
    fs = require('node:fs'),
    path = require('node:path'),
    assert = require('node:assert/strict');
(async () => {
    const out = process.env.AQUILA_TEST_ARTIFACTS,
        base = process.env.AQUILA_TEST_URL,
        fixture = JSON.parse(fs.readFileSync(process.env.AQUILA_TEST_FIXTURE));
    const browser = await chromium.launch(),
        context = await browser.newContext({ storageState: process.env.AQUILA_TEST_STORAGE }),
        results = [];
    try {
        for (const route of ['index.php', 'options-general.php', 'edit.php']) {
            const samples = { on: [], off: [] };
            for (let i = 0; i < 7; i++)
                for (const mode of ['off', 'on']) {
                    const r = await context.request.get(base + '/wp-admin/' + route, {
                        headers: {
                            'X-Aquila-Test': fixture.token,
                            'X-Aquila-Case': 'performance-' + mode
                        }
                    });
                    assert.equal(r.status(), 200);
                    const html = await r.text(),
                        match = html.match(
                            /<script type="application\/json" id="aq-performance-data">([^<]+)<\/script>/
                        );
                    assert.ok(match, 'Performance fixture missing');
                    const sample = JSON.parse(match[1]);
                    sample.html_bytes = Buffer.byteLength(html);
                    if (i > 0) samples[mode].push(sample);
                }
            function median(values) {
                return values.sort((a, b) => a - b)[Math.floor(values.length / 2)];
            }
            const summary = { route, samples: 6 };
            for (const mode of ['off', 'on'])
                summary[mode] = {
                    queries: median(samples[mode].map((x) => x.queries)),
                    server_ms: median(samples[mode].map((x) => x.server_ms)),
                    html_bytes: median(samples[mode].map((x) => x.html_bytes)),
                    aquila_styles: samples[mode][0].styles
                };
            results.push(summary);
        }
    } finally {
        fs.writeFileSync(path.join(out, 'performance.json'), JSON.stringify(results, null, 2));
        await browser.close();
    }
    console.log(JSON.stringify(results));
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
