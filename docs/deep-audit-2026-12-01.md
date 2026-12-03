# Aquila Admin Theme 4.0.0 deeper audit

Prepared on 1 December 2026. All changes and tests use the local checkout and disposable WordPress databases. Production and WordPress.org publishing were not performed.

## Reproduced defects and fixes

1. The Italian personal reset label overflowed a 320 px viewport. A wrapping submit button now fits with and without JavaScript.
2. Reverting an unsaved colour preset skipped surface fields while the page-colour toggle disabled them. Revert now restores all original fields and their swatches; ordinary preset selection continues to preserve disabled and network-locked fields.
3. Choosing no toolbar-logo destination removed the anchor and keyboard focus. The resulting menu item now remains focusable and uses WordPress's native Enter/Escape handling.
4. An unavailable sidebar-logo URL fell back to a glyph without the site name. The fallback now restores the visible name using text content.
5. Before migration, the Colours form still depends on the legacy page-colour toggle stored in Appearance. Its conflict hash now includes that dependency, preventing a stale form from overwriting a restored choice. Unrelated branding changes and already migrated rows do not create false conflicts.
6. Floating Save actions covered focused fields on small screens. At widths below 783 px or heights of 480 px and below, the actions stay in the normal form flow.
7. Personal shortcut lists combined visible and screen-reader count text, showing duplicated counts. Core Comments and Updates now use their accessible label once. Escaped site and shortcut names are decoded before being safely rendered.

The first four failures and the legacy save conflict were reproduced against the preceding installed ZIP. The mobile Save overlap was separately reproduced before its CSS fix. Browser regressions include Italian at 320/390 px, default/large text, no JavaScript, keyboard interaction, broken images and short windows. Before/after screenshots and logs are retained in `build/aquila-deep-audit-20261201/` at the lab root.

## Punctuation and translations

No em dashes remain in plugin-owned text or compiled catalogues. The release guard also rejects common HTML, JavaScript, CSS and escaped UTF-8 representations. It excludes third-party dependencies, Git internals and generated build history. Three regression tests exercise forbidden encodings, allowed punctuation/dependency exclusions, and compiled MO messages. The static check and release builder enforce this gate.

English (US), English (UK) and Italian remain complete at 436 messages each. The POT and PO source references were refreshed; compiled catalogue contents still match every translation. WordPress runtime checks verified all 1,308 entries.

## Package and verification

The deployment archive is `build/aquila-deep-audit-20261201/aquila-admin-theme-4.0.0.zip` at the lab root.

- Version: **4.0.0**; manual ZIP replacement is required for an earlier same-version preview.
- SHA-256: `fc7aba0f7397fb846ea128b937042a2b78c28531dd081e855294e3a5b8316862`
- Size: **437,733 bytes**; **62 runtime files**.
- Runtime tested: **WordPress 7.1.5, PHP 8.3.31**, Chromium, Firefox and WebKit.

Source and both installed copies match the ZIP byte for byte. The installed directories contain exactly the expected 62 files, with no extra files or symlinks. A repeated build is byte-identical. The archive excludes development dependencies, tests, credentials, legacy compiler files and translation-editor backup files. All tests below apply to this exact ZIP.

| Check | Result |
| --- | --- |
| WordPress PHP coding standards | Passed |
| PHPCompatibilityWP, PHP 7.4+ | Passed static scan |
| JavaScript/CSS lint and formatting | Passed |
| PHP, shell and Python syntax | Passed |
| No-em-dash guard | 236 plugin-owned text files and 3 compiled catalogues passed |
| Punctuation gate regressions | 3 tests passed |
| Translation template, gettext format, completeness and compiled consistency | Passed for all 3 locales, 436 messages each |
| WordPress translation runtime | 1,308 entries passed |
| PHP regression suites | 12 suites passed, including upgrade, permissions, settings, reset/rollback, imports, preferences, palettes and 8 new concurrency/shortcut checks |
| Separate multisite database | 45 network-policy checks, 6 isolation checks and the 8 new checks passed |
| Installed-ZIP browser suites | 17 suites, 248 checks passed, no skips |
| Automated accessibility | No violations in the 6 tested Aquila interface scopes |
| WordPress Plugin Check 2.2.0 | No errors; 1 advisory described below |
| ZIP integrity, reproducibility and installed bytes | Passed |

The three-browser run exercised 48 checks across the deeper audit, settings refresh and compact/page-colour suites. Another 200 Chromium checks covered personal workflows, UI polish, open-state controls, role/nonce/authentication checks, import conflicts, localisation, accessibility and the public toolbar. Localisation covered 72 settings-page scenarios across US/UK English, Italian and an English fallback in a synthetic RTL layout. All suite cleanup confirmations are present, and no protected fixture or authentication JSON remains in the audit directory.

The Plugin Check advisory is `PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound`. The explicit loader is retained to register bundled translations in `/lang/` for ZIP/self-hosted installations and supported WordPress versions. The checker notes that WordPress.org-hosted translations can load automatically.

## Deployment scope

The package is prepared for staging review. Follow `DEPLOYMENT.md` beside the ZIP, retain the previous package and a matching full database/files backup, and review the site's own integrations before production installation. Factory reset is optional and is not part of the upgrade procedure.

State-changing checks used disposable database prefixes, not the working site's saved configuration. Remote CI, the minimum-version runtime matrix, WooCommerce order/purchase flows, licensed/connected integrations, manual assistive-technology testing and independent Italian language acceptance were not repeated. The PHP compatibility result is static and the automated accessibility result covers the tested scopes. These local results do not claim a production deployment or publication.
