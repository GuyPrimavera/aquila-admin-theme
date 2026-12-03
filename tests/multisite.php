<?php
/**
 * Disposable-network isolation checks.
 *
 * @package Aquila_Admin_Theme
 */

use Aquila\Admin\Settings;
use Aquila\Admin\Workspace;
use Aquila\Admin\Backups;
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! is_multisite() || '1' !== getenv( 'AQUILA_TEST_SITE' ) || ( 'local' !== wp_get_environment_type() && 'true' !== getenv( 'IS_DDEV_PROJECT' ) ) ) {
	WP_CLI::error( 'Use an explicitly disposable multisite installation.' ); }
$assertions  = 0;
$assert      = static function ( $value, $message ) use ( &$assertions ) {
	if ( ! $value ) {
		throw new RuntimeException( esc_html( $message ) );
	} ++$assertions;
};
$user_before = get_current_user_id();
$admin       = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
	)
)[0];
wp_set_current_user( $admin->ID );
$original         = Backups::snapshot();
$original_history = get_option( Backups::OPTION, null );
$meta_key         = Workspace::meta_key();
$original_meta    = get_user_meta( $admin->ID, $meta_key, true );
$meta_exists      = metadata_exists( 'user', $admin->ID, $meta_key );
$site             = null;
try {
	$network = get_network();
	$site    = wpmu_create_blog( $network->domain, trailingslashit( $network->path ) . 'aquila-isolation-' . wp_rand( 1000, 9999 ) . '/', 'Aquila isolation fixture', $admin->ID, array( 'public' => 0 ), $network->id );
	if ( is_wp_error( $site ) ) {
		throw new RuntimeException( esc_html( $site->get_error_message() ) ); }
	update_user_meta( $admin->ID, $meta_key, array( 'mode' => 'dark' ) );
	switch_to_blog( $site );
	Settings::initialize();
	$assert( 'modern' === get_option( 'aquila_admin_theme_profile' ), 'Subsites need independent defaults profiles.' );
	$assert( 'inherit' === Workspace::get( 'mode' ), 'Personal appearance must not leak between sites.' );
	update_user_meta( $admin->ID, Workspace::meta_key(), array( 'mode' => 'light' ) );
	update_option( 'aquilaColourSettings', array( 'aquila_primary_colour' => '#123456' ) );
	$assert( count( Backups::history() ) > 0, 'Subsite saves must have local backups.' );
	restore_current_blog();
	$assert( Backups::snapshot() === $original, 'Subsite changes must not alter the primary site.' );
	$assert( 'dark' === Workspace::get( 'mode' ), 'Subsite preferences must not overwrite primary-site choices.' );
	$assert( get_option( Backups::OPTION, null ) === $original_history, 'Subsite history must not leak into the primary site.' );
} finally {
	while ( ms_is_switched() ) {
		restore_current_blog(); }
	if ( is_int( $site ) ) {
		delete_user_meta( $admin->ID, $GLOBALS['wpdb']->get_blog_prefix( $site ) . 'aquila_workspace' );
		require_once ABSPATH . 'wp-admin/includes/ms.php';
		wpmu_delete_blog( $site, true ); }
	if ( $meta_exists ) {
		update_user_meta( $admin->ID, $meta_key, $original_meta );
	} else {
		delete_user_meta( $admin->ID, $meta_key ); }
	wp_set_current_user( $user_before );
}
WP_CLI::success( $assertions . ' multisite settings, backup and preference isolation checks passed.' );
