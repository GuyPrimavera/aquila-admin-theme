<?php
/**
 * Legacy colour is dark.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Determine whether a colour exceeds the requested darkness threshold.
 *
 * @param mixed $hex_code Hexadecimal colour value.
 * @param mixed $darkness_var Darkness threshold.
 */
function is_dark( $hex_code, $darkness_var ) {

	// $darknessVar must be a number between 0 and 100
	if ( '#' === $hex_code[0] ) {
		$hex_code = substr( $hex_code, 1 );
	}

	if ( strlen( $hex_code ) === 3 ) {
		$hex_code = $hex_code[0] . $hex_code[0] . $hex_code[1] . $hex_code[1] . $hex_code[2] . $hex_code[2];
	}

	$r = hexdec( $hex_code[0] . $hex_code[1] );
	$g = hexdec( $hex_code[2] . $hex_code[3] );
	$b = hexdec( $hex_code[4] . $hex_code[5] );

	$rgb_colour = $b + ( $g << 0x8 ) + ( $r << 0x10 );

	// rgb to hsl.
	$r = 0xFF & ( $rgb_colour >> 0x10 );
	$g = 0xFF & ( $rgb_colour >> 0x8 );
	$b = 0xFF & $rgb_colour;

	$r = ( (float) $r ) / 255.0;
	$g = ( (float) $g ) / 255.0;
	$b = ( (float) $b ) / 255.0;

	$max_c = max( $r, $g, $b );
	$min_c = min( $r, $g, $b );

	$l = ( $max_c + $min_c ) / 2.0;

	if ( $max_c === $min_c ) {
		$s = 0;
		$h = 0;
	} else {
		if ( $l < .5 ) {
			$s = ( $max_c - $min_c ) / ( $max_c + $min_c );
		} else {
			$s = ( $max_c - $min_c ) / ( 2.0 - $max_c - $min_c );
		}

		if ( $r === $max_c ) {
			$h = ( $g - $b ) / ( $max_c - $min_c );
		}
		if ( $g === $max_c ) {
			$h = 2.0 + ( $b - $r ) / ( $max_c - $min_c );
		}
		if ( $b === $max_c ) {
			$h = 4.0 + ( $r - $g ) / ( $max_c - $min_c );
		}

		$h = $h / 6.0;
	}

	$h = (int) round( 255.0 * $h );
	$s = (int) round( 255.0 * $s );
	$l = (int) round( 255.0 * $l );

	$darkness = 100 - ( ( $l / 255 ) * 100 );

	return $darkness > $darkness_var;
}
