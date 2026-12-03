<?php
/**
 * Legacy administration admin bar style.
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
		echo "<style type='text/css' media='screen'>
			html { margin-top: 65px !important; }
			* html body { margin-top: 65px !important; }
			@media screen and ( max-width: 782px ) {
				html { margin-top: 46px !important; }
				* html body { margin-top: 46px !important; }
			}
		</style>
		";
	}
}

add_action( 'wp_head', 'aquila_admin_bar', 99 );
remove_action( 'admin_color_scheme_picker', 'admin_color_scheme_picker' );
