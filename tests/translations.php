<?php
/**
 * Verify every bundled translation using WordPress' own PO and MO readers.
 *
 * @package Aquila_Admin_Theme
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}
require_once ABSPATH . WPINC . '/pomo/po.php';
$aquila_domain   = 'aquila-catalogue-verification';
$original_locale = determine_locale();
$checks          = 0;
try {
	foreach ( array( 'en_US', 'en_GB', 'it_IT' ) as $aquila_locale ) {
		$base = dirname( AQUILA_ADMIN_THEME_FILE ) . '/lang/aquila-admin-theme-' . $aquila_locale;
		$po   = new PO();
		if ( ! $po->import_from_file( $base . '.po' ) || ! load_textdomain( $aquila_domain, $base . '.mo', $aquila_locale ) ) {
			throw new RuntimeException( esc_html( 'Cannot load catalogue: ' . $aquila_locale ) );
		}
		foreach ( $po->entries as $entry ) {
			if ( $entry->is_plural ) {
				throw new RuntimeException( esc_html( 'Add explicit plural samples before introducing plural messages.' ) );
			}
			// phpcs:ignore WordPress.WP.I18n.LowLevelTranslationFunction,WordPress.WP.I18n.NonSingularStringLiteralText,WordPress.WP.I18n.NonSingularStringLiteralContext,WordPress.WP.I18n.NonSingularStringLiteralDomain -- Exercise each bundled catalogue entry and context dynamically in this translation regression.
			$actual = $entry->context ? translate_with_gettext_context( $entry->singular, $entry->context, $aquila_domain ) : translate( $entry->singular, $aquila_domain );
			if ( $actual !== $entry->translations[0] ) {
				throw new RuntimeException( esc_html( 'WordPress translation mismatch: ' . $aquila_locale . ' ' . $entry->singular ) );
			}
			++$checks;
		}
		unload_textdomain( $aquila_domain, true );
	}
} finally {
	unload_textdomain( $aquila_domain, true );
	if ( class_exists( 'WP_Translation_Controller' ) ) {
		WP_Translation_Controller::get_instance()->set_locale( $original_locale );
	}
}
WP_CLI::success( $checks . ' bundled translations match WordPress runtime output.' );
