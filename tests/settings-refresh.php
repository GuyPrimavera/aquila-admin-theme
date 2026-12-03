<?php
/**
 * Regression coverage for the single-palette settings UI and backed-up factory reset.
 *
 * @package Aquila_Admin_Theme
 */

use Aquila\Admin\Appearance;
use Aquila\Admin\Backups;
use Aquila\Admin\Plugin;
use Aquila\Admin\Settings;
use Aquila\Admin\Toolbar;
use Aquila\Admin\Workspace;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Use AQUILA_TEST_SITE=1 on a disposable local site.' );
}
require_once ABSPATH . 'wp-includes/class-wp-admin-bar.php';
$admin = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
	)
)[0];
wp_set_current_user( $admin->ID );
$original     = Backups::snapshot();
$history      = get_option( Backups::OPTION, null );
$prefs        = Workspace::raw();
$checks       = 0;
$assert       = static function ( $ok, $message ) use ( &$checks ) {
	if ( ! $ok ) {
		throw new RuntimeException( esc_html( $message ) ); }
	++$checks;
};
$block_backup = static function ( $next, $old ) {
	return $old;
};
$block_write  = static function ( $option ) {
	if ( 'aquilaColourSettings' === $option ) {
		throw new RuntimeException( esc_html( 'Simulated storage failure.' ) );
	}
};
try {
	$schema = Settings::schema();
	$assert( ! isset( $schema['aquilaDarkColourSettings'] ) && ! isset( $schema['aquilaWorkspaceSettings']['default_mode'] ) && ! isset( $schema['aquilaWorkspaceSettings']['toolbar_order'] ) && ! isset( $schema['aquilaAppearanceSettings']['radius'] ) && ! isset( $schema['aquilaAppearanceSettings']['show_brand'] ), 'Removed settings must not be registered or imported.' );
	$legacy_import = Backups::prepare_import(
		wp_json_encode(
			array(
				'format'   => 'aquila-settings',
				'schema'   => 1,
				'settings' => array( 'aquilaAppearanceSettings' => array( 'full_color' => 0 ) ),
			)
		)
	);
	$assert( ! is_wp_error( $legacy_import ) && 0 === $legacy_import['aquilaColourSettings']['full_color'], 'Older exports must import the page-colour choice into its new group.' );
	foreach ( array_keys( Settings::tabs() ) as $aquila_tab ) {
		$assert( 'darkcolours' !== $aquila_tab, 'Dark colours must not have a tab.' ); }
	update_option(
		'aquilaAppearanceSettings',
		array(
			'brand_name' => '',
			'show_brand' => 0,
			'radius'     => 24,
		)
	);
	$assert( get_bloginfo( 'name' ) === Settings::on( 'brand_name' ), 'A blank brand name must use the current site name.' );
	$assert( false !== strpos( Plugin::variables(), '--aq-radius:14px;' ), 'The fixed radius must ignore old saved values.' );
	ob_start();
	Plugin::brand();
	$brand = ob_get_clean();
	$assert( false !== strpos( $brand, 'aq-brand' ), 'Branding must render even if previously hidden.' );
	update_option( 'aquilaColourSettings', array( 'aquila_primary_colour' => '#123456' ) );
	update_option( 'aquilaDarkColourSettings', array( 'aquila_primary_colour' => '#abcdef' ) );
	update_option(
		'aquilaWorkspaceSettings',
		array(
			'default_mode'  => 'system',
			'toolbar_order' => array( 'updates' ),
		)
	);
	update_user_meta( $admin->ID, Workspace::meta_key(), array( 'mode' => 'dark' ) );
	$assert( '#123456' === Appearance::colour( 'aquila_primary_colour' ) && '' === Appearance::system_css( ':root' ), 'Old personal, site and device modes must not replace the single palette.' );
	$assert( array() === Toolbar::choice( 'toolbar_order' ), 'The removed default shortcut order must have no effect.' );
	$bar = new WP_Admin_Bar();
	$bar->add_node(
		array(
			'id'    => 'wp-logo',
			'title' => 'WordPress',
		)
	);
	Plugin::settings_link( $bar );
	$assert( 'wp-logo' === $bar->get_node( 'aquila-settings' )->parent, 'The settings shortcut must be under the WordPress logo.' );
	$bar->add_node(
		array(
			'id'     => 'wp-logo-external',
			'parent' => 'wp-logo',
			'group'  => true,
		)
	);
	$bar->add_node(
		array(
			'id'     => 'test-link',
			'parent' => 'wp-logo-external',
			'href'   => 'https://example.test/help',
			'meta'   => array( 'target' => '_blank' ),
		)
	);
	Plugin::relocate_brand_menu( $bar );
	$assert( ! $bar->get_node( 'wp-logo' ) && 'aquila-brand-menu-source' === $bar->get_node( 'aquila-settings' )->parent, 'The WordPress menu must move out of the admin toolbar.' );
	$assert( 'aquila-brand-menu-source' === $bar->get_node( 'wp-logo-external' )->parent && 'wp-logo-external' === $bar->get_node( 'test-link' )->parent && '_blank' === $bar->get_node( 'test-link' )->meta['target'], 'Moving the menu must preserve nested links and metadata.' );
	Plugin::relocate_brand_menu( $bar );
	$assert( $bar->get_node( 'test-link' ), 'Repeated finalization must preserve the menu.' );
	wp_set_current_user( 0 );
	$unauthorized = new WP_Admin_Bar();
	$unauthorized->add_node( array( 'id' => 'wp-logo' ) );
	Plugin::settings_link( $unauthorized );
	$assert( ! $unauthorized->get_node( 'aquila-settings' ) && is_wp_error( Backups::reset_all() ), 'Non-administrators must not see the shortcut or reset settings.' );
	wp_set_current_user( $admin->ID );
	update_option( 'aquilaCustomCss', array( 'admin' => '.custom { color: red; }' ) );
	update_option(
		'aquilaLogoSettings',
		array(
			'aquila_new_logo' => 'https://example.test/logo.png',
			'extension'       => array( 'original' ),
		)
	);
	update_option( 'aquilaAdminbarSettings', array( 'legacy' => 1 ) );
	update_option( 'aquila_admin_theme_profile', 'legacy' );
	$before = Backups::snapshot();
	add_filter( 'pre_update_option_' . Backups::OPTION, $block_backup, 10, 2 );
	$assert( is_wp_error( Backups::reset_all() ) && Settings::values_equal( $before, Backups::snapshot() ), 'A failed backup must prevent every reset write.' );
	remove_filter( 'pre_update_option_' . Backups::OPTION, $block_backup );
	add_action( 'delete_option', $block_write );
	$assert( is_wp_error( Backups::reset_all() ) && Settings::values_equal( $before, Backups::snapshot() ), 'A failed settings write must roll back earlier reset writes.' );
	remove_action( 'delete_option', $block_write );
	$assert( true === Backups::reset_all(), 'The factory reset must succeed after its backup.' );
	$entry = Backups::history()[0];
	$assert( Settings::values_equal( $before, $entry['settings'] ), 'The pre-reset backup must include every original setting, legacy group and custom CSS.' );
	foreach ( Backups::groups() as $group ) {
		$expected = 'aquila_admin_theme_profile' === $group ? 'modern' : null;
		$assert( Settings::values_equal( $expected, get_option( $group, null ) ), 'Factory settings were not restored: ' . $group );
	}
	$assert( get_bloginfo( 'name' ) === Settings::on( 'brand_name' ), 'Factory branding must use the site name.' );
	$assert( Settings::on( 'full_color' ), 'Factory reset must enable custom page colours.' );
	$assert( '#6545ff' === Appearance::colour( 'aquila_primary_colour' ), 'Factory reset must restore the default palette.' );
	$assert( true === Backups::apply( $entry['settings'], 'Test restore' ) && Settings::values_equal( $before, Backups::snapshot() ), 'The full reset backup must be restorable.' );
	$assert( ! isset( Backups::document()['settings']['aquilaDarkColourSettings'] ), 'Exports must only offer one active palette.' );
	WP_CLI::success( $checks . ' settings/reset checks passed.' );
} finally {
	remove_filter( 'pre_update_option_' . Backups::OPTION, $block_backup );
	remove_action( 'delete_option', $block_write );
	Backups::apply( $original, 'Restore test state' );
	if ( null === $history ) {
		delete_option( Backups::OPTION );
	} else {
		update_option( Backups::OPTION, $history ); }
	update_user_meta( $admin->ID, Workspace::meta_key(), $prefs );
}
