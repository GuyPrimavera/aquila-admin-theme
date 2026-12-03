<?php
/**
 * Legacy administration add classes.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

// Add role to body.
/**
 * Append the legacy administration body classes.
 *
 * @param mixed $classes Existing body classes.
 */
function aquila_admin_body_role( $classes ) {

	$classes .= ' aquila aquilaAdmin';
	return $classes;
}
add_filter( 'admin_body_class', 'aquila_admin_body_role' );
/**
 * Add the public body class when the legacy toolbar is visible.
 *
 * @param mixed $classes Existing body classes.
 */
function aquila_front_body_class( $classes ) {

	if ( is_admin_bar_showing() ) {
		$classes[] = ' aquila aquilaFront';
		return $classes;
	} else {
		$classes[] = ' ';
		return $classes;
	}
}
add_filter( 'body_class', 'aquila_front_body_class' );
