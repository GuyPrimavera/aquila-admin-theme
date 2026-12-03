<?php
/**
 * Release regressions. Only run on an explicitly disposable/local database.
 *
 * @package Aquila_Admin_Theme
 */

use Aquila\Admin\Settings;
use Aquila\Admin\Plugin;
use Aquila\Admin\Appearance;
use Aquila\Admin\Backups;
use Aquila\Admin\Toolbar;
use Aquila\Admin\Workspace;
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || ( 'local' !== wp_get_environment_type() && 'true' !== getenv( 'IS_DDEV_PROJECT' ) ) ) {
	WP_CLI::error( 'Use an explicitly disposable local test site.' ); }
$checks  = 0;
$assert  = static function ( $test, $message ) use ( &$checks ) {
	if ( ! $test ) {
		throw new RuntimeException( esc_html( $message ) );
	}++$checks;
};
$before  = Backups::snapshot();
$history = get_option( Backups::OPTION, null );
$user    = get_current_user_id();
$admin   = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
	)
)[0];
wp_set_current_user( $admin->ID );
$meta        = Workspace::raw();
$meta_exists = metadata_exists( 'user', $admin->ID, Workspace::meta_key() );
try {
	foreach ( array( 'admin.css', 'settings.css', 'compat/jetpack.css', 'settings.js' ) as $asset ) {
		$assert( AQUILA_ADMIN_THEME_VERSION . '-' . substr( hash_file( 'sha256', dirname( AQUILA_ADMIN_THEME_FILE ) . '/assets/' . $asset ), 0, 12 ) === Plugin::asset_version( $asset ), 'Asset versions must follow contents, including files with identical release timestamps: ' . $asset );}
	foreach ( array( '../readme.txt', 'missing.css', array( 'admin.css' ) ) as $invalid ) {
		$assert( AQUILA_ADMIN_THEME_VERSION === Plugin::asset_version( $invalid ), 'Invalid or unavailable assets must fall back without warnings.' );}
	delete_option( 'aquilaCustomCss' );
	// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Convert PHP diagnostics into failures in this guarded regression test.
	set_error_handler(
		static function ( $level, $message ) {
			throw new RuntimeException( esc_html( $message ) );
		}
	);
	try {
		$missing_hash = Settings::hash( 'aquilaCustomCss' );
	} finally {
		restore_error_handler();}
	$assert( hash( 'sha256', maybe_serialize( array( null ) ) ) === $missing_hash, 'Absent option hash must accept null without PHP deprecations.' );
	update_option( 'aquilaCustomCss', array() );
	$assert( Settings::hash( 'aquilaCustomCss' ) !== $missing_hash, 'Missing and empty settings must have distinct stale-form hashes.' );
	$assert( '4.0.0' === AQUILA_ADMIN_THEME_VERSION, 'Release version must be 4.0.0.' );
	$assert( ! class_exists( 'lessc', false ), 'Aquila must not load the LESS compiler.' );
	$assert( ! function_exists( 'colour_scheme_css' ), 'Aquila must not load legacy colour globals.' );
	update_option(
		'aquilaAppearanceSettings',
		array(
			'login_title'   => 'Keep my heading',
			'login_message' => 'Keep my message',
		)
	);
	$assert( ! Settings::on( 'login_extra' ), 'Extra login copy must default to off for existing rows too.' );
	$assert( '<p>Native notice</p>' === Plugin::login_message( '<p>Native notice</p>' ), 'Disabling extra copy must preserve native notices exactly.' );
	$assert( '' === Plugin::login_message( array() ), 'Malformed login messages must not propagate.' );
	$assert( 'Keep my heading' === get_option( 'aquilaAppearanceSettings' )['login_title'], 'Toggling display must not erase stored copy.' );
	update_option(
		'aquilaAppearanceSettings',
		array(
			'login_extra'   => 1,
			'login_title'   => 'Hello <world>',
			'login_message' => 'Saved copy',
		)
	);
	$assert( false !== strpos( Plugin::login_message( 'native' ), 'Hello &lt;world&gt;' ), 'Enabled login copy must escape its heading.' );
	update_option( 'aquila_settings', array( 'aquila_chk_loginDisable' => 1 ) );
	$assert( 'native' === Plugin::login_message( 'native' ), 'Login opt-out must keep native message.' );
	$assert( 'https://native.example/' === Plugin::login_url( 'https://native.example/' ), 'Login opt-out must keep native URL.' );
	$assert( 'Native' === Plugin::login_title( 'Native' ), 'Login opt-out must keep native title.' );
	update_option( 'aquila_settings', array( 'aquila_chk_abLinks' => 1 ) );
	update_option(
		'aquilaColourSettings',
		array(
			'aquila_menu_text_colour'   => '#abcdef',
			'aquila_active_text_colour' => '#102030',
		)
	);
	$assert( '#102030' === Settings::get( 'aquilaColourSettings', 'aquila_button_icon_colour' ), 'Unspecified button icons must follow active text.' );
	$assert( '#abcdef' === Settings::get( 'aquilaColourSettings', 'aquila_menu_icon_colour' ), 'Unspecified sidebar icons must follow menu text.' );
	$assert( '#102030' === Settings::get( 'aquilaColourSettings', 'aquila_menu_icon_active_colour' ), 'Selected icons must follow active text.' );
	foreach ( Appearance::presets() as $palette ) {
		$assert( $palette['aquila_button_icon_colour'] === $palette['aquila_active_text_colour'], 'Presets must inherit the correct icon foreground.' );}
	foreach ( array( 'red', '</style><script>bad()</script>', array( 'bad' ), new stdClass() ) as $bad ) {
		$result = Settings::sanitize( 'aquilaColourSettings', array( 'aquila_active_text_colour' => $bad ) );
		$assert( '#102030' === $result['aquila_active_text_colour'], 'Invalid colours must preserve the old value.' );}
	$assert( is_wp_error( Settings::parse( array( 'checkbox', 0, 'checkbox' ), 'maybe' ) ), 'Malformed checkbox must fail validation.' );
	foreach ( array( 'javascript:alert(1)', 'data:image/png;base64,a' ) as $bad ) {
		$assert( is_wp_error( Settings::parse( array( 'url', '', 'url' ), $bad ) ), 'Unsafe logo destination must be rejected.' );}
	$assert( 'https://example.test/path?a=1' === Settings::parse( array( 'url', '', 'url' ), 'https://example.test/path?a=1' ), 'Valid logo destination must be retained.' );
	$assert( is_wp_error( Settings::parse( array( 'css', '', 'css' ), '</style><script>bad()</script>' ) ), 'CSS cannot escape the style element.' );
	$assert( is_wp_error( Settings::parse( array( 'css', '', 'css' ), str_repeat( 'a', 65537 ) ) ), 'CSS size must be bounded.' );
	$css = ".aq-card > h2 {\n border-width: 2px;\n}\n@media (width < 600px) { .aq-card {padding: 8px;} }";
	$assert( Settings::parse( array( 'css', '', 'css' ), $css ) === $css, 'Valid CSS must retain whitespace.' );
	update_option( 'aquilaLogoSettings', array( 'logo_destination' => 'none' ) );
	require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';
	$bar = new WP_Admin_Bar();
	$bar->add_node(
		array(
			'id'    => 'wp-logo',
			'title' => 'WordPress',
			'href'  => admin_url( 'about.php' ),
		)
	);
	Plugin::toolbar( $bar );
	$assert( ! $bar->get_node( 'wp-logo' )->href, 'No-link choice must remove About destination.' );
	update_option( 'aquilaLogoSettings', array( 'logo_destination' => 'dashboard' ) );
	Plugin::toolbar( $bar );
	$assert( admin_url() === $bar->get_node( 'wp-logo' )->href, 'Dashboard logo choice must work.' );
	update_option(
		'aquilaWorkspaceSettings',
		array(
			'toolbar_hidden' => array( 'fixture-action', 'my-account', 'recovery-mode', 'my-sites' ),
			'toolbar_more'   => array( 'new-content' ),
		)
	);
	$bar = new WP_Admin_Bar();
	foreach ( array( 'fixture-action', 'my-account', 'recovery-mode', 'my-sites', 'new-content' ) as $aquila_id ) {
		$bar->add_node(
			array(
				'id'    => $aquila_id,
				'title' => $aquila_id,
				'href'  => admin_url(),
			)
		);}
	$bar->add_node(
		array(
			'id'     => 'fixture-child',
			'parent' => 'fixture-action',
			'title'  => 'Child',
			'href'   => admin_url( 'tools.php' ),
		)
	);
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Set or restore the native WordPress global required by this isolated regression fixture.
	$GLOBALS['wp_admin_bar'] = $bar;
	Toolbar::personalize();
	$assert( ! $bar->get_node( 'fixture-action' ) && ! $bar->get_node( 'fixture-child' ), 'Hiding an optional root must remove its descendants.' );
	foreach ( array( 'my-account', 'recovery-mode', 'my-sites' ) as $aquila_id ) {
		$assert( (bool) $bar->get_node( $aquila_id ), 'Protected toolbar action cannot be hidden: ' . $aquila_id );}
	$assert( 'aquila-more' === $bar->get_node( 'new-content' )->parent, 'Core optional actions can be moved to More.' );
	$assert( admin_url() === $bar->get_node( 'new-content' )->href, 'Moving must preserve action URL.' );
	update_option( 'aquilaAppearanceSettings', array( 'footer_text' => 'Custom <footer>' ) );
	$assert( 'Custom &lt;footer&gt;' === Plugin::footer( 'Native' ), 'Custom footer must be escaped.' );
	update_option( 'aquila_settings', array( 'aquila_chk_hideFooter' => 1 ) );
	$assert( '' === Plugin::footer( 'Native' ), 'Legacy hide-footer preference must win.' );
	$assert( false === strpos( wp_json_encode( Backups::document() ), 'user_pass' ), 'Exports must not include passwords.' );
	$assert(
		is_wp_error(
			Backups::prepare_import(
				wp_json_encode(
					array(
						'format' => 'aquila-network-settings',
						'schema' => 1,
						'policy' => array(),
					)
				)
			)
		),
		'Site importer must reject network exports.'
	);
} finally {
	foreach ( $before as $group => $value ) {
		if ( null === $value ) {
			delete_option( $group );
		} else {
			update_option( $group, $value );}
	}
	if ( null === $history ) {
		delete_option( Backups::OPTION );
	} else {
		update_option( Backups::OPTION, $history );}
	if ( $meta_exists ) {
		update_user_meta( $admin->ID, Workspace::meta_key(), $meta );
	} else {
		delete_user_meta( $admin->ID, Workspace::meta_key() );}
	wp_set_current_user( $user );
}
WP_CLI::success( $checks . ' release, validation, login, palette and toolbar regressions passed.' );
