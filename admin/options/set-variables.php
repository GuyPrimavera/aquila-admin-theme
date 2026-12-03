<?php
/**
 * Legacy settings set variables.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

$aquila_options = get_option( 'aquila_settings' );
if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

$aquila_show_plugin_support      = false;
$aquila_hide_dashboard_metaboxes = false;
$aquila_no_post_to_blog          = false;
$aquila_hide_footer              = false;
$aquila_show_nag                 = false;
$aquila_show_adminbar_links      = false;
$aquila_show_full_adminbar       = false;
$aquila_custom_logo              = false;
$aquila_custom_logo_square       = false;
$aquila_colour_primary           = false;
$aquila_colour_secondary         = false;
$aquila_colour_menu_background   = false;
$aquila_colour_menu_text         = false;
$aquila_login_disable            = false;
$aquila_details                  = get_plugins()['aquila-admin-theme/aquila-admin-theme.php'];
$aquila_ver                      = $aquila_details['Version'];
// Checkboxes.
$aquila_show_plugin_support      = aquila_isset( 'aquila_chk_pluginSupport' );
$aquila_hide_dashboard_metaboxes = aquila_isset( 'aquila_chk_dashBoxes' );
$aquila_no_post_to_blog          = aquila_isset( 'aquila_chk_postBlog' );
$aquila_hide_footer              = aquila_isset( 'aquila_chk_hideFooter' );
$aquila_show_nag                 = aquila_isset( 'aquila_chk_showNag' );
$aquila_show_adminbar_links      = aquila_isset( 'aquila_chk_abLinks' );
$aquila_show_full_adminbar       = aquila_isset( 'aquila_chk_abVisible' );
$aquila_hide_logo_menu           = aquila_isset( 'aquila_chk_abLogoMenuHide' );
$aquila_login_disable            = aquila_isset( 'aquila_chk_loginDisable' );
