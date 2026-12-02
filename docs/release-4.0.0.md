# Aquila Admin Theme 4.0.0 release record

Prepared locally on **29 November 2026**. This is a release candidate and a record of implementation and verification, not a statement that WordPress.org has been updated. The historical [plan](support-remediation-plan.md) and [104-source register](support-issue-register.md) remain available; every register row now has a current disposition. Forum statuses have not been changed.

## What changed

The runtime uses namespaced modules, validated settings and local CSS variables. It does not load the old LESS compiler, colour globals or legacy JavaScript. Existing option rows, explicit zeroes, unknown extension keys, logos and personal settings are retained. Invalid submissions keep the previous valid choice. Stale and incomplete settings forms are rejected with feedback rather than overwriting another save.

The redesigned admin, toolbar and login share configurable palettes. Fixes cover checkbox marks and label alignment; selected tabs and section links; readable dark inputs/buttons; image-picker alignment; expanded/folded sidebar icons and labels; hover/flyout surfaces; and the stray collapse-control border. Icon roles can be configured independently, or left blank to follow the matching text colour. Default light/dark contrast checks are advisory; user branding is not silently replaced.

Compact mode reduces toolbar height from 64 to 48 px, menu-row height by 8 px and settings-row height by at least 20% in the measured regression. Dashboard gaps also shrink. Site defaults and personal preferences are distinct.

Additional remediation includes selective toolbar Hide/More/pinning, protected recovery/account/network links, configurable logo destinations, optional sidebar branding and footer copy, permission-gated support-widget versions, an optional login background, and privileged CSS with independent admin/login/toolbar scopes. Extra login branding and welcome text are **off by default**, including when old saved copy exists. Turning the text off does not erase it. Independent login opt-out leaves native authentication and other customisers in control.

Network defaults and per-field locks are optional and disabled initially. Precedence is locked network value, site choice, unlocked network default, then plugin default. Effective locks do not rewrite site rows or personal preferences. Separate network history, reviewed imports and atomic concurrent-save protection are included.

Scoped integration adapters address WooCommerce, WP Menu Icons, Enhanced Media Library and mobile WP All Import history layouts. Native save handlers and DOM nodes remain intact. Public toolbar collapse updates native body classes, spacing and resize/toggle events. An optional native-height public toolbar supports themes assuming 32 px desktop/46 px mobile. The frontend sidebar adapter requires explicit opt-in and authorised wrapper markup; it does not render a public admin menu.

## Initial candidate verification evidence

The table below records the initial candidate; the later [Jetpack follow-up](jetpack-4.0.0.md) and [current package verification](release-verification-4.0.0.md) distinguish subsequent exact-package checks.

All state-changing checks used disposable databases and local sites. Mail delivery and automatic updates were suppressed. The working site's database, users, plugin activation and saved preferences were not test targets.

