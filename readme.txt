=== Aquila Admin Theme ===
Contributors: GuyPrimavera
Donate link: https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&hosted_button_id=YVPWSJB4SPN5N
Tags: admin theme, dashboard, custom colors, login, white label
Requires at least: 6.4
Requires PHP: 7.4
Stable tag: 4.0.0
Tested up to: 7.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A configurable WordPress admin workspace with a dark sidebar, a light toolbar and rounded dashboard cards.

== Description ==

Aquila 4 redesigns your WordPress workspace with configurable colours, branding and layout. Native WordPress navigation, permissions, dashboard forms and editor controls remain in place.

* Customise accents, text, surfaces, borders, sidebar states, toolbar and status colours.
* Use custom page colours by default, or restore native WordPress page styling with one toggle.
* Keep saved page and surface colours visible and read only while the toggle is off.
* Set full and compact logos, welcome text, sidebar width.
* Enable individual dashboard panels and switch off gradients or shadows.
* Choose comfortable or compact spacing and personal text size. Compact menus use single-line labels and shallow submenu indentation.
* Pin, order, hide or move permitted toolbar actions into More.
* Share optional network defaults and per-field locks without deleting site settings.
* Choose from 20 visible colour preset cards or create one custom palette.
* Preview colours and use reviewed JSON imports, settings history and recovery.
* Restore all site defaults after automatically saving a restorable backup.
* View real site totals and daily publishing activity with an accessible data table.
* Optional WooCommerce summary uses the order API and respects reporting permissions.
* Keep native Quick Draft, Site Health, Activity, Events and News widgets.
* Preserve legacy dashboard, Posts/Blog, footer, toolbar and login preferences.
* Upgrade without converting or overwriting existing Aquila settings.
* Local assets and system fonts; no remote font or tracking dependency.

Settings are available under Settings > Aquila. Existing colours and logos are retained when upgrading. New defaults fill missing settings only. Deactivating or deleting the plugin retains its options. See README.md for upgrade details and development checks.

== Translations ==

Complete English (US), English (UK) and Italian translations are bundled. WordPress uses the active user or site language. Unsupported languages fall back to source English.

== Installation ==

**Via FTP**

1. Upload **aquila-admin-theme** to the /wp-content/plugins/ directory.
2. Activate **Aquila Admin Theme** through the 'Plugins' menu in WordPress.
3. Open **Settings > Aquila** to configure colours, branding, layout and toolbar behaviour.

**Via WordPress Admin**

1. Go to **Plugins** > **Add New**.
2. Search for **Aquila Admin Theme** and click **Install**.
3. Click **Activate** once installation is complete.
4. Open **Settings > Aquila** to configure the workspace. Network administrators can also open **Network Admin > Settings > Aquila**.

== Frequently Asked Questions ==

= Where do I customise the design? =

Open Settings > Aquila. Design & layout controls the workspace, Colours provides the palette, Branding holds both logos, and Behaviour contains the legacy preferences.

= Are previous settings retained? =

Yes. Existing option rows and saved keys remain in place. New settings use defaults without rewriting the old rows. Saving one tab preserves other tabs and unrecognised saved keys.

= Does the dashboard include visitor tracking? =

No. Publishing activity uses actual published posts. Traffic and session numbers require an analytics provider and are not fabricated.

= What happens to the public site? =

Only the authenticated WordPress toolbar is styled. Anonymous pages do not load Aquila assets. Login styling has its own disable setting.


= Can I turn off the extra text on the login screen? =

It is off by default. Enable "Show extra branding and welcome text above the login form" under Design & layout to display your saved copy. Disabling it retains your heading and message. You can disable all Aquila login styling under Behaviour to use another login customiser.

= How does multisite branding work? =

Network defaults are optional. Existing site values take precedence unless a network value is locked. Locks override display without deleting the site's settings. Network export, import, reset and backups are separate from site settings.

= How do I recover from a styling conflict? =

Custom page colours are on by default. Switch off "Use custom page colours" under Colours > Page and surfaces to restore native WordPress page styling. Saved custom colours remain visible and read only until the toggle is on again. Workspace defaults can exclude an entire screen. Administrators can append &aquila_native=1 to the Aquila settings URL for a native-shell recovery view. Add define( 'AQUILA_DISABLE_CUSTOM_CSS', true ); to wp-config.php to temporarily disable custom overrides. Deactivation retains all saved settings.

= What versions are required? =

