/* Contrast against composited ancestor surfaces, including translucent tints. */
const assert = require('node:assert/strict');
async function contrast(page, selectors, threshold = 4.5, visibleOnly = false) {
    const rows = await page.evaluate(
        ({ selectors, visibleOnly }) => {
            const canvas = document.createElement('canvas');
            canvas.width = canvas.height = 1;
            const ctx = canvas.getContext('2d');
            function rgb(value) {
                ctx.clearRect(0, 0, 1, 1);
                ctx.fillStyle = value;
                ctx.fillRect(0, 0, 1, 1);
                const rgba = Array.from(ctx.getImageData(0, 0, 1, 1).data);
                rgba[3] /= 255;
                return rgba;
            }
            function blend(top, bottom) {
                const a = top[3];
                return [0, 1, 2].map((i) => top[i] * a + bottom[i] * (1 - a)).concat(1);
            }
            function luminance(c) {
                const values = c.slice(0, 3).map((x) => {
                    x /= 255;
                    return x <= 0.04045 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4;
                });
                return values[0] * 0.2126 + values[1] * 0.7152 + values[2] * 0.0722;
            }
            const rows = [];
            selectors.forEach((selector) => {
                const nodes = Array.from(document.querySelectorAll(selector)).filter(
                    (e) => e.getClientRects().length && getComputedStyle(e).visibility !== 'hidden'
                );
                if (!nodes.length && (!visibleOnly || !document.querySelector(selector)))
                    rows.push({ selector, missing: true });
                nodes.forEach((e) => {
                    const chain = [];
                    for (let p = e; p; p = p.parentElement) chain.unshift(p);
                    let bg = [255, 255, 255, 1];
                    chain.forEach((p) => {
                        bg = blend(rgb(getComputedStyle(p).backgroundColor), bg);
                    });
                    const fg = blend(rgb(getComputedStyle(e).color), bg),
                        a = luminance(fg),
                        b = luminance(bg);
                    rows.push({
                        selector,
                        text: e.textContent.trim().slice(0, 45),
                        ratio: (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05)
                    });
                });
            });
            return rows;
        },
        { selectors, visibleOnly }
    );
    for (const row of rows) assert.ok(!row.missing && row.ratio >= threshold, JSON.stringify(row));
    return rows;
}
module.exports = contrast;
