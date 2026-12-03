# Draft WordPress.org release/support announcement

**Not posted. Review against the final package and verification record before publication.**

Aquila 4.0.0 rebuilds the admin theme around native WordPress controls, validated settings and local CSS variables. It removes request-time LESS compilation and preserves existing colours, logos, checkbox choices and extension settings.

The release updates the sidebar, toolbar, dashboard overview and login screen; fixes checkbox visibility, alignment, icon colours and collapsed-navigation styling; and adds a visibly smaller compact mode. Admin-page contents, including third-party dashboard widgets, keep native WordPress colours by default. Full-page colour is an experimental opt-in. Extra login welcome text is off by default, without deleting saved copy. Native Post Formats, plugin actions, link editing and authentication handlers remain available.

New optional controls include toolbar Hide/More/pinning, logo destinations, independent icon colours, login backgrounds, scoped administrator CSS, reviewed settings imports and recovery. Multisite administrators can enable network defaults and locks without overwriting site settings.

The release record lists real legacy upgrades, supported runtime tests and actual interactions with public integrations, including WooCommerce, Enhanced Media Library, WP Menu Icons, ACF and AIO CAPTCHA/LoginPress. Clean-install toolbar rendering no longer depends on the old logo-menu global, and public multisite signup requests avoid the admin workspace. Pro Sites itself was unavailable, so its signup and payment compatibility remains unverified. Compatibility with unavailable licensed products is not implied. If a historical problem persists, please start a current report with exact versions, role, affected screen, appearance/density, reproduction steps and expected/actual results. Include redacted screenshots/errors, never passwords, authentication cookies or private server details.

Requirements are WordPress 6.4+ and PHP 7.4+. Back up files/database before upgrading. For a styling conflict, administrators can use `options-general.php?page=aquilaSettings&aquila_native=1`, exclude a screen, disable Aquila login styling independently, or deactivate Aquila while retaining saved configuration.

The old closed support archive informed this work. Its status labels do not establish that every historical integration has been reproduced or resolved.