WordPress 6.4 or newer and PHP 7.4 or newer. Sites on earlier versions must update their platform before using Aquila 4.0.0. Keep a database and file backup before upgrading; Aquila settings history covers Aquila options only.


= Which integrations are verified? =

Verification covers specific public-version workflows, including WooCommerce order storage, Jetpack offline navigation, native plugin controls and AIO Security/LoginPress authentication. It does not establish compatibility with every extension, commercial edition, connected service or future release. Licensed Divi, WPBakery, LearnDash, WP Ultima, Cartzilla and Team Members Pro remain unverified. Screen exclusions are recovery workarounds, not compatibility guarantees.

= Can I search settings or prepare a support report? =

Use Find a setting on the Aquila settings page to search all permitted tabs. Help & diagnostics shows effective display values and an optional report preview. Reports contain relevant software versions and display choices, excluding URLs, passwords, tokens, users and saved content. Review before copying. Nothing is sent automatically.

== Screenshots ==

1. Dashboard overview with native WordPress actions and real site totals.
2. Colour settings with presets, preview and contrast advice.
3. Branding with full and compact image selection.
4. Personal workspace and compact display preferences.
5. Dark appearance with readable form controls.
6. Network defaults and per-field locks.
7. Login screen with extra welcome text disabled.

== Changelog ==

= 4.0.0 =

* Keep plugin support names and versions on one line, truncating long names while preserving the visible version.
* Use WordPress's native command palette for content search and commands.
* Use native dashboard metaboxes for Publishing activity, Quick actions and Favourites, with per-user dragging, ordering, collapse controls and Screen Options visibility.
* Place the dashboard date beneath its heading, aligned with the page title.
* Centre page-title action buttons beside their headings and keep their position steady when pressed on desktop and mobile.
* Protect settings saves, imports, restores and resets against overlapping requests. Backups capture the configuration before a change, and outdated forms ask the administrator to reload. Site and network settings exports use the same size limit as their imports.
* Align pagination and compact logo controls on older WordPress versions.
* Keep long translated reset buttons within mobile forms and save actions clear of fields in narrow or short windows. Restore disabled surface colours when reverting a preview, preserve keyboard access to toolbar menus without logo links, and fall back to the site name for broken sidebar images. Protect legacy page-colour changes from stale forms.
* Show core toolbar shortcut counts once in personal preferences and display escaped site/shortcut names correctly.
* Keep public multisite signup, activation and other plugins' AJAX/admin-post actions outside Aquila's admin workspace. Anonymous requests do not initialise it, and authenticated public requests do not write the settings profile. This reduces interference with registration plugins; Pro Sites itself still needs an end-to-end compatibility test.
* Keep the toolbar logo preference safe on clean and partial installs without reading the old aquilaHideLogoMenu global. The legacy admin bar file is excluded from the runtime package.
* Use custom page colours by default. The Colours tab can restore native page styling while keeping saved page/surface colours visible and disabled. Earlier per-screen choices remain stored but no longer affect styling.
* Remove the per-screen Aquila / Native control. Compact mode uses the standard 32 px toolbar and 160 px sidebar.
* Make the WordPress Updates plugin and theme rows readable in dark schemes, and keep the admin bar on one row at narrow widths.

* Correct dark-scheme plugin rows, descriptions, metadata, table footers and native dropdown arrows. Pair Akismet, Duplicate Post, Wordfence and UpSolution admin-notice colours with the selected palette.
* Make native help pointers and legacy notices readable in darker palettes, including the Custom Post Type Permalinks pointer and Admin Menu Editor tip.
* Expand the colour preset library to 20 complete schemes, with ten new light variants and six new dark variants. Existing presets and saved colours are retained.

