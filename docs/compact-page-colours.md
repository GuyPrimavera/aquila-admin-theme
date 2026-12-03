# Compact navigation and custom page colours

Compact menus use a font size one pixel smaller than the selected admin text size, with a 12 px minimum. Main and submenu labels stay on one line and ellipsize. Their full text remains accessible, and a tooltip shows truncated names. Notification counts keep their own space rather than wrapping or disappearing with the label.

Submenu links use 10 px logical indentation. Desktop compact icons and separators take less space, branding gets 4 px vertical padding, the logo fits within 24 px, and the version badge is omitted to leave room for the site name. Collapsed and automatically collapsed menus retain their flyouts; mobile links keep their 44 px touch targets. Comfortable spacing is unchanged.

The former experimental control is now **Colours → Page and surfaces → Use custom page colours**. It is on by default for new configurations and factory resets. Existing explicit on/off choices are read from their historical location until the new control is saved. The saved control now belongs to the Colours option group so the toggle and palette use one Settings API save, stale-form check and backup.

Turning it off restores native WordPress admin-page styling. Page background, main text, secondary text, card/input background and border controls remain visible, disabled and read only, showing their saved custom values. Disabled values are omitted from form submissions and retained by the existing merge-based saving. Selecting a preset while the toggle is off changes only editable colours. Turning it back on makes the retained colours editable and applies them after saving. The colour preview shows native page surfaces while the toggle is off. Network-disabled controls retain their enclosing disabled fieldset.

Presets contain only colour fields and cannot enable or disable page colours. Older JSON exports import the historical toggle into its new option group. Raw backups retain both historical and current configuration, and full reset clears both groups before restoring the new default.

## Local verification, 1 December 2026

- 37 read-only page-colour assertions cover defaults, historical choices, saved-colour preservation, palette fields and CSS tokens.
- 35 settings/reset assertions cover the moved toggle, older export import, factory defaults, backup failures, rollback and restoration.
- 44 workspace/import/backup/preference assertions pass with the new schema.
- All 20 palettes pass completeness, uniqueness and contrast validation.
- The compact-colours browser suite checks the real toggle/save/reload flow, disabled picker controls, no-JavaScript rendering, and compact labels/counts/branding across LTR/RTL, folded, automatic-collapse and mobile layouts.
- The settings-refresh browser suite checks all 20 preset previews, saving custom palettes, responsive preset cards, automated accessibility, and the complete factory reset/restore form workflow.
- PHP WordPress coding standards, JavaScript/CSS lint, formatting and text checks pass.

Tests run against a disposable WordPress site with separate database tables. The fixture restores original settings and account preferences and removes temporary accounts and authentication files. This is local verification, not production deployment or a manual screen-reader audit.
