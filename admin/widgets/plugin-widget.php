<?php
/**
 * Legacy dashboard plugin widget.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the legacy plugin dashboard widget.
 */
function aquila_plugin_widget() {

	$aquila_options = get_option( 'aquila_settings' );

	// phpcs:ignore Universal.Operators.StrictComparisons -- Preserve legacy checkbox values saved as either integers, strings or booleans.
	if ( isset( $aquila_options['aquila_chk_pluginSupport'] ) && 1 == $aquila_options['aquila_chk_pluginSupport'] ) {
		$plugin_caps = 'edit_others_pages';
	} else {
			$plugin_caps = 'manage_options';
	}

	if ( current_user_can( $plugin_caps ) ) {
			wp_add_dashboard_widget(
				'aquila-plugin-support',
				'Plugin Support',
				'aquila_plugin_widget_function'
			);
	}
}

add_action( 'wp_dashboard_setup', 'aquila_plugin_widget' );
/**
 * Render the legacy plugin dashboard widget.
 */
function aquila_plugin_widget_function() {

	$visible_text = '';
	echo "<p class='about-description'>";
	$aquila_options       = get_option( 'aquila_settings' );
	$aquila_settings_link = 'options-general.php?page=aquilaSettings';

	// phpcs:ignore Universal.Operators.StrictComparisons -- Preserve legacy checkbox values saved as either integers, strings or booleans.
	if ( ! isset( $aquila_options['aquila_chk_pluginSupport'] ) || 1 != $aquila_options['aquila_chk_pluginSupport'] ) {
		// translators: %s: URL of the Aquila settings page.
		$visible_text = '<p>' . sprintf( __( 'Visible to <a href="%s"><strong>Administrators</strong></a> only', 'aquila-admin-theme' ), $aquila_settings_link ) . '</p>';
	}

	echo wp_kses_post( $visible_text );
	echo '<ul>';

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
	echo '</ul></p>';
}
