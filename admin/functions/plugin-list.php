<?php
/**
 * Legacy administration plugin list.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

echo '<h2>' . esc_html__( 'Plugins Support', 'aquila-admin-theme' ) . '</h2><ul>';
if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

$all_plugins      = get_plugins();
$all_plugins_keys = array_keys( $all_plugins );
$count            = 0;
foreach ( $all_plugins as $plugin_item ) {
	$plugin_root_file = $all_plugins_keys[ $count ];
	$plugin_title     = $plugin_item['Title'];
	$plugin_version   = $plugin_item['Version'];
	$plugin_uri       = $plugin_item['PluginURI'];
	$plugin_domain    = $plugin_item['TextDomain'];
	$plugin_status    = is_plugin_active( $plugin_root_file ) ? 'active' : 'inactive';

	if ( ( 'active' === $plugin_status ) && ( $plugin_uri ) ) {
		echo "<li><a href='" . esc_url( $plugin_uri ) . "' target='_blank'>" . esc_html( $plugin_title ) . '</a></li>';
	}
	++$count;
}

echo '</ul>';
