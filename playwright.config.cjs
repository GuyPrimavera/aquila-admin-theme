const { defineConfig } = require('@playwright/test');
if (process.platform !== 'linux')
    throw new Error('Visual baselines require the supported Linux runner.');
module.exports = defineConfig({
    grep:
        process.env.AQUILA_VISUAL_NEGATIVE === '1'
            ? /settings and open controls: light/
            : undefined,
    testDir: './tests/visual',
    workers: 1,
    retries: 0,
    timeout: 60000,
    updateSnapshots: process.env.AQUILA_UPDATE_SNAPSHOTS === '1' ? 'all' : 'none',
    snapshotPathTemplate: '{testDir}/baselines/{projectName}/{arg}{ext}',
    outputDir: process.env.AQUILA_TEST_ARTIFACTS
        ? process.env.AQUILA_TEST_ARTIFACTS + '/visual-results'
        : './build/visual-results',
    reporter: [
        ['list'],
        ['json', { outputFile: (process.env.AQUILA_TEST_ARTIFACTS || './build') + '/visual.json' }]
    ],
    expect: {
        toHaveScreenshot: {
            animations: 'disabled',
            caret: 'hide',
            threshold: 0.15,
            maxDiffPixelRatio: 0.001
        }
    },
    use: {
        browserName: 'chromium',
        // Match grayscale text in the reviewed baselines across Linux fontconfig defaults.
        launchOptions: { args: ['--disable-lcd-text'] },
        locale: 'en-US',
        colorScheme: 'light',
        reducedMotion: 'reduce',
        deviceScaleFactor: 1,
        ignoreHTTPSErrors: true,
        storageState: process.env.AQUILA_TEST_STORAGE,
        viewport: { width: 1280, height: 960 },
        trace: 'retain-on-failure'
    },
    projects: [{ name: 'chromium-linux' }]
});
