# Accessibility and localisation acceptance

Aquila follows the WordPress [accessibility standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/accessibility/), which require usability evaluation alongside automated checks. Passing axe or a scripted keyboard scenario is not a manual screen-reader review.

Automated checks:

- `npm run test:a11y`: owned settings/workspace, diagnostics and visible settings-search results against WCAG A/AA rules.
- `npm run test:improvements`: search and focus, source descriptions, support report access/copy fallback, no-JavaScript operation, forced colours and long Arabic RTL labels at 320 px.
- `npm run test:ui-audit`, `test:spacing`, `test:mobile-spacing`: keyboard controls, zoom/reflow geometry, pickers and responsive native screens.
- `node tests/localisation.cjs`: bundled US/UK English and Italian catalogue loading, locale-specific spelling, translated live preview, all settings tabs, English fallback and RTL reflow. Catalogue completeness is checked separately.
- `npm run test:visual`: pixel comparisons; never create or update images implicitly during a release check.
- `bash bin/check-translations.sh`: audit runtime strings against the committed template, check PO placeholders/format and validate available catalogues. Missing/fuzzy/obsolete translations, mismatched placeholders, missing supported locales and stale compiled MO files fail the check. The release builder also enforces catalogue completeness.

Manual acceptance record (pending; fill in tester, versions, date, outcome and reproduction details):

| Scenario | Expected result | Result |
| --- | --- | --- |
| NVDA + Firefox or Chrome on Windows | Meaningful landmark/headings, tab names, source descriptions, result-count announcements, copy success/fallback and validation errors | Not performed |
| VoiceOver + Safari on macOS/iOS | Same tasks via rotor and touch; correct field names and state announcements | Not performed |
| Keyboard only, desktop and mobile drawer | Reach every control; visible focus; Escape exits overlays; no traps; focus restored sensibly | Automated subsets; human usability pass pending |
| 200%/400% browser zoom and increased text | No lost controls/content; horizontal scrolling limited to deliberate table regions | Automated geometry subsets; human pass pending |
| Windows High Contrast and reduced motion | Selected/disabled/focus states distinguishable; controls usable without decorative colours | Emulated forced-colour checks; real OS review pending |
| English US, English UK and Italian catalogues | Complete task instructions, sensible fallbacks, correct interpolation and no clipped labels | 436/436 strings translated per locale; automated catalogue and browser checks; independent human review not performed |
| A complete RTL translation | Logical navigation, correct reading order, numbers/punctuation, mixed-direction branding and toolbar | Synthetic RTL stress checks; fluent-language review pending |

Do not mark pending items passed from an automated result. Test both normal and compact modes and include login/recovery, settings search, report copying, native list bulk actions and toolbar/sidebar menus. Keep passwords and authentication cookies out of the review record.

Use WordPress [i18n tooling](https://developer.wordpress.org/cli/commands/i18n/) for template/catalogue maintenance. Runtime JavaScript currently receives translated strings from PHP; there are no separate untranslated literal UI strings to justify introducing a second translation pipeline. New scripts must continue this convention or explicitly register their script translations.
