=== Aquila Admin Theme ===
Contributors: GuyPrimavera
Donate link: https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&hosted_button_id=YVPWSJB4SPN5N
Tags: admin theme, dashboard, custom colors, login, white label
Requires at least: 6.4
Requires PHP: 7.4
Stable tag: 4.0.2
Tested up to: 7.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Customise your WordPress dashboard, navigation and login with colour presets, branding, personal preferences and multisite controls.

== Description ==

Aquila gives your WordPress administration area configurable colours, branding and spacing while retaining native menus, permissions, forms and editor controls.

* Choose from 20 light and dark colour presets, preview changes, or edit your own palette.
* Set full and compact logos, logo destinations and an optional login background.
* Choose comfortable or compact spacing, text size, favourites and dashboard panels.
* Pin, order, hide or keep permitted toolbar shortcuts in More.
* Keep native Quick Draft, Site Health, Activity and other dashboard widgets.
* Share optional multisite defaults and per-field locks without deleting site-specific choices.
* Export settings, review imports and restore saved configurations.
* Retain existing colours, logos and legacy preferences during an upgrade.

Open **Settings > Aquila** for site settings and **Dashboard > My workspace** for personal preferences. Network policy is available under **Network Admin > Settings > Aquila**.

Custom page colours are on by default. Switch off **Colours > Page and surfaces > Use custom page colours** for native page styling. Saved colours remain available; Workspace defaults can exclude entire screens.

Aquila uses local assets and system fonts. It does not collect visitor analytics. Site totals come from WordPress; the optional WooCommerce overview uses the order API and requires reporting permissions.

Complete English (US), English (UK) and Italian translations are bundled. Unsupported locales fall back to source English.

== Installation ==

**New installation**

1. Confirm WordPress 6.4+ and PHP 7.4+.
2. Install Aquila through **Plugins > Add New**, or choose **Upload Plugin** and select an installable Aquila ZIP.
3. Activate the plugin and open **Settings > Aquila**.
4. Preview a preset in **Colours**, choose logos under **Logos & login images**, and save your changes.
5. Open **Dashboard > My workspace** for your own display preferences. Administrators can restrict personal choices.

For a manual installation, extract the package to /wp-content/plugins/aquila-admin-theme/ and activate it through Plugins. The package folder must contain aquila-admin-theme.php directly.

**Upgrade an existing site**

1. Back up the complete database and files, and test the update on staging.
2. Use WordPress's plugin update or ZIP replacement workflow. For manual file updates, replace the plugin directory rather than merging files, so obsolete code is removed.
3. Check saved colours, both logos, toolbar/login preferences, publishing and required integrations. On multisite, also check Network Admin and branded subsites.
4. Keep the previous package and its matching database/files backup for rollback.

A normal upgrade retains existing settings. **Restore all defaults is an optional settings reset, not an upgrade step.** Aquila settings history covers its configuration only; it is not a full-site backup.

== Frequently Asked Questions ==

= Where do I change the design and logos? =

Use Settings > Aquila. Design & layout controls the overview and layout; Colours contains presets and palette fields; Logos & login images contains branding and login images. Find a setting searches the tabs you can access.

= Who can change the settings? =

Administrators normally manage site settings. Network policy and Custom CSS require their corresponding WordPress capabilities. My workspace changes only your preferences on that site. Toolbar preferences do not grant permissions.

= Can I use native page colours or exclude a screen? =

Switch off Use custom page colours under Colours > Page and surfaces. Saved surface colours stay visible as disabled controls and can be edited again when the toggle is on. Navigation, toolbar and login colours retain their own roles. Workspace defaults can exclude an entire screen. The retired per-screen content-colour choices remain stored but no longer affect styling.

= What does compact mode change? =

It uses a 32 px desktop toolbar and 160 px sidebar with tighter spacing. Mobile retains its touch targets. My workspace provides personal spacing/text size when allowed; network locks can enforce shared values. Light/dark presets use one site palette.

= How do I recover from a styling conflict? =

Turn off custom page colours or exclude the affected screen. An administrator can open /wp-admin/options-general.php?page=aquilaSettings&aquila_native=1 for the native-shell recovery view. To suspend saved CSS overrides, add `define( 'AQUILA_DISABLE_CUSTOM_CSS', true );` to wp-config.php before its final WordPress load statement. Remove the constant when troubleshooting is complete. Disabling the admin theme or deactivating Aquila retains its settings.

= Are saved settings retained when upgrading or deleting the plugin? =

