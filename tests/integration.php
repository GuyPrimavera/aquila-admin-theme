<?php
/**
 * Run with: ddev wp eval-file wp-content/plugins/aquila-admin-theme/tests/integration.php
 *
 * @package Aquila_Admin_Theme
 */

use Aquila\Admin\Settings;
use Aquila\Admin\Plugin;
use Aquila\Admin\Dashboard;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

$checks        = 0;
$assert        = static function ( $condition, $message ) use ( &$checks ) {
	if ( ! $condition ) {
		throw new RuntimeException( esc_html( $message ) );
	}
	++$checks;
};
$fixtures      = array(
	'aquila_admin_theme_profile' => 'legacy',
	'aquila_settings'            => array(
		'aquila_chk_pluginSupport'  => '1',
		'aquila_chk_dashBoxes'      => 0,
		'aquila_chk_postBlog'       => 1,
		'aquila_chk_hideFooter'     => '1',
		'aquila_chk_showNag'        => 0,
		'aquila_chk_abLinks'        => 1,
		'aquila_chk_abVisible'      => 0,
		'aquila_chk_abLogoMenuHide' => 1,
		'aquila_chk_loginDisable'   => '1',
		'extension_key'             => array( 'keep' => 'untouched' ),
	),
	'aquilaColourSettings'       => array(
		'aquila_primary_colour'    => '#123456',
		'aquila_secondary_colour'  => '#abcdef',
		'aquila_link_text_colour'  => '#abc',
		'aquila_menu_back_colour'  => '#234567',
		'aquila_menu_text_colour'  => '#fedcba',
		'aquila_background_colour' => '#111111',
		'aquila_text_colour'       => '#eeeeee',
		'future_colour'            => '#678901',
	),
	'aquilaLogoSettings'         => array(
		'aquila_new_logo'     => 'https://example.test/logo.png',
		'aquila_new_logo_sqr' => 'https://example.test/compact.png',
		'future_logo'         => 'retain',
	),
	'aquilaAdminbarSettings'     => array( 'legacy_key' => 'retain' ),
	'aquilaAppearanceSettings'   => array(
		'enabled'   => 1,
		'dashboard' => 1,
	),
);
$filters       = array();
$original_user = wp_get_current_user();
$groups        = array_keys( $fixtures );
$before        = array();
foreach ( $groups as $group ) {
	$before[ $group ]  = get_option( $group, false );
	$filters[ $group ] = static function () use ( &$fixtures, $group ) {
		return $fixtures[ $group ];
	};
	add_filter( 'pre_option_' . $group, $filters[ $group ] );
}
try {
	foreach ( $fixtures['aquila_settings'] as $key => $value ) {
		if ( 0 === strpos( $key, 'aquila_chk_' ) ) {
			$assert( Settings::get( 'aquila_settings', $key ) === (bool) $value, 'Legacy checkbox changed: ' . $key );
		}
	}
	foreach ( $fixtures['aquilaColourSettings'] as $key => $value ) {
		$assert( Settings::get( 'aquilaColourSettings', $key ) === $value, 'Legacy colour changed: ' . $key );
	}
	foreach ( $fixtures['aquilaLogoSettings'] as $key => $value ) {
		$assert( Settings::get( 'aquilaLogoSettings', $key ) === $value, 'Legacy logo changed: ' . $key );
	}
	$assert( false !== strpos( Plugin::variables(), '--aq-radius:14px;' ), 'New settings must use defaults without writing legacy options.' );
	$saved = Settings::sanitize( 'aquila_settings', array( 'aquila_chk_dashBoxes' => '1' ) );
	$assert( 1 === $saved['aquila_chk_dashBoxes'], 'Checked option not saved.' );
	$assert( $saved['extension_key'] === $fixtures['aquila_settings']['extension_key'], 'Unknown saved settings were lost.' );
	$assert( '1' === $saved['aquila_chk_pluginSupport'], 'Partial saves lost unrelated settings.' );
	$saved = Settings::sanitize( 'aquila_settings', array( 'aquila_chk_pluginSupport' => '0' ) );
	$assert( 0 === $saved['aquila_chk_pluginSupport'], 'Unchecked options must save explicitly.' );
	$saved = Settings::sanitize(
		'aquilaColourSettings',
		array(
			'aquila_primary_colour'   => '#445566',
			'aquila_secondary_colour' => 'red;}body{display:none}',
		)
	);
	$assert( '#445566' === $saved['aquila_primary_colour'], 'Valid colour was not saved.' );
	$assert( '#abcdef' === $saved['aquila_secondary_colour'], 'Invalid colour destroyed the old value.' );
	$assert( '#678901' === $saved['future_colour'], 'Unrecognised saved colours were lost.' );
	$assert( Settings::sanitize( 'aquilaLogoSettings', null ) === $fixtures['aquilaLogoSettings'], 'Invalid submissions must preserve saved settings.' );
	$saved = Settings::sanitize( 'aquilaLogoSettings', array( 'aquila_new_logo' => 'javascript:alert(1)' ) );
	$assert( $saved['aquila_new_logo'] === $fixtures['aquilaLogoSettings']['aquila_new_logo'], 'Invalid logo must preserve the previous value.' );
	$saved = Settings::sanitize( 'aquilaLogoSettings', array( 'aquila_new_logo' => '' ) );
	$assert( '' === $saved['aquila_new_logo'] && $saved['aquila_new_logo_sqr'] === $fixtures['aquilaLogoSettings']['aquila_new_logo_sqr'], 'Removing a logo must leave the compact logo intact.' );
	$saved = Settings::sanitize(
		'aquilaAppearanceSettings',
		array(
			'menu_width'    => 900,
			'radius'        => -20,
			'welcome_title' => '<script>bad</script>Hello',
		)
	);
	$assert( 300 === $saved['menu_width'] && ! isset( $saved['radius'] ), 'Layout values must be bounded.' );
	$assert( false === strpos( $saved['welcome_title'], '<' ), 'Headings must be plain text.' );
	$fixtures['aquilaColourSettings']['aquila_primary_colour'] = array( 'malformed' );
	$assert( '#6545ff' === Settings::get( 'aquilaColourSettings', 'aquila_primary_colour' ), 'Malformed old colours must render safely.' );
	$assert( false === strpos( Plugin::variables(), '<' ), 'Generated CSS contains markup.' );
	$fixtures['aquila_settings'] = array();
	$assert( ! Plugin::legacy( 'postBlog' ), 'Missing legacy checkboxes must keep their old false default.' );
	$fixtures['aquila_admin_theme_profile'] = 'modern';
	$assert( Plugin::legacy( 'postBlog' ), 'Fresh install defaults must remain modern.' );
	$fixtures['aquilaColourSettings'] = array( 'aquila_primary_colour' => '#224466' );
	$assert( Plugin::legacy( 'postBlog' ), 'Saving colours must not change unrelated fresh-install defaults.' );
	$fixtures['aquila_admin_theme_profile'] = 'legacy';

	// Malformed historic settings must never trigger PHP casts or overwrite other fields.
	$fixtures['aquilaAppearanceSettings']['menu_width'] = new stdClass();
	$fixtures['aquilaAppearanceSettings']['radius']     = array( 20 );
	$assert( Settings::on( 'menu_width' ) === 232, 'Object-valued layout settings must fall back safely.' );
	$assert( false !== strpos( Plugin::variables(), '--aq-radius:14px;' ), 'Array-valued layout settings must fall back safely.' );
	$fixtures['aquilaAppearanceSettings']['menu_width'] = '1e9999';
	$assert( Settings::on( 'menu_width' ) === 232, 'Non-finite layout values must use the default.' );
	$fixtures['aquilaAppearanceSettings']['menu_width'] = 250;
	$saved = Settings::sanitize(
		'aquilaAppearanceSettings',
		array(
			'menu_width' => 'not-a-number',
			'radius'     => '1e9999',
		)
	);
	$assert( 250 === $saved['menu_width'], 'Invalid numeric input must retain the saved value.' );
	$assert( array( 20 ) === $saved['radius'], 'Invalid numeric input must not overwrite an existing original.' );
	$fixtures['aquilaAppearanceSettings']['enabled'] = '1junk';
	$assert( ! Settings::on( 'enabled' ), 'Malformed boolean settings must not be coerced to enabled.' );
	$fixtures['aquilaAppearanceSettings']['enabled'] = 1;
	$assert( Settings::sanitize( 'aquila_unknown_group', array( 'unexpected' => 1 ) ) === array(), 'Unknown setting groups must fail safely.' );
	$saved = Settings::sanitize( 'aquila_settings', array( 'unexpected_key' => 'unsafe' ) );
	$assert( ! isset( $saved['unexpected_key'] ), 'Unknown submitted keys must not be accepted.' );
	$fixtures['aquilaColourSettings']['aquila_primary_colour'] = '#abc';
	$assert( false !== strpos( Plugin::variables(), '--aq-primary-rgb:170,187,204;' ), 'Short hex colours must expand correctly for component controls.' );
	$validate_cache = Closure::bind(
		static function ( $value ) {
			return Dashboard::valid_commerce_data( $value );
		},
		null,
		Dashboard::class
	);
	foreach ( array(
		false,
		null,
		array(),
		array( 'orders' => new stdClass() ),
		array(
			'orders'   => 1,
			'revenue'  => INF,
			'currency' => 'GBP',
			'complete' => true,
		),
		array(
			'orders'   => -1,
			'revenue'  => 0,
			'currency' => 'GBP',
			'complete' => true,
		),
	) as $bad_cache ) {
		$assert( ! $validate_cache( $bad_cache ), 'Malformed WooCommerce caches must be ignored.' );
	}
	$assert(
		$validate_cache(
			array(
				'orders'   => 0,
				'revenue'  => 0.0,
				'currency' => 'GBP',
				'complete' => true,
			)
		),
		'An empty valid store summary must remain cacheable.'
	);
	$assert(
		$validate_cache(
			array(
				'orders'   => 1,
				'revenue'  => 1.5,
				'currency' => 'USDT',
				'complete' => true,
			)
		),
		'Custom currency codes must remain cacheable.'
	);

	$fixtures['aquilaAppearanceSettings']['brand_name'] = '';
	$assert( Settings::on( 'brand_name' ) === get_bloginfo( 'name' ), 'Blank brand names must keep an accessible fallback.' );
	$fixtures['aquilaAppearanceSettings']['login_title']   = '';
	$fixtures['aquilaAppearanceSettings']['login_message'] = '';
	$assert( false === strpos( Plugin::login_message( '' ), '<h2>' ), 'Blank login headings must not render empty headings.' );
	$assert( false !== strpos( Plugin::login_message( '<p>Native message</p>' ), '<p>Native message</p>' ), 'Native login messages must be preserved.' );
	$assert( is_string( Plugin::login_message( array() ) ), 'Malformed third-party login messages must fail safely.' );

	// Toolbar grouping must preserve links, nested actions, secondary menus and late nodes.
	require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';
	$bar = new WP_Admin_Bar();
	$bar->add_node(
		array(
			'id'    => 'site-name',
			'title' => 'Site',
			'href'  => home_url( '/' ),
		)
	);
	$bar->add_node(
		array(
			'id'    => 'sample-plugin',
			'title' => 'Plugin',
			'href'  => admin_url( 'admin.php?page=sample' ),
		)
	);
	$bar->add_node(
		array(
			'id'     => 'sample-child',
			'title'  => 'Child',
			'parent' => 'sample-plugin',
			'href'   => admin_url( 'admin.php?page=sample-child' ),
		)
	);
	$bar->add_node(
		array(
			'id'     => 'my-account',
			'title'  => 'Account',
			'parent' => 'top-secondary',
		)
	);
	$group_toolbar = Closure::bind(
		static function ( $toolbar ) {
			Plugin::group_toolbar_links( $toolbar );
		},
		null,
		Plugin::class
	);
	$group_toolbar( $bar );
	$assert( 'aquila-more' === $bar->get_node( 'sample-plugin' )->parent, 'Plugin toolbar actions must be grouped to avoid wrapping.' );
	$assert( 'sample-plugin' === $bar->get_node( 'sample-child' )->parent, 'Nested plugin actions must retain their parent.' );
	$assert( admin_url( 'admin.php?page=sample' ) === $bar->get_node( 'sample-plugin' )->href, 'Grouping must preserve original action URLs.' );
	$assert( ! $bar->get_node( 'site-name' )->parent, 'Core site navigation must stay at the top level.' );
	$assert( 'top-secondary' === $bar->get_node( 'my-account' )->parent, 'Grouping must preserve the account menu.' );
	$group_toolbar( $bar );
	$assert( 'aquila-more' === $bar->get_node( 'sample-plugin' )->parent, 'Grouping must be idempotent.' );
	$bar->add_node(
		array(
			'id'    => 'late-plugin',
			'title' => 'Late plugin',
		)
	);
	$group_toolbar( $bar );
	$assert( 'aquila-more' === $bar->get_node( 'late-plugin' )->parent, 'Late-added toolbar nodes must also be grouped.' );
	$filter_toolbar                                    = Closure::bind(
		static function ( $value ) {
			Plugin::filter_toolbar_links( $value );
		},
		null,
		Plugin::class
	);
	$fixtures['aquila_settings']['aquila_chk_abLinks'] = 0;
	$bar->add_node(
		array(
			'id'    => 'hidden-late-plugin',
			'title' => 'Hidden late plugin',
		)
	);
	$filter_toolbar( $bar );
	$assert( ! $bar->get_node( 'hidden-late-plugin' ), 'The saved visibility preference must also hide late plugin nodes.' );
	$assert( $bar->get_node( 'site-name' ) && $bar->get_node( 'my-account' ), 'Visibility preferences must retain native site and account navigation.' );
	$fixtures['aquila_settings']['aquila_chk_abLinks'] = 1;
	$bar->add_node(
		array(
			'id'    => 'visible-late-plugin',
			'title' => 'Visible late plugin',
		)
	);
	$filter_toolbar( $bar );
	$assert( $bar->get_node( 'visible-late-plugin' ), 'Keeping all links must retain late plugin nodes.' );

	// Render real hooks with an Editor capability set, without modifying an account.
	$editor          = new WP_User();
	$editor->ID      = 2;
	$editor->roles   = array( 'editor' );
	$editor->allcaps = get_role( 'editor' )->capabilities;
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Set or restore the native WordPress global required by this isolated regression fixture.
	$GLOBALS['current_user'] = $editor;
	set_current_screen( 'dashboard' );
	ob_start();
	Dashboard::render();
	$html = ob_get_clean();
	ob_start();
	Dashboard::actions();
	$html .= ob_get_clean();
	$assert( false === strpos( $html, 'plugin-install.php' ), 'Editors must not see plugin installation actions.' );
	$assert( false === strpos( $html, 'update-core.php' ), 'Editors must not see update actions.' );
	$assert( false === strpos( $html, 'analytics/overview' ), 'Editors must not see store revenue.' );
	$assert( false === strpos( $html, 'users.php' ), 'Editors must not see user totals.' );
	$assert( false !== strpos( $html, 'post-new.php' ), 'Editors must see content actions.' );
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Set or restore the native WordPress global required by this isolated regression fixture.
	$GLOBALS['current_user']                           = $original_user;
	$fixtures['aquilaAppearanceSettings']['dashboard'] = 0;
	ob_start();
	Dashboard::render();
	$html = ob_get_clean();
	$assert( '' === $html, 'Disabling the overview must stop rendering it.' );
} finally {
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Set or restore the native WordPress global required by this isolated regression fixture.
	$GLOBALS['current_user'] = $original_user;
	foreach ( $filters as $group => $callback ) {
		remove_filter( 'pre_option_' . $group, $callback );
	}
}
foreach ( $before as $group => $value ) {
	$assert( get_option( $group, false ) === $value, 'Tests or upgrade readers rewrote option ' . $group );
}
WP_CLI::success( $checks . ' upgrade, validation, permission and rendering checks passed. No saved Aquila settings were changed.' );
