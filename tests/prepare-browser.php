<?php
/**
 * Local fixture lifecycle. Run via WP-CLI eval-file with setup or cleanup.
 *
 * @package Aquila_Admin_Theme
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit; }
if ( 'true' !== getenv( 'IS_DDEV_PROJECT' ) && 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Browser fixtures require DDEV or WP_ENVIRONMENT_TYPE=local.' ); }
$directory = getenv( 'AQUILA_TEST_ARTIFACTS' );
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
if ( ! $directory || ! is_dir( $directory ) || ! is_writable( $directory ) ) {
	WP_CLI::error( 'Set AQUILA_TEST_ARTIFACTS to an existing writable directory.' ); }
$state_file = $directory . '/.fixture.json';
$mu_file    = WPMU_PLUGIN_DIR . '/aquila-coverage.php';
if ( 'cleanup' === ( $args[0] ?? '' ) ) {
	if ( ! is_file( $state_file ) ) {
		WP_CLI::error( 'Fixture state was not found; no cleanup was attempted.' ); }
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
	$state = json_decode( file_get_contents( $state_file ), true );
	if ( ! hash_equals( get_option( 'aquila_browser_fixture_token', '' ), $state['token'] ) ) {
		WP_CLI::error( 'Fixture token mismatch; no cleanup was attempted.' ); }
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( $state['users'] as $user ) {
		wp_delete_user( $user['id'] );
		delete_transient( 'aquila_toolbar_' . get_current_blog_id() . '_' . $user['id'] );
		delete_transient( 'aquila_import_' . get_current_blog_id() . '_' . $user['id'] );
	}
	WP_Session_Tokens::get_instance( $state['admin_id'] )->destroy( $state['admin_token'] );
	foreach ( $state['admin_preferences'] ?? array() as $key => $preference ) {
		if ( $preference['exists'] ) {
			update_user_meta( $state['admin_id'], $key, map_deep( $preference['value'], 'addslashes_strings_only' ) );
		} else {
			delete_user_meta( $state['admin_id'], $key );
		}
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
	$backup = json_decode( file_get_contents( $directory . '/.options.json' ), true );
	foreach ( $backup as $group => $value ) {
		if ( null === $value ) {
			delete_option( $group );
		} else {
			update_option( $group, $value ); }
	}
	foreach ( $state['network_options'] ?? array() as $key => $value ) {
		if ( null === $value ) {
			delete_network_option( $state['network_id'], $key ); } else {
			update_network_option( $state['network_id'], $key, $value ); }
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
	$post_ids = is_file( $directory . '/.created-posts.json' ) ? json_decode( file_get_contents( $directory . '/.created-posts.json' ), true ) : array();
	foreach ( (array) $post_ids as $aquila_id ) {
		$aquila_post = get_post( (int) $aquila_id );
		if ( $aquila_post && ! in_array( (int) $aquila_id, $state['original_posts'], true ) && in_array( $aquila_post->post_status, array( 'draft', 'auto-draft' ), true ) && (int) $aquila_post->post_author === $state['admin_id'] ) {
			wp_delete_post( $aquila_post->ID, true ); }
	}
	if ( is_file( $mu_file ) ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
		unlink( $mu_file ); }
	delete_option( 'aquila_browser_fixture_token' );
	delete_transient( 'aquila_import_' . get_current_blog_id() . '_' . $state['admin_id'] );
	$catalog_key = 'aquila_toolbar_' . get_current_blog_id() . '_' . $state['admin_id'];
	if ( false !== ( $state['original_toolbar_catalog'] ?? false ) ) {
		set_transient( $catalog_key, $state['original_toolbar_catalog'], HOUR_IN_SECONDS );
	} else {
		delete_transient( $catalog_key ); }
	if ( isset( $state['original_active_plugins'] ) && get_option( 'active_plugins' ) !== $state['original_active_plugins'] ) {
		WP_CLI::warning( 'Plugin activation state changed during testing; inspect it before continuing.' ); }
	foreach ( array( '.fixture.json', '.options.json', '.auth.json', '.editor.json', '.created-posts.json' ) as $file ) {
		if ( is_file( $directory . '/' . $file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
			unlink( $directory . '/' . $file ); }
	}
	WP_CLI::success( 'Restored original options; removed fixture accounts, sessions, recorded drafts and local request fixtures.' );
	return;
}
if ( 'setup' !== ( $args[0] ?? '' ) ) {
	WP_CLI::error( 'Specify setup or cleanup.' ); }
if ( is_file( $mu_file ) || get_option( 'aquila_browser_fixture_token' ) ) {
	WP_CLI::error( 'Existing request fixtures must be cleaned up first.' ); }
$admin = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
	)
);
if ( ! $admin ) {
	WP_CLI::error( 'A local administrator account is required.' ); }
$admin_id = (int) $admin[0]->ID;
$groups   = array( 'aquila_settings', 'aquilaAppearanceSettings', 'aquilaColourSettings', 'aquilaLogoSettings', 'aquilaAdminbarSettings', 'aquila_admin_theme_profile', 'aquilaWorkspaceSettings', 'aquilaDarkColourSettings', 'aquila_settings_history', 'aquilaCustomCss', 'aquila_content_native_screens', 'aquila_content_full_screens' );
if ( '1' === getenv( 'AQUILA_TEST_RESET_POINTERS' ) ) {
	$groups[] = 'ws_menu_editor';
}
$backup = array();
foreach ( $groups as $group ) {
	$backup[ $group ] = get_option( $group, null ); }
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
file_put_contents( $directory . '/.options.json', wp_json_encode( $backup ) );
$token = bin2hex( random_bytes( 32 ) );
add_option( 'aquila_browser_fixture_token', $token, '', false );
$auth_scheme       = 'https' === wp_parse_url( admin_url(), PHP_URL_SCHEME ) ? 'secure_auth' : 'auth';
$auth_cookie       = 'secure_auth' === $auth_scheme ? SECURE_AUTH_COOKIE : AUTH_COOKIE;
$expiry            = time() + HOUR_IN_SECONDS;
$admin_token       = WP_Session_Tokens::get_instance( $admin_id )->create( $expiry );
$state             = array(
	'token'                    => $token,
	'admin_id'                 => $admin_id,
	'site_name'                => get_bloginfo( 'name' ),
	'has_woocommerce'          => class_exists( 'WooCommerce' ),
	'has_classic_menus'        => current_theme_supports( 'menus' ) || current_theme_supports( 'widgets' ),
	'admin_token'              => $admin_token,
	'users'                    => array(),
	'admin_preferences'        => array(),
	'original_active_plugins'  => get_option( 'active_plugins', array() ),
	'network_id'               => get_current_network_id(),
	'network_options'          => is_multisite() ? array(
		\Aquila\Admin\Network::OPTION  => get_network_option( get_current_network_id(), \Aquila\Admin\Network::OPTION, null ),
		\Aquila\Admin\Network::HISTORY => get_network_option( get_current_network_id(), \Aquila\Admin\Network::HISTORY, null ),
	) : array(),
	'original_toolbar_catalog' => get_transient( 'aquila_toolbar_' . get_current_blog_id() . '_' . $admin_id ),
	'original_posts'           => array_map(
		'intval',
		get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => array( 'draft', 'auto-draft' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		)
	),
);
$preference_prefix = $GLOBALS['wpdb']->get_blog_prefix();
foreach ( array( $preference_prefix . 'user-settings', $preference_prefix . 'user-settings-time', $preference_prefix . 'persisted_preferences', $preference_prefix . 'dashboard_quick_press_last_post_id', 'metaboxhidden_dashboard', 'closedpostboxes_dashboard', 'meta-box-order_dashboard', 'dismissed_wp_pointers', \Aquila\Admin\Workspace::meta_key() ) as $key ) {
	$state['admin_preferences'][ $key ] = array(
		'exists' => metadata_exists( 'user', $admin_id, $key ),
		'value'  => get_user_meta( $admin_id, $key, true ),
	);
}
$fixture_roles = array(
	'editor'     => 'editor',
	'subscriber' => 'subscriber',
);
if ( is_multisite() ) {
	$fixture_roles['site-admin'] = 'administrator';
}
foreach ( $fixture_roles as $label => $aquila_role ) {
	$name      = 'aquila-test-' . $label . '-' . substr( $token, 0, 8 );
	$aquila_id = wp_insert_user(
		array(
			'user_login' => $name,
			'user_email' => $name . '@example.test',
			'user_pass'  => wp_generate_password( 32 ),
			'role'       => $aquila_role,
		)
	);
	if ( is_wp_error( $aquila_id ) ) {
		WP_CLI::error( $aquila_id->get_error_message() ); }
	$session                  = WP_Session_Tokens::get_instance( $aquila_id )->create( $expiry );
	$state['users'][ $label ] = array(
		'id'               => $aquila_id,
		'cookie_name'      => $auth_cookie,
		'cookie'           => wp_generate_auth_cookie( $aquila_id, $expiry, $auth_scheme, $session ),
		'logged_in_name'   => LOGGED_IN_COOKIE,
		'logged_in_cookie' => wp_generate_auth_cookie( $aquila_id, $expiry, 'logged_in', $session ),
	);
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
file_put_contents( $state_file, wp_json_encode( $state ) );
if ( '1' === getenv( 'AQUILA_TEST_RESET_POINTERS' ) ) {
	$dismissed = explode( ',', get_user_meta( $admin_id, 'dismissed_wp_pointers', true ) );
	update_user_meta( $admin_id, 'dismissed_wp_pointers', implode( ',', array_diff( $dismissed, array( 'custom-post-type-permalinks-settings' ) ) ) );
	$menu_editor                            = (array) get_option( 'ws_menu_editor', array() );
	$menu_editor['show_plugin_menu_notice'] = true;
	update_option( 'ws_menu_editor', $menu_editor );
}
if ( '1' === getenv( 'AQUILA_TEST_ISOLATE_DRAFT' ) ) {
	delete_user_meta( $admin_id, $preference_prefix . 'dashboard_quick_press_last_post_id' ); }
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
file_put_contents( $directory . '/.editor.json', wp_json_encode( $state['users']['editor'] ) );
$cookies = array();
foreach ( array(
	$auth_cookie     => $auth_scheme,
	LOGGED_IN_COOKIE => 'logged_in',
) as $name => $scheme ) {
	$cookies[] = array(
		'name'     => $name,
		'value'    => wp_generate_auth_cookie( $admin_id, $expiry, $scheme, $admin_token ),
		'domain'   => wp_parse_url( home_url(), PHP_URL_HOST ),
		'path'     => '/',
		'expires'  => $expiry,
		'httpOnly' => true,
		'secure'   => 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME ),
		'sameSite' => 'Lax',
	);
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
file_put_contents(
	$directory . '/.auth.json',
	wp_json_encode(
		array(
			'cookies' => $cookies,
			'origins' => array(),
		)
	)
);
foreach ( array( '.options.json', '.fixture.json', '.editor.json', '.auth.json' ) as $file ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
	chmod( $directory . '/' . $file, 0600 ); }
if ( ! is_dir( WPMU_PLUGIN_DIR ) ) {
	wp_mkdir_p( WPMU_PLUGIN_DIR ); }
copy( __DIR__ . '/fixtures/coverage.php', $mu_file );
WP_CLI::success( 'Prepared local browser fixtures. Always run cleanup afterward.' );
