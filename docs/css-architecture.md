# Stylesheet ownership

The native WordPress markup and control behaviour are retained. Load order is intentional: toolbar → controls/settings → admin → components → navigation → screen adapters → workspace. Settings styles also load in the native recovery view when the shell is disabled. Login, Customizer and public-toolbar styles have their own scopes.

| File | Owns | Constraints |
| --- | --- | --- |
| `admin.css` | Shell, page gutters, density dimension tokens, dashboard composition | Comfortable/compact token definitions belong together. Do not introduce a second sidebar-width calculation. |
| `navigation.css` | Expanded/folded/mobile sidebar geometry and flyouts | Use logical dimensions and the live sidebar/toolbar tokens. Keep pointer bridges and keyboard navigation. |
| `toolbar.css` | Admin/public bar and dropdowns | Public height compatibility is independent of wp-admin. Preserve native menu nodes. |
| `controls.css` | Classic checkboxes and radios | React controls retain their own marks; preserve forced-colour behaviour. |
| `settings.css` | Aquila-owned settings, search, source labels, logo fields and diagnostic report | Settings-specific specificity protects against core colour schemes. Search does not hide or disable save controls. |
| `components.css` | Native WP/Woo surfaces and controls | Avoid applying admin palette rules to content canvases and media. |
| `workspace.css` | Progressive enhancements and density adaptations | Consume dimension tokens; do not redefine the comfortable/compact dimension scale here. |
| `compat/*.css` | Explicit vendor exceptions | Scope to the relevant interface; use a separate adapter instead of broad global overrides. |

Shared dimensions: `--aq-page-gutter`, `--aq-page-gap`, `--aq-panel-inset`, `--aq-row-inset`, `--aq-control-height`, `--aq-nav-row`, `--aq-nav-item-gap`, `--aq-submenu-row`, `--aq-flyout-gap`. Colours are owned by the PHP palette mapping, not duplicated literal palettes in stylesheets. Toolbar height is emitted from the effective display choice, including personal/network policy.

This follow-up merges duplicate logo rules, places both density scales together, and formats all loaded CSS. It intentionally retains necessary vendor/native overrides: removing specificity globally can reintroduce the reported alignment and dark-mode bugs. Any further selector consolidation needs geometry checks and approved visual comparisons first.

Run `npm run lint:css` and `npm run format:check`. For layout changes, run spacing, mobile, UI polish/audit and visual comparisons. Check screenshots before updating baselines. Do not mechanically sort declarations: shorthand, logical and physical-property order can be meaningful.
