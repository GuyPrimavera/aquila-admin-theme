# Visual comparison workflow

Use a disposable local site and the self-restoring fixture runner:

```sh
export AQUILA_TEST_SITE=1
export AQUILA_TEST_URL=http://127.0.0.1:8080
export AQUILA_TEST_ARTIFACTS=/tmp/aquila-visual
bash tests/run-browser.sh /absolute/path/to/wordpress visual
```

The suite uses Playwright 1.63.0 Chromium on Linux at device scale 1, fixed viewports, reduced motion, English locale and deterministic request-scoped palette/branding settings. No user configuration is saved to establish a screenshot. Tests cover three display variants, branding controls, an open picker and mobile reflow. Component captures hide the external fixed toolbar and place the sticky save strip in normal flow to prevent screenshot scrolling from painting overlays over unrelated fields. Native sticky action placement is checked separately by UI/spacing suites. Their scope is owned components; existing real-screen spacing suites cover navigation, toolbar and vendor layout behaviour.

Baselines live in `tests/visual/baselines/chromium-linux`. Missing images fail, and CI never regenerates them. For an intentional design change, set `AQUILA_UPDATE_SNAPSHOTS=1`, rerun locally, inspect every affected image and its diff, then include reviewed images in the change. Do not set the update flag in release jobs. A failed comparison writes expected/actual/diff files for review.

OS fonts and browser versions can affect pixels. Keep the same browser version and Linux font dependencies; the visual CI job pins Ubuntu 24.04 and core 7.1.5. Chromium launches with `--disable-lcd-text` so Linux fontconfig defaults cannot switch the reviewed grayscale text to coloured subpixel edges. This affects the test browser only. The CI text-rendering mismatch was reproduced locally with an RGB fontconfig override; the original configuration failed with the same 7,520 differing pixels, and all six tests passed with the launch flag. Existing baseline images and tolerances were retained. If other runner-specific rendering differs, investigate and review a runner-generated baseline rather than relaxing the threshold indiscriminately. `maxDiffPixelRatio` is 0.001 with a 0.15 per-pixel threshold.

The fixture runner cleans its accounts, cookies and settings even on failure. Retained Playwright traces can contain authenticated request details: keep them local and do not upload/share without review. CI uploads PNG differences and result JSON only, not auth files or traces.

See [Playwright's visual-comparison guidance](https://playwright.dev/docs/test-snapshots) for image review and platform considerations.
