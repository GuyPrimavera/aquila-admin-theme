<?php
/**
 * Effective native colour schemes must follow surfaces, never change stored colours.
 *
 * @package Aquila_Admin_Theme
 */

use Aquila\Admin\Appearance;
use Aquila\Admin\Backups;
use Aquila\Admin\Plugin;
use Aquila\Admin\Settings;
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Use a disposable local test site.' );
}
$before = Backups::snapshot();
$checks = 0;
$assert = static function ( $condition, $label ) use ( &$checks ) {
	if ( ! $condition ) {
		throw new RuntimeException( esc_html( $label ) ); }
	++$checks;
};
foreach ( array(
	'#fff'    => 'light',
	'#ffffff' => 'light',
	'#000'    => 'dark',
	'#000000' => 'dark',
	'#1e293b' => 'dark',
) as $hex => $expected ) {
	$assert( Appearance::colour_scheme( $hex ) === $expected, 'Native control classification: ' . $hex );
}
foreach ( array( null, array(), '#ggg', 'black', '#12345', '#1234567', '#fff;}' ) as $invalid ) {
	$assert( 'light' === Appearance::colour_scheme( $invalid ), 'Malformed colours must have a safe native-control fallback.' );
}
$workspace = static function () {
	return array(
		'default_mode'   => 'brand',
		'allow_personal' => 0,
	);
};
$palette   = Appearance::presets()['midnight'];
$colours   = static function () use ( &$palette ) {
	return $palette;
};
add_filter( 'pre_option_aquilaWorkspaceSettings', $workspace );
add_filter( 'pre_option_aquilaColourSettings', $colours );
try {
	$dark = array( 'dark', 'midnight', 'deep-ocean', 'pine', 'burgundy', 'aubergine', 'graphite' );
	foreach ( Appearance::presets() as $aquila_id => $value ) {
		$palette  = $value;
		$expected = in_array( $aquila_id, $dark, true ) ? 'dark' : 'light';
		$assert( false !== strpos( Plugin::variables( false ), 'color-scheme:' . $expected . ';' ), 'Brand preset must select the appropriate native control colours: ' . $aquila_id );
	}
} finally {
	remove_filter( 'pre_option_aquilaWorkspaceSettings', $workspace );
	remove_filter( 'pre_option_aquilaColourSettings', $colours );
}
$system       = static function () {
	return array(
		'default_mode'   => 'system',
		'allow_personal' => 0,
	);
};
$surface      = '#ffffff';
$dark_colours = static function () use ( &$surface ) {
	return array( 'aquila_surface_colour' => $surface );
};
add_filter( 'pre_option_aquilaWorkspaceSettings', $system );
add_filter( 'pre_option_aquilaDarkColourSettings', $dark_colours );
try {
	$assert( '' === Appearance::system_css( ':root', false ), 'Historical device modes must not activate a second palette.' );
	$surface = '#1e293b';
	$assert( '' === Appearance::system_css( ':root', false ), 'Historical dark settings must not emit device palette overrides.' );
} finally {
	remove_filter( 'pre_option_aquilaWorkspaceSettings', $system );
	remove_filter( 'pre_option_aquilaDarkColourSettings', $dark_colours );
}
$assert( Settings::values_equal( $before, Backups::snapshot() ), 'Native scheme selection must not rewrite saved colours or preferences.' );
WP_CLI::success( $checks . ' native surface colour-scheme assertions passed.' );
