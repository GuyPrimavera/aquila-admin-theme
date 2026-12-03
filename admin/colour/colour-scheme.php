<?php
/**
 * Legacy colour colour scheme.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

if ( is_admin() ) {
	add_action( 'admin_head', 'colour_scheme_css' );
} else {
	add_action( 'wp_before_admin_bar_render', 'colour_scheme_css' );
}

/**
 * Validate the legacy palette and render its bundled styles.
 */
function colour_scheme_css() {

	include 'md-colours.php';
	include 'bright.php';
	include 'is-dark.php';

	$aquila_colour_settings = get_option( 'aquilaColourSettings' );
	$aquila_colour_settings = is_array( $aquila_colour_settings ) ? $aquila_colour_settings : array();
	foreach ( array(
		'aquila_primary_colour'   => '#039be5',
		'aquila_secondary_colour' => '#ffeb3b',
		'aquila_link_text_colour' => '#212121',
		'aquila_menu_back_colour' => '#212121',
		'aquila_menu_text_colour' => '#ffffff',
	) as $colour_key => $fallback ) {
		$candidate                             = $aquila_colour_settings[ $colour_key ] ?? $fallback;
		$aquila_colour_settings[ $colour_key ] = is_string( $candidate ) ? sanitize_hex_color( $candidate ) : '';
	}
	$aquila_primary   = $aquila_colour_settings['aquila_primary_colour'] ?? '#039be5';
	$aquila_secondary = $aquila_colour_settings['aquila_secondary_colour'] ?? '#ffeb3b';
	$aquila_link_text = $aquila_colour_settings['aquila_link_text_colour'] ?? '#212121';
	$aquila_menu_back = $aquila_colour_settings['aquila_menu_back_colour'] ?? '#212121';
	$aquila_menu_text = $aquila_colour_settings['aquila_menu_text_colour'] ?? '#ffffff';

	$pri       = $aquila_primary ? $aquila_primary : $md_yellow400;
	$sec       = $aquila_secondary ? $aquila_secondary : $md_light_blue_a700;
	$link_text = $aquila_link_text ? $aquila_link_text : $md_grey900;
	$menu      = $aquila_menu_back ? $aquila_menu_back : $md_grey700;
	$menu_text = $aquila_menu_text ? $aquila_menu_text : $md_white;

	if ( is_dark( $pri, 50 ) ) {
		$pri_text = $md_white;
		$pri2     = bright( $pri, 20 );
		$pri3     = bright( $pri, 40 );
	} else {
		$pri_text = $md_grey900;
		$pri2     = bright( $pri, -20 );
		$pri3     = bright( $pri, -40 );
	}

	$pri_d = bright( $pri, -120 );

	if ( is_dark( $sec, 50 ) ) {
		$sec_text = $md_white;
		$sec2     = bright( $sec, 20 );
		$sec3     = bright( $sec, 40 );
	} else {
		$sec_text = $md_grey900;
		$sec2     = bright( $sec, -20 );
		$sec3     = bright( $sec, -40 );
	}

	if ( is_dark( $menu, 50 ) ) {
		$menu2 = bright( $menu, 20 );
		$menu3 = bright( $menu, 40 );
	} else {
		$menu2 = bright( $menu, -20 );
		$menu3 = bright( $menu, -40 );
	}

	$body_back = $md_grey100;
	$disabled  = $md_grey500;

	$css_vars = array(
		'--aq-pri'         => $pri,
		'--aq-pri2'        => $pri2,
		'--aq-pri3'        => $pri3,
		'--aq-pri-text'    => $pri_text,
		'--aq-pri-d'       => $pri_d,
		'--aq-sec'         => $sec,
		'--aq-sec2'        => $sec2,
		'--aq-sec3'        => $sec3,
		'--aq-sec-text'    => $sec_text,
		'--aq-menu'        => $menu,
		'--aq-menu2'       => $menu2,
		'--aq-menu3'       => $menu3,
		'--aq-menu-text'   => $menu_text,
		'--aq-body-back'   => $body_back,
		'--aq-disabled'    => $disabled,
		'--aq-link-text'   => $link_text,
		'--aq-md-grey-800' => $md_grey800,
		'--aq-md-grey-900' => $md_grey900,
		'--aq-md-red-900'  => $md_red900,
	);

	$css_var_text = '';
	foreach ( $css_vars as $name => $value ) {
		$colour = sanitize_hex_color( $value );
		if ( $colour ) {
			$css_var_text .= $name . ':' . $colour . ';';
		}
	}

	$static_css_file = __DIR__ . '/colourScheme-static.css';
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read the bundled local stylesheet, not a remote URL.
	$static_css = is_readable( $static_css_file ) ? file_get_contents( $static_css_file ) : '';

	wp_register_style( 'aquila-legacy-colours', false, array(), AQUILA_ADMIN_THEME_VERSION );
	wp_add_inline_style( 'aquila-legacy-colours', ':root{' . $css_var_text . '}' . $static_css );
	wp_print_styles( 'aquila-legacy-colours' );
}
