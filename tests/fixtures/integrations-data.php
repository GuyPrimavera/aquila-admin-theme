<?php
/**
 * Data for actual public-plugin compatibility interactions on a disposable site.
 *
 * @package Aquila_Admin_Theme
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Disposable local test site required.' );}
$out  = getenv( 'AQUILA_TEST_ARTIFACTS' );
$user = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
	)
)[0];
wp_set_current_user( $user->ID );
wp_set_password( 'Aquila-Compatibility-42!', $user->ID );
// Run this before fixture setup so its cookies use the new disposable password hash.
$product = new WC_Product_Variable();
$product->set_name( 'Aquila compatibility product' );
$product->set_status( 'draft' );
$product_id  = $product->save();
$aquila_menu = wp_create_nav_menu( 'Aquila compatibility navigation' );
if ( is_wp_error( $aquila_menu ) ) {
	$aquila_menu = wp_get_nav_menu_object( 'Aquila compatibility navigation' )->term_id;}
$_REQUEST['update-nav-menu-nonce'] = wp_create_nonce( 'update-nav_menu' );
wp_update_nav_menu_item(
	$aquila_menu,
	0,
	array(
		'menu-item-title'  => 'Compatibility link',
		'menu-item-url'    => home_url( '/' ),
		'menu-item-status' => 'publish',
	)
);
$aquila_post = wp_insert_post(
	array(
		'post_title'  => 'Aquila integrations draft',
		'post_status' => 'draft',
		'post_author' => $user->ID,
	)
);
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
file_put_contents(
	$out . '/.integrations.json',
	wp_json_encode(
		array(
			'post'        => $aquila_post,
			'product'     => $product_id,
			'menu'        => $aquila_menu,
			'admin_login' => $user->user_login,
		)
	)
);
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
chmod( $out . '/.integrations.json', 0600 );
