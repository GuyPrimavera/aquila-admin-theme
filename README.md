# Aquila Admin Theme

A configurable WordPress admin workspace with a dark sidebar, purple accents, a light toolbar and rounded dashboard cards. Requires WordPress 6.4+ and PHP 7.4+.

Activate the plugin, then open **Settings → Aquila**, or use **sidebar site name → Aquila settings**. The plugin uses local assets and system fonts; it does not load external fonts or tracking scripts.

## Customisation

- **Design & layout:** enable or disable the theme or overview, choose dashboard panels, change sidebar width, switch off gradients or shadows, and write your own branding and welcome text.
- **Colours:** customise every Aquila palette role, including accents, text, links, surfaces, borders, sidebar states, toolbar and status colours. Decorative tints derive from your palette. Choose text/background combinations with sufficient contrast for your users.
- **Logos & login images:** choose full and compact logos through the WordPress Media Library or enter their URLs. The full logo also appears on the login page.
- **Behaviour:** existing dashboard, Posts/Blog, footer, update notice, toolbar and login preferences. To display standard dashboard widgets, enable **Keep standard dashboard widgets** here, then enable the desired individual widgets under Design & layout. Use native **Screen Options** for per-user visibility and **Help** for contextual guidance.

Custom page colours are on by default. **Colours → Page and surfaces → Use custom page colours** controls the page background, main/secondary text, card/input background and borders across the admin area. Switching it off restores native WordPress page styling and keeps those five saved colours visible as disabled controls. Switch it back on to edit and apply them again. Accents, navigation, toolbar and login colours keep their own roles. Existing explicitly saved on/off choices are retained when upgrading; the moved toggle takes precedence once saved. Extra login branding, headings and welcome copy remain opt-in under Design & layout.

WordPress menus, capability checks, Screen Options, Help, dashboard forms and editor controls retain their native behaviour. Content canvases, website previews and media remain faithful to their content. External plugin iframes keep their own styles. Custom page colours also style standard WordPress and WooCommerce controls. Switch the page-colour toggle off or exclude an individual screen if a plugin needs its native styling.

Plugin toolbar shortcuts are grouped under **More**, with their links and child menus retained, to prevent a crowded toolbar wrapping over the page. Mobile toolbar actions have consistent touch targets. Expanded navigation, the collapsed rail, automatic collapse and mobile drawers share consistent icon alignment; flyouts support pointer and keyboard navigation in both text directions.

Collapsed public toolbars are enhanced progressively: they remain visible without JavaScript. With JavaScript, toggling updates both visibility and page spacing; Escape closes the toolbar when focus is inside it. Broken sidebar/toolbar logo URLs fall back to native WordPress icons without changing the saved URLs. Malformed saved layout values use safe defaults; invalid submissions retain previous values. Corrupt WooCommerce caches are discarded, and query failures show a link to reports instead of breaking the dashboard.

There are **20 colour presets**, all visible as small preview cards in the Colours tab: Aquila purple, Ocean, Forest, Dark, Sapphire, Sky, Teal, Mint, Olive, Amber, Coral, Rose, Magenta, Slate, Midnight, Deep ocean, Pine, Burgundy, Aubergine and Graphite. Choosing a preset previews its complete palette, including icons. Revert unsaved colours restores your original values; Save Changes applies the single site palette. Presets do not overwrite saved settings merely by loading or previewing them. Every colour remains individually editable.

**Backups & import → Restore all defaults** resets all Aquila site settings, including custom CSS and legacy configuration, to fresh-install defaults. A complete backup must be saved before the reset starts; failed writes roll back earlier changes. The previous configuration can be restored from Settings backups. Backup history, personal workspace preferences and network policy are retained.

## Dashboard data

Site totals come from WordPress. Publishing activity shows actual daily published post counts for the last fourteen days in the site's timezone, with an accessible data table. It does not invent visitor counts, traffic trends or session statistics.