| Check | Result / practical scope |
|---|---|
| Coding standards and compatibility | WordPress-Extra, PHPCompatibilityWP for PHP 7.4+, and runtime/test JavaScript syntax checks pass. |
| Actual published upgrades | Versions **1.0, 2.0, 2.4.3, 3.0.3 and 3.1.1** activated on WP 5.7/PHP 7.4; ZIP overlay left legacy files present, older-core guard checked, then core upgraded to 6.4. Raw branding, zeroes and extension keys retained; 81 settings + 44 workspace assertions pass for every fixture. |
| Fresh package matrix | Clean ZIP installations on **WP 6.4/PHP 7.4.33** and **WP 7.1.5/PHP 8.5** pass 81 settings, 44 workspace and 43 release assertions each. Local normal web/runtime checks use PHP 8.3. |
| Settings/recovery | 43 release assertions include malformed inputs, safe CSS, inherited icon colours, preserved login copy, independent login opt-out, destinations, protected toolbar nodes and export scopes. |
| Existing browser suites | **35 UI audit + 24 UI polish + 45 workspace checks per browser** pass in Chromium, Firefox and WebKit. These cover palettes, compact mode, navigation, form controls, responsive/RTL fixtures and workspace workflows. |
| Issue-specific browser suite | **14 per browser** pass: real attachment selection/save/remove; native Classic Editor pencil/gear link editing and saved video Post Format; valid-token password reset and authentication; stale-save rejection; toolbar Hide/More; login copy; alignment; scoped frontend adapter and native recovery. |
| Rendered control states | **22 focused UI-state checks** pass: pixel-visible checked/indeterminate/radio marks, keyboard, disabled/high-contrast/scaled marks, Screen Options, centring, LTR/RTL flyouts and mobile drawer. The lab-specific full 58-case suite requires additional named plugins and was not claimed as passed. |
| Public integrations | **30 checks pass** across dashboard, Plugins, Media Library, Woo settings, WP All Import, WPCode, WPForms and WP-Optimize at 1440/900/390 px, plus real SelectWoo search/select/save, product save, attachment selection, menu-icon selection, ACF save and permitted plugin actions. |
| Authentication integrations | **4 real AIO Security/LoginPress checks pass**: CAPTCHA visible at 320/390 px, incorrect answer rejected, correct answer authenticates, and Aquila login opt-out leaves LoginPress assets/control. |
| Multisite | **45 policy/permission/concurrency checks + 5 browser workflows + 6 isolation checks** pass. Includes separate sites, locks, stale/busy writes, failed stores, corrupt state, reviewed import/reset and expired mutex ownership. A mapped-domain login request inherits network branding correctly. |
| Woo order storage | Real paid order and dashboard rendering pass with **HPOS enabled and disabled**, using Woo APIs; each created order is deleted. Large-store/provider-failure fallbacks are covered separately. |
| Accessibility | Axe reports **zero automated violations** in Aquila layout, colours, dark colours and personal workspace scopes. Keyboard/high-contrast/RTL checks supplement this. This is not a full WCAG certification or a claim about every vendor screen. |
| Public output | Repeated anonymous responses emit no Aquila toolbar/assets. Native no-JavaScript toolbar fallback and wrapper-scoped opt-in frontend panel pass. No private-output cache configuration is certified by these local checks. |

Public-plugin profile versions include WooCommerce 11.3.1, ACF, Enhanced Media Library 2.9.4, WP Menu Icons, WP All Import, WP-Optimize, White Label CMS, Elementor, WPForms, WPCode and All-in-One WP Migration. Exact local version inventory is retained with release artifacts. Broad profile checks establish the listed interactions, not every feature of each plugin.

Public toolbar collapse/native height/no-JavaScript checks also pass on Astra and OceanWP 4.2.9, with Elementor active in the OceanWP profile (6 checks each). Real desktop/mobile SEO metabox saves pass for SEOPress 10.4 and The SEO Framework 5.2.3 (4 checks). SEOPress uses its supported legacy-metabox filter to exercise the originally reported interface; its newer universal React editor is not certified by this test. Mobile tooltip bounds are checked as well. The final package digest, Plugin Check disposition and working-site preservation audit are recorded in the accompanying final verification file.

## Local performance measurement

Six paired warm samples after warm-up on the three-plugin regression site, without a persistent object cache:

| Route | Aquila off / on median server time | Off / on queries | Added HTML |
|---|---|---|---|
| Dashboard | 101.97 / 108.66 ms | 113 / 122 | 9,754 bytes |
| General settings | 105.09 / 106.59 ms | 93 / 96 | 5,890 bytes |
| Posts | 101.66 / 104.62 ms | 108 / 111 | 5,889 bytes |

These are local measurements, not a production SLA or public page-speed score. The publishing chart uses a bounded fourteen-day aggregation with a post-change-aware object-cache key. Without a persistent object cache, that cache does not persist between requests. There is no request-time CSS compilation, external font or tracking dependency.

## Remaining verification and honest closure

Licensed **Divi, WPBakery, LearnDash, WP Ultima, Cartzilla and Team Members Pro** files were not available. Their particular historical reports remain unverified; obtain licensed current copies and exercise the relevant workflows before advertising compatibility. Archived Caldera versions were not run. The exact custom WLCMS/Elementor dashboard template and unspecified signup/intranet providers were unavailable. Native screen exclusion is a documented workaround, not proof of compatibility.

