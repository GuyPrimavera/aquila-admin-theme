<?php
/**
 * Legacy settings callbacks.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

// Callbacks.
/**
 * Render the legacy dashboard section guidance.
 */
function aquila_dashboard_callback() {
}

/**
 * Render the legacy adminbar section guidance.
 */
function aquila_adminbar_callback() {
}

/**
 * Render the legacy login section guidance.
 */
function aquila_login_callback() {
}

/**
 * Render the legacy logo section guidance.
 */
function aquila_logo_callback() {

	esc_html_e( 'Choose a custom logo for your admin area.', 'aquila-admin-theme' );
}

/**
 * Render the legacy colour section guidance.
 */
function aquila_colour_callback() {

	esc_html_e( 'Select a new color scheme for the admin area.', 'aquila-admin-theme' );
}

/**
 * Render the legacy colour menu section guidance.
 */
function aquila_colour_menu_callback() {

	esc_html_e( 'Select colors for the admin menu and admin bar.', 'aquila-admin-theme' );
}
