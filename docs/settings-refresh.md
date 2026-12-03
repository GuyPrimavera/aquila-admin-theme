# Settings refresh

The settings now use one site palette. All twenty presets, including light and dark schemes, appear together as preview cards. Selecting a card changes the unsaved colour fields and preview; Save Changes applies them. Individual colours remain editable, and changing a colour switches the selected state to Custom colours. Inherited icon colours count as their matching text colour when identifying a preset.

The separate dark palette, Default appearance setting and personal appearance selector are removed. Historical site/device/personal appearance values no longer override the site palette. Historical dark settings remain only in restorable backups; new JSON exports omit that group.

Design & layout is grouped into theme/layout, site identity, dashboard overview/welcome, overview panels, standard WordPress widgets, toolbar and login welcome. Logo settings separate brand images, toolbar destinations and login images. Behaviour settings separate dashboard support, labels/notices, toolbar visibility and login styling. Tabs place everyday settings first, then custom CSS, backups and help. Per-setting Source labels are removed; network-managed fields still explain their disabled state.

Sidebar branding always appears while the theme is active. Its default and empty-value fallback use the current site name; saved custom names remain intact. Corners use a fixed 14 px radius. The ineffective default toolbar order is removed and historical values are ignored; personal shortcut ordering remains available.

Classic checkbox ticks use a centred SVG mask in both the full colour theme and Aquila's own native-colour settings forms. Notification badges have a 6 px logical start margin and a 2 px end margin. Administrators can open Aquila settings from immediately below About WordPress in the WordPress logo menu.

Backups & import includes Restore all defaults. Its nonce-protected, administrator-only form requires confirmation. The operation captures every Aquila site settings group, including legacy options and custom CSS, before resetting to the modern fresh-install profile. Backup failure prevents all writes, and partial write failure rolls back the operation. The backup can restore the complete prior configuration. Backup history, personal workspace preferences and network policy remain in place.

## Verification

On 1 December 2026, a disposable WordPress site with separate database tables passed:

- 33 settings/reset assertions, including backup failure, simulated storage failure/rollback, permissions, legacy modes, fixed branding/radius and full backup restoration.
- 44 workspace, import, backup, personal preference and integration assertions.
- Validation of all 20 palettes for completeness, uniqueness, contrast and unchanged existing preset values.
- Chromium browser checks for menu badge spacing, checkbox centring, dropdown access, all 20 preview cards, preview-only behaviour, saved presets, custom colours, responsive layouts at 1440/390/320 px, and the complete factory reset/restore form workflow.
- Automated accessibility checks for serious/critical issues in the preset area.
- PHP WordPress coding standards, JavaScript/CSS lint, formatting and text checks.

The test fixture restores original site settings, custom CSS and account preferences and removes temporary accounts and authentication files. Browser checks use `tests/run-browser.sh /path/to/disposable-site settings-refresh`; backend checks use `tests/settings-refresh.php` and `tests/workspace.php` with `AQUILA_TEST_SITE=1`.

This verification covers the local changes and the generated runtime ZIP, not a production deployment or manual screen-reader audit.