Some old crash reports lack traces or reproduction steps. Fresh/upgrade/invalid-input regressions cover the replacement mechanisms but do not establish their historical root causes. Positive reviews and withdrawn attributions need no invented bug fix. The register separates these from verified tests.

Browser direction fixtures exercise actual RTL layout, but are not a full Persian/Arabic translation review. Block-editor layout checks are not equivalent to testing every publish/plugin-metabox combination. Remote GitHub Actions definitions are prepared; they have not been pushed or executed remotely in this task. PHP 8.5 WP-CLI/vendor deprecations and AIO Security's early-translation notice must be attributed to their source rather than counted as Aquila runtime defects.

## Upgrade and recovery

1. Back up the site's database and files. Check **WordPress 6.4+ and PHP 7.4+** before installing. Older sites must update their platform first; Aquila 4 guards its runtime on unsupported core.
2. Install the reviewed ZIP as an update. Reactivation and settings conversion are unnecessary. Keep existing colours unless an administrator explicitly chooses a preset. Clear browser/CDN asset caches after replacing files.
3. Verify a normal login, permitted publishing action, plugin management, media selection, full/collapsed sidebar and saved branding. On multisite, inspect two differently branded sites and Network Admin before enabling optional defaults/locks.
4. Login welcome text now requires explicit enablement; the saved text remains. For unpublished local 4.1.x preview builds, 4.0.0 is intentionally a lower version number and requires manual ZIP replacement, with the same preserved storage model.
5. If styling obstructs settings, use `/wp-admin/options-general.php?page=aquilaSettings&aquila_native=1` as an administrator. Disable custom overrides with `define( 'AQUILA_DISABLE_CUSTOM_CSS', true );`, exclude a conflicting screen, or deactivate Aquila. Those actions retain stored settings. To roll back an entire installation, restore a compatible matching file/database/platform backup; do not run an obsolete plugin blindly on a new PHP version.

Settings history covers Aquila configuration only. It is not a database backup. Public page caches must bypass authenticated content; a CSS fix cannot correct cached private HTML.

## Release materials and publication

The deterministic runtime ZIP excludes legacy compiler/source-map/development/test fixtures and credentials. Directory materials contain seven real screenshots and neutral banners at 772×250 and 1544×500. Screenshots and banners belong in the SVN root `assets`, not the runtime ZIP. Prepared `trunk` and `tags/4.0.0` must match the final ZIP's runtime bytes.

Before publishing, review the candidate, final digest and outstanding integration limits; run remote CI; stage on a representative backed-up site; then commit the reviewed SVN changes and confirm the public directory serves 4.0.0. Publication, external support posting and historical thread reopening were not performed. All reviewed support threads were closed, so the prepared announcement is a separate draft rather than promised replies to every archive entry.


## Jetpack follow-up

The clipping reported after the initial candidate is reproduced and addressed by a scoped My Jetpack adapter. See [the Jetpack follow-up](jetpack-4.0.0.md) for cause, coverage and limits, and [the final verification record](release-verification-4.0.0.md) for the refreshed package digest. The earlier 431-check record is retained; follow-up checks are recorded separately rather than implying that every previous suite was rerun.

## Spacing follow-up

The subsequent [admin spacing audit](spacing-4.0.0.md) corrects brand centring, actual compact row heights, flyout gaps/pointer paths, settings columns, image preview whitespace and native list control alignment. Content-versioned local assets refresh same-version candidate updates. Current package evidence is in the [verification record](release-verification-4.0.0.md).


## Dark-scheme follow-up

The [dark-surface corrections](dark-surfaces-4.0.0.md) pair plugin rows, descriptions, metadata, footers, native controls and selected third-party admin notices with the effective palette. Saved settings remain intact. The refreshed package digest is recorded in the [verification record](release-verification-4.0.0.md).
