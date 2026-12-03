<?php
/**
 * Legacy toolbar admin bar title.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

if ( is_admin() ) {
	add_action( 'admin_bar_menu', 'aquila_adminbar_title', 100 );
}

/**
 * Add the current administration page title to the toolbar.
 *
 * @param \WP_Admin_Bar $admin_bar WordPress toolbar instance.
 */
function aquila_adminbar_title( $admin_bar ) {

	$post_type   = false;
	$post_type   = get_current_screen()->post_type;
	$admin_title = false;
	$admin_title = get_admin_page_title();
	if ( false !== $admin_title && false !== $post_type && is_admin() ) {
		$admin_bar->add_menu(
			array(
				'id'    => 'adminTitle',
				'title' => esc_html( $admin_title ),
				'href'  => '',
				'meta'  => array(
					'title' => esc_attr( $admin_title ),
				),
			)
		);
	}
}
