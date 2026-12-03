<?php
/**
 * Seed disposable browser interactions; all created data belongs to the test fixture.
 *
 * @package Aquila_Admin_Theme
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Disposable local site required.' );}
$out = getenv( 'AQUILA_TEST_ARTIFACTS' );
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
$state = json_decode( file_get_contents( $out . '/.fixture.json' ), true );
if ( 'cleanup' === ( $args[0] ?? '' ) ) {
	if ( is_file( $out . '/.release-data.json' ) ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
		$data = json_decode( file_get_contents( $out . '/.release-data.json' ), true );
		wp_delete_attachment( (int) $data['attachment'], true );
		$aquila_post = get_post( (int) $data['post'] );
		if ( $aquila_post && 'Aquila release editing fixture' === $aquila_post->post_title && (int) $aquila_post->post_author === (int) $state['admin_id'] ) {
			wp_delete_post( $aquila_post->ID, true );}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
		unlink( $out . '/.release-data.json' );
	}
	return;
}
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
$source = dirname( __DIR__, 2 ) . '/images/aqlLogo.png';
$tmp    = wp_tempnam( 'aquila-release.png' );
copy( $source, $tmp );
$attachment = media_handle_sideload(
	array(
		'name'     => 'aquila-release.png',
		'tmp_name' => $tmp,
	),
	0,
	'Aquila release image'
);
if ( is_wp_error( $attachment ) ) {
	WP_CLI::error( $attachment->get_error_message() );}
$aquila_post = wp_insert_post(
	array(
		'post_title'   => 'Aquila release editing fixture',
		'post_content' => '<p>Aquila release content.</p>',
		'post_status'  => 'draft',
		'post_author'  => $state['admin_id'],
	),
	true
);
if ( is_wp_error( $aquila_post ) ) {
	WP_CLI::error( $aquila_post->get_error_message() );}
$aquila_id = wp_insert_user(
	array(
		'user_login' => 'aquila-reset-' . substr( $state['token'], 0, 8 ),
		'user_email' => 'reset-' . substr( $state['token'], 0, 8 ) . '@example.test',
		'user_pass'  => wp_generate_password( 32 ),
		'role'       => 'subscriber',
	)
);
if ( is_wp_error( $aquila_id ) ) {
	WP_CLI::error( $aquila_id->get_error_message() );}
$key = get_password_reset_key( get_user_by( 'id', $aquila_id ) );
if ( is_wp_error( $key ) ) {
	WP_CLI::error( $key->get_error_message() );}
$state['users']['reset'] = array( 'id' => $aquila_id );
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
file_put_contents( $out . '/.fixture.json', wp_json_encode( $state ) );
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
file_put_contents( $out . '/.created-posts.json', wp_json_encode( array( $aquila_post ) ) );
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
file_put_contents(
	$out . '/.release-data.json',
	wp_json_encode(
		array(
			'attachment' => $attachment,
			'image_url'  => wp_get_attachment_url( $attachment ),
			'post'       => $aquila_post,
			'reset_user' => get_user_by( 'id', $aquila_id )->user_login,
			'reset_key'  => $key,
		)
	)
);
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
chmod( $out . '/.release-data.json', 0600 );
WP_CLI::success( 'Created disposable image, draft and password-reset account.' );
