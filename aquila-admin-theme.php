<?php
/**
 * Plugin Name: Aquila Admin Theme
 * Plugin URI: https://wordpress.org/plugins/aquila-admin-theme/
 * Description: A configurable, accessible WordPress admin workspace.
 * Author: Guy Primavera
 * Author URI: https://guyprimavera.com/
 * Version: 4.0.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Text Domain: aquila-admin-theme
 * Domain Path: /lang/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

// Avoid duplicate constants and runtimes if another copy has already been loaded.
if ( defined( 'AQUILA_ADMIN_THEME_FILE' ) ) {
	return;
}

define( 'AQUILA_ADMIN_THEME_FILE', __FILE__ );
define( 'AQUILA_ADMIN_THEME_VERSION', '4.0.0' );

// Log unsupported PHP runtimes before the requirements guard returns.
if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
	$aquila_php_version  = PHP_VERSION;
	$aquila_required_php = '7.4';

	// Record why styling is disabled.
	// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Log the unsupported PHP runtime before Aquila returns without enabling styling.
	error_log(
		sprintf(
			'Aquila Admin Theme: PHP %s is required but %s is installed. Styling is disabled.',
			$aquila_required_php,
			$aquila_php_version
		)
	);
}

// Keep the native admin and login usable if files are installed on an older runtime.
if ( version_compare( PHP_VERSION, '7.4', '<' ) || ( isset( $GLOBALS['wp_version'] ) && version_compare( $GLOBALS['wp_version'], '6.4', '<' ) ) ) {
	$aquila_requirement_notice = static function () {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Aquila Admin Theme requires WordPress 6.4 or newer and PHP 7.4 or newer. Its styling is disabled until these requirements are met. Your saved settings are retained.', 'aquila-admin-theme' ) . '</p></div>';
	};
	add_action( 'admin_notices', $aquila_requirement_notice );
	add_action( 'network_admin_notices', $aquila_requirement_notice );
	return;
}

require_once __DIR__ . '/includes/class-analytics.php';
require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-network.php';
require_once __DIR__ . '/includes/class-appearance.php';
require_once __DIR__ . '/includes/class-compatibility.php';
require_once __DIR__ . '/includes/class-workspace.php';
require_once __DIR__ . '/includes/class-toolbar.php';
require_once __DIR__ . '/includes/class-backups.php';
require_once __DIR__ . '/includes/class-write-lock.php';
require_once __DIR__ . '/includes/class-experience.php';
require_once __DIR__ . '/includes/class-dashboard.php';
require_once __DIR__ . '/includes/class-settingstools.php';
require_once __DIR__ . '/includes/class-plugin.php';

add_action( 'init', array( 'Aquila\\Admin\\Plugin', 'boot' ) );

add_action( 'before_woocommerce_init', array( 'Aquila\\Admin\\Plugin', 'commerce_compatibility' ) );
