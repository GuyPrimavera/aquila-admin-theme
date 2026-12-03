# Jetpack layout follow-up for 4.0.0

The reported clipping was reproduced with Jetpack **16.4** in Offline Mode and Wordfence **9.1.1** on WordPress **7.1.5 / PHP 8.3.31**. Testing uses a separate local database, copied vendor plugins and suppressed mail. It does not connect the site to WordPress.com or activate Jetpack features.

## Cause and change

My Jetpack injects a fixed `#wpbody-content` canvas using a 160 px expanded sidebar, a 36 px folded sidebar and a 32 px desktop toolbar offset. Those positions ignore Aquila's configurable sidebar and its 48/64 px toolbar. The notice and the first part of the page consequently sit behind the sidebar and toolbar, as in the supplied screenshot.

A scoped `assets/compat/jetpack.css` adapter now positions that canvas using Aquila's live logical sidebar space and toolbar-height variables. The extra shell ID makes the rule win over Jetpack's later injected selectors without `!important`. This follows expanded/folded/automatic navigation, configured widths, mobile layout and RTL. Direct notices retain their height inside the flex canvas so a short window cannot compress required actions. The nested WordPress boot-layout stage also follows the available flex space instead of creating another fixed canvas behind a wrapping notice. Native internal scrolling and React handlers remain owned by Jetpack.

The blank filter was a separate paint-layer issue: its selected value was valid, but Aquila gave the React input border/backdrop layer an opaque background above the text. That layer now stays transparent and the actual input receives the configured surface/text colours. Pixel checks verify that selected labels and typed search text are visibly rendered; setting the DOM value alone is insufficient.

The adapter loads on Jetpack admin screens only while Jetpack and Aquila styling are active. Its canvas rules match My Jetpack's site/admin screen classes and explicitly exclude `jetpack-admin-full-screen`, preserving independent onboarding. Unrelated screens and the legacy Modules interface are regression checks rather than targets for a global layout rewrite. Saved settings, roles and feature activation states are not changed by this fix.

## Reproduction and checks

`tests/jetpack.cjs` exercises the real offline interface using the existing protected disposable browser fixture. It waits for Jetpack's actual module/feature API responses before checking the rendered controls. It covers expanded and folded navigation, automatic collapse, 1440/900/390/320 px viewports, a short window, compact spacing and a 300 px RTL sidebar with comfortable spacing. Native feature filters, search, grid/list selection, scrolling and mobile drawer controls are exercised. It also checks full-screen scoping, the mobile legacy Modules screen and absence of the adapter on unrelated settings screens.

For the baseline use compact site spacing with the test administrator inheriting site preferences; the protected RTL case supplies comfortable spacing and the wider sidebar.

Run with `AQUILA_BROWSER=chromium`, `firefox` or `webkit`, the usual local URL/storage/fixture/artifact variables, and Jetpack/Wordfence installed on a disposable site. `JETPACK_DEV_DEBUG` enables Offline Mode. The `jetpack-rtl` case is token-protected test data, not a shipped configuration change. Always clean up the fixture afterward. Never run the settings-writing fixture lifecycle against a live database.

Results, before/after screenshots and package verification are retained in `build/aquila-jetpack-400/`. Connected WordPress.com/account and network-administration workflows are outside this offline reproduction. The release remains **4.0.0** and its ZIP, digest and prepared trunk/tag files are refreshed after verification; nothing is published.

Final result: **63 passing browser checks**, 81 + 43 PHP assertions on the Jetpack site and 81 + 44 + 43 on a fresh minimum WordPress/PHP install. See [current verification](release-verification-4.0.0.md) for the final ZIP digest and remaining limits.