The optional WooCommerce overview uses `wc_get_orders()` rather than querying order posts, supporting WooCommerce's order storage API and HPOS. Paid order counts cover the previous thirty days. Order value includes tax and shipping, less refunds, for those paid orders. Data is cached for five minutes. For more than 100 paid orders or mixed currencies, revenue is left blank and the card links to complete WooCommerce Analytics. Only users with `view_woocommerce_reports` see the panel. All action links use the user's current capabilities.

Quick Draft, Site Health, Recent Activity, Events and News remain native WordPress widgets, so draft saving, health results and feeds use WordPress's existing handlers. Other plugins' dashboard widgets remain available under Screen Options.

Publishing activity, Quick actions and Favourites use native dashboard metaboxes. Drag their headers or use the move buttons to rearrange them alongside the standard widgets. Collapse them with the header toggle or hide them through Screen Options. WordPress saves these choices for each user. My workspace controls the order of the overview panels and the contents of Quick actions and Favourites.

## Upgrading existing installations

No database conversion or reactivation is required. The current runtime continues to read these original option rows:

- `aquila_settings`
- `aquilaColourSettings`
- `aquilaLogoSettings`
- `aquilaAdminbarSettings` (retained untouched)

Option names and the meaning of saved legacy toggles are unchanged, including zero values. Existing colours and both logos take precedence over new design defaults. Previously stored text/background colours also remain usable. Missing legacy toggles on configured installations keep the previous false default. Installations with no saved Aquila options use fresh-install defaults.

New layout preferences live in `aquilaAppearanceSettings`. A small `aquila_admin_theme_profile` marker records whether the first 4.0 load found legacy settings, so saving a colour or logo cannot change the defaults for unsaved behaviour toggles. Defaults are resolved in memory; merely activating or loading this release does not rewrite Aquila settings. Saves merge submitted known fields into the existing row and preserve unrecognised saved keys. Each checkbox submits an explicit zero when unchecked. Invalid colours and malformed submissions retain the previous saved value and show validation feedback. Each settings tab saves independently through the WordPress Settings API with its nonce and `manage_options` capability checks. Deactivation and deletion do not delete Aquila settings.

For the reference design's purple palette on an existing site, choose the new colours explicitly: existing branding is deliberately retained on upgrade. Keep a normal site backup before installing any plugin upgrade.

## Runtime structure

`aquila-admin-theme.php` is a small bootstrap. The namespaced `includes/class-settings.php`, `class-plugin.php` and `class-dashboard.php` own settings, hooks/assets and dashboard rendering. `assets/` contains the runtime styles and scripts. `toolbar.css` is shared between admin and the public toolbar; `controls.css` provides visible classic checkbox/radio marks in admin and login forms; `navigation.css` handles sidebar geometry; `components.css` styles WordPress and WooCommerce surfaces; `customizer.css` styles only Customizer controls. React component controls retain their native marks. Palette tokens are generated centrally for consistent admin, toolbar and login colours. Earlier `admin/`, `css/`, `js/` and `login/` files are no longer loaded by the bootstrap. There is no global output buffer, plugin enumeration at startup or media uploader loaded across every admin screen.

The theme can be disabled from its settings without losing access to the settings form. Login styling and the public-site toolbar preference can be controlled separately. Only the authenticated toolbar is styled on public pages.

Public multisite signup and activation requests do not start the admin workspace or write Aquila settings. Anonymous requests load only the login hooks. Aquila also leaves other plugins' AJAX and admin-post actions alone, including authenticated registration submissions. Authenticated public pages register toolbar behaviour without admin-only backup, network, or notice hooks. This avoids Aquila work during site registration while retaining the authenticated toolbar elsewhere. A Pro Sites installation was not available for a direct end-to-end reproduction; test its actual signup and payment flow on staging before claiming compatibility.

## Development and verification

PHP regression checks run against an activated local WordPress installation without changing saved Aquila options:

```bash
ddev wp eval-file wp-content/plugins/aquila-admin-theme/tests/integration.php
```

`phpcs.xml.dist` targets WordPress-Extra for the bootstrap and new runtime. Run it using an installation of PHPCS with WordPress Coding Standards. JavaScript syntax checks are available with `npm run lint:js`.