Yes. Existing option rows, saved zero values, branding and extension keys are retained. Missing preferences use defaults. Deactivation and deletion retain Aquila settings. A factory reset deliberately changes the configuration after first creating an Aquila settings backup.

= What is included in settings export and import? =

Backups & import provides JSON exports and reviewed imports up to 2 MB. Previews expire after 15 minutes and cannot apply to a changed configuration. Aquila retains ten settings configurations. Personal preferences, passwords and other plugins' settings are excluded. Network policy has separate imports, history and resets.

= How does multisite branding work? =

Network policy is off by default. An unlocked network value fills a missing site choice; a lock overrides the effective value without deleting the site's saved choice. Removing a lock reveals that choice again. Site administrators cannot edit network policy.

= What happens to the public site and login page? =

Aquila styles the authenticated WordPress toolbar; anonymous public pages do not load its assets. Login styling is independent. Extra welcome copy is off by default and can be enabled under Design & layout. Disable all Aquila login styling under Behaviour when using another login customiser.

= Which integrations and accessibility features are verified? =

Recorded tests cover selected WooCommerce, Jetpack, native plugin-control and login workflows, rather than every edition, connected service or future version. Pro Sites, Divi, WPBakery, LearnDash, WP Ultima, Cartzilla and Team Members Pro remain unverified. A screen exclusion is a workaround, not a compatibility guarantee.

Automated checks cover Aquila interfaces and selected keyboard/mobile flows. Manual screen-reader and independent language acceptance remain pending.

= How do I request support? =

Use the [support forum](https://wordpress.org/support/plugin/aquila-admin-theme/) or [GitHub issues](https://github.com/GuyPrimavera/aquila-admin-theme/issues). Include WordPress/PHP/Aquila and integration versions, user role, affected screen, display choices, reproduction steps and expected/actual results. Help & diagnostics provides an optional report preview and Copy button. It excludes URLs, paths, users, saved content, CSS, passwords and tokens. Review it before sharing and redact private information from logs or screenshots. Nothing is sent automatically.

== Screenshots ==

1. Choose from light and dark colour presets in Aquila settings, shown here with the Dark preset selected.
2. Aquila purple dashboard with a welcome panel, site totals, publishing activity and quick actions.
3. Custom dashboard branding with a site logo and coordinated sidebar, toolbar and accent colours.
4. WordPress Posts screen with a dark burgundy palette, custom branding, filters and row actions.
5. Collapsed sidebar with a compact logo and fly-out navigation, shown with a warm brown and amber palette.
6. Branded login page with a custom logo, matching dark colours and the WordPress language selector.

== Changelog ==

= 4.0.2 =

* Correct release version metadata so WordPress identifies this maintenance update as 4.0.2.

= 4.0.1 =

* Prevent fatal errors when block-editor meta-box saves run without the WordPress admin bar class.
* Keep hovered admin bar links clear at their rounded corners in light colour schemes.
* Improve checkmark contrast in newer block-editor controls.
* Centre native sidebar collapse icons and preserve their direction in folded and RTL layouts.

= 4.0.0 =

* Rebuild the admin workspace while preserving native navigation, permissions and editor controls.
* Retain existing colours, logos, legacy checkbox values and extension settings on upgrade.
* Add 20 colour presets, live preview and a site-wide custom page-colour toggle.
* Add compact navigation, personal text size, toolbar pinning/order and More placement.
* Add branding, logo destinations, login images and optional welcome copy.
* Use native dashboard metaboxes and real publishing totals; use WooCommerce's order API for the optional store overview.
* Add optional network defaults and locks, with separate policy backups and imports.
* Add reviewed JSON imports, backup-first resets, stale-form checks and protection against overlapping writes.
* Improve dark controls, responsive layouts, RTL navigation and selected integration screens.
* Use WordPress's native command palette where available, and keep public signup/background requests outside the admin workspace.
* Replace runtime LESS compilation with local styles and system fonts.
* Enforce WordPress coding standards and an approved release inventory; remove unused experimental scripts and verify exact package contents.

Detailed changes, earlier releases and their upgrade notices are included in changelog.txt in the plugin folder.

== Upgrade Notice ==

= 4.0.2 =
Corrects release version metadata and includes the 4.0.1 block-editor save and admin styling fixes. Existing settings are retained.

= 4.0.0 =
Requires WordPress 6.4+ and PHP 7.4+. Back up files and database before upgrading. Existing colours, logos and preferences are retained; do not factory reset during an upgrade.
