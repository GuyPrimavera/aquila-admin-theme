<?php
/**
 * Legacy administration footer.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

// Custom Footer.
$aquila_options = get_option( 'aquila_settings' );
// phpcs:ignore Universal.Operators.StrictComparisons -- Preserve legacy checkbox values saved as either integers, strings or booleans.
if ( isset( $aquila_options['aquila_chk_hideFooter'] ) && 1 == $aquila_options['aquila_chk_hideFooter'] ) {
	/**
	 * Suppress the legacy administration footer text.
	 */
	function aquila_admin_footer_admin() {

		echo '';
	}
	add_filter( 'admin_footer_text', 'aquila_admin_footer_admin' );
}
