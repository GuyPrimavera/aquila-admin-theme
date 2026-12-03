<?php
/**
 * Legacy administration custom logo.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'clean_output_buffer' );
/**
 * Start the output buffer used by legacy logo rendering.
 */
function clean_output_buffer() {

	ob_start();
}

// Custom Logo.
$aquila_logo_settings           = get_option( 'aquilaLogoSettings' );
$aquila_new_logo                = isset( $aquila_logo_settings['aquila_new_logo'] ) ? esc_url_raw( $aquila_logo_settings['aquila_new_logo'] ) : '';
$aquila_new_logo_sqr            = isset( $aquila_logo_settings['aquila_new_logo_sqr'] ) ? esc_url_raw( $aquila_logo_settings['aquila_new_logo_sqr'] ) : '';
$GLOBALS['aquila_new_logo']     = $aquila_new_logo;
$GLOBALS['aquila_new_logo_sqr'] = $aquila_new_logo_sqr;
if ( isset( $aquila_logo_settings['aquila_new_logo'] ) && '' !== $aquila_logo_settings['aquila_new_logo'] ) {
	add_action( 'admin_head', 'aquila_new_logo_admin', 90 );
	add_action( 'wp_head', 'aquila_new_logo_admin', 90 );
	add_action( 'login_head', 'aquila_new_logo_login', 90 );
}

// Custom Logo (square).
if ( isset( $aquila_logo_settings['aquila_new_logo_sqr'] ) && '' !== $aquila_logo_settings['aquila_new_logo_sqr'] ) {
	add_action( 'admin_head', 'aquila_new_logo_sqr_admin', 90 );
	add_action( 'wp_head', 'aquila_new_logo_sqr_admin', 90 );
}

// Admin bar.
/**
 * Render the configured logo in the legacy toolbar.
 */
function aquila_new_logo_admin() {

	$logo_url     = ! empty( $GLOBALS['aquila_new_logo'] ) ? esc_url( $GLOBALS['aquila_new_logo'] ) : '';
	$logo_sqr_url = ! empty( $GLOBALS['aquila_new_logo_sqr'] ) ? esc_url( $GLOBALS['aquila_new_logo_sqr'] ) : '';

	echo "<style type='text/css'>
		#wpadminbar li#wp-admin-bar-wp-logo > .ab-item .ab-icon:before {
			display: none!important;
		}
		#wpadminbar #wp-toolbar li#wp-admin-bar-wp-logo > .ab-item span.ab-icon {
			background-image: url('" . esc_url( $logo_url ) . "')!important;
			background-size: contain;
	    background-repeat: no-repeat;
	    background-position: center center;
	    margin: 0%!important;
			max-width: 100%;
			height: 100%;
			top: 0;
			left: 0;
		}
		body.folded #wpadminbar li#wp-admin-bar-wp-logo > .ab-item .ab-icon:before {
			display: none!important;
		}
		body.folded #wpadminbar #wp-toolbar li#wp-admin-bar-wp-logo > .ab-item span.ab-icon {
			background-image: url('" . esc_url( $logo_sqr_url ) . "')!important;
			background-size: contain;
	    background-repeat: no-repeat;
	    background-position: center center;
			margin: 0%!important;
			max-width: 100%;
			height: 100%;
			top: 0;
			left: 0;
		}		
	</style>";
}

// Login screen.
/**
 * Render the configured logo on the legacy login screen.
 */
function aquila_new_logo_login() {

	$logo_url = ! empty( $GLOBALS['aquila_new_logo'] ) ? esc_url( $GLOBALS['aquila_new_logo'] ) : '';

	echo "<style type='text/css'>
		body.login #login:before {
			display: none!important;
		}
		body.login #login h1 a {
			display: block!important;
		}
		body.login #login h1 a {
			background-image: url('" . esc_url( $logo_url ) . "')!important;
			background-size: contain;
	    background-repeat: no-repeat;
	    background-position: center center;
	    width: auto;
	    height: 80px;
	    max-width: 350px;
		}
	</style>";
}

/**
 * Render the square logo for the folded legacy navigation.
 */
function aquila_new_logo_sqr_admin() {

	$logo_sqr_url = ! empty( $GLOBALS['aquila_new_logo_sqr'] ) ? esc_url( $GLOBALS['aquila_new_logo_sqr'] ) : '';

	echo "<style type='text/css'>
		body.folded #wpadminbar li#wp-admin-bar-wp-logo > .ab-item .ab-icon:before {
			display: none!important;
		}
		body.folded #wpadminbar #wp-toolbar li#wp-admin-bar-wp-logo > .ab-item span.ab-icon {
			background-image: url('" . esc_url( $logo_sqr_url ) . "')!important;
			background-size: contain;
	    background-repeat: no-repeat;
	    background-position: center center;
			margin: 0%!important;
			max-width: 100%;
			height: 100%;
			top: 0;
			left: 0;
		}
	</style>";
}
