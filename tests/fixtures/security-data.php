<?php
/**
 * Self-restoring authentication integration fixture for disposable sites.
 *
 * @package Aquila_Admin_Theme
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Disposable local test site required.' );
}
$out = getenv( 'AQUILA_TEST_ARTIFACTS' );
if ( ! $out || ! is_dir( $out ) ) {
	WP_CLI::error( 'Provide an artifact directory.' );
}
$state_file = $out . '/.security-state.json';
if ( 'cleanup' === ( $args[0] ?? '' ) ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
	$state = json_decode( file_get_contents( $state_file ), true );
	if ( ! is_array( $state ) || DB_NAME !== $state['database'] ) {
		WP_CLI::error( 'Fixture mismatch.' ); }
	if ( null === $state['config'] ) {
		delete_option( 'aio_wp_security_configs' );
	} else {
		update_option( 'aio_wp_security_configs', $state['config'] ); }
	$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->users, array( 'user_pass' => $state['hash'] ), array( 'ID' => $state['user'] ) );
	clean_user_cache( $state['user'] );
	// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
	unlink( $state_file );
	// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
	unlink( $out . '/.integrations.json' );
	return;
}
if ( is_file( $state_file ) ) {
	WP_CLI::error( 'Clean the previous fixture first.' ); }
$user = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
	)
)[0];
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
file_put_contents(
	$state_file,
	wp_json_encode(
		array(
			'database' => DB_NAME,
			'config'   => get_option( 'aio_wp_security_configs', null ),
			'user'     => $user->ID,
			'hash'     => $user->user_pass,
		)
	)
);
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
chmod( $state_file, 0600 );
$config                                 = (array) get_option( 'aio_wp_security_configs', array() );
$config['aiowps_enable_login_captcha']  = '1';
$config['aiowps_default_captcha']       = 'simple-math';
$config['aiowps_enable_login_lockdown'] = '';
update_option( 'aio_wp_security_configs', $config );
wp_set_password( 'Aquila-Compatibility-42!', $user->ID );
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
file_put_contents( $out . '/.integrations.json', wp_json_encode( array( 'admin_login' => $user->user_login ) ) );
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
chmod( $out . '/.integrations.json', 0600 );
