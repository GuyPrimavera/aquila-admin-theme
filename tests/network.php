<?php
/**
 * Network defaults, locks, isolation, stale writes and recovery. Disposable multisite only.
 *
 * @package Aquila_Admin_Theme
 */

use Aquila\Admin\Settings;
use Aquila\Admin\Network;
use Aquila\Admin\Workspace;
use Aquila\Admin\Backups;
use Aquila\Admin\Write_Lock;
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! is_multisite() || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Use a disposable local multisite.' );}
$checks          = 0;
$assert          = static function ( $v, $m ) use ( &$checks ) {
	if ( ! $v ) {
		throw new RuntimeException( esc_html( $m ) );
	}++$checks;
};
$initial         = Network::raw();
$initial_history = get_network_option( get_current_network_id(), Network::HISTORY, false );
$admin           = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
	)
)[0];
$old_user        = get_current_user_id();
wp_set_current_user( $admin->ID );
$site                 = null;
$other                = null;
$initial_site         = Backups::snapshot();
$initial_site_history = get_option( Backups::OPTION, false );
$meta                 = Workspace::raw();
$meta_exists          = metadata_exists( 'user', $admin->ID, Workspace::meta_key() );
try {
	delete_network_option( get_current_network_id(), Network::OPTION );
	update_option(
		'aquilaColourSettings',
		array(
			'aquila_primary_colour' => '#123456',
			'extension'             => array( 'keep' ),
		)
	);
	$main_raw = get_option( 'aquilaColourSettings' );
	$assert( '#123456' === Settings::get( 'aquilaColourSettings', 'aquila_primary_colour' ), 'Network must be opt-in.' );
	$policy = array(
		'enabled' => 1,
		'rules'   => array(
			'aquilaColourSettings' => array(
				'aquila_primary_colour' => array(
					'value' => '#abcdef',
					'lock'  => 0,
				),
			),
		),
	);
	$stale  = Network::hash();
	$assert( true === Network::apply( $policy, $stale ), 'Network default must save.' );
	$assert( '#123456' === Settings::get( 'aquilaColourSettings', 'aquila_primary_colour' ), 'Unlocked defaults must not overwrite site choices.' );
	$assert( get_option( 'aquilaColourSettings' ) === $main_raw, 'Network save must not rewrite raw site settings.' );
	$assert( is_wp_error( Network::apply( $policy, $stale ) ), 'Stale network forms must fail.' );
	$network = get_network();
	$site    = wpmu_create_blog( $network->domain, '/aquila-network-regression/', 'Network fixture', $admin->ID, array( 'public' => 0 ), $network->id );
	if ( is_wp_error( $site ) ) {
		throw new RuntimeException( esc_html( $site->get_error_message() ) );}
	switch_to_blog( $site );
	Settings::initialize();
	$assert( '#abcdef' === Settings::get( 'aquilaColourSettings', 'aquila_primary_colour' ), 'New sites must inherit at read time.' );
	$assert( false === get_option( 'aquilaColourSettings', false ), 'Reading defaults must not copy an option row.' );
	update_option( 'aquilaColourSettings', array( 'aquila_primary_colour' => '#223344' ) );
	$assert( '#223344' === Settings::get( 'aquilaColourSettings', 'aquila_primary_colour' ), 'Subsite override must win when unlocked.' );
	$sub_raw = get_option( 'aquilaColourSettings' );
	restore_current_blog();
	$policy['rules']['aquilaColourSettings']['aquila_primary_colour']['lock'] = 1;
	$policy['rules']['aquilaWorkspaceSettings']['default_density']            = array(
		'value' => 'compact',
		'lock'  => 1,
	);
	$assert( true === Network::apply( $policy, Network::hash() ), 'Locked defaults must save.' );
	$assert( '#abcdef' === Settings::get( 'aquilaColourSettings', 'aquila_primary_colour' ), 'Lock must override main site value.' );
	$sanitised = Settings::sanitize( 'aquilaColourSettings', array( 'aquila_primary_colour' => '#ff0000' ) );
	$assert( '#123456' === $sanitised['aquila_primary_colour'], 'Site form must not alter a locked latent choice.' );
	update_user_meta( $admin->ID, Workspace::meta_key(), array( 'density' => 'comfortable' ) );
	$assert( 'compact' === Workspace::display( 'density' ), 'Personal display choices must respect locks.' );
	switch_to_blog( $site );
	$assert( '#abcdef' === Settings::get( 'aquilaColourSettings', 'aquila_primary_colour' ), 'Lock must apply after switching blogs.' );
	$assert( get_option( 'aquilaColourSettings' ) === $sub_raw, 'Lock must retain the subsite row.' );
	restore_current_blog();
	$bad = $policy;
	$bad['rules']['aquilaColourSettings']['aquila_primary_colour']['value'] = 'red';
	$assert( is_wp_error( Network::apply( $bad, Network::hash() ) ), 'Invalid network colour must fail.' );
	$assert( '#abcdef' === Settings::get( 'aquilaColourSettings', 'aquila_primary_colour' ), 'Invalid save must not replace old policy.' );
	$bad = $policy;
	$bad['rules']['aquilaWorkspaceSettings']['default_density']['value'] = 'tiny';
	$assert( is_wp_error( Network::validate( $bad ) ), 'Unknown density choice must fail.' );
	$assert(
		is_wp_error(
			Network::validate(
				array(
					'enabled' => 'maybe',
					'rules'   => array(),
				)
			)
		),
		'Invalid enable checkbox must fail.'
	);
	$foreign                                      = $policy;
	$foreign['rules']['active_plugins']['delete'] = array(
		'value' => 'bad',
		'lock'  => 1,
	);
	$assert( ! isset( Network::validate( $foreign )['rules']['active_plugins'] ), 'Unknown options cannot be controlled.' );
	$other = wp_insert_user(
		array(
			'user_login' => 'aquila-network-editor',
			'user_email' => 'network-editor@example.test',
			'user_pass'  => wp_generate_password( 32 ),
			'role'       => 'administrator',
		)
	);
	if ( is_wp_error( $other ) ) {
		throw new RuntimeException( esc_html( $other->get_error_message() ) );}
	wp_set_current_user( $other );
	$assert( is_wp_error( Network::apply( $policy, Network::hash() ) ), 'Site admin cannot write network policy.' );
	wp_set_current_user( $admin->ID );
	$busy = Write_Lock::run(
		static function () use ( $policy ) {
			return Network::apply( $policy, Network::hash() );
		}
	);
	$assert( is_wp_error( $busy ) && 'network_busy' === $busy->get_error_code(), 'A nested network save must return a busy error.' );
	$fail = static function () {
		throw new RuntimeException( esc_html( 'Simulated policy storage failure.' ) );
	};
	add_filter( 'pre_update_site_option_' . Network::OPTION, $fail );
	$next            = $policy;
	$next['enabled'] = 0;
	$before          = Network::raw();
	$assert( is_wp_error( Network::apply( $next, Network::hash() ) ), 'Storage exception must return a controlled error.' );
	remove_filter( 'pre_update_site_option_' . Network::OPTION, $fail );
	$assert( Network::raw() === $before, 'Storage failure must retain policy.' );
	$assert( true === Write_Lock::run( '__return_true' ), 'Write lock must be released after error.' );
	$policy_before_corrupt = Network::raw();
	foreach ( array(
		new stdClass(),
		array(
			'enabled' => 1,
			'rules'   => new stdClass(),
		),
		array(
			'enabled' => 1,
			'rules'   => array( 'aquilaColourSettings' => new stdClass() ),
		),
		array(
			'enabled' => 1,
			'rules'   => array(
				'aquilaColourSettings' => array(
					'aquila_primary_colour' => array(
						'value' => array( 'bad' ),
						'lock'  => 1,
					),
				),
			),
		),
	) as $broken ) {
		update_network_option( get_current_network_id(), Network::OPTION, $broken );
		$assert( '#123456' === Settings::get( 'aquilaColourSettings', 'aquila_primary_colour' ), 'Corrupt network values must fall back without notices.' );
		$assert( ! is_wp_error( Network::validate( Network::document()['policy'] ) ), 'Corrupt network data must export a safe recoverable document.' );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Compare trusted persisted fixtures by value without requiring identical object instances.
		$assert( serialize( Network::raw() ) === serialize( $broken ), 'Reading corrupt network data must not rewrite it.' );
	}
	update_network_option( get_current_network_id(), Network::OPTION, $policy_before_corrupt );
	$assert( true === Network::apply( $policy_before_corrupt, Network::hash() ), 'An unchanged policy can be saved after a failed write.' );
	$assert( count( Network::history() ) >= 2, 'Network changes must have separate backups.' );
	$assert( get_option( Backups::OPTION, false ) === $initial_site_history || count( Backups::history() ) > 0, 'Site backup storage must remain distinct.' );
	$assert( 'aquila-network-settings' === Network::document()['format'], 'Network exports need a separate format.' );
	$assert(
		true === Network::apply(
			array(
				'enabled' => 0,
				'rules'   => array(),
			),
			Network::hash()
		),
		'Network reset must save.'
	);
	$assert( '#123456' === Settings::get( 'aquilaColourSettings', 'aquila_primary_colour' ), 'Removing locks restores original site choice.' );
	switch_to_blog( $site );
	$assert( '#223344' === Settings::get( 'aquilaColourSettings', 'aquila_primary_colour' ), 'Removing locks restores original subsite choice.' );
	restore_current_blog();
	$assert( get_option( 'aquilaColourSettings' ) === $main_raw, 'Network lifecycle must not rewrite site rows.' );
} finally {
	while ( ms_is_switched() ) {
		restore_current_blog();}
	if ( is_int( $site ) ) {
		require_once ABSPATH . 'wp-admin/includes/ms.php';
		wpmu_delete_blog( $site, true );}
	if ( is_int( $other ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wpmu_delete_user( $other );}
	if ( false === $initial ) {
		delete_network_option( get_current_network_id(), Network::OPTION );
	} else {
		update_network_option( get_current_network_id(), Network::OPTION, $initial );}
	if ( false === $initial_history ) {
		delete_network_option( get_current_network_id(), Network::HISTORY );
	} else {
		update_network_option( get_current_network_id(), Network::HISTORY, $initial_history );}
	foreach ( $initial_site as $group => $value ) {
		if ( null === $value ) {
			delete_option( $group );
		} else {
			update_option( $group, $value );}
	}
	if ( false === $initial_site_history ) {
		delete_option( Backups::OPTION );
	} else {
		update_option( Backups::OPTION, $initial_site_history );}
	if ( $meta_exists ) {
		update_user_meta( $admin->ID, Workspace::meta_key(), $meta );
	} else {
		delete_user_meta( $admin->ID, Workspace::meta_key() );}
	wp_set_current_user( $old_user );
}
WP_CLI::success( $checks . ' network policy, permission, concurrency and isolation checks passed.' );