Browser checks need Playwright and its Chromium headless shell. They **save settings and create a draft**, so run only against a disposable/local test site with a database snapshot. Back up the four legacy Aquila option rows above, `aquilaAppearanceSettings` and `aquila_admin_theme_profile` and restore them after the run. Remove the draft titled “Aquila browser draft” afterward.

```bash
npm ci
npx playwright install chromium
AQUILA_TEST_URL=https://your-local-site.test \
AQUILA_TEST_USER=admin AQUILA_TEST_PASSWORD=your-local-password \
AQUILA_TEST_ARTIFACTS=/tmp/aquila-browser npm run test:browser
```

The optional `AQUILA_EDITOR_FIXTURE` environment variable accepts a local JSON file containing `cookie_name` and `cookie` for a temporary Editor's authenticated session. Tests cover native controls, settings round trips, validation, branding, the front-end toolbar, theme recovery, Quick Draft, the editor, responsive navigation and Editor restrictions. Protect and delete session fixtures after testing.

The broader `npm run test:coverage` suite checks desktop/mobile admin routes, login variants, custom palettes, RTL, long labels, legacy/classic editors, malformed settings, WooCommerce query failures and missing WooCommerce, disabled styling, no-JavaScript toolbars and role restrictions. Its optional `AQUILA_TEST_FILTER` regular expression runs a focused subset.

`npm run test:ui-states` uses the same local fixture/storage variables. It inspects actual checkbox/radio screenshot pixels, keyboard toggling, disabled and high-contrast controls, display scaling, Screen Options, saved checkbox values, crowded toolbars, clickable collapsed flyouts, RTL, automatic collapse, mobile drawers and installed plugin screens. It also accepts `AQUILA_TEST_FILTER`. Run it against a local snapshot: the real settings-save and Screen Options checks temporarily change saved values.

The visual-state suite targets this lab's default Aquila palette and plugin stack, including WooCommerce, Site Kit, WPForms, WPCode, Yoast SEO and UpdraftPlus. Use a dedicated local test installation with those plugins active; it is not a production diagnostic script.

`tests/prepare-browser.php` provides repeatable local setup and cleanup. It refuses to run outside DDEV or `WP_ENVIRONMENT_TYPE=local`. Setup creates temporary accounts, short-lived authentication cookies, option and admin UI preference backups, and a token-protected request fixture in `mu-plugins`. The fixtures change settings only in memory for requests bearing the random test token. Missing-WooCommerce requests load Aquila alone, and tokenised requests protect the persisted plugin activation list from dependency self-deactivation. The block-editor fixture overrides Classic Editor's preferences for that request only. Cleanup restores the original Aquila option rows and admin UI preferences and removes the accounts, session, recorded draft IDs, request fixture and secret files. Keep the setup directory until cleanup succeeds.

Example from this DDEV site's root, with the development Playwright dependencies already installed:

```bash
ddev exec mkdir -p /tmp/aquila-coverage
ddev exec env AQUILA_TEST_ARTIFACTS=/tmp/aquila-coverage wp eval-file wp-content/plugins/aquila-admin-theme/tests/prepare-browser.php setup
ddev exec env AQUILA_TEST_URL=https://wp-plugin-lab.ddev.site AQUILA_TEST_STORAGE=/tmp/aquila-coverage/.auth.json AQUILA_TEST_FIXTURE=/tmp/aquila-coverage/.fixture.json AQUILA_TEST_ARTIFACTS=/tmp/aquila-coverage node wp-content/plugins/aquila-admin-theme/tests/coverage.cjs
ddev exec env AQUILA_TEST_ARTIFACTS=/tmp/aquila-coverage wp eval-file wp-content/plugins/aquila-admin-theme/tests/prepare-browser.php cleanup
```

Always run cleanup after a failing test too. The workflow suite can record its created posts by setting `AQUILA_TEST_CLEANUP_FILE` to the setup directory's `.created-posts.json`; cleanup deletes only those recorded drafts that did not exist at setup. For the native workflow suite, set `AQUILA_TEST_ISOLATE_DRAFT=1` during fixture setup, and point `AQUILA_TEST_CLEANUP_FILE` at that fixture directory. This starts a separate Quick Draft and preserves the user’s existing draft reference. The original browser suites create drafts. The release suite also completes publishing and password-reset flows on a disposable site with mail delivery suppressed; it removes its own created content. Never run these state-changing suites on the working site.

