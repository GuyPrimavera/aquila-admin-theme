<?php
/**
 * Export real PHP-generated CSS for fast browser palette checks without database writes.
 *
 * @package Aquila_Admin_Theme
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Disposable local test site required.' ); }
$file = getenv( 'AQUILA_TEST_PALETTES' );
if ( ! $file || ! is_dir( dirname( $file ) ) ) {
	WP_CLI::error( 'Provide an output directory.' ); }
$before    = \Aquila\Admin\Backups::snapshot();
$palette   = array();
$colours   = static function () use ( &$palette ) {
	return $palette;
};
$workspace = static function () {
	return array(
		'default_mode'   => 'brand',
		'allow_personal' => 0,
	);
};
add_filter( 'pre_option_aquilaColourSettings', $colours );
add_filter( 'pre_option_aquilaWorkspaceSettings', $workspace );
try {
	$out = array();
	foreach ( \Aquila\Admin\Appearance::presets() as $aquila_id => $value ) {
		$palette           = $value;
		$out[ $aquila_id ] = \Aquila\Admin\Plugin::variables( false );
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
	file_put_contents( $file, wp_json_encode( $out, JSON_PRETTY_PRINT ) );
} finally {
	remove_filter( 'pre_option_aquilaColourSettings', $colours );
	remove_filter( 'pre_option_aquilaWorkspaceSettings', $workspace );
}
if ( ! \Aquila\Admin\Settings::values_equal( $before, \Aquila\Admin\Backups::snapshot() ) ) {
	WP_CLI::error( 'Export changed saved settings.' ); }
