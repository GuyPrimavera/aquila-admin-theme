<?php
/**
 * Legacy settings create fields.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

// Dashboard.
/**
 * Render the legacy chk plugin support setting control.
 */
function aquila_chk_plugin_support_render() {

	aquila_checkbox( 'aquila_settings', 'aquila_chk_pluginSupport', '' );
}

/**
 * Render the legacy chk dash boxes setting control.
 */
function aquila_chk_dash_boxes_render() {

	aquila_checkbox( 'aquila_settings', 'aquila_chk_dashBoxes', '' );
}

/**
 * Render the legacy chk post blog setting control.
 */
function aquila_chk_post_blog_render() {

	aquila_checkbox( 'aquila_settings', 'aquila_chk_postBlog', '' );
}

/**
 * Render the legacy chk hide footer setting control.
 */
function aquila_chk_hide_footer_render() {

	aquila_checkbox( 'aquila_settings', 'aquila_chk_hideFooter', '' );
}

/**
 * Render the legacy chk show nag setting control.
 */
function aquila_chk_show_nag_render() {

	aquila_checkbox( 'aquila_settings', 'aquila_chk_showNag', '' );
}

// Admin Bar.
/**
 * Render the legacy chk ab links setting control.
 */
function aquila_chk_ab_links_render() {

	aquila_checkbox( 'aquila_settings', 'aquila_chk_abLinks', '' );
}

/**
 * Render the legacy chk ab visible setting control.
 */
function aquila_chk_ab_visible_render() {

	aquila_checkbox( 'aquila_settings', 'aquila_chk_abVisible', '' );
}

/**
 * Render the legacy chk ab logo menu hide setting control.
 */
function aquila_chk_ab_logo_menu_hide_render() {

	aquila_checkbox( 'aquila_settings', 'aquila_chk_abLogoMenuHide', '' );
}

// Login page.
/**
 * Render the legacy chk login disable setting control.
 */
function aquila_chk_login_disable_render() {

	aquila_checkbox( 'aquila_settings', 'aquila_chk_loginDisable', '' );
}

// Logo upload.
/**
 * Render the legacy new logo setting control.
 */
function aquila_new_logo_render() {

	aquila_img_upload( 'aquilaLogoSettings', 'aquila_new_logo' );
}

/**
 * Render the legacy new logo sqr setting control.
 */
function aquila_new_logo_sqr_render() {

	aquila_img_upload( 'aquilaLogoSettings', 'aquila_new_logo_sqr' );
}

// Colour Pickers.
/**
 * Render the legacy primary colour setting control.
 */
function aquila_primary_colour_render() {

	aquila_colour_picker( 'aquilaColourSettings', 'aquila_primary_colour' );
}

/**
 * Render the legacy secondary colour setting control.
 */
function aquila_secondary_colour_render() {

	aquila_colour_picker( 'aquilaColourSettings', 'aquila_secondary_colour' );
}

/**
 * Render the legacy link text colour setting control.
 */
function aquila_link_text_colour_render() {

	aquila_colour_picker( 'aquilaColourSettings', 'aquila_link_text_colour' );
}

/**
 * Render the legacy menu back colour setting control.
 */
function aquila_menu_back_colour_render() {

	aquila_colour_picker( 'aquilaColourSettings', 'aquila_menu_back_colour' );
}

/**
 * Render the legacy menu text colour setting control.
 */
function aquila_menu_text_colour_render() {

	aquila_colour_picker( 'aquilaColourSettings', 'aquila_menu_text_colour' );
}
