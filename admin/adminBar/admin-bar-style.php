<?php
/**
 * Legacy toolbar admin bar style.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

// Admin Bar height.
/**
 * Render the legacy toolbar offset styles.
 */
function aquila_admin_bar() {

	if ( is_admin_bar_showing() ) {
		$top_margin = 0;
		if ( isset( $GLOBALS['aquila_show_full_adminbar'] ) && $GLOBALS['aquila_show_full_adminbar'] ) {
			$top_margin = 50;
		}

		echo "<style type='text/css' media='screen'>
			html { margin-top: " . (int) $top_margin . 'px !important; }
			* html body { margin-top: ' . (int) $top_margin . 'px !important; }
			@media screen and ( max-width: 782px ) {
				html { margin-top: ' . (int) $top_margin . 'px !important; }
				* html body { margin-top: ' . (int) $top_margin . 'px !important; }
			}
		</style>
		';
	}
}
add_action( 'wp_head', 'aquila_admin_bar', 99 );
remove_action( 'admin_color_scheme_picker', 'admin_color_scheme_picker' );
