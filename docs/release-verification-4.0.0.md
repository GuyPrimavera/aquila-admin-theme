# Earlier 4.0.0 release verification

For the latest package and checks, see [the 1 December deeper audit](deep-audit-2026-12-01.md). This earlier record retains its original package-specific results and limitations.

Updated **1 December 2026** after making every admin page native by default, removing the per-page toggle, and fixing sidebar badge and Slider Revolution menu alignment. Files remain local; no publication, Git push, SVN commit or external support message was sent.

## Historical GitHub issue follow-up

- [Issue #20](https://github.com/GuyPrimavera/aquila-admin-theme/issues/20): a clean-install regression verifies that absent legacy settings and an unset `aquilaHideLogoMenu` global produce no PHP notice while rendering the toolbar. The old admin bar file is not loaded by the current runtime or bundled ZIP. The saved logo-menu preference remains readable through the validated settings schema.
- [Issue #13](https://github.com/GuyPrimavera/aquila-admin-theme/issues/13): public signup and activation requests now skip the admin workspace. Anonymous requests and other plugins' AJAX/admin-post actions do not run it, while Aquila's own admin-post handlers remain available. Authenticated public requests do not register admin-only backup/network/notice hooks or write the settings profile. The final ZIP passes 14 focused checks, 6 multisite isolation and 45 network-policy checks. The immediately preceding candidate also passed 14 focused, 81 upgrade/integration and 66 release assertions on isolated single-site before a sanitization-only change. Real HTTP signup displayed the registration form but returned a 404 status in the temporary PHP-server fixture; anonymous AJAX returned 400 as WordPress does for an unknown action, and neither request created an Aquila settings profile. These checks cover Aquila's lifecycle; **the Pro Sites plugin and its registration/payment flow were unavailable, so the historical hang is not certified fixed in that integration**.
- WordPress coding standards, PHP 7.4+ compatibility, JavaScript/CSS/format/text checks and syntax checks pass for this change. The translation template was regenerated and its audit passes; the bundled English UK and Italian catalogues remain partial. Plugin Check 2.2.0 in update mode reports zero errors and its existing `load_plugin_textdomain()` warning. Remote CI and a representative Pro Sites staging run remain release actions. The first isolated site used a copied WordPress core without its default theme during installation, so its early `wp_is_block_theme` notices are fixture setup noise; no Aquila notice appeared in the focused PHP regression. The signup form's 404 response is a fixture limitation and is not counted as successful end-to-end signup.

## Current package

- [Aquila 4.0.0 ZIP](../../../../build/aquila-release-400/aquila-admin-theme-4.0.0.zip): **368,544 bytes, 61 files**.
- SHA-256: `551ea3b9f91140da5279434752f1b9c0237c6bea56d0fdd6b54738c912b40c09`.
- Two builds are byte-identical. Every ZIP entry matches source, prepared SVN trunk and `tags/4.0.0`. Each follow-up below states its own test scope; historical totals are not current-candidate totals.
- Readme, five tags, bootstrap/constant and package/lock versions identify 4.0.0. Seven screenshots and two neutral banners remain separate directory assets.

## Native page content and compact layout

The [native-content follow-up](native-content-4.0.0.md) now keeps page-content colours native by default on every admin screen, including Dashboard, Aquila settings and third-party pages. The sidebar, toolbar, login and standard primary buttons retain the palette. Aquila's overview and forms use their own narrowly scoped native-colour styles; third-party dashboard widgets keep WordPress's styles. The per-page Aquila / Native toggle is removed, with its saved options retained in the database but ignored. The experimental site setting enables the broader Aquila page palette. Compact desktop dimensions remain 32 px for the toolbar and 160 px for the sidebar. The current local browser check covers Dashboard, Plugins, Aquila settings and My workspace: broad content assets and the toggle are absent, overview/forms and dashboard widgets are white, the Slider Revolution menu row has no black background, the Plugins count aligns vertically, and browser errors are absent. A separate comfortable/compact/folded badge check passes. Both browser fixtures were cleaned up. The current source passes 21 native-content PHP assertions, static, PHPCS and PHP compatibility checks. Earlier integration, release and third-party browser totals below remain historical and were not repeated for this candidate.

## Dark-scheme follow-up

The targeted [dark-surface and help-pointer verification](dark-surfaces-4.0.0.md) passes 291 browser checks across Chromium, Firefox and WebKit, and 480 PHP assertions across the current/minimum runtime matrix. Final browser runtime errors and failed Aquila assets are zero. Actual Akismet, Duplicate Post, Wordfence, Admin Menu Editor, Custom Post Type Permalinks and the Zephyr missing-core notice are covered. Custom palettes/settings are retained. Source, runtime ZIP, prepared SVN trunk and tag match; two builds are identical. Earlier broad-suite totals below were not all repeated for this follow-up. Nothing has been published.

## Twenty-preset follow-up

The current package contains 20 complete colour schemes, preserving the original four presets exactly. All schemes pass the palette/contrast checks; 132 browser preview/revert/save checks passed across Chromium, Firefox and WebKit for the preset candidate. Its 426-string translation template included the sixteen new names. See [preset verification](presets-4.0.0.md) and `build/aquila-presets-400/`.

Source, current ZIP and prepared SVN runtime copies match; two builds are byte-identical. The broad 648 PHP/467 browser totals below belong to the earlier quality candidate and were not all repeated for the preset expansion. Nothing has been published.

## Hyphen-only follow-up

The current ZIP and prepared SVN copies include the later normal-hyphen replacements in five runtime files. Source, ZIP, trunk and tag match; two builds are byte-identical. No em dashes remain in plugin-owned text or runtime release files. `npm run lint:text` and the release builder enforce this requirement, excluding third-party dependencies, generated build history and Git internals.

The full 648 PHP/467 browser results below apply to the preceding quality candidate (SHA-256 `1fea1fd81145b14ce38ea0c0ac8901da03496719bb6878a82b30e2cf64c4a7dd`). The punctuation-only update had static/format/compatibility checks; full browser and PHP suites were not repeated for that candidate. `build/aquila-dashes-400/` holds its package verification and prior ZIP. Remote CI, manual acceptance and licensed-integration limits remain unchanged. Nothing has been published.

## Current quality follow-up results

See [quality improvements](quality-improvements-4.0.0.md), [visual testing](visual-testing.md), [CSS ownership](css-architecture.md), [compatibility status](compatibility.md) and [manual accessibility/language acceptance](accessibility-and-localisation.md).

- **648 installed-package PHP assertions pass:** 81 integration, 44 workspace, 50 release, 58 review and 20 discovery/privacy assertions on both WordPress 7.1.5/PHP 8.3 and WordPress 6.4/PHP 7.4; plus 45 network, 6 isolation, 68 review and 23 discovery/privacy assertions on current multisite.
- **467 browser checks/scopes/scenarios pass:** each of Chromium/Firefox/WebKit passes 7 discovery/privacy/interaction checks, 3 native auth checks, 84 spacing checks and 17 mobile checks. Chromium additionally passes 14 release, 9 review, 24 polish, 35 open-state audit, 6 frontend checks, 6 automated accessibility scopes, 9 locale flows, 4 real AIO Security/LoginPress checks, 21 Jetpack checks and 6 visual scenarios covering 18 PNG baselines. Repeated final ZIP smoke checks are not added to that total.
- The visual guard rejects an intentional red-background change, leaves the baseline intact, and passes again without the mutation. Missing/failed Aquila assets are checked explicitly. Physical ZIP installs and the source/staged runtime match byte for byte; repeat builds match.
- ESLint recommended correctness rules, Stylelint, Prettier verification, WordPress runtime standards, PHP 7.4+ compatibility, shell/Python checks and workflow YAML/common-artifact assertions pass. Plugin Check reports zero errors and the existing reviewed translation-loader warning. No Aquila runtime warnings/fatals are present in the isolated test logs; vendor/core notices are attributed separately.
- Translation tooling checks current source strings without altering the committed template and validates existing PO formatting/placeholders. The current template has 410 strings; the bundled English UK and Italian catalogues each translate 13 current entries, so they remain partial. Real English UK/Italian/Arabic catalogue/fallback flows and long Arabic RTL layout stress pass. This is not a fluent-language review.
- CI consumes one built ZIP and now includes spacing, mobile, frontend, auth, real Jetpack/security and visual jobs, with an aggregate `release-checks` result. Remote execution is still unverified; required-check configuration needs repository administration. Manual screen-reader/inclusive-user acceptance, full translations and unavailable licensed integrations remain outstanding.

Evidence is retained under `build/aquila-improvements-400/`. Earlier failed/interrupted local attempts are kept separately; final reports describe successful reruns after harness corrections and clean PHP server restarts. The sections below are historical results from earlier candidates, not totals for the current follow-up.

## Previous code review follow-up results

The [code review report](code-review-4.0.0.md) records findings, fixes and limits. It covers storage/rollback, reviewed imports, preferences, extension hooks, shortcut destinations, form tracking, live notices/toolbar nodes and duplicated definitions. Version and saved option names remain 4.0.0.

- **585 final installed-package PHP assertions pass:** 81 settings, 44 workspace, 50 release and 58 review assertions on each of WordPress 7.1.5/PHP 8.3 and WordPress 6.4/PHP 7.4; plus 45 network, 6 multisite-isolation and 68 review assertions on the separate current multisite.
- **69 browser checks pass:** nine review workflows and fourteen existing release workflows in each of Chromium, Firefox and WebKit. The nine include early/late cancelled submissions, native saves, real JSON upload/review/apply, stale HTTP 409 rejection, ancestor-safe notice grouping, critical-notice restoration and removal-safe toolbar pins. Password reset/authentication, media, native editor actions and recovery remain covered by the release suite.
- Brand, light, dark and system CSS variable output was byte-identical to the pre-review output for the same saved configuration. All 53 files on all three installed test sites matched the then-current ZIP, source, prepared trunk and 4.0.0 tag. Two builds were byte-identical.
- Runtime WordPress coding standards, PHP 7.4+ compatibility and JavaScript/PHP syntax checks pass. Plugin Check 2.2.0 reports zero errors and the same reviewed translation-loader warning retained for minimum-core/bundled catalogue support. No Aquila runtime warnings or fatal errors were found in the test-site logs.
- The working site's raw settings, history, active plugins, users and personal preferences match the read-only baseline. Tests used disposable databases with outgoing mail and automatic updates disabled.
- CI now includes the new PHP and browser regressions; remote CI has not been executed. The earlier 548 spacing-stage browser checks were not all repeated for this PHP/JavaScript review.

The retained first passes distinguish product defects from test issues. Cancelled-navigation checks now wait for their actual outcome; native password reset explicitly waits for its POST navigation, and the HTTP 409 import test waits for the error document to commit before leaving it. No blanket page-error filtering is used. An initial canonical-scope regression demonstrated why valid network/user admin URLs must remain accepted outside a subsite prefix.

`build/aquila-review-400/` holds per-engine JSON/logs, `browser-verification.json`, `php-verification.json`, `palette-preservation.json`, `installed-verification.json`, `package-verification.json`, `runtime-review.json`, `plugin-check-final.txt`, `complete.log`, `checks.log` and `working-site-preservation.json`. Disposable site/database/server and credential cleanup is recorded in `cleanup-verification.json`.

## Earlier admin spacing follow-up results

See [the spacing audit](spacing-4.0.0.md) for causes and measured geometry.

- **548 browser checks pass across the follow-up stages:** 84 spacing, 24 UI polish, 35 open-state audit, 14 release workflow and 17 focused mobile checks in each of Chromium, Firefox and WebKit; plus 21 Jetpack regressions and 5 focused Jetpack package checks in Chromium.
- Comfortable/compact menu rows measure **44/36 px**, toolbar heights **64/48 px**, checkbox settings rows **55/39 px** and sampled list rows **75.38/61.38 px**, with the same chosen text size.
- Checks include actual hover/click paths across flyout gaps; automatic/folded navigation; low menus in short windows; RTL; 320/390/600/601/782/900/1440 px layouts; image input/save behaviour; native forms, lists and pagination; larger text; checkboxes; colour pickers; contrast; media dialogs; password reset; and native editor workflows.
- The last phone-only CSS correction removes duplicate toolbar space and obsolete drawer offsets. It was verified separately with **51 checks (17 per browser)**, including the 600/601 px boundary, open/closed drawer, native screens and Classic/Block editors, plus **3 Jetpack mobile checks**. The earlier desktop suites were not all rerun after that narrow correction.
- Both the current **WordPress 7.1.5 / PHP 8.3** site and minimum **WordPress 6.4 / PHP 7.4** site pass **81 settings + 44 workspace + 50 release assertions** against the final installed ZIP. The added assertions cover deterministic, content-based asset versions and safe missing/malformed asset fallbacks.
- All 53 installed files on the current, minimum and Jetpack sites matched the then-current ZIP. Source, prepared trunk and tag also matched. Two builds were byte-identical.
- PHP coding standards, PHP 7.4+ compatibility and JavaScript syntax checks pass. Runtime log review finds no Aquila warnings, notices, deprecations or fatal errors.
- Plugin Check 2.2.0 reports zero errors and one reviewed bundled-translation loader warning. The working site's settings, history, active plugins, users and personal preferences match the original read-only baseline.
- Six relevant screenshots were refreshed with neutral branding. The prior Network Admin screenshot and two directory banners remain separate from the runtime ZIP.

Initial probes are retained for transparency. A short-window test first aimed at a sidebar item while native pinning was moving it; the corrected test waits for the actual open menu. An initial WebKit run passed all layout assertions but reported WooCommerce requests cancelled by immediate navigation after clicking Dashboard Home and leaving the deferred React toolbar queue. The corrected navigation waits pass with an empty error list; errors are not filtered out. The first focused mobile probe also waited on a native zero-height wrapper rather than its visible child; subsequent checks measure the actual brand and menu rows.

## Earlier Jetpack follow-up results

The supplied clipping is reproduced with **Jetpack 16.4**, **Wordfence 9.1.1**, **WordPress 7.1.5 / PHP 8.3.31**, in Offline Mode. See [the cause and fix](jetpack-4.0.0.md).

- **63 browser checks pass: 21 each in Chromium, Firefox and WebKit.** Expanded/folded/automatic navigation, compact/comfortable spacing, a 300 px RTL sidebar, 1440/900/390/320 px viewports, short windows, notices and native internal scrolling are covered.
- Native filters, visible typed search text, grid/list views, mobile drawer and mobile select values work. Pixel checks detect covered text rather than trusting a valid DOM value. Offline-message placement is checked against the full notice height.
- Full-screen onboarding scoping, the legacy Modules page and absence of the adapter from unrelated settings pages pass. Connected WordPress.com/account and network-admin workflows were not exercised by this offline reproduction.
- The previous candidate's installed ZIP passes **81 settings/permission/rendering + 43 release assertions** on the Jetpack site. A fresh final-ZIP installation on **WordPress 6.4 / PHP 7.4** passes **81 + 44 workspace + 43 release assertions**.
- WordPress coding standards, PHP 7.4+ compatibility, JavaScript checks and fixture PHP syntax pass.
- Plugin Check 2.2.0 reports **zero errors and one reviewed warning** for the explicit bundled `lang/` translation loader. It runs on `init` and is retained for sideloaded/minimum-core catalogue support; the warning is not hidden.
- The working site's Aquila settings, history, active plugin list, users and personal preferences match the read-only baseline. Test configuration and authentication are isolated.

The first installed-copy attempt exposed a disposable PHP server's stale realpath cache after replacing a development symlink. Only the private server was restarted. Subsequent tests check that Aquila assets load successfully from the installed copy. Earlier debug captures retain this investigation, Wordfence setup notices and intentionally blocked update-network warnings; they are not attributed to Aquila PHP failures.

## Retained initial-candidate evidence

The initial candidate's **431 browser checks**, five actual published-version upgrade fixtures, current/minimum runtime matrix, network concurrency/isolation/HTTP checks, mapped-domain login, HPOS modes, four automated accessibility scopes and paired performance measurement remain recorded in [the release record](release-4.0.0.md). They were not all rerun after these follow-ups. The spacing and focused mobile results above describe the checks actually repeated for the changed layout/component behaviour and current PHP contracts. Remote CI remains unexecuted.

All 104 historical sources still have explicit [dispositions](support-issue-register.md). Unavailable licensed integrations, archived Caldera, unidentified signup/intranet routes and other previously recorded limits remain unverified. A native-style exclusion is a recovery control, not proof of compatibility.

## Local evidence and cleanup

`build/aquila-jetpack-400/` contains per-browser JSON, before/after screenshots, `browser-verification.json`, `contracts-final.log`, `minimum-verification.json`, `checks-final.log`, `plugin-check-final.txt` and `working-site-preservation.json`. Final package manifests and the digest are under `build/aquila-release-400/`. Cleanup verified: both follow-up site trees and databases, the private server and authentication fixtures were removed. See `build/aquila-jetpack-400/cleanup-verification.json`.

The [support note](support-release-note-4.0.0.md) remains a draft. The prepared WordPress.org tree has not been committed or published. Changed local assets now carry content versions, including when replacing an earlier unpublished 4.0.0 candidate.


The spacing evidence is in `build/aquila-spacing-400/`: `browser-verification.json`, per-suite JSON/screenshots, `package-verification.json`, `installed-file-verification.json`, `final-contracts.log`, `checks.log`, `plugin-check-final.txt`, `runtime-debug-review.json` and `working-site-preservation.json`. The disposable current, minimum and Jetpack sites and their databases are removed after verification; see `cleanup-verification.json`. No production deployment or publication was performed.
