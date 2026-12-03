<?php
/**
 * Legacy callback, colour output and input validation regressions after PHPCS cleanup.
 *
 * @package Aquila_Admin_Theme
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Use AQUILA_TEST_SITE=1 on a disposable local site.' );
}

$aquila_checks = 0;
$aquila_assert = static function ( $condition, $message ) use ( &$aquila_checks ) {
	if ( ! $condition ) {
		throw new RuntimeException( esc_html( $message ) );
	}
	++$aquila_checks;
};
$aquila_root   = dirname( __DIR__ );
require $aquila_root . '/admin/options/helpers.php';
require $aquila_root . '/admin/options/register-settings.php';
require $aquila_root . '/admin/options/create-fields.php';
require $aquila_root . '/admin/colour/colour-scheme.php';

aquila_settings_init();
foreach ( $GLOBALS['wp_settings_fields'] as $aquila_sections ) {
	foreach ( $aquila_sections as $aquila_fields ) {
		foreach ( $aquila_fields as $aquila_field ) {
			$aquila_assert( is_callable( $aquila_field['callback'] ), 'A renamed legacy field callback is unavailable.' );
		}
	}
}

foreach ( array( null, 'invalid', false ) as $aquila_input ) {
	$aquila_assert( array() === aquila_sanitize_adminbar_settings( $aquila_input ), 'Invalid legacy settings must remain safe on PHP 7.4.' );
}
$aquila_assert( 1 === aquila_sanitize_general_settings( array( 'aquila_chk_dashBoxes' => '1' ) )['aquila_chk_dashBoxes'], 'Legacy string checkbox values must remain enabled.' );
$aquila_assert( '#123456' === aquila_sanitize_colour_settings( array( 'aquila_primary_colour' => '#123456' ) )['aquila_primary_colour'], 'Valid legacy colours must survive sanitization.' );
$aquila_assert( '#039be5' === aquila_sanitize_colour_settings( array( 'aquila_primary_colour' => '</style><script>alert(1)</script>' ) )['aquila_primary_colour'], 'Invalid legacy colours must use their defaults.' );

$aquila_checkbox_value  = 1;
$aquila_checkbox_filter = static function () use ( &$aquila_checkbox_value ) {
	return array( 'aquila_chk_dashBoxes' => $aquila_checkbox_value );
};
add_filter( 'pre_option_aquila_settings', $aquila_checkbox_filter );
try {
	foreach ( array( 1, '1', true, 1.0 ) as $aquila_checkbox_value ) {
		$aquila_assert( aquila_isset( 'aquila_chk_dashBoxes' ), 'Historical checked representations must remain enabled.' );
	}
	foreach ( array( 0, '0', false, '' ) as $aquila_checkbox_value ) {
		$aquila_assert( ! aquila_isset( 'aquila_chk_dashBoxes' ), 'Historical unchecked representations must remain disabled.' );
	}
} finally {
	remove_filter( 'pre_option_aquila_settings', $aquila_checkbox_filter );
}

$aquila_bad_colour_filter = static function () {
	return array( 'aquila_primary_colour' => '#123456;}</style><script>alert(1)</script>' );
};
add_filter( 'pre_option_aquilaColourSettings', $aquila_bad_colour_filter );
try {
	ob_start();
	colour_scheme_css();
	$aquila_css = ob_get_clean();
	$aquila_assert( false === strpos( $aquila_css, '<script>' ), 'Legacy palette output must not inject script markup.' );
	$aquila_assert( false === strpos( $aquila_css, '--aq-pri:#123456;' ), 'Invalid palette values must not inject CSS declarations.' );
	$aquila_assert( false !== strpos( $aquila_css, 'body.wp-core-ui' ), 'Bundled legacy selectors must survive WordPress inline-style output.' );
} finally {
	remove_filter( 'pre_option_aquilaColourSettings', $aquila_bad_colour_filter );
}

$aquila_assert( '#ffffff' === bright( '#ffffff', 20 ), 'Legacy brightness must clamp at white.' );
$aquila_assert( '#000000' === bright( '#000000', -20 ), 'Legacy brightness must clamp at black.' );
$aquila_assert( is_dark( '#000', 50 ), 'The renamed colour helper must recognize black.' );
$aquila_assert( ! is_dark( '#fff', 50 ), 'The renamed colour helper must recognize white.' );

WP_CLI::success( $aquila_checks . ' PHPCS cleanup regressions passed.' );
