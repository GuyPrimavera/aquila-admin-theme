# Aquila support remediation plan

Reviewed **29 November 2026**. This document preserves the original planning assessment. The subsequent authorised implementation is tracked in [the 4.0.0 release record](release-4.0.0.md) and the current-disposition column in [the issue register](support-issue-register.md). Publication and historical integration closure remain separate from local verification.

## Scope and findings

The review covered the [plugin listing](https://wordpress.org/plugins/aquila-admin-theme/), every topic on [support page 1](https://wordpress.org/support/plugin/aquila-admin-theme/), [page 2](https://wordpress.org/support/plugin/aquila-admin-theme/page/2/) and [page 3](https://wordpress.org/support/plugin/aquila-admin-theme/page/3/), and both [review pages](https://wordpress.org/support/plugin/aquila-admin-theme/reviews/). All **69 support topics, 35 reviews and 235 posts/replies** were retrieved and read. The [complete issue register](support-issue-register.md) links each source to a priority, local assessment and proposed resolution.

The public directory and its API still identify **3.1.1**, last updated **31 May 2021**, tested through **WordPress 5.7.22**. The directory displays a compatibility warning. The source checkout is **4.1.2**, requiring WordPress **6.4+** and PHP **7.4+**. This public/local gap is central to resolving the backlog. Updating metadata alone is insufficient.

The support archive contains 37 topics marked not resolved, 28 resolved and four not a support question. All 69 are closed to replies. These labels are not proof of present behaviour: some replies promise a fix without confirming it; some describe successful historical fixes; S11 explicitly withdraws its attribution to Aquila. Reviews include additional concrete reports, especially failed logo upload, missing plugin actions and removed Post Formats.

I also inspected the actual published 3.1.1 ZIP. Its colour renderer loads LESS and compiles during rendering, and its post helper removes the native Post Formats panel. These establish historical mechanisms for several reports. The local bootstrap loads the replacement modules instead of that legacy runtime.

The local rewrite already provides validated settings, native media selection, CSS variables, native icons, scoped frontend assets, independent login disablement, toolbar grouping/pinning, per-screen native styling, personal preferences and settings recovery. Its stored [4.1.2 verification report](../../../../build/aquila-ui-412/verification.txt) records prior local tests. That evidence was read, not rerun for this plan; it does not establish compatibility with every plugin named in the archive.

## Priority and closure rules

- **P0 - release blockers:** crashes, login lockouts, settings loss, exposure of restricted data, or blocked publishing/link editing/plugin management.
- **P1 - compatibility and central functionality:** editor/media/login layouts, responsive and RTL navigation, public toolbar behaviour and advertised multisite support.
- **P2 - enhancements and guidance:** selective customisation, support-widget metadata, optional integrations and clearer controls.

Assign one implementation issue and acceptance check per distinct defect. Link duplicates to that issue while preserving every report in the register. An issue may be marked verified only when its concrete interaction passes on the built ZIP, with a recorded environment and result. Missing historical screenshots, unspecified errors or inaccessible commercial versions stay **needs reproduction** or **not verified**. A native-style exclusion is a documented workaround, not proof that an integration is fixed.

## A. Remove crash paths and noisy runtime behaviour - P0

**Reports:** S01, S09–S10, S26, S33, S42–S43, S51, S59–S60, S62; R01, R03.

Keep the replacement colour pipeline and remove all runtime dependence on the bundled compiler and legacy globals. Do not silence error reporting to pass tests. Confirm that an update over an old installation cannot re-enqueue old assets or load obsolete files left by a manual upload.

Exercise absent options, absent keys, non-array historic rows, explicit zeroes, invalid colours such as `red`, malicious values and failed writes. Invalid submissions must report the problem and retain the last valid value. Investigate white-screen reports with actual fatal/console traces; the descriptions alone do not prove one common cause.

**Acceptance:** activation, settings saves and repeated admin/login/frontend requests produce no Aquila-attributable warnings, deprecations or fatals with full error reporting. A separately loaded LESS/formatter implementation cannot collide with Aquila. Test supported PHP versions using compatible core/plugin combinations.

## B. Prove non-destructive upgrades and recovery - P0

**Reports:** S05, S10, S12, S26, S51, S60; also the public/local version gap.

Create disposable upgrade fixtures using the real published versions, including representative 1.x, 2.x, 3.0.3 and 3.1.1 installations, plus fresh installs and local 4.x settings. Capture raw option rows, unknown extension keys, logos, checkbox zeroes, personal preferences and capability state before upgrading. Old releases must run only in compatible isolated environments; transfer their database fixtures to the target environment for upgrade tests where necessary.

Verify normal ZIP replacement, preserved legacy files after an overlay upload, deactivation/reactivation, partial saves, import/reset/restore, concurrent saves and rollback. Preserve every stored choice; changing the design does not justify resetting branding or enabling previously disabled links. Record any intentional behavioural changes separately.

Decide and document the supported WordPress/PHP range. Test installer/updater handling on older runtimes rather than implying that the new minimum matches the old plugin's minimum. Give older sites a clear upgrade path without attempting to run incompatible code. Recovery must include an independently usable native settings route or documented WP-CLI/plugin-deactivation procedure. Aquila settings history is not a substitute for a database/file backup.

**Acceptance:** before/after comparisons show no unintended loss, rewriting or capability changes; unsupported installs fail safely; rollback restores the previous configuration and branding. Run state-changing tests on disposable sites, not the user's working database.

## C. Preserve native WordPress tasks and permissions - P0

**Reports:** S11, S14, S18, S32, S67; R06, R08, R14.

Verify that Add New, plugin Delete, New Post, Network Admin, native Post Formats, Screen Options, Help and Classic Editor link options remain available whenever WordPress permits them. Do not manufacture missing controls when core intentionally disables them: network policy, capabilities, theme support and `DISALLOW_FILE_MODS` must still apply.

Test post formats using a theme that declares them. Test Classic Editor by opening the advanced link dialog, changing a link, saving and checking the resulting content. Blog relabelling must change labels without adding forbidden menus or changing permissions.

Review dashboard output and Screen Options under Administrator, Editor, Author, Contributor, Subscriber, Shop Manager, a restricted custom role and Network Administrator. Subscribers must not recover hidden diagnostic widgets through Screen Options or receive server IPs, filesystem paths or plugin inventories. Verify disable switches remove their intended panels.

**Acceptance:** each permitted task completes with Aquila on and off, and every restricted task remains restricted. Test core control availability and interaction, not merely a successful page response.

## D. Fix layout at its boundaries and verify named integrations - P0/P1

**Reports:** S02, S07, S19, S21, S25, S27, S29–S30, S32, S35, S39–S41, S45, S47–S48, S54, S61, S63–S64, S66–S67; R04, R11.

Audit the remaining broad heading, input, select and positioning rules. Apply shell styling to shell controls; preserve builder content, previews, editor canvases and plugin-owned colour values. Shared layout variables should determine sidebar and toolbar offsets. Avoid accumulating unrelated fixed-pixel or z-index overrides.

Check expanded, folded and automatically collapsed sidebars; full/top-toolbar/distraction-free editor modes; compact/comfortable density; real RTL locales; narrow and short windows; zoom; and long translated labels. Publish, Update, Save, modal Close and sidebar flyouts must have unobstructed hit targets and working keyboard focus.

Use small screen-specific adapters for genuine integration differences. Keep the existing native-style exclusion as a recovery option. Test these families explicitly:

| Family | Integrations/scenarios from the reports and listing |
|---|---|
| Commerce | WooCommerce classic and React screens, SelectWoo/Select2, products, variations, settings, analytics and orders with HPOS on/off |
| Editor metaboxes | ACF, The SEO Framework, SEOPress; posts, pages and custom post types |
| Builders and learning | WPBakery editing/modals/save, LearnDash course/lesson/topic controls, White Label CMS dashboards built with Elementor |
| Public headers | Divi, OceanWP with Elementor Theme Builder, Cartzilla; fixed/sticky headers and toolbar collapse |
| Other admin screens | Team Members Pro colour persistence, WP-Optimize spacing, WP All Import with a custom logo |
| Legacy forms | Reported Caldera Forms Save obstruction; use an isolated historical fixture if available and explicitly document unsupported legacy versions |

Obtain legitimate access to commercial integrations before claiming their compatibility. If an exact old version is unavailable, distinguish a current-version test, a representative fixture and an unverified historical case.

**Acceptance:** complete actual edit/select/save/publish flows and assert control geometry, content persistence, scroll reachability and absence of relevant PHP/JavaScript failures. A screenshot alone cannot establish functional compatibility.

## E. Test the complete authentication lifecycle - P0/P1

**Reports:** S22, S24, S27, S31, S46, S52, S55–S57, S65–S67; R11.

Test successful and failed login, logout, registration, lost password, a valid reset-token flow, invalid/expired tokens, password reveal and strength feedback, interim authentication, language selection and privacy links. Include long messages, autofill, mobile keyboards, short windows and light/dark palettes.

Verify AIO Security CAPTCHA and LoginPress separately: CAPTCHA must remain visible and validate; disabling Aquila login styling must leave the other plugin in control, including URL/title/message hooks. Test WP Ultima's actual routes; do not assume a public page with a `login` class is WordPress's native login page.

Keep all fields reachable in tall forms. Do not use viewport centring that crops content or reveal hidden password inputs through blanket input rules.

**Acceptance:** all native flows complete without clipping or unreadable feedback in the three browser engines; extension-specific login flows pass with valid and invalid inputs. Session-expiry tests must use disposable accounts so they cannot log out the working user.

## F. Make branding and media dependable - P1

**Reports:** S06, S15–S16, S19–S20, S22, S34, S46, S69; R02.

Run the whole Choose image → select attachment → save → reload flow for full/compact logos, followed by cancel, replacement, removal and invalid/deleted image cases. Verify login, admin, folded navigation and public toolbar branding. Preserve saved URLs and bundled legacy image paths.

Check transparent white/black assets, mixed transparency, wide/tall logos and image previews in WP Menu Icons and Enhanced Media Library. Use suitable preview surfaces without changing the actual media. Test gallery scrolling, filtering, selection and dialogs. Retain third-party menu icons and native Dashicons without forcing a conflicting icon font.

**Acceptance:** selection and removal participate in unsaved-change warnings, save correctly, survive reload and render at each destination. Missing assets have accessible fallbacks. Keyboard/touch operation and dark-mode previews remain usable.

## G. Keep toolbar actions accessible without disturbing public pages - P0/P1/P2

**Reports:** S17–S18, S20, S23, S25, S27, S34, S36, S44, S49–S50, S53–S54, S63, S68; R14.

Verify the full/collapsed toolbar, account menus, My Sites, nested and late-added plugin actions, small-screen overflow, long account/site names and no-JavaScript fallback. Keep URLs, nonces, original handlers and child nodes intact when moving actions into More.

Pinning and ordering already exist; selective hiding does not. Add optional per-item **show / move to More / hide** preferences, operating only on nodes allowed by WordPress and other visibility policies. Preserve recovery/account access and make clear that hiding a link is not access control. Old all-links preferences must keep their meaning until the user changes them.

Add an independent validated logo destination or no-link choice; hiding the logo dropdown currently does not remove its About destination. Test frontend spacing while toggling and scrolling with each reported theme. No Aquila assets, markup or spacing should be emitted for anonymous users or users whose native toolbar is disabled.

For the public-toolbar report, verify cold and warmed caches for both authenticated and anonymous requests. The historical reply suggests shared caching, but that is not a confirmed universal cause. Document correct cache exclusions and purging if a cache serves private HTML; a CSS patch cannot correct that configuration.

Treat a frontend intranet sidebar as an optional explicit adapter. Do not enqueue the complete admin stylesheet/media stack across the public website to fulfil that request.

**Acceptance:** every enabled permitted action works with mouse, keyboard and touch, menus fit the viewport, native visibility policies remain effective, and anonymous/cached pages contain no private toolbar output.

## H. Complete multisite rather than equating it with network activation - P1

**Reports:** S03, S23, S33, S37; R14–R15.

Add a proper Network Admin settings surface. Introduce optional network defaults and optional per-field locks with explicit precedence: **locked network value → site override → network default → plugin default**. Personal preferences must respect any applicable locks.

Enable inheritance only through an explicit network choice. Keep existing site option rows intact, even while network policy overrides their effective values. New sites should inherit at read time, rather than silently copying or overwriting every site's settings. Disabling inheritance must expose the site's previous choices again.

Use network-specific capabilities, nonces, export/import and recovery; site administrators must not write network policy. Separate histories and invalidate caches in the correct blog/network context. Define the palette shown on Network Admin itself and on mapped-domain login pages.

**Acceptance:** network activation and site-only activation work; network navigation stays accessible; two differently configured sites retain independent branding, history and user preferences before/after switching blogs. Cover new sites, network policy changes, lock removal, concurrent saves and mapped domains.

## I. Finish requested customisation without reintroducing conflicts - P1/P2

**Reports:** S08, S13, S16, S28, S34, S36, S39, S46, S50, S53, S55, S58, S66–S69; R04, R14, R29–R30.

Verify existing font size, palette presets, independent toolbar/sidebar colours, shadows, login disablement and export controls. Check the earlier user-reported checkbox, button, image-picker alignment, compact density and collapsed-sidebar fixes as permanent regressions.

Fill the remaining explicit requests: plugin versions in the support widget; independent normal/hover icon roles where promised; hide-brand and configurable logo destination; optional footer/login link controls; and optional login background if that enhancement is accepted. These are separate from fixing broken controls.

If custom CSS is included, restrict editing to the appropriate trusted administrator, validate storage/output safely, split admin/login/authenticated-toolbar scopes and keep a way to disable overrides. It must not become the only solution for defects. Do not initialise or replace palettes on other plugins' colour fields.

Keep informational/promotional notice grouping opt-in and narrowly targeted. Never sweep security warnings, errors, failed updates or required actions into an indiscriminate hide-all setting.

**Acceptance:** default light/dark interfaces meet their intended contrast checks; user-selected low-contrast combinations receive clear advisory feedback without silently changing saved colours. Verify checked, unchecked, indeterminate, focus, hover, disabled and forced-colour states. Compact mode must produce measured spacing reductions while retaining usable controls.

## J. Release, document and close the support loop - P1/P2

**Reports:** S04–S05, S12, S38, S44, S49; R03, R05, R10, R12, R20, plus listing accuracy.

Measure authenticated dashboard/settings/editor requests against Aquila disabled, recording assets, requests, queries, response time and log output. Anonymous requests should add no Aquila assets or output; there must be no request-time stylesheet compilation. Test larger plugin inventories and stores with bounded queries and graceful fallback when integrations fail.

Update the directory description, screenshots, FAQ, changelog, installation guidance and tested-version metadata to match the actual release. Explain changed design, native Post Formats, current typography/icon approach, removed server diagnostics, independent multisite settings, recovery, login opt-out, toolbar visibility and compatibility limits. Regenerate translation templates and review existing translations for changed labels.

Publish a concise support policy and reproducible bug-report template: exact versions, role, screen, relevant mode/settings, steps, expected/actual result and redacted diagnostics. Do not ask users to post passwords or sensitive server information. Provide developer extension points and contribution instructions.

Prepare a public release/support note connecting fixes to the issue register. All archived support topics are currently closed; do not promise that normal replies can be added to each one. Use an appropriate new support/release topic, and request reopening of specific threads only where forum policy permits. Mark a report resolved only when evidence supports it; closed, stale or praise-only entries need no invented fix.

**Acceptance:** the release ZIP, metadata and documentation agree; the package passes checks on clean installations and real upgrade fixtures; each issue has evidence, a transparent workaround, or an explicit remaining reproduction/integration dependency. Public publication and posting are separate actions from this plan.

## Execution sequence and release gates

1. **Triage and fixture preparation:** use this register; split bundled reports into their individual defects, deduplicate, attach concrete reproduction steps and secure access to required integrations. Preserve baseline settings and build a disposable test environment.
2. **Stability and core task gate:** finish A–C and the blocking edit/login cases in D–E. No release while Aquila causes a crash, lockout, settings loss, data exposure or blocked native task.
3. **Compatibility gate:** finish D–G across the reported integrations. Include current supported versions and retain useful historical regressions without running obsolete commercial/security plugins on production.
4. **Network and customisation gate:** implement H and the missing requests in I in small independently testable changes. Keep opt-in defaults and backwards-compatible storage. If a larger feature is staged for a later release, record that explicitly instead of marking its reports fixed.
5. **Release gate:** run the matrix below against the exact built package, document results, update listing assets and prepare the support note. Publish only after reviewing that concrete candidate; this review neither publishes nor posts anything.

| Dimension | Required coverage |
|---|---|
| Runtime | Declared minimum and current supported WordPress/PHP combinations; full debug reporting; guarded incompatible installation/update |
| Lifecycle | Fresh activation, real legacy upgrades, repeated saves, deactivation/reactivation, import, reset, restore, rollback and concurrent changes |
| Roles and policy | Administrator, Editor, Author, Contributor, Subscriber, Shop Manager, restricted custom role, Network Administrator; policy plugin on/off |
| Browsers and layout | Chromium, Firefox, WebKit; LTR and real RTL; narrow/short/desktop sizes; folded/automatic/sidebar variants; compact/comfortable; zoom; no JS |
| Appearance and accessibility | Default and custom light/dark/system palettes, long labels, keyboard focus, screen-reader navigation, forced colours and reduced motion; manual checks alongside automation |
| Editors and authentication | Classic/block editors and real publish/update/link operations; complete authentication/reset/interim flows; named extensions |
| Network and frontend | Site/network activation, multiple sites, mapped domains, cache contexts, native toolbar disabled and collapsed/full public toolbar |
| Package and automation | Coding standards, PHP compatibility, JS checks, Plugin Check with findings triaged, functional/browser regressions, deterministic ZIP inspection and actual CI execution |

Existing test suites and CI definitions provide a starting point. Extend them with the missing issue-specific interactions and dependencies, record skips honestly and run the remote workflow before treating CI as verified. Automated scans do not establish universal accessibility or compatibility.

The end result should be a verified public release plus a traceable disposition for every report. New productivity features from the earlier brainstorming are separate scope and should not displace this remediation work.