* Search settings across tabs and preview an optional administrator-only troubleshooting report. Nothing is sent automatically.
* Add explicit visual baselines, stricter code/style checks and expanded release workflows using the same built ZIP.
* Document tested integration workflows and pending manual accessibility/language checks; active adapters are not blanket compatibility guarantees.
* Rebuild Aquila as a configurable admin workspace with native WordPress navigation, forms and permissions.
* Retain previous colours, logos, checkbox choices and extension settings during upgrades.
* Replace request-time LESS compilation and global variables with validated settings and CSS variables.
* Redesign the sidebar, toolbar, dashboard, admin forms, lists, media dialogs and authentication pages.
* Correct icon centring, filled-button icon colours, collapse controls, checkbox states and RTL layouts.
* Centre sidebar notification counts and keep them beside their labels in compact mode.
* Align the toolbar More menu and nested flyouts with their parent rows; centre WPForms counts and normalise WooCommerce and LiteSpeed menu items.
* Add measurable compact mode, personal text size, dashboard order and favourites.
* Add toolbar pinning, ordering, selective hiding and More placement, preserving native action handlers.
* Add optional network defaults and per-field locks, separate network backups and reviewed JSON imports.
* Add colour preview cards, a single active palette, contrast advice, site backups, export/import and backup-first factory reset.
* Add configurable logo destinations, login backgrounds, footer text and scoped administrator CSS.
* Keep extra login branding and welcome text disabled by default; existing text remains saved.
* Preserve native Post Formats, publishing controls, plugin actions, Help and Screen Options.
* Improve WooCommerce controls, Enhanced Media Library, WP Menu Icons and mobile import-history layouts.
* Align My Jetpack panels and notices with the sidebar and toolbar in compact, collapsed, mobile and RTL layouts.
* Keep React input backdrops transparent so selected filter labels and typed text remain visible.
* Standardise page gutters, form columns, image previews, list controls and sidebar flyout spacing across display densities.
* Refresh local CSS and JavaScript by content when replacing a same-version preview build.
* Add optional native-height public toolbar compatibility and retain independent login customisers.
* Provide per-screen native-style exclusions for third-party conflicts.
* Harden reviewed imports, rollback and preference storage; retain escaped and extension values.
* Keep analytics providers current, protect cancelled form edits and validate canonical admin shortcuts.
* Use local assets and system fonts, without remote fonts or tracking scripts.

= 3.1.1 - 31/05/2021 =
* Code refactored.
* Bug fixes.
* New support links for adminbar.
* Footer credit removed.
* Removed FontAwesome dependency.
* Version updated.

= 3.0.3 - 03/10/2020 =
* Login styling updated.
* Code updated for PHP 7.4 compatibility.

= 2.4.3 - 19/05/2019 =
* Added option to hide admin bar logo drop-down menu.
* Fixed issue with Gutenberg blocks being hidden behind admin menu.
* Fixed issue with Gutenberg notices being partially obstructed behind Gutenberg top bar.
* Fixed admin bar CSS on front-end.
* Fixed alignment of WPBakery Page Builder modal windows.

= 2.4.2 - 31/01/2019 =
* Fixed error with lessc_formatter_compressed class.
* Added option to disable login page styling.
* Fixed styling of password reset page.
* Fixed styling of registration page.
* Fixed undefined variable "visibleText".
* Fixed styling of input boxes.
* Updated part of welcome widget.
* Added darker background to clear PNG images in Media Library.
* Added option to change the admin area link colors.

= 2.4.1 - 07/12/2018 =
* Fixed issue with body classes.

= 2.4 - 13/11/2018 =
* Added versioning to loaded resources.

= 2.3 - 13/11/2018 =
* New admin bar with icon and hidden top-bar.
* Added versioning for main JS file to allow easier updating of the plugin.
* Added failsafe check for lessc compiler in case it's already being used by another plugin.
* Reverted the color picker to standard WordPress function, as the other one was rubbish.
* Option to show admin bar by default on front-end.
* Revised options page.
* New "Menu Text Color" option.
* Better method of hiding admin bar links.
* Actions links added to plugins page.
* Added "Help" tab to the settings page.
* Re-structured settings area code.
* Failsafe check added to postToBlog.php to see if the submenus exist before modifying them.
* Login page logo title changed to site title.
* Interim login styling issue fixed.
* New asset images for WP repo.
* New translation files added for English (UK) and Italian.
* Tested with WP 5.0-beta4 and Gutenberg.

= 2.2.1 - 29/09/2017 =
* Fixed readme file.

= 2.2 - 29/09/2017 =
* Added customisable color scheme with a color-picker in the admin area.
* Material Design color picker.
* Create a new tabbed options page.
* New icons for WooCommerce product types in the admin area.
* Added "Analytify" and "Always Show Hooks" plugins to the list of removed adminbar links.
* Added an option to remove the footer credit link.
* Added an option to show WP upgrade notices.
* Fixed bug with renaming "posts" to "blog" when user has specific custom user role.
* LessPHP used to convert selected colors to CSS variables.
* Fixed margin of metaboxes in "WP Optimize" plugin.
* Fixed layout bug with the login CAPTCHA in "All-in-one Security" plugin.
* Created a list of Material Design Color Palette colors as PHP variables for use throughout plugin.
* Plugin set up for translation.
* Minor bug fixes.

