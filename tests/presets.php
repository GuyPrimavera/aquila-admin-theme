<?php
/**
 * Palette completeness, contrast, legacy identity and read-only discovery.
 *
 * @package Aquila_Admin_Theme
 */

use Aquila\Admin\Appearance;
use Aquila\Admin\Backups;
use Aquila\Admin\Settings;
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Use an explicitly disposable local test site.' );
}
$before   = Backups::snapshot();
$palettes = Appearance::presets();
$labels   = Appearance::preset_labels();
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
$legacy    = json_decode( file_get_contents( __DIR__ . '/fixtures/presets-legacy.json' ), true );
$assert    = static function ( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( esc_html( $message ) ); }
};
$luminance = static function ( $hex ) {
	$values = array_map(
		static function ( $channel ) {
			$value = hexdec( $channel ) / 255;
			return $value <= 0.04045 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 );
		},
		str_split( substr( $hex, 1 ), 2 )
	);
	return $values[0] * 0.2126 + $values[1] * 0.7152 + $values[2] * 0.0722;
};
$contrast  = static function ( $first, $second ) use ( $luminance ) {
	$a = $luminance( $first );
	$b = $luminance( $second );
	return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
};
$assert( 20 === count( $palettes ) && array_keys( $palettes ) === array_keys( $labels ), 'Exactly twenty labelled schemes must reach the picker.' );
foreach ( $legacy as $aquila_id => $palette ) {
	$assert( $palette === $palettes[ $aquila_id ], 'An existing preset changed: ' . $aquila_id ); }
$assert( 20 === count( array_unique( array_map( 'wp_json_encode', $palettes ) ) ), 'Schemes must be distinct.' );
$pairs = array( array( 'text', 'surface' ), array( 'muted', 'surface' ), array( 'link_text', 'surface' ), array( 'active_text', 'primary' ), array( 'active_text', 'secondary' ), array( 'menu_text', 'menu_back' ), array( 'menu_text', 'menu_hover' ), array( 'toolbar_text', 'toolbar' ), array( 'text', 'background' ), array( 'muted', 'background' ) );
foreach ( $palettes as $aquila_id => $palette ) {
	$assert( array_keys( Settings::colour_fields() ) === array_keys( $palette ), 'Incomplete palette: ' . $aquila_id );
	foreach ( $palette as $value ) {
		$assert( is_string( $value ) && preg_match( '/^#[a-f0-9]{6}$/i', $value ), 'Invalid colour: ' . $aquila_id ); }
	foreach ( Settings::colour_fallbacks() as $key => $fallback ) {
		$assert( $palette[ $key ] === $palette[ $fallback ], 'Unreadable inherited icon: ' . $aquila_id ); }
	foreach ( $pairs as $pair ) {
		$assert( $contrast( $palette[ 'aquila_' . $pair[0] . '_colour' ], $palette[ 'aquila_' . $pair[1] . '_colour' ] ) >= 4.5, 'Low text contrast in ' . $aquila_id . ': ' . implode( '/', $pair ) ); }
	if ( ! isset( $legacy[ $aquila_id ] ) ) {
		$assert( $contrast( $palette['aquila_border_colour'], $palette['aquila_surface_colour'] ) >= 3, 'Low control-boundary contrast: ' . $aquila_id ); }
}
$palettes['sapphire']['aquila_primary_colour'] = '#000000';
$assert( '#1d4ed8' === Appearance::presets()['sapphire']['aquila_primary_colour'], 'Preset callers must not mutate the cached palette.' );
$assert( Settings::values_equal( $before, Backups::snapshot() ), 'Preset discovery must never save settings.' );
WP_CLI::success( '20 complete, unique palettes pass text contrast, inherited-icon and legacy-preservation checks.' );
