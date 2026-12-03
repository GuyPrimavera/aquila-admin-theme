<?php
/**
 * Legacy login aquila login screen.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $GLOBALS['aquila_login_disable'] ) || ! $GLOBALS['aquila_login_disable'] ) {
	add_filter( 'login_headerurl', 'aquila_admin_login_logo_url' );
	add_filter( 'login_headertext', 'aquila_admin_login_logo_title' );
	add_action( 'login_head', 'aquila_new_logo_login', 90 );
	add_action( 'login_head', 'colour_scheme_css' );
}

/**
 * Use the site homepage as the legacy login logo destination.
 */
function aquila_admin_login_logo_url() {

	return home_url();
}

/**
 * Use the site name as the legacy login logo title.
 */
function aquila_admin_login_logo_title() {

	$site_title = get_bloginfo( 'name' );
	return $site_title;
}

/**
 * Render the configured logo on the legacy login screen.
 */
function aquila_new_logo_login() {

	$options  = get_option( 'aquilaLogoSettings' );
	$logo_url = ! empty( $GLOBALS['aquila_new_logo'] ) ? esc_url_raw( $GLOBALS['aquila_new_logo'] ) : '';

	if ( ! empty( $options ) && ! empty( $logo_url ) ) {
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
}
