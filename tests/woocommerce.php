<?php
/**
 * Exercise WooCommerce's real order API on an explicitly disposable store.
 *
 * @package Aquila_Admin_Theme
 */

use Aquila\Admin\Dashboard;
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || ( 'local' !== wp_get_environment_type() && 'true' !== getenv( 'IS_DDEV_PROJECT' ) ) || ! function_exists( 'wc_create_order' ) ) {
	WP_CLI::error( 'Use an explicitly disposable WooCommerce installation.' ); }
add_filter( 'pre_wp_mail', '__return_true' );
add_filter( 'woocommerce_defer_transactional_emails', '__return_false' );
$user = get_current_user_id();
wp_set_current_user(
	get_users(
		array(
			'role'   => 'administrator',
			'number' => 1,
		)
	)[0]->ID
);
$aquila_order  = null;
$expected_hpos = 'yes' === getenv( 'AQUILA_HPOS' );
try {
	if ( \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() !== $expected_hpos ) {
		throw new RuntimeException( esc_html( 'Storage mode does not match the requested test mode.' ) ); }
	$aquila_order = wc_create_order();
	if ( is_wp_error( $aquila_order ) ) {
		throw new RuntimeException( esc_html( $aquila_order->get_error_message() ) ); }
	$aquila_order->set_total( 12.34 );
	$aquila_order->set_currency( get_woocommerce_currency() );
	$aquila_order->set_date_paid( time() );
	$aquila_order->set_status( 'processing' );
	$aquila_order->save();
	$data_store = $aquila_order->get_data_store()->get_current_class_name();
	if ( ( false !== strpos( (string) $data_store, 'OrdersTableDataStore' ) ) !== $expected_hpos ) {
		throw new RuntimeException( esc_html( 'The order used the wrong data store.' ) ); }
	delete_transient( 'aquila_commerce_v1' );
	$render = Closure::bind(
		static function () {
			Dashboard::commerce();
		},
		null,
		Dashboard::class
	);
	ob_start();
	$render();
	$html = ob_get_clean();
	if ( false === strpos( $html, 'Paid orders' ) || false === strpos( $html, '12.34' ) ) {
		throw new RuntimeException( esc_html( 'Aquila did not render the real paid order through WooCommerce.' ) ); }
} finally {
	if ( $aquila_order instanceof WC_Order ) {
		$aquila_order->delete( true ); }
	delete_transient( 'aquila_commerce_v1' );
	remove_filter( 'woocommerce_defer_transactional_emails', '__return_false' );
	remove_filter( 'pre_wp_mail', '__return_true' );
	wp_set_current_user( $user );
}
WP_CLI::success( 'Paid order and dashboard rendering passed with HPOS ' . ( $expected_hpos ? 'enabled' : 'disabled' ) . '; fixture order deleted.' );
