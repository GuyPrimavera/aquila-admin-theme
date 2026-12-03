<?php
/**
 * Legacy colour concurrency and readable toolbar shortcut labels.
 *
 * @package Aquila_Admin_Theme
 */

use Aquila\Admin\Settings;
use Aquila\Admin\Toolbar;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Use AQUILA_TEST_SITE=1 on a disposable local site.' );
}
$groups = array( 'aquilaAppearanceSettings', 'aquilaColourSettings' );
$before = array();
foreach ( $groups as $group ) {
	$before[ $group ] = get_option( $group, null );
}
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Snapshot the raw POST fixture for byte-for-byte restoration on this CLI-only test site.
$aquila_post = $_POST;
$checks      = 0;
$assert      = static function ( $ok, $message ) use ( &$checks ) {
	if ( ! $ok ) {
		throw new RuntimeException( esc_html( $message ) );
	}
	++$checks;
};
try {
	foreach ( array(
		'comments' => '3 Comments in moderation',
		'updates'  => '3 updates available',
	) as $aquila_id => $label ) {
		$node = (object) array(
			'id'    => $aquila_id,
			'title' => '<span class="ab-label" aria-hidden="true">3</span><span class="screen-reader-text">' . $label . '</span>',
			'meta'  => array(),
		);
		$assert( Toolbar::label( $node ) === $label, 'Core shortcut labels must include their count once: ' . $aquila_id );
	}
	$node = (object) array(
		'id'    => 'site-name',
		'title' => 'Design &amp; Support',
		'meta'  => array(),
	);
	$assert( 'Design & Support' === Toolbar::label( $node ), 'Shortcut labels must decode escaped text before rendering it safely.' );
	$node->id    = 'comments';
	$node->title = 'Custom comments';
	$assert( 'Custom comments' === Toolbar::label( $node ), 'Plain custom comment labels must remain intact.' );
	$_POST = array();
	update_option(
		'aquilaColourSettings',
		array(
			'aquila_primary_colour' => '#123456',
			'extension'             => 'Keep',
		)
	);
	update_option( 'aquilaAppearanceSettings', array( 'full_color' => 0 ) );
	$expected = Settings::hash( 'aquilaColourSettings' );
	update_option( 'aquilaAppearanceSettings', array( 'full_color' => 1 ) );
	$assert( Settings::hash( 'aquilaColourSettings' ) !== $expected, 'Changing the effective legacy toggle must invalidate an open colour form.' );
	$_POST = array(
		'aquila_expected' => $expected,
		'aquila_complete' => 1,
	);
	$saved = Settings::raw( 'aquilaColourSettings' );
	$assert(
		Settings::sanitize(
			'aquilaColourSettings',
			array(
				'full_color'            => 0,
				'aquila_primary_colour' => '#abcdef',
			)
		) === $saved,
		'A stale colour form must preserve every saved value and extension.'
	);
	$_POST    = array();
	$expected = Settings::hash( 'aquilaColourSettings' );
	update_option(
		'aquilaAppearanceSettings',
		array(
			'full_color' => 1,
			'brand_name' => 'New name',
		)
	);
	$assert( Settings::hash( 'aquilaColourSettings' ) === $expected, 'Unrelated branding changes must not invalidate a colour form.' );
	update_option( 'aquilaColourSettings', array( 'full_color' => 0 ) );
	$expected = Settings::hash( 'aquilaColourSettings' );
	update_option( 'aquilaAppearanceSettings', array( 'full_color' => 0 ) );
	$assert( Settings::hash( 'aquilaColourSettings' ) === $expected, 'Migrated colour forms must not depend on the unused legacy toggle.' );
	WP_CLI::success( $checks . ' colour concurrency and shortcut label checks passed.' );
} finally {
	$_POST = $aquila_post;
	foreach ( $before as $group => $value ) {
		if ( null === $value ) {
			delete_option( $group );
		} else {
			update_option( $group, $value );
		}
	}
}
