<?php
/** Verify every bundled translation using WordPress' own PO and MO readers. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    exit;
}
require_once ABSPATH . WPINC . '/pomo/po.php';
$domain = 'aquila-catalogue-verification';
$original_locale = determine_locale();
$checks = 0;
try {
    foreach ( array( 'en_US', 'en_GB', 'it_IT' ) as $locale ) {
        $base = dirname( AQUILA_ADMIN_THEME_FILE ) . '/lang/aquila-admin-theme-' . $locale;
        $po = new PO();
        if ( ! $po->import_from_file( $base . '.po' ) || ! load_textdomain( $domain, $base . '.mo', $locale ) ) {
            throw new RuntimeException( 'Cannot load catalogue: ' . $locale );
        }
        foreach ( $po->entries as $entry ) {
            if ( $entry->is_plural ) {
                throw new RuntimeException( 'Add explicit plural samples before introducing plural messages.' );
            }
            $actual = $entry->context ? translate_with_gettext_context( $entry->singular, $entry->context, $domain ) : translate( $entry->singular, $domain );
            if ( $actual !== $entry->translations[0] ) {
                throw new RuntimeException( 'WordPress translation mismatch: ' . $locale . ' ' . $entry->singular );
            }
            ++$checks;
        }
        unload_textdomain( $domain, true );
    }
} finally {
    unload_textdomain( $domain, true );
    if ( class_exists( 'WP_Translation_Controller' ) ) {
        WP_Translation_Controller::get_instance()->set_locale( $original_locale );
    }
}
WP_CLI::success( $checks . ' bundled translations match WordPress runtime output.' );