## Workspace features in 4.0.0

Open **Dashboard → My workspace**, or choose **My workspace** in the account menu. Preferences belong to the current user on the current site. They never add permissions. Choose comfortable/compact spacing and text sizes from 13 to 18 px. Colours use the single palette chosen by the site administrator. Administrators can enforce shared display defaults under **Settings → Aquila → Workspace defaults**. The **Compact mode** checkbox uses the standard 32 px desktop toolbar and 160 px sidebar, and tightens sidebar rows, dashboard cards, page gutters, admin lists and settings forms. Mobile toolbar and control touch targets are retained. Turning it off restores comfortable spacing. Existing site and personal spacing choices are preserved; a personal spacing choice takes precedence while personal display preferences are allowed.

The workspace page provides keyboard-accessible ordering buttons and optional dragging for toolbar shortcuts and dashboard panels. Pin shortcuts to the admin and authenticated public-site toolbars when there is sufficient space; on smaller screens they return to **More**. Without JavaScript they remain in More. Choose quick actions, favourite destinations and hidden overview panels independently. Standard dashboard widgets retain WordPress's Screen Options and ordering controls. Unavailable saved choices are retained without becoming accessible.

Use WordPress's native Ctrl/Cmd+K command palette to search content and run commands. Aquila adds commands for workspace preferences, appearance and settings backups.

Light and dark presets share **Settings → Aquila → Colours**. Choose one preset or edit your own palette. Previous default/personal appearance modes and separate dark-colour settings no longer override it. Personal font sizing applies to navigation, toolbar text and supported admin forms.

**Colours** includes live previews, twenty complete presets, a preview-revert button and advisory contrast checks. Preview changes are not saved until **Save Changes**. Contrast warnings do not rewrite legacy branding. Supported long forms have section links, validation summaries and unsaved-change warnings. Native list tables gain selected-row feedback and optional sticky headings; density follows the user's display choice.

With custom page colours enabled, Dark Brand presets also select dark native browser controls. With custom page colours off, the browser control scheme follows the page instead. Saved colours and vendor action handlers are preserved. See [dark-scheme verification](docs/dark-surfaces-4.0.0.md) for the earlier full-colour test scope and limits.

Supported informational and promotional notices can be grouped into an expandable panel, either by site default or personal preference. This is off by default. Only explicitly supported selectors are moved; error/security/mandatory notices stay visible. Existing notice elements and event handlers are retained, and a grouped notice promoted to an error returns to its original area. Grouping is not a universal notice blocker.

With custom page colours enabled, media upload/error surfaces, attachment details, editor controls, fullscreen transitions, update messages, login recovery notices, language selectors and authentication extension fields share the workspace styling. Switching custom page colours off leaves those page surfaces to WordPress and their owning plugins. The optional environment badge reads `WP_ENVIRONMENT_TYPE`; configure that correctly in staging/production. **Workspace defaults** can still exclude an entire screen when needed, while Aquila settings remain accessible.

## Settings recovery and imports

**Settings → Aquila → Backups & import** provides a versioned JSON download and a reviewed upload flow (maximum 2 MB). Imports validate every recognised submitted field before writing, preserve local extension keys and the original upgrade profile, and cannot modify unrelated options or access rules. A preview expires after fifteen minutes, is tied to its user and site, and cannot be applied if site settings or network policy have since changed. Starting another preview replaces that user's previous preview.

Aquila keeps the ten most recent settings configurations. Settings saves, imports, restores and section resets create a backup first. Restoring recovers raw saved rows, including previously absent rows; resetting one section retains other sections and opaque extension keys. The history is not a database, media or file backup. Export/import and recovery require `manage_options` and nonce verification. Personal preferences, passwords and other plugins' configuration are excluded from exports. No settings are deleted on deactivation.

