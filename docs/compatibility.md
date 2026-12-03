# Compatibility matrix

Updated 1 December 2026. “Tested” describes the recorded version and interaction, not every feature of a product or a guarantee for future releases. Historical evidence is retained in [release verification](release-verification-4.0.0.md) and [the original release record](release-4.0.0.md). Follow-up results belong in [quality improvements](quality-improvements-4.0.0.md).

| Area | Recorded scope | Status / limits |
| --- | --- | --- |
| WordPress / PHP | 6.4 / PHP 7.4; 7.1.5 / PHP 8.3; multisite isolation, network locks/defaults and imports | Locally tested in the preceding code review. Remote PHP 8.5 matrix awaits execution. |
| Browsers | Chromium, Firefox, WebKit; normal/compact; light/dark; mobile/desktop; LTR/RTL | Preceding geometry and browser results recorded. The follow-up runs are listed separately. |
| WooCommerce | Native order API, HPOS enabled/disabled; reports, settings, SelectWoo, product save | Recorded public-version workflows. External payment providers and every extension are outside scope. |
| Jetpack | My Jetpack offline features, sidebar/toolbar offsets, internal scroll and filters | Recorded Jetpack 16.4 workflows. WordPress.com-connected features require separate credentials/testing. |
| Wordfence | Admin notice layout with Jetpack; scoped surfaces | Recorded 9.1.1 integration. Firewall/server deployment is outside an admin-theme test. |
| Dark plugin tables and notices | All twenty palettes; core plugin rows/metadata/footer; Akismet 5.7.2, Duplicate Post 4.7, Wordfence 9.1.1 and Zephyr missing-core notice | Targeted local contrast and control verification in [dark surfaces](dark-surfaces-4.0.0.md). Zephyr coverage is limited to its admin notice; Impreza remains unverified. |
| WPForms, WPCode, Duplicate Post, Yoast | Recorded native controls, menus and scoped adapters | Partial workflow coverage; an adapter being active is not proof of comprehensive compatibility. |
| WP Menu Icons, Enhanced Media Library, WP All Import | Picker keyboard access, media scrolling, import-history layout | Recorded public-version interactions; see original release evidence for versions. |
| ACF, SEOPress, The SEO Framework, WP-Optimize | Recorded editor/settings workflows | Partial public-version coverage; not a claim for commercial variants. |
| AIO Security / LoginPress | Real math CAPTCHA visibility, rejection, successful login and login-style opt-out | Four historical interaction checks; dedicated automation now provided for repeating them. |
| Public themes | Native-height toolbar option and collapse body/resize behaviour | Representative theme tests only. Fixed headers need theme-specific verification. |
| Multisite registration / Pro Sites | ZIP-installed single-site and multisite issue regressions; core signup and activation requests bypass Aquila's workspace bootstrap | **Pro Sites integration unverified.** Its historical registration hang has no trace or licensed reproduction here. Test the actual signup, checkout, activation and site creation flow with a current Pro Sites copy before closing [issue #13](https://github.com/GuyPrimavera/aquila-admin-theme/issues/13). |
| Divi, WPBakery, LearnDash, WP Ultima, Cartzilla, Team Members Pro | Licensed files not available in this review | **Unverified.** Do not claim compatibility from representative fixtures. |
| Archived Caldera, unidentified intranet/signup routes | Historical reproduction prerequisites incomplete | **Needs reproduction.** See support issue register. |
| Accessibility | Automated owned-interface scans, keyboard/geometry/forced-colour/long-label regressions | Manual screen-reader and inclusive-user review **pending**; no certification claimed. |
| Languages | Complete English US, English UK and Italian catalogues plus RTL browser coverage | Runtime strings and compiled catalogues verified. Independent native-language review is pending. |

For an issue, provide the exact version, role, relevant screen identifier, density, appearance, steps and expected result. Settings → Aquila → Help & diagnostics provides an optional report preview. Review it before sharing; add redacted reproduction details separately. Nothing is sent automatically.

A native-style exclusion/recovery view is a workaround. It does not close an integration defect. Historical support sources and their dispositions remain in [the issue register](support-issue-register.md).
