<?php
/**
 * Legacy toolbar screen links.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_bar_menu', 'new_screenlinks', 100 );
/**
 * Add the legacy Screen Options and Help toolbar controls.
 *
 * @param \WP_Admin_Bar $admin_bar WordPress toolbar instance.
 */
function new_screenlinks( $admin_bar ) {

	$admin_bar->add_menu(
		array(
			'id'    => 'screenOptions',
			'title' => '',
			'href'  => '',
			'meta'  => array(
				'title' => '',
				'class' => 'screenLink',
			),
		)
	);
	$admin_bar->add_menu(
		array(
			'id'    => 'contextHelp',
			'title' => '',
			'href'  => '',
			'meta'  => array(
				'title' => '',
				'class' => 'screenLink',
			),
		)
	);
}