Site defaults are stored in `aquilaWorkspaceSettings`, the separate dark palette in `aquilaDarkColourSettings`, history in the non-autoloaded `aquila_settings_history`, and personal preferences in site-prefixed `aquila_workspace` user metadata. The original option rows retain their names and values. Loading the upgrade does not migrate or rewrite those rows.

## Optional integrations

Aquila respects the public visibility API of **Editor Menu and Widget Access** when present. Its role profiles and capability grants remain owned by that plugin; Aquila does not duplicate or edit them. Toolbar preferences operate only on nodes remaining after visibility policies have run. Other integrations can deny an action through `aquila_workspace_action_allowed`.

The optional analytics panel is disabled by default. When Google Site Kit is active, administrators can select a labelled link to its verified reports. Aquila does not collect traffic or fabricate statistics. Additional providers can register through `aquila_analytics_providers`: each keyed entry supplies `label`, `capability`, `url`, and optionally a synchronous `callback` returning `period` and up to six `metrics` entries (`label`, `value`). Providers own fetching, caching, privacy and reporting-period accuracy. Exceptions and malformed data fall back to the provider's report link.

Extension points:

- `aquila_workspace_actions`: register a labelled destination with `url`, `capability`, optional `icon`, and `parent`/`slug` for menu policy checks. Links must stay within the current site's or current user's canonical admin area, using its scheme, host and port. Credentials, traversal paths and public-page destinations are rejected; permissions are checked at render time.
- `aquila_groupable_notice_selectors`: explicitly identify optional information/offer notices. Critical descendants prevent grouping. Never register broad vendor wrappers.
- `aquila_compatibility_assets`: enqueue an adapter for a particular admin screen. Built-in WooCommerce, WPForms, Wordfence, Duplicate Post, Yoast and WPCode fixes live in separate `assets/compat/` files.

## Reproducible release checks

Install development dependencies with `composer install` and `npm ci`. Run `composer lint`, `composer compatibility` and `npm run lint:js`. The extra state-changing PHP checks require a disposable/local site:

```sh
AQUILA_TEST_SITE=1 wp eval-file wp-content/plugins/aquila-admin-theme/tests/workspace.php
```

`tests/workspace.cjs` is a plugin-independent feature workflow suite using the protected local fixture. It supports `AQUILA_BROWSER=chromium`, `firefox` or `webkit` and the existing URL/storage/fixture/artifact variables. It changes settings; always restore through the fixture cleanup. `tests/run-workspace-browser.sh /absolute/wordpress/path` prepares and cleans fixtures automatically; set `AQUILA_TEST_ARTIFACTS`, `AQUILA_TEST_URL` and optionally `AQUILA_BROWSER` first. Use a fresh fixture lifecycle per browser.

The compatibility workflow defines minimum/current WordPress, PHP 7.4/8.3/8.5, multisite isolation, WooCommerce HPOS on/off and three-browser jobs. Workflow definitions are not evidence of remote CI execution. `tests/multisite.php` and `tests/woocommerce.php` require `AQUILA_TEST_SITE=1`; the WooCommerce script additionally requires `AQUILA_HPOS=yes` or `no` matching the disposable store's configured storage mode. Test email delivery is suppressed.

`python3 bin/build-release.py` creates a deterministic ZIP containing only the bootstrap, runtime modules, assets, translations, bundled images and documentation. Bundled image paths remain available for existing saved branding. Legacy compiled styles, dependencies, development tests and authentication fixtures are excluded. It checks version consistency and bootstrap dependencies and never publishes the archive. Install the ZIP on a clean test site as part of release verification.

Automated accessibility checks use `npm run test:a11y` with the local URL/storage/artifact variables. They scan Aquila-owned settings and workspace interfaces against supported WCAG A/AA rules; they do not certify third-party interfaces or replace manual screen-reader and inclusive-user testing. The local WebKit suite validates export bytes and attachment headers through its authenticated request API for self-signed HTTPS; the HTTP CI job also exercises the browser download.

