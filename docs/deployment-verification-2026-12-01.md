# Aquila Admin Theme 4.0.0 deployment verification

The later [deeper audit](deep-audit-2026-12-01.md) supersedes this package with additional fixes and browser checks. The results below describe the earlier ZIP identified by its checksum.

Prepared on **1 December 2026** for staging review. The deployment ZIP was installed on a disposable WordPress site and tested there. Production and WordPress.org publishing were not performed.

## Exact package

- File: `aquila-admin-theme-4.0.0.zip`
- SHA-256: `34c2b83447cd8264d53570cf41f6b3aeaca226bb9e35c538443544323c0a4b3f`
- Size: 435,811 bytes
- Runtime files: 62
- Tested runtime: WordPress 7.1.5, PHP 8.3, Chromium.

Installed runtime bytes match the ZIP. Packaging excludes tests, development dependencies, credentials, legacy compiler files and translation-editor backup files. The archive includes the POT and all six supported PO/MO files.

## Translations

English (US), English (UK) and Italian each cover **436 of 436 current messages**, with no fuzzy, missing or obsolete entries. English (US) uses American spelling. All catalogues compile and pass gettext format checks. All **1,308 translations** also match WordPress runtime output using its PO/MO readers.

The translation gate rejects missing PO/MO files, stale compiled translations and placeholder mismatches. The release builder now runs this gate. JavaScript interface strings continue to receive their translations from PHP, so a separate JSON translation pipeline is not required.

The locale browser suite passed all eight settings tabs for US/UK English and Italian, English fallback in an RTL layout, desktop/mobile views, and Italian at 320 px: **72 page scenarios**. It also checked translated preset feedback and the reset action. Long translated buttons now wrap, and native upload inputs fit narrow forms.

## Current local checks

| Check | Result |
| --- | --- |
| PHP WordPress coding standards | Passed |
| PHPCompatibilityWP, PHP 7.4+ | Passed static scan |
| JavaScript/CSS lint, formatting and text checks | Passed |
| Translation template, format, coverage and compiled catalogue checks | Passed |
| PHP regression suites | 12 suites passed, covering upgrades, validation, permissions, backups, imports, reset, preferences, palettes, native styling and multisite |
| Network policy / multisite isolation | 45 network-policy checks and 6 isolation checks passed on a separate database prefix |
| WordPress translation runtime | 1,308 translations passed |
| Installed-ZIP browser suites | 14 suites passed; 352 exercised checks, 6 unavailable routes skipped |
| Automated accessibility | No violations in the six tested Aquila scopes |
| WordPress Plugin Check 2.2.0 | No errors; one advisory described below |
| ZIP layout and installed-file comparison | Passed; all 62 runtime files match |

Browser coverage includes shared palettes and presets, factory reset/restore, unsaved/stale forms, search/diagnostics/privacy, role/nonce checks, compact/comfortable layouts, sidebar flyouts, desktop/mobile/RTL, classic/block editor positioning, native controls, and the public toolbar with and without JavaScript. Broader geometry testing also corrected the compact sidebar flyout origin so its gap and pointer bridge match the comfortable layout.

The six skipped spacing routes are WooCommerce settings/products and classic navigation menus across two palette runs. WooCommerce was not installed in this test site, and Twenty Twenty-Five does not expose classic menus. These skips do not claim compatibility with those workflows. All state-changing tests used disposable database prefixes; the working site's saved settings were not test targets. Fixture accounts, sessions and protected authentication files were cleaned up.

## Plugin Check advisory

`PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound` reports the explicit `load_plugin_textdomain()` call. It is retained to register Aquila's bundled `/lang/` directory for ZIP/self-hosted installations and supported WordPress versions. The checker notes that WordPress.org-hosted translations can load automatically. This is the sole advisory; there are no Plugin Check errors.

## Scope and next step

GitHub Actions definitions were updated for the current checks, but remote CI was not executed in this task. PHP-version/core-version runtime matrices, historical screenshot-baseline comparison, licensed/connected integrations, native-language acceptance by an independent reviewer, and manual assistive-technology audits were not repeated. The PHP compatibility result is static, not a claim that every supported PHP release was executed.

Follow `DEPLOYMENT.md` to install this exact ZIP on staging, review site-specific integrations and language settings, then use the same reviewed package on production. Preserve the prior package and a matching full database/files backup for rollback.
