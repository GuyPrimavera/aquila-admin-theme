<?php
/**
 * Read-only discovery/report contracts; restore all local fixtures on exit.
 *
 * @package Aquila_Admin_Theme
 */

use Aquila\Admin\Settings;
use Aquila\Admin\SettingsTools;
use Aquila\Admin\Network;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Use a disposable local site with AQUILA_TEST_SITE=1.' );
}
$groups = array( 'aquilaAppearanceSettings', 'aquilaWorkspaceSettings', 'aquilaColourSettings', 'aquila_settings_history' );
$before = array();
foreach ( $groups as $group ) {
	$before[ $group ] = get_option( $group, null ); }
$network = Network::raw();
$user_id = get_current_user_id();
$count   = 0;
$check   = static function ( $condition, $label ) use ( &$count ) {
	if ( ! $condition ) {
		throw new RuntimeException( esc_html( $label ) ); }
	++$count;
};
try {
	$user = get_users(
		array(
			'role'   => 'administrator',
			'number' => 1,
		)
	)[0];
	wp_set_current_user( $user->ID );
	if ( is_multisite() ) {
		update_network_option( get_current_network_id(), Network::OPTION, array( 'enabled' => 0 ) ); }
	delete_option( 'aquilaAppearanceSettings' );
	$check( false !== strpos( SettingsTools::source( 'aquilaAppearanceSettings', 'enabled' ), 'plugin default' ), 'Missing field source' );
	update_option(
		'aquilaAppearanceSettings',
		array(
			'enabled'    => 0,
			'brand_name' => 'secret-private-brand',
		)
	);
	$check( false !== strpos( SettingsTools::source( 'aquilaAppearanceSettings', 'enabled' ), 'saved site' ), 'Saved zero is a site choice' );
	update_option( 'aquilaColourSettings', array( 'aquila_text_colour' => 'invalid' ) );
	$check( false !== strpos( SettingsTools::source( 'aquilaColourSettings', 'aquila_text_colour' ), 'invalid' ), 'Malformed saved value explained' );

	update_option(
		'aquilaWorkspaceSettings',
		array(
			'allow_personal'  => 1,
			'default_density' => 'comfortable',
		)
	);
	$personal_filter = static function ( $value, $id, $key ) {
		return \Aquila\Admin\Workspace::meta_key() === $key ? array( array( 'density' => 'compact' ) ) : $value;
	};
	add_filter( 'get_user_metadata', $personal_filter, 99, 3 );
	$check( false !== strpos( SettingsTools::display_source( 'density' ), 'personal' ), 'Personal display source explained' );
	$check( 'compact' === SettingsTools::report()['density'], 'Report uses effective personal display' );
	update_option(
		'aquilaWorkspaceSettings',
		array(
			'allow_personal'  => 0,
			'default_density' => 'comfortable',
		)
	);
	$check( false !== strpos( SettingsTools::display_source( 'density' ), 'saved site' ), 'Disabled personal preference inherits site source' );
	$check( 'comfortable' === SettingsTools::report()['density'], 'Disabled personal preference cannot affect report' );
	remove_filter( 'get_user_metadata', $personal_filter, 99 );
	$check( '' === SettingsTools::display_source( 'unknown' ), 'Unknown display choice handled' );
	$report = SettingsTools::report();
	$check( '4.0.2' === $report['aquila'], 'Version reported' );
	$check( 12 === count( $report ), 'Report has only the documented keys' );
	$check( false === strpos( wp_json_encode( $report ), 'secret-private-brand' ), 'Branding excluded' );
	$check( false === strpos( wp_json_encode( $report ), home_url() ), 'Site address excluded' );
	$check( ! isset( $report['users'], $report['settings'], $report['paths'] ), 'No raw data' );
	ob_start();
	SettingsTools::search();
	$aquila_search = ob_get_clean();
	$check( false !== strpos( $aquila_search, '#default_density' ), 'Search spans tabs' );
	$check( false === strpos( $aquila_search, 'secret-private-brand' ), 'Search indexes labels only' );
	$check( false === strpos( $aquila_search, '<form' ), 'Search cannot submit settings' );
	$check( false !== strpos( $aquila_search, ' hidden' ), 'Search is progressive' );
	$check( isset( Settings::tabs()['help'] ), 'Help tab available' );
	wp_set_current_user( 0 );
	$check( array() === SettingsTools::report(), 'Anonymous report denied' );
	ob_start();
	SettingsTools::page();
	$denied = ob_get_clean();
	$check( '' === $denied, 'Anonymous diagnostics denied' );
	wp_set_current_user( $user->ID );
	if ( is_multisite() ) {
		update_network_option(
			get_current_network_id(),
			Network::OPTION,
			array(
				'enabled' => 1,
				'rules'   => array(
					'aquilaAppearanceSettings' => array(
						'enabled' => array(
							'value' => 1,
							'lock'  => 1,
						),
					),
				),
			)
		);
		$check( false !== strpos( SettingsTools::source( 'aquilaAppearanceSettings', 'enabled' ), 'locked network' ), 'Network lock explained' );
		$check( 0 === Settings::raw( 'aquilaAppearanceSettings' )['enabled'], 'Network explanation preserves local zero' );
		delete_option( 'aquilaAppearanceSettings' );
		update_network_option(
			get_current_network_id(),
			Network::OPTION,
			array(
				'enabled' => 1,
				'rules'   => array(
					'aquilaAppearanceSettings' => array(
						'enabled' => array(
							'value' => 1,
							'lock'  => 0,
						),
					),
				),
			)
		);
		$check( false !== strpos( SettingsTools::source( 'aquilaAppearanceSettings', 'enabled' ), 'network default' ), 'Network default explained' );
	}
} finally {
	if ( isset( $personal_filter ) ) {
		remove_filter( 'get_user_metadata', $personal_filter, 99 ); }
	foreach ( $before as $group => $value ) {
		if ( null === $value ) {
			delete_option( $group );
		} else {
			update_option( $group, $value ); }
	}
	// Restore history last; restoring options may itself create history entries.
	if ( null === $before['aquila_settings_history'] ) {
		delete_option( 'aquila_settings_history' );
	} else {
		update_option( 'aquila_settings_history', $before['aquila_settings_history'] ); }
	if ( is_multisite() ) {
		if ( false === $network ) {
			delete_network_option( get_current_network_id(), Network::OPTION );
		} else {
			update_network_option( get_current_network_id(), Network::OPTION, $network ); }
	}
	wp_set_current_user( $user_id );
}
WP_CLI::success( $count . ' settings discovery/privacy assertions passed.' );