`npm run test:ui-polish` uses the same protected local browser fixture to check light and dark contrast, checkbox alignment, branding controls, current/focused flyouts, measurable compact spacing, editor offsets and mobile layouts. It accepts `AQUILA_BROWSER=chromium`, `firefox` or `webkit`. The visual-state pixel checks compare against the effective configured palette, including custom branding.

On medium desktop widths, native tables with ten or more visible columns use a labelled, keyboard-accessible scroll region. All columns remain available, primary titles retain a readable width, and enabled sticky headings stay inside that scroll region. Mobile tables keep WordPress’s native responsive controls.

The open-state audit (`npm run test:ui-audit`) checks the painted collapse glyph, label spacing, keyboard operation, scaling, open pickers, media-dialog contrast and short-window nested menus in normal/compact and LTR/RTL layouts. Automated interface contrast scans exclude the colour preview: it intentionally shows user-selected colours, including low-contrast combinations, with advisory contrast results. Image selection and removal both participate in unsaved-change warnings.

## Network defaults and locks

On multisite, open **Network Admin → Settings → Aquila**. Network policy is off by default. Select **Use network value** only for the fields you want to share, then optionally **Lock on all sites**. An unlocked default fills missing site choices; a lock overrides the effective value without deleting the site's saved choice. Locking spacing or text size also overrides the corresponding personal preference. Colours have one shared site palette; network colour locks apply directly to its fields. Network Admin uses the configured network values while policy is enabled. New sites inherit at read time.

Network settings, the ten-entry network history, JSON export, reviewed import and reset are separate from site settings. Import previews are limited to 2 MB, belong to their user/network and expire after fifteen minutes. Stale saves and imports are rejected. Restoring or removing a lock reveals the previous site choice. Network administration requires `manage_network_options`; site administrators cannot change it.

## Additional branding and toolbar controls

**Logos & login images** includes full/compact logos, an independent public toolbar-logo destination (including no link), login-logo address/name and an optional login background image. **Design & layout** groups theme/layout, site identity, overview panels, standard widgets, toolbar and login welcome settings. Sidebar branding is always shown and defaults to the current WordPress site name. Corners use a fixed 14 px radius. Login copy has its own opt-in switch; disabling it does not erase the heading or message. **Colours** includes independent icon roles. Leave these blank to follow their matching text colour.

**Workspace defaults** and **My workspace** provide selective optional toolbar hiding and **Always keep in More**, in addition to pinning. Shortcut order remains a personal preference in My workspace; the ineffective site-wide default order has been removed. Hidden choices take precedence over pinning; actions explicitly kept in More are not promoted. Account, recovery and network navigation remain available. These controls change presentation, not permissions; other visibility policies still take precedence. The support widget shows versions for permitted users, including network-active plugins.

## Custom CSS and recovery

Trusted administrators with `edit_css` can use the **Custom CSS** tab. Admin, login and authenticated public-toolbar CSS are stored separately, limited to 64 KB each and reject HTML. Login overrides are not loaded when Aquila login styling is disabled. Public-toolbar overrides are loaded only when the native authenticated toolbar is shown; use selectors rooted at `#wpadminbar` or `#aq-toolbar-toggle` for those rules.

Add `define( 'AQUILA_DISABLE_CUSTOM_CSS', true );` to `wp-config.php` to suspend overrides without deleting them. Administrators can open `options-general.php?page=aquilaSettings&aquila_native=1` for a native-shell recovery view. Site forms include stale-save and incomplete-submission checks; reload after another administrator changes the same section or the network policy.

## Support and contributions

Report the exact WordPress/PHP/Aquila and integration versions, user role, screen URL without private tokens, display mode/density, reproduction steps and expected/actual result. Include redacted errors or screenshots where useful. Never include passwords, authentication cookies or sensitive server details. Historical forum reports and current integration limits are tracked in the development documentation. A native-style screen exclusion is a recovery option and should be described as a workaround when reporting compatibility.

For development, add issue-specific regressions to `tests/release.php`, `tests/release.cjs`, `tests/network.php` or `tests/network.cjs`, and run the existing suites. Test the built ZIP on clean and upgraded installations. Workflow definitions do not establish remote CI execution, and unavailable commercial integrations must be recorded as unverified.

