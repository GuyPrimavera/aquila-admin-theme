# Quality improvements follow-up: 4.0.0

Implemented 30 November 2026. Version and option names remain unchanged; no publication or external support messages are part of this work.

- Release jobs consume the same standards-job ZIP. Browser suites have independent self-restoring fixture lifecycles. Added geometry/mobile/frontend/authentication regressions, dedicated real Jetpack/security jobs, and an aggregate `release-checks` result. A repository administrator must make that check required in branch protection; a workflow cannot enforce repository settings by itself.
- Linux Chromium pixel baselines cover comfortable/dark/compact settings, branding, an open colour picker, expanded/folded navigation, toolbar dropdowns and mobile reflow. Missing baselines fail; `AQUILA_UPDATE_SNAPSHOTS=1` is an explicit local update action. Inspect expected/actual/diff before accepting changes. Browser/fonts/OS differences can require generating and reviewing baselines in the CI runner environment.
- Loaded CSS/JavaScript and browser checks are consistently formatted. ESLint detects undefined/unused variables and correctness problems; Stylelint checks invalid properties/values, selectors, duplicate declarations and shorthand hazards. Shared browser setup and suite lifecycle helpers reduce new duplication.
- Search indexes permitted setting labels across tabs without submitting or altering controls. Field links receive focus after navigation. Every site field explains its default/site/network source; dependencies and personal override precedence are explained.
- Help & diagnostics provides a readable/copyable report from an explicit field and integration allowlist. It omits URLs, paths, option values, branding content, credentials, users and arbitrary plugin inventories. No collection or transmission occurs. Clipboard failure offers ordinary selection/copying; reports work without JavaScript.
- Compatibility and manual accessibility/language-review status are documented explicitly rather than inferred from automation.

Development tools use Node 24, Composer, WP-CLI with i18n commands, gettext `msgfmt` and Python 3.9+. Runtime requirements remain WordPress 6.4/PHP 7.4. Translation auditing compares a temporary template with the committed one and never silently changes release files.

The empty-image-row assertion accounts for visible source copy and independently checks that hidden previews reserve no grid row. Phone editor checks use document coordinates so native title autofocus cannot be mistaken for a toolbar-offset defect. Jetpack density is now selected by the protected request fixture rather than depending on a previously saved preference. Earlier local attempts also exposed stale PHP symlink resolution when switching to a physical ZIP; affected servers were restarted and checks repeated from a clean load. Those failed/interrupted attempts remain separate from final evidence.

Validation results follow below. Remote Actions execution, branch-protection changes, manual screen-reader testing, fluent-language acceptance and unavailable licensed integrations must not be presented as completed.


## Local validation results

- 648 PHP assertions across current, minimum and multisite installs of the exact ZIP.
- 467 browser checks/scopes/scenarios, including 18 Linux Chromium screenshot baselines across 6 visual scenarios; the intentional visual negative control fails as expected.
- Six owned-interface axe scopes have zero automated violations, including diagnostics and visible search results. Nine real locale/fallback flows pass; manual language and screen-reader acceptance remain pending.
- WordPress standards, PHP 7.4+ compatibility, ESLint, Stylelint, formatting, translation template/PO validation, shell syntax and workflow YAML/artifact gates pass. Plugin Check has zero errors and the reviewed existing translation-loader warning.
- ZIP: 54 files, 355,781 bytes, SHA-256 `1fea1fd81145b14ce38ea0c0ac8901da03496719bb6878a82b30e2cf64c4a7dd`. Two builds match; source, installed copies and prepared SVN trunk/tag bytes match. Nothing was published.

Final machine-readable reports are under `build/aquila-improvements-400/`. The working WordPress database was not used for state-changing tests. Private test sites, databases, sessions and fixtures are removed after validation; generated reports, scripts and safe screenshots remain.
