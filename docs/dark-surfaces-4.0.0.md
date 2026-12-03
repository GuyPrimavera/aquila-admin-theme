# Dark preset surfaces and plugin notices

The supplied Plugins screen was reproduced on a separate WordPress 7.1.5/PHP 8.3 site with the actual Zephyr theme, Akismet 5.7.2, Duplicate Post 4.7 and Wordfence 9.1.1. The Midnight palette was saved in Colours with display mode Brand. The working site's database and settings were not used for these fixtures.

## Causes and fixes

| Problem | Cause | Fix |
| --- | --- | --- |
| White inactive rows and footer with light titles | Core sets a white background on plugin rows, independently of the table's surface | Pair row/cell/footer backgrounds and text with palette roles; retain the active-state tint and accent border |
| Black descriptions inside dark active rows | Core `.widefat p/ol/ul` has a fixed dark colour | Inherit the owning cell/description colour; keep metadata muted |
| Dim filter counts and footer copy | Core's more specific selectors restore fixed grey text | Use the configured secondary-text colour on counts and footer copy |
| Unreadable branded upgrade actions | Vendor inline green text clashes with active-row tints | Scope link/descendant colour overrides to the Plugins table, retaining the configured destructive-action colour |
| Wordfence registration text on a white panel | Its header/content surfaces and dynamically styled actions are separate from the top banner | Pair their text and surfaces; include the actual onboarding-button class, close control and primary action |
| Duplicate Post heading | Vendor writes a fixed pink foreground inline | Override that specific heading with the configured text colour |
| Zephyr missing-core notice | Inline yellow background, black heading and negative margin collide with light palette links and the admin gutter | A narrowly loaded UpSolution adapter uses configured surface/text/link/warning roles and clears the Screen Options/Help row |
| Akismet activation banner | Nested banner/button use their own fixed light colours | A scoped adapter pairs its content/action colours and preserves the artwork and original form |
| Dark/black native select arrow on dark Brand presets | Native colour-scheme previously followed the mode name, while core embeds a fixed black SVG | Infer native light/dark controls from the effective surface, including system-mode overrides, and use native arrows in classic controls |
| Custom Post Type Permalinks help pointer | Core pointer content, heading, icon and arrows retain fixed light/blue colours outside the content wrapper | Theme the native pointer's surface, text, links, header, icon, dismiss control and four arrow directions; retain the responsive hiding rule |
| Admin Menu Editor tip | Its legacy `updated` notice has separate core paragraph/link rules | Pair legacy notice paragraphs and links with their owning palette surface, as for modern notices |

These changes do not replace vendor DOM, save/dismiss handlers, URLs, branding artwork, custom colours, access checks or personal preferences. Inline-priority overrides are limited to the known problem controls/links. The native screen-exclusion/recovery mechanisms still apply. No broad content-canvas or image recolouring is introduced.

## Verification scope

`tests/dark-surfaces.php` checks short/full hex parsing and malformed inputs, all twenty Brand palettes, system-mode overrides, and absence of saved-setting writes. `tests/dark-surfaces.cjs` renders real core/vendor markup, then checks each palette using CSS emitted by the actual PHP resolver. It measures foreground colours against composited ancestor backgrounds, rather than comparing palette definitions alone. Separate requests verify real Brand/Dark/System modes and LTR/RTL layouts at 1440, 390 and 320 px. Native checkbox/bulk controls and actual Duplicate Post/Wordfence dismiss handlers are exercised; no newsletter subscription, license registration or update installation is submitted.

The protected fixture supplies a clearly artificial Hello Dolly update notice and exposes native auto-update controls while the actual updater/cron remain disabled. Palette projection avoids repeatedly loading unrelated vendor background requests. Mobile checks allow the vendor's existing hidden Akismet description; its setup action remains visible. Off-site browser requests and outgoing test mail are blocked. The missing avatar in local captures is an intentionally unavailable external Gravatar image, not an Aquila branding change.

The public CI profile uses Akismet, Duplicate Post and Wordfence on a clean default theme. Zephyr is tested locally from the available files; its licensed theme files are not copied into CI or the plugin ZIP. The common UpSolution selector is also scoped for Impreza, but a full Impreza workflow is not claimed.

The additional screenshots are reproduced with actual Custom Post Type Permalinks 3.5.6 and Admin Menu Editor 1.15.3. `tests/dark-notices.cjs` checks their real pointer/tip across all twenty palettes, all four pointer arrow directions, mobile hiding, keyboard/AJAX pointer dismissal and the tip's actual hide-message link. These plugins are included in the public CI profile too. Only disposable vendor options and fixture-user pointer preferences are changed by these tests.

Local evidence and final results are retained in `build/aquila-dark-surfaces-400/`; earlier probes are separate from final pass reports. Remote CI and previously recorded manual/licensed-integration limits remain unverified. Nothing has been published.

## Final local results

All 291 browser checks pass: 70 surface/control/layout checks and 27 pointer/legacy-notice checks in each of Chromium, Firefox and WebKit. Their final runtime-error and failed-Aquila-asset lists are empty. The earlier native user-lookup cancellation was resolved by allowing the real REST response to finish before navigation; no page errors are suppressed. Each pointer test also temporarily resets and restores its saved dismissal state so it can run repeatedly.

The current and minimum runtime matrix passes 480 PHP assertions in total (35 native-scheme, 81 integration, 66 release and 58 review per platform), plus complete twenty-palette validation. Platforms are WordPress 7.1.5/PHP 8.3 and WordPress 6.4/PHP 7.4. The minimum test uses a physically installed ZIP; its PHP bytes match the final ZIP. The last CSS/readme delta is recorded separately in `minimum-verification.json`. WordPress runtime standards, PHP compatibility, JavaScript/CSS lint, formatting, shell/PHP syntax, translation checks and the no-em-dash guard pass. The existing translation catalogues remain partial.