For a deliberate frontend admin-menu integration, opt in with `add_filter( 'aquila_frontend_admin_panel', '__return_true' );` and wrap the authorised menu markup in `.aquila-admin-panel`. Aquila loads a small wrapper-scoped stylesheet for logged-in users only, rather than loading all wp-admin styles or media scripts on public pages. The integrating plugin remains responsible for rendering permitted links and its menu behaviour. Unwrapped public content is unaffected. Compatibility with an unavailable legacy frontend-menu plugin is not implied by this adapter.

For a public theme that assumes WordPress's 32 px desktop toolbar, enable **Workspace defaults → Use the native toolbar height on the public site**. It retains Aquila colours, branding and dropdowns, uses 32 px on desktop and keeps 46 px on mobile. When the public toolbar is collapsed, Aquila also updates the native `admin-bar` body class and dispatches a resize plus `aquila-toolbar-toggle` event so fixed headers can recalculate. No-JavaScript requests retain the full native toolbar. A theme-specific compatibility claim still requires testing that theme.


## Public integration adapters

Small adapters cover WooCommerce, Jetpack, WPForms, Wordfence, Yoast, WPCode, Duplicate Post, WP Menu Icons, Enhanced Media Library, WP All Import and SEOPress where those plugins are active. Import-history tables keep their existing nodes and gain a labelled, keyboard-focusable horizontal scroll region. Menu icon triggers gain keyboard access; their picker grid clears its filter row. Enhanced Media Library follows the actual sidebar/toolbar size and retains a scrollable gallery when notices fill the window. These adapters do not replace vendor save handlers or initialise foreign colour pickers.

The release verification record distinguishes tested interactions from unavailable products. A current commercial integration must be tested with its licensed files before claiming compatibility; the screen-exclusion setting remains a fallback. For login-logo customisation use Aquila Branding or the native `login_enqueue_scripts` hook, rather than `admin_head`. The login Custom CSS tab also provides an administrator-controlled override.

Authenticated pages must bypass shared public page caches. Aquila's anonymous checks cannot prevent a misconfigured cache from serving previously cached private HTML. Purge affected caches after changing those rules, then verify logged-in and logged-out responses separately.


Jetpack's My Jetpack screen injects fixed offsets for WordPress's standard sidebar and toolbar. The Jetpack adapter instead follows Aquila's live logical sidebar width and toolbar height, including folded/automatic navigation, compact mode, mobile and RTL. It keeps native internal scrolling, feature filters/search and full-screen onboarding. The adapter loads only on Jetpack admin screens. `npm run test:jetpack` exercises the real offline Jetpack interface with the protected disposable browser fixture; install/activate Jetpack and Wordfence on that test site and use a fresh fixture per browser. The `jetpack-rtl` request case tests a 300 px sidebar and comfortable spacing without changing saved settings.

`npm run test:spacing` checks actual sidebar row heights, branding/toolbar centres, flyout pointer paths, aligned list actions and pagination, form columns, image preview/save behaviour and responsive native screens in both colour modes. Use the same disposable fixture and a fresh setup per browser. Asset URLs include a local content digest so replacing a same-version preview refreshes CSS and JavaScript; release metadata remains 4.0.0.

Code-review regressions are available through `tests/review.php` (disposable single-site/multisite) and `npm run test:review` (protected browser fixture). They cover failed stores, safe rollback, corrupt/stale imports, late analytics providers, cancelled submissions and notice grouping. See `docs/code-review-4.0.0.md` for findings and verification scope.


## Settings discovery and troubleshooting

**Settings → Aquila → Find a setting** searches labels across all permitted tabs without changing form controls. Result links focus the selected field. Save pending changes before switching tabs. **My workspace** and **Help & diagnostics** show effective spacing and text-size values. Network-managed fields explain why they are disabled.

**Help & diagnostics** provides an administrator-only report preview and optional Copy button. It includes software versions, allowlisted integration versions and display choices. It excludes site URLs, paths, users, branding, saved CSS, passwords and tokens; nothing is transmitted. Clipboard restrictions fall back to selecting the report for manual copying. Diagnostics and normal settings remain usable without JavaScript.

