<?php
/**
 * Legacy toolbar admin bar icon.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

// Add icon in place of admin bar.
/**
 * Render the legacy toolbar visibility toggle.
 */
function aquila_adminbar_icon() {

	if ( is_admin_bar_showing() ) {
		if ( isset( $GLOBALS['aquila_show_full_adminbar'] ) && $GLOBALS['aquila_show_full_adminbar'] ) {
			echo '<style>
				body.aquilaFront #wpadminbar {
					display: block;
				}
				</style>';
		} else {
			echo '<div id="aquilaAdminbarIcon" title="Toggle Admin Bar"></div>';
		}
	}
}
add_action( 'admin_bar_menu', 'aquila_adminbar_icon', 999 );
// Add body class.
/**
 * Add the body class for the expanded legacy toolbar.
 *
 * @param mixed $classes Existing body classes.
 */
function aquila_adminbar_open_class( $classes ) {

	if ( is_admin_bar_showing() ) {
		if ( isset( $GLOBALS['aquila_show_full_adminbar'] ) && $GLOBALS['aquila_show_full_adminbar'] ) {
			$classes[] = 'aquilaOpenBar aquilaShowBarDefault';
		} else {
			$classes[] = 'aquilaClosedBar';
		}
		return $classes;
	} else {
		return $classes;
	}
}
add_filter( 'body_class', 'aquila_adminbar_open_class' );
