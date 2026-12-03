<?php
/**
 * Legacy administration hide nag.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

// hide core updates notification in the dashboard.
$aquila_options = get_option( 'aquila_settings' );
// phpcs:ignore Universal.Operators.StrictComparisons -- Preserve legacy checkbox values saved as either integers, strings or booleans.
if ( ! isset( $aquila_options['aquila_chk_showNag'] ) || 1 != $aquila_options['aquila_chk_showNag'] ) {
	/**
	 * Hide core update notices for users without settings access.
	 */
	function aquila_admin_update_nag() {

		if ( ! current_user_can( 'manage_options' ) ) {
			remove_action( 'admin_notices', 'update_nag', 3 );
			// update notice at the top of the screen.
			remove_filter( 'update_footer', 'core_update_footer' );
			// update notice in the footer.
		}
	}
	add_action( 'admin_menu', 'aquila_admin_update_nag' );
}