= 2.2 - 29/09/2017 =
* Same as v2.2 (re-committed).

= 2.0.3 - 17/07/2017 =
* Fixed conflict with WP All Import plugin when custom logo is used.

= 2.0.2 - 14/06/2017 =
* Fixed custom logo alignment in FireFox.

= 2.0.1 - 14/06/2017 =
* Fixed "Headers already sent" error.

= 2.0 - 14/06/2017 =
* Ability to use your own logo images instead of the WordPress or Aquila logos.
* CSS re-written using LESS. Complete re-design.
* 35 new custom SVG icons added.
* Tweaked color scheme to Google's Material Design spec.
* "Dashboard" no longer renamed.
* Dashboard icon back to standard dashicons.
* Added body classes "aquila", "aquilaFront" and "aquilaAdmin" to help with CSS targeting.
* "Aquila Support" metabox removed.
* Links removed under admin bar WP-Logo, and Aquila/WordPress support links added.
* Typeface changes - now "Roboto" to match Material Design style.
* Plugin support added for 103 popular plugins.
* "Contextual Help" and "Screen Options" links removed from title area. Added smaller icon links in the admin bar for these.
* Current admin page title added to Admin Bar.
* Admin Bar de-cluttered.
* New admin menu icons.
* Plugin support widget now links to settings page to change view capabilities.
* Footer text width issue fixed.
* WooCommerce Status metabox fixed.
* Added server stats to Dashboard metabox (server IP address, PHP version, server memory usage and memory limit etc.).
* Clear PNG images given a grey background for easier visibility in the Media Library.
* Added option to leave "Posts" post type as it is, or rename it to "Blog".
* Dashicons in Admin Bar fixed when all links are displayed.

= 1.0 - 27/06/2016 =
* Aquila Settings page to control various functions.
* Multisite support for "Plugins Support" widget.
* Admin menu icons added for various plugins.
* Many plugin links removed from admin bar to keep it clean.
* Tested with over 100 popular plugins for conflicts.

= 0.95 - 20/06/2016 =
* Fixed issue with wp-logo in top-left of admin area.

= 0.94 - 20/06/2016 =
* Temporarily removed "plugin support" metabox due to issue on MultiSite installations.

= 0.93 - 20/06/2016 =
* New login screen.
* CSS (LESS) reformatted.
* Added more CSS cross-browser support.
* Fixed-position background logo.
* Functions organised and separated.
* Support links for all installed plugins now available to admins on dashboard.
* "Welcome" widget removed.
* Theme info in dashboard metabox.

= 0.92 - 15/06/2016 =
* ReadMe file updated.
* Asset images added.

= 0.91 - 10/06/2016 =
* Beta release.

== Upgrade Notice ==

= 4.0.0 =
Requires WordPress 6.4+ and PHP 7.4+. Rebuilds the admin workspace while retaining existing colours, logos and saved preferences. Back up files and database before upgrading. Extra login welcome text is now off by default; saved copy remains available. Network defaults and locks are optional.

= 3.1.1 =
* Code refactored.
* Bug fixes.
* New support links for adminbar.
* Footer credit removed.
* Removed FontAwesome dependency.
* Version updated.

= 3.0.3 =
* Login styling updated.
* Code updated to be compatible with PHP 7.4.

= 2.4.3 =
* Minor bug fixes.

= 2.4.2 =
* Bug fixes.

= 2.4.1 =
* Bug fixes.

= 2.4 =
* Bug fixes.

= 2.3 =
* New admin bar with icon and hidden top-bar.
* New color options.
* Bug fixes.

= 2.1 =
* Added customisable color scheme with a new color-picker in the admin area.
* Material Design Color Palette Color-Picker.
* New tabbed options page.
* English (UK) translation added.
* Italian translation added.
* Lots of little bug fixes.

= 2.0.3 =
* Fixed conflict with WPAI plugin.
* Minor bug fixes.

= 2.0.2 =
* Fixed custom logo alignment in FireFox.

= 2.0.1 =
* Minor bug fixes.

= 2.0 =
Entire plugin re-written.

= 1.0 =
Fixed things that needed fixing.

= 0.95 =
Beta release 5.

= 0.94 =
Beta release 4.

= 0.93 =
Beta release 3.

= 0.92 =
Beta release 2.
