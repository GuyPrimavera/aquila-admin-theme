<?php
/**
 * Legacy dashboard welcome widget.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

// Add Welcome Widget.
/**
 * Register the legacy welcome dashboard widget.
 */
function aquila_welcome_widget() {

	$aquila_name = get_bloginfo( 'name' );
	wp_add_dashboard_widget(
		'welcome-to-aquila', // Widget slug.
		$aquila_name, // Title.
		'aquila_welcome_widget_function' // Display function.
	);
}
add_action( 'wp_dashboard_setup', 'aquila_welcome_widget' );
// Widget Content.
/**
 * Render the legacy welcome dashboard widget.
 */
function aquila_welcome_widget_function() {

	global $aquila_ver;
	$wordpress_ver = get_bloginfo( 'version' );
	$aquila_name   = get_bloginfo( 'name' );
	$aquila_url    = get_bloginfo( 'url' );
	$theme_info    = wp_get_theme();

	// Memory and server stats.
	$mem_percent = 0;
	$mem_limit   = (int) ini_get( 'memory_limit' );
	$mem_usage   = function_exists( 'memory_get_peak_usage' ) ? round( memory_get_peak_usage( true ) / 1024 / 1024, 2 ) : 0;
	if ( ! empty( $mem_usage ) && ! empty( $mem_limit ) ) {
		$mem_percent = round( $mem_usage / $mem_limit * 100, 0 );
	}
	$server_ip_address = ( ! empty( $_SERVER['SERVER_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_ADDR'] ) ) : '' );
	if ( '' === $server_ip_address ) {
		// Added for IP Address in IIS.
		$server_ip_address = ( ! empty( $_SERVER['LOCAL_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['LOCAL_ADDR'] ) ) : '' );
	}
	$host_name   = gethostname();
	$php_version = PHP_VERSION;
	$os_bits     = ( PHP_INT_SIZE * 8 );

	echo "	
	<p class='about-description'>
		<ul>
			<li><i class='aquila-wordpress'></i><strong>" . esc_html__( 'WordPress', 'aquila-admin-theme' ) . '</strong><br/>' . esc_html( $wordpress_ver ) . "</li>
			<li><i class='aquila-aquila'></i><strong>" . esc_html__( 'Aquila', 'aquila-admin-theme' ) . '</strong><br/>' . esc_html( $aquila_ver ) . "</li>
			<li><i class='aquila-palette'></i><strong>Theme</strong><br/>" . esc_html( $theme_info->get( 'Name' ) ) . ' (' . esc_html( $theme_info->get( 'Version' ) ) . ")</li>
			<li><i class='aquila-terminal'></i><strong>" . esc_html__( 'Server IP', 'aquila-admin-theme' ) . '</strong><br/>' . esc_html( $server_ip_address ) . "</li>
			<li><i class='aquila-php'></i><strong>" . esc_html__( 'PHP', 'aquila-admin-theme' ) . '</strong><br/>' . esc_html( $php_version ) . "</li>
			<li><i class='aquila-cubes'></i><strong>" . esc_html__( 'Memory Usage', 'aquila-admin-theme' ) . '</strong><br/>' . (float) $mem_usage . ' / ' . (int) $mem_limit . 'MB (' . (float) $mem_percent . '%)</li>
		</ul>
	</p>
	';
}
