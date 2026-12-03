<?php
/**
 * State-changing regressions. Use only a local/disposable site with AQUILA_TEST_SITE=1.
 *
 * @package Aquila_Admin_Theme
 */

use Aquila\Admin\Settings;
use Aquila\Admin\Workspace;
use Aquila\Admin\Appearance;
use Aquila\Admin\Backups;
use Aquila\Admin\Compatibility;
use Aquila\Admin\Toolbar;
use Aquila\Admin\Analytics;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || ( 'local' !== wp_get_environment_type() && 'true' !== getenv( 'IS_DDEV_PROJECT' ) ) ) {
	WP_CLI::error( 'Use AQUILA_TEST_SITE=1 on a local test installation.' );
}
require_once ABSPATH . 'wp-includes/class-wp-admin-bar.php';
$checks          = 0;
$assert          = static function ( $condition, $message ) use ( &$checks ) {
	if ( ! $condition ) {
		throw new RuntimeException( esc_html( $message ) );
	} ++$checks;
};
$user            = get_current_user_id();
$screen_original = $GLOBALS['current_screen'] ?? null;
set_current_screen( 'dashboard' );
$admin = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
	)
)[0];
wp_set_current_user( $admin->ID );
$original   = Backups::snapshot();
$history    = get_option( Backups::OPTION, null );
$prefs      = array(
	'exists' => metadata_exists( 'user', $admin->ID, Workspace::meta_key() ),
	'value'  => Workspace::raw(),
);
$catalog    = get_transient( Toolbar::catalog_key() );
$bar_before = $GLOBALS['wp_admin_bar'] ?? null;
$trusted    = Closure::bind(
	static function ( $value ) {
		Backups::$writing = $value;
	},
	null,
	Backups::class
);
try {
	$assert( array() === Backups::prepare_import( wp_json_encode( Backups::document() ) ), 'Exporting and previewing the same effective settings must be a no-op.' );
	$assert( is_array( Backups::document()['settings']['aquilaColourSettings'] ), 'Exports must include effective defaults when raw rows are absent.' );
	$assert( Workspace::ids( array( 'ok-id', 'ok-id', array(), '<script>', 'https://x.test', 'legacy:node', new stdClass() ) ) === array( 'ok-id', 'legacy:node' ), 'IDs must be bounded and safe without accepting URLs or markup.' );
	$assert( count( Workspace::ids( array_map( 'strval', range( 1, 300 ) ) ) ) === 100, 'ID lists must be bounded.' );
	$saved = Workspace::sanitize(
		array(
			'mode'           => 'unknown',
			'font_size'      => new stdClass(),
			'density'        => array(),
			'toolbar_custom' => 'bad',
			'new_unsafe_key' => 'bad',
		),
		array(
			'mode'      => 'dark',
			'font_size' => 16,
			'extension' => array( 'keep' ),
		)
	);
	$assert( 'dark' === $saved['mode'] && 16 === $saved['font_size'] && array( 'keep' ) === $saved['extension'] && ! isset( $saved['new_unsafe_key'] ), 'Invalid preferences must preserve saved and extension values.' );
	$saved = Workspace::sanitize(
		array(
			'mode'           => 'system',
			'density'        => 'compact',
			'font_size'      => '18',
			'favourites'     => array(),
			'toolbar_custom' => '1',
		)
	);
	$assert( 'system' === $saved['mode'] && 'compact' === $saved['density'] && 18 === $saved['font_size'] && array() === $saved['favourites'], 'Valid personal choices must save explicitly, including empty lists.' );
	update_user_meta(
		$admin->ID,
		Workspace::meta_key(),
		array(
			'mode'      => 'dark',
			'font_size' => 18,
		)
	);
	$assert( 'brand' === Appearance::mode() && Settings::get( 'aquilaColourSettings', 'aquila_surface_colour' ) === Appearance::colour( 'aquila_surface_colour' ), 'Historical personal modes must use the single site palette.' );
	$assert( Backups::snapshot() === $original, 'Personal display choices must not rewrite site colours.' );
	$trusted( true );
	update_option( 'aquilaDarkColourSettings', array( 'aquila_surface_colour' => '#1f2937' ) );
	$trusted( false );
	$assert( Settings::get( 'aquilaColourSettings', 'aquila_surface_colour' ) === Appearance::colour( 'aquila_surface_colour' ), 'Historical dark settings must not override the single site palette.' );
	$assert( Settings::get( 'aquilaColourSettings', 'aquila_surface_colour' ) !== '#1f2937', 'Editing dark colours must not replace legacy branding colours.' );
	$trusted( true );
	if ( null === $original['aquilaDarkColourSettings'] ) {
		delete_option( 'aquilaDarkColourSettings' );
	} else {
		update_option( 'aquilaDarkColourSettings', $original['aquilaDarkColourSettings'] ); }
	$trusted( false );
	update_user_meta( $admin->ID, Workspace::meta_key(), array( 'mode' => 'system' ) );
	$assert( '' === Appearance::system_css( ':root' ), 'Historical device modes must not activate a second palette.' );
	$assert( '' === Appearance::system_css( ':root', false ), 'Login colours must not inherit a signed-in user’s personal system preference.' );
	$workspace = Settings::raw( 'aquilaWorkspaceSettings' );
	update_option( 'aquilaWorkspaceSettings', array_merge( $workspace, array( 'allow_personal' => 0 ) ) );
	$assert( 'inherit' === Workspace::get( 'mode' ), 'Site administrators must be able to enforce the shared appearance.' );
	update_option( 'aquilaWorkspaceSettings', array_merge( $workspace, array( 'allow_personal' => 1 ) ) );
	$assert( ! is_wp_error( Backups::capture( 'Fixture snapshot' ) ), 'A settings snapshot must be saved.' );
	$assert( count( Backups::history() ) >= 1, 'Automatic and explicit history must be available.' );
	$stored                      = Settings::raw( 'aquilaColourSettings' );
	$stored['extension_fixture'] = array( 'keep' => 'opaque' );
	$trusted( true );
	update_option( 'aquilaColourSettings', $stored );
	$trusted( false );
	$import_colour = '#123456' === Settings::get( 'aquilaColourSettings', 'aquila_primary_colour' ) ? '#654321' : '#123456';
	$payload       = array(
		'format'   => 'aquila-settings',
		'schema'   => 1,
		'settings' => array(
			'aquilaColourSettings'       => array(
				'aquila_primary_colour' => $import_colour,
				'unrecognised'          => 'do not import',
			),
			'aquila_admin_theme_profile' => 'legacy',
			'arbitrary_option'           => array( 'ignored' ),
		),
	);
	$changes       = Backups::prepare_import( wp_json_encode( $payload ) );
	$assert( ! is_wp_error( $changes ) && $import_colour === $changes['aquilaColourSettings']['aquila_primary_colour'], 'Import must validate known fields.' );
	$assert( array( 'keep' => 'opaque' ) === $changes['aquilaColourSettings']['extension_fixture'] && ! isset( $changes['aquilaColourSettings']['unrecognised'] ), 'Imports must preserve local extension keys without accepting unrecognised incoming keys.' );
	$assert( ! isset( $changes['aquila_admin_theme_profile'], $changes['arbitrary_option'] ), 'Imports must not change the defaults profile or arbitrary options.' );
	foreach ( array( '{}', '[1]', 'null', str_repeat( 'x', 262145 ), '{invalid' ) as $invalid ) {
		$assert( is_wp_error( Backups::prepare_import( $invalid ) ), 'Malformed, unknown and oversized documents must fail safely.' );
	}
	foreach ( array( array( 'aquilaColourSettings' => array( 'aquila_primary_colour' => 'red;}body{display:none}' ) ), array( 'aquilaAppearanceSettings' => array( 'menu_width' => array() ) ), array( 'aquilaAppearanceSettings' => array( 'enabled' => 'junk' ) ), array( 'aquilaWorkspaceSettings' => array( 'default_density' => 'unknown' ) ), array( 'aquilaWorkspaceSettings' => array( 'toolbar_pins' => array( '<script>' ) ) ) ) as $invalid ) {
		$assert(
			is_wp_error(
				Backups::prepare_import(
					wp_json_encode(
						array(
							'format'   => 'aquila-settings',
							'schema'   => 1,
							'settings' => $invalid,
						)
					)
				)
			),
			'Invalid import fields must reject the whole operation.'
		);
	}
	$assert( true === Backups::apply( $changes, 'Fixture import' ), 'Validated changes must apply.' );
	$assert( Settings::get( 'aquilaColourSettings', 'aquila_primary_colour' ) === $import_colour, 'Imported values must be stored.' );
	$assert( 'opaque' === Settings::raw( 'aquilaColourSettings' )['extension_fixture']['keep'], 'Applying a document must retain opaque keys.' );
	for ( $i = 0; $i < 12; ++$i ) {
		Backups::capture( 'Bounded fixture ' . $i ); }
	$assert( 10 === count( Backups::history() ), 'History must be bounded to ten entries.' );
	$assert( true === Backups::apply( $original, 'Fixture restoration' ), 'Restoration must support missing rows as well as saved arrays.' );
	$assert( Backups::snapshot() === $original, 'A restore must recover original raw values, including row absence and extension keys.' );
	$throwing_hook = static function () {
		throw new TypeError( 'Fixture settings hook failure.' );
	};
	add_filter( 'pre_update_option_aquilaLogoSettings', $throwing_hook );
	try {
		$result = Backups::apply(
			array(
				'aquilaAppearanceSettings' => array( 'menu_width' => 221 ),
				'aquilaLogoSettings'       => array( 'aquila_new_logo' => home_url( '/fixture.png' ) ),
			),
			'Fixture failed import'
		);
		$assert( is_wp_error( $result ), 'Storage-hook exceptions must become a controlled settings error.' );
		$assert( Backups::snapshot() === $original, 'A failed multi-section save must roll back sections already written.' );
	} finally {
		remove_filter( 'pre_update_option_aquilaLogoSettings', $throwing_hook ); }
	wp_set_current_user( 0 );
	$assert( is_wp_error( Backups::apply( array(), 'Forbidden' ) ), 'Settings services must reject users without manage_options.' );
	wp_set_current_user( $admin->ID );
	$assert(
		! Compatibility::action_allowed(
			array(
				'label'      => 'Bad',
				'url'        => 'https://external.invalid/wp-admin/',
				'capability' => 'read',
			)
		),
		'Action integrations must not introduce arbitrary external links.'
	);
	$assert(
		! Compatibility::action_allowed(
			array(
				'label'      => 'Bad',
				'url'        => array(),
				'capability' => 'read',
			)
		),
		'Malformed action integrations must fail safely.'
	);
	$assert(
		! Compatibility::action_allowed(
			array(
				'label'      => 'Bad icon',
				'url'        => admin_url(),
				'capability' => 'read',
				'icon'       => array(),
			)
		),
		'Malformed optional integration metadata must fail safely.'
	);
	$bar = new WP_Admin_Bar();
	$bar->add_node(
		array(
			'id'    => 'aquila-more',
			'title' => 'More',
		)
	);
	$bar->add_node(
		array(
			'id'     => 'allowed',
			'title'  => 'Allowed',
			'parent' => 'aquila-more',
			'href'   => admin_url(),
		)
	);
	$bar->add_node(
		array(
			'id'     => 'orphan',
			'title'  => 'Orphan',
			'parent' => 'missing-parent',
		)
	);
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Set or restore the native WordPress global required by this isolated regression fixture.
	$GLOBALS['wp_admin_bar'] = $bar;
	Toolbar::personalize();
	$assert( isset( Toolbar::catalog()['allowed'] ) && ! isset( Toolbar::catalog()['orphan'] ), 'Toolbar catalogues must not include inaccessible orphan nodes.' );
	$assert( ! $bar->get_node( 'orphan' )->parent || 'missing-parent' === $bar->get_node( 'orphan' )->parent, 'Personalisation must not resurrect hidden parents.' );
	$provider = static function ( $items ) {
		$items['throws'] = array(
			'label'      => 'Provider fixture',
			'url'        => admin_url(),
			'capability' => 'read',
			'callback'   => static function () {
					throw new TypeError( 'Fixture provider failure.' );
			},
		);
		return $items;
	};
	add_filter( 'aquila_analytics_providers', $provider );
	$read_provider = static function () {
		return array( 'analytics_provider' => 'throws' );
	};
	add_filter( 'pre_option_aquilaWorkspaceSettings', $read_provider );
	ob_start();
	Analytics::render();
	$html = ob_get_clean();
	$assert( false !== strpos( $html, 'Provider fixture' ) && false !== strpos( $html, 'verified statistics' ), 'Analytics provider failures must retain a labelled report link.' );
	remove_filter( 'pre_option_aquilaWorkspaceSettings', $read_provider );
	remove_filter( 'aquila_analytics_providers', $provider );
	$assert( is_callable( array( '\\EditorMenuWidgetAccess\\RolePolicy', 'hides_menu' ) ) || ! class_exists( '\\EditorMenuWidgetAccess\\RolePolicy' ), 'Optional policy integration must use its public API when present.' );
} finally {
	$trusted( true );
	foreach ( $original as $group => $value ) {
		if ( null === $value ) {
			delete_option( $group );
		} else {
			update_option( $group, $value ); }
	}
	if ( null === $history ) {
		delete_option( Backups::OPTION );
	} else {
		update_option( Backups::OPTION, $history, false ); }
	if ( $prefs['exists'] ) {
		update_user_meta( $admin->ID, Workspace::meta_key(), $prefs['value'] );
	} else {
		delete_user_meta( $admin->ID, Workspace::meta_key() ); }
	if ( false === $catalog ) {
		delete_transient( Toolbar::catalog_key() );
	} else {
		set_transient( Toolbar::catalog_key(), $catalog, HOUR_IN_SECONDS ); }
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Set or restore the native WordPress global required by this isolated regression fixture.
	$GLOBALS['wp_admin_bar'] = $bar_before;
	$trusted( false );
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Set or restore the native WordPress global required by this isolated regression fixture.
	$GLOBALS['current_screen'] = $screen_original;
	wp_set_current_user( $user );
}
WP_CLI::success( $checks . ' workspace, import, backup, preference and integration checks passed; original state restored.' );