Development references: [CSS ownership](docs/css-architecture.md), [visual baselines](docs/visual-testing.md), [compatibility matrix](docs/compatibility.md), [accessibility/language acceptance](docs/accessibility-and-localisation.md) and [follow-up evidence](docs/quality-improvements-4.0.0.md).

`npm run test:static` runs ESLint, Stylelint and formatting verification; `npm run format` formats loaded assets and browser tests. `tests/run-browser.sh /absolute/wordpress/path SUITE` gives each supported suite its own cleanup lifecycle. Do not run state-changing suites concurrently against one database. The aggregate CI check is named **release-checks**; make it required in repository branch protection before release. Remote CI results remain unverified until an actual run succeeds.


Custom page colours are on by default. Turn off **Colours → Page and surfaces → Use custom page colours** to use native WordPress page colours while retaining the saved palette. Earlier per-screen choices in `aquila_content_native_screens` and `aquila_content_full_screens` remain stored for upgrade safety but no longer affect styling. Full-screen exclusions remain available under Workspace defaults.

## Settings refresh verification

Run `AQUILA_TEST_SITE=1 wp --path=/path/to/disposable-site eval-file tests/settings-refresh.php` from the plugin directory for backup failure, rollback, restore, permissions and legacy-setting regressions. Use `tests/run-browser.sh /path/to/disposable-site settings-refresh` with the fixture environment variables described above for all 20 preset cards, custom colours, responsive layout, checkbox alignment, the WordPress dropdown, and the complete reset/restore form flow. The browser fixture restores custom CSS as well as other site settings during cleanup.

Compact menu labels use slightly smaller text, remain on one line and ellipsize long names. Counts stay visible, and hovering a truncated label shows its full name. Submenus use shallow indentation; the logo has vertical padding and the version badge is omitted in compact mode. Folded flyouts retain the same label treatment, while mobile rows keep their touch target sizes.

`tests/run-browser.sh /path/to/disposable-site deep-audit` checks narrow translated forms, no-JavaScript reset, disabled colour preview recovery, keyboard access to the sidebar site menu, broken-image branding fallback and unobstructed fields in narrow/short windows. Save actions stay in the form flow below 783 px width or at 480 px height and below. The suite supports Chromium, Firefox and WebKit. `tests/deep-audit.php` covers concurrent changes to the legacy page-colour setting. The release text gate scans plugin-owned text and compiled translations for literal and encoded em dashes; `python3 tests/check-dashes.py` verifies that gate.

## Translations

Complete bundled catalogues cover English (US), English (UK) and Italian. WordPress selects the catalogue using the active user/site locale; unsupported locales fall back to source English. Each PO has a compiled MO, and the POT covers every current runtime message, including strings passed from PHP to JavaScript. US English uses American spelling.

After changing messages, regenerate the POT with `wp i18n make-pot . lang/aquila-admin-theme.pot --domain=aquila-admin-theme --include=aquila-admin-theme.php,includes,assets --exclude=assets/compat --skip-js`, update all supported PO files, and compile each with `msgfmt --check --check-format -o lang/aquila-admin-theme-LOCALE.mo lang/aquila-admin-theme-LOCALE.po`. Run `bash bin/check-translations.sh`; incomplete or stale catalogues block packaging. Browser localisation tests cover all eight settings tabs, translated preset status, mobile wrapping and unsupported-locale fallback.

The sidebar site name opens the WordPress information menu on hover. Its button also supports touch, Enter/Space, arrow keys and Escape. Aquila settings follows About WordPress for administrators. The menu retains WordPress and third-party toolbar links; the duplicate WordPress logo is removed from the admin toolbar. On the public site, the WordPress toolbar menu stays available because there is no admin sidebar. Core sidebar links also work without JavaScript.

`tests/run-browser.sh /path/to/disposable-site brand-menu` checks sidebar menu hover, keyboard, touch, no-JavaScript links, role permissions, plugin-added links and viewport placement in light, dark, compact, folded, mobile and RTL layouts.
