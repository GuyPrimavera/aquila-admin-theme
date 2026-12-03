# Aquila Admin Theme

Customise the WordPress administration area with colour presets, site branding, compact navigation and personal workspace preferences. Aquila keeps WordPress menus, permissions, forms and editor controls in place.

**Requirements:** WordPress 6.4+ and PHP 7.4+. **License:** GPLv2 or later.

**Release status:** 4.0.0 is a release candidate. Local verification is recorded in [the contents review](docs/release-contents-review-2026-12-02.md); remote CI and the remaining [release gates](docs/pre-release-4.0.0.md) must pass before publication.

[Get started](#get-started) · [Settings](#find-the-right-setting) · [Upgrade](#upgrade-an-existing-site) · [Recovery](#recover-from-a-styling-conflict) · [Development](#development-and-release-checks)

## What you can customise

- Choose from 20 light and dark colour presets, or edit individual palette colours. Preview and revert before saving.
- Set full and compact logos, login images and optional welcome text.
- Choose comfortable or compact spacing and personal text sizes from 13 to 18 px.
- Pin, order, hide or keep permitted toolbar shortcuts in More.
- Configure dashboard panels alongside native WordPress widgets and Screen Options.
- Share optional multisite defaults and per-field locks while retaining site-specific settings.
- Export settings, review imports and restore saved configurations.

Aquila uses local assets and system fonts. It does not collect visitor analytics or load remote fonts. The dashboard shows real site totals and publishing activity; the optional WooCommerce overview uses the order API and requires reporting permissions.

## Get started

Install a built plugin ZIP through **Plugins → Add New → Upload Plugin**, then activate it and open **Settings → Aquila**. On multisite, network administrators can open **Network Admin → Settings → Aquila**.

The source checkout includes legacy and development files. To create the reviewed installable package from this directory:

```sh
python3 tests/release-package.py
python3 bin/build-release.py
```

The output is `build/aquila-admin-theme-4.0.0.zip`. The build validates the approved runtime inventory and bundled translations. [Development instructions](docs/development.md) cover dependencies, testing and package verification.

For an initial setup:

1. Open **Colours**, preview a preset and select **Save Changes**.
2. Open **Logos & login images** to choose your site logos and optional login background.
3. Open **Design & layout** to choose the dashboard panels and site-wide layout.
4. Open **Dashboard → My workspace** for your own spacing, text size, favourites and toolbar choices.

Existing installations keep their saved branding and preferences. [Follow the upgrade procedure](#upgrade-an-existing-site) before replacing an older release.

## Find the right setting

| Location | Controls |
| --- | --- |
| **Settings → Aquila → Design & layout** | Theme/overview switches, dashboard panels, sidebar width and optional welcome copy |
| **Colours** | Presets, the site palette and the custom page-colour toggle |
| **Logos & login images** | Full/compact logos, logo destinations and login background |
| **Workspace defaults** | Site-wide spacing/text defaults, personal-preference policy, toolbar choices and screen exclusions |
| **Behaviour** | Legacy dashboard, Posts/Blog, footer, update-notice, toolbar and login preferences |
| **Custom CSS** | Separate admin, login and public-toolbar overrides; also requires `edit_css` |
| **Backups & import** | JSON export, reviewed import, settings history and resets |
| **Help & diagnostics** | Optional support-report preview and effective display settings |
| **Dashboard → My workspace** | Preferences for the current user on the current site |

Site settings require `manage_options`; network policy requires `manage_network_options`. My workspace requires `read`, and the administrator can restrict personal display choices. Toolbar visibility settings do not grant capabilities or bypass another plugin's access rules.

**Find a setting** searches the permitted settings tabs. Save pending changes before following a result to another tab. Labels follow the selected WordPress language.

## Colours, compact mode and public pages

Custom page colours are **on by default** for new configurations. **Colours → Page and surfaces → Use custom page colours** controls page backgrounds, text, cards and borders across the administration area. Switching it off restores native page styling and keeps those saved colours visible as disabled controls. Navigation, toolbar and login colours retain their own roles.

The page-colour toggle is site-wide. **Workspace defaults** can exclude a whole screen. Historical per-screen content-colour choices remain stored for upgrade safety but no longer affect styling. Light/dark presets use one shared site palette; previous personal appearance modes do not override it.

Compact mode uses a 32 px desktop toolbar and 160 px sidebar, with tighter spacing in supported controls. Personal spacing choices take precedence while permitted; network locks can enforce shared values. Mobile retains its toolbar height and touch targets. Long menu labels truncate visually while counts remain visible.

On public pages, Aquila styles the authenticated WordPress toolbar. Anonymous public pages do not load its assets; login styling is independently controlled. A public theme with fixed-header offsets can use **Workspace defaults → Use the native toolbar height on the public site**. Without JavaScript, the public toolbar remains visible.

Extra login branding and welcome copy are off by default. Enable them under **Design & layout**, or disable all Aquila login styling under **Behaviour** when using another login customiser.

## Upgrade an existing site

1. Confirm WordPress 6.4+ and PHP 7.4+, and back up the complete database and files.
2. Test the update on staging, including the integrations the site actually uses.
3. Use WordPress's plugin update or ZIP replacement workflow. For manual file updates, replace `/wp-content/plugins/aquila-admin-theme/` with the package directory instead of merging files, so obsolete code is removed.
4. Check saved colours, both logos, toolbar/login preferences and publishing controls. On multisite, check Network Admin and branded subsites too.
5. Keep the previous package and its matching database/files backup for rollback.

A normal upgrade retains existing option rows, saved zero values, logos, colours and extension keys. Missing preferences use defaults. Deactivation and deletion retain Aquila settings.

**Restore all defaults is an optional settings reset, not an upgrade step.** It changes the saved configuration after first creating an Aquila settings backup.

## Backups, imports and network policy

**Backups & import** accepts versioned JSON exports up to 2 MB. Imports show a review before applying changes; previews belong to their user/site, expire after 15 minutes and are rejected if the reviewed configuration has changed. Aquila retains the ten most recent settings configurations. Personal preferences, passwords and other plugins' settings are excluded from exports.

Aquila settings history does not replace a database, media or file backup. Reset/restore operations require the appropriate capability and nonce. A factory reset keeps history and personal workspace preferences; network policy still applies.

On multisite, network policy is off by default. An unlocked **Use network value** fills a missing site choice. **Lock on all sites** overrides the effective value without deleting the site's saved choice. Removing a lock reveals that choice again. Network history, imports, exports and resets are separate from site settings. [Network implementation details](docs/development.md#settings-storage-and-extension-points) are documented for contributors.

## Recover from a styling conflict

1. Turn off **Use custom page colours**, or exclude the affected screen under **Workspace defaults**.
2. If the Aquila settings page is difficult to use, an administrator can open `/wp-admin/options-general.php?page=aquilaSettings&aquila_native=1` for the native-shell recovery view.
3. To suspend saved CSS overrides, add the following to `wp-config.php` above its final WordPress load statement. Remove it when troubleshooting is complete:

```php
define( 'AQUILA_DISABLE_CUSTOM_CSS', true );
```

Disabling the admin theme or deactivating Aquila retains its saved settings. Screen exclusions are recovery workarounds, not proof of integration compatibility.

## Compatibility, languages and support

The [compatibility matrix](docs/compatibility.md) records tested versions, workflows and limits. Adapters cover selected public-version interfaces, including WooCommerce, Jetpack, Wordfence and native plugin controls. They do not establish compatibility with every edition, extension, connected service or future version. Pro Sites and the listed unavailable licensed integrations remain unverified.

Complete English (US), English (UK) and Italian catalogues are bundled. WordPress selects the active user/site locale; unsupported locales fall back to source English. Automated accessibility/localisation checks are recorded, while [manual screen-reader and language acceptance](docs/accessibility-and-localisation.md) remains pending.

For support, use the [WordPress.org forum](https://wordpress.org/support/plugin/aquila-admin-theme/) or [GitHub issues](https://github.com/GuyPrimavera/aquila-admin-theme/issues). Include software versions, role, affected screen, spacing/colour choices, reproduction steps and expected/actual results. Review **Help & diagnostics** before copying its report; it excludes URLs, paths, users, saved content, CSS, passwords and tokens. Nothing is sent automatically. Redact private data from screenshots and logs.

## Development and release checks

From the plugin directory after installing development dependencies:

```sh
composer lint
composer compatibility
npm run test:static
python3 tests/release-package.py
```

- [Development guide](docs/development.md): isolated fixtures, browser/PHP suites, extension points and translations.
- [CSS ownership](docs/css-architecture.md) and [visual baselines](docs/visual-testing.md): interface implementation and review.
- [Release checklist](docs/pre-release-4.0.0.md): current candidate, remaining gates and publication procedure.
- [PHPCS verification](docs/phpcs-remediation-2026-12-02.md) and [contents review](docs/release-contents-review-2026-12-02.md): local evidence and scope.
- [Full changelog](changelog.txt): detailed 4.0.0 changes and earlier release history.

Development instructions and this README stay in the source checkout. The installable ZIP contains the reviewed runtime, translations, compatibility images, license, WordPress readme and changelog.
