<?php
/**
 * Read-only checks for custom page colours, native styling and legacy choices.
 *
 * @package Aquila_Admin_Theme
 */

use Aquila\Admin\Appearance;
use Aquila\Admin\Compatibility;
use Aquila\Admin\Plugin;
use Aquila\Admin\Network;
use Aquila\Admin\Settings;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit; }
$checks     = 0;
$assert     = static function ( $condition, $message ) use ( &$checks ) {
	if ( ! $condition ) {
		throw new RuntimeException( esc_html( $message ) ); }
	++$checks;
};
$appearance = array( 'enabled' => 1 );
$colours    = array();
$filters    = array(
	'pre_option_aquilaAppearanceSettings' => static function () use ( &$appearance ) {
		return $appearance; },
	'pre_option_aquilaColourSettings'     => static function () use ( &$colours ) {
		return $colours; },
);
$before     = array();
foreach ( $filters as $name => $callback ) {
	$before[ substr( $name, strlen( 'pre_option_' ) ) ] = get_option( substr( $name, strlen( 'pre_option_' ) ), null );
	add_filter( $name, $callback );
}
try {
	$assert( Settings::on( 'full_color' ) && ! Compatibility::content_native(), 'Custom page colours must be on by default.' );
	$assert( ! isset( Settings::schema( false )['aquilaAppearanceSettings']['full_color'] ), 'The old Design & layout control must be removed.' );
	$assert( 1 === Settings::schema( false )['aquilaColourSettings']['full_color'][1], 'The colour control must default on.' );
	$assert( 5 === count( Settings::surface_colours() ), 'The page and surfaces block must have five colour fields.' );
	foreach ( array( 0, 1 ) as $legacy ) {
		$appearance['full_color'] = $legacy;
		$assert( Settings::on( 'full_color' ) === (bool) $legacy, 'Historical explicit on/off choices must remain effective before saving the moved setting.' );
	}
	$appearance['full_color'] = 1;
	$colours                  = array(
		'full_color'            => 0,
		'aquila_surface_colour' => '#123456',
		'aquila_text_colour'    => '#abcdef',
	);
	$assert( Compatibility::content_native(), 'The new off setting must take precedence over a historical on choice.' );
	$assert( '#123456' === Settings::get( 'aquilaColourSettings', 'aquila_surface_colour' ), 'Native styling must not erase the stored palette.' );
	$next = Settings::sanitize(
		'aquilaColourSettings',
		array(
			'full_color'            => '0',
			'aquila_primary_colour' => '#654321',
		)
	);
	$assert( '#123456' === $next['aquila_surface_colour'] && '#abcdef' === $next['aquila_text_colour'], 'Saving the toggle with omitted disabled fields must preserve their colours.' );
	$assert( '#654321' === $next['aquila_primary_colour'], 'Accents must remain editable while page colours are off.' );
	$assert( false === strpos( Plugin::variables( true, false ), 'color-scheme:' ), 'Native page contents must not inherit a forced browser colour scheme.' );
	$assert( false === strpos( Plugin::variables(), '--aq-full-color:' ), 'The toggle must not become a CSS colour token.' );
	$colours['full_color']    = 1;
	$appearance['full_color'] = 0;
	$assert( ! Compatibility::content_native(), 'Switching the new toggle on must override the historical off choice.' );
	$assert( false !== strpos( Plugin::variables( true, true ), 'color-scheme:' ), 'Custom page colours may set the browser control scheme.' );
	foreach ( Appearance::presets() as $palette ) {
		$assert( ! isset( $palette['full_color'] ), 'Presets must not change the page-colour toggle.' );
	}
	$policy = Network::validate(
		array(
			'enabled' => 1,
			'rules'   => array(
				'aquilaAppearanceSettings' => array(
					'full_color' => array(
						'value' => 0,
						'lock'  => 1,
					),
				),
			),
		)
	);
	$assert(
		! is_wp_error( $policy ) && array(
			'value' => 0,
			'lock'  => 1,
		) === $policy['rules']['aquilaColourSettings']['full_color'],
		'Historical network policies must retain the page-colour value and lock.'
	);

} finally {
	foreach ( $filters as $name => $callback ) {
		remove_filter( $name, $callback ); }
}
foreach ( $before as $option => $value ) {
	$assert( get_option( $option, null ) === $value, 'Read-only content tests changed ' . $option ); }
WP_CLI::success( $checks . ' page-colour defaults, preservation and upgrade checks passed.' );
