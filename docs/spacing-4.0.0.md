# Admin spacing follow-up for 4.0.0

Local follow-up on 29 November 2026. Version and settings storage remain 4.0.0. Nothing has been published.

## Causes and changes

- Phone layouts reserved the toolbar height twice: the themed document retained it while native WordPress also padded the body. The body now reserves it once. The mobile drawer removes the old 76 px spacer and native phone-only menu offset, and places its brand row before navigation without replacing native menu handlers.
- The brand anchor occupied the toolbar height plus 12 px, placing its centre 6 px too low. It now follows the actual toolbar height in both densities; the mobile drawer uses its own normal-flow brand row.
- A 40 px minimum on the menu list item defeated the shorter compact anchor. Actual rows now measure 44 px comfortable and 36 px compact at the default 13 px text size. Text size is retained and long labels can increase row height.
- Expanded, manually folded and automatically folded flyouts use an 8 px gap. An invisible pointer bridge keeps the native hover menu open while crossing that gap. Inline submenu text aligns with the parent label; counts use a centred, bounded badge while retaining WordPress's hide-when-zero rule.
- Page gutters, panel insets, form rows and list controls share spacing variables. Comfortable/compact page gutters are 24/16 px, panel insets 24/16 px and form row padding 16/8 px. Mobile buttons and the main select/text controls retain 44 px minimum heights.
- WordPress compact-button rules overrode the bulk action and search button heights. Scoped list/form overrides align them with their paired fields and pagination. Heading actions and button icons use centred layouts.
- The settings header now supplies WordPress's native notice insertion anchor after its introduction, preventing plugin banners from splitting the title and introductory text.
- Section headings span both settings columns; a fixed table could therefore distribute both columns equally despite the later label widths. An explicit label column now reserves 28 percent, with stacked mobile fields.
- Logo controls use a grid, with previews in a separate row. Empty previews reserve no vertical space. Preview visibility updates on input so the first Save click is not displaced by a blur-induced layout change. In the measured fixture, empty image rows fit within 80/60 px comfortable/compact limits; visible previews retain a bounded size.
- The settings stylesheet previously used an unversioned CSS import. It is now explicitly enqueued, and local assets use a SHA-256 content suffix. Same-version candidate replacement refreshes changed assets even though deterministic ZIP entries share timestamps.

## Measured results

The 1440 px fixture uses real saved custom branding, Astra, WooCommerce and Classic Editor on WordPress 7.1.5 / PHP 8.3. The test site is separate from the working site.

| Measurement | Comfortable | Compact |
|---|---:|---:|
| Toolbar height | 64 px | 48 px |
| Actual top-level menu row | 44 px | 36 px |
| Checkbox settings row | 55 px | 39 px |
| Native post-list row | 75.38 px | 61.38 px |

The settings row is about 29 percent shorter, and the sampled list row about 19 percent shorter. Those values describe this fixture; translated labels and larger chosen text remain free to wrap.

## Verification

The protected spacing suite covers saved density/appearance, brand alignment, native sidebar pointer paths, short windows, RTL, image input/save behaviour, desktop lists/forms, mobile pages, larger text and explicitly versioned stylesheet loading. Existing UI audit, UI polish and release workflow suites are rerun separately. The focused `mobile-spacing` suite checks the native 600/601 px boundary, actual drawer brand/first-row positions, native pages and both editors in all three engines. Final counts, exact-package checks and cleanup evidence are recorded in [current release verification](release-verification-4.0.0.md).

A first short-window probe measured a hidden submenu after browser auto-scrolling moved the pointer away during native sidebar pinning. The corrected test waits for the sidebar to settle and for the native open state before asserting bounds. No speculative replacement of WordPress menu handlers was added.

The earlier historical support, licensed-plugin and connected-service limits still apply. These checks do not certify every third-party admin screen or every possible custom palette/CSS override.

The follow-up records 548 passing browser checks across its stages. Final phone-only changes have their own 51-check browser regression and 3-check Jetpack mobile confirmation. Earlier broad suites were not all repeated after those narrow final CSS changes. The exact installed final package passes 175 PHP assertions on both current and minimum environments. Initial cancellation/hidden-wrapper probes are retained alongside the successful reports; no blanket JavaScript-error suppression is used.
