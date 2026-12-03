<?php
/**
 * Legacy administration aquila dash.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Apply the legacy dashboard label and icon to the native menu.
 */
function aquila_admin_menu_classes() {

	global $menu;
	foreach ( (array) $menu as $key => $val ) {
		if ( 'Dashboard' === $val[0] ) {
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- This legacy admin hook intentionally updates the native menu labels.
			$menu[ $key ][0] = 'Aquila';
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- This legacy admin hook intentionally updates the native menu labels.
			$menu[ $key ][6] = 'dashicons- aql-aquila';
		}
	}
}
add_action( 'admin_init', 'aquila_admin_menu_classes' );
