<?php
/**
 * Historical GitHub issue regressions. Run only on a disposable local WordPress site.
 *
 * @package Aquila_Admin_Theme
 */

use Aquila\Admin\Plugin;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Use a disposable local test site.' );
}

$checks = 0;
$assert = static function ( $condition, $message ) use ( &$checks ) {
	if ( ! $condition ) {
		throw new RuntimeException( esc_html( $message ) );
	}
	++$checks;
};

// #20: a fresh or partially populated install must never read an unset logo global.
$had_global     = array_key_exists( 'aquilaHideLogoMenu', $GLOBALS );
$old_global     = $had_global ? $GLOBALS['aquilaHideLogoMenu'] : null;
$old_user       = get_current_user_id();
$admin          = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
	)
)[0];
$profile        = get_option( 'aquila_admin_theme_profile', false );
$aquila_pagenow = $GLOBALS['pagenow'] ?? null;
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preserve the raw action fixture for restoration after the guarded CLI regression.
$had_action = array_key_exists( 'action', $_REQUEST );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Preserve the raw action fixture for restoration after the guarded CLI regression.
$old_action = $had_action ? $_REQUEST['action'] : null;

$empty_legacy   = static function () {
	return array();
};
$modern_profile = static function () {
	return 'modern';
};
$enabled        = static function () {
	return array( 'enabled' => 1 );
};

try {
	unset( $GLOBALS['aquilaHideLogoMenu'] );
	wp_set_current_user( $admin->ID );
	add_filter( 'pre_option_aquila_settings', $empty_legacy );
	add_filter( 'pre_option_aquila_admin_theme_profile', $modern_profile );
	add_filter( 'pre_option_aquilaAppearanceSettings', $enabled );
	// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Convert PHP diagnostics into failures in this guarded regression test.
	set_error_handler(
		static function ( $level, $message ) {
			throw new RuntimeException( esc_html( $message ), (int) $level );
		}
	);
	try {
		$assert( ! Plugin::legacy( 'abLogoMenuHide' ), 'Absent legacy logo preference must default to false.' );
		$assert( ! array_key_exists( 'aquilaHideLogoMenu', $GLOBALS ), 'Reading defaults must not create a logo global.' );

		// Block editor meta box saves can reach adminmenu without WordPress loading the toolbar class.
		$assert( Plugin::active() && ! class_exists( 'WP_Admin_Bar', false ), 'The branding regression requires active Aquila styling and an unloaded toolbar class.' );
		ob_start();
		try {
			Plugin::brand();
			$assert( '' === ob_get_contents(), 'Sidebar branding must be skipped when WordPress has not loaded the toolbar class.' );
		} finally {
			ob_end_clean();
		}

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
		$assert( (bool) $bar->get_node( 'wp-logo' ), 'Toolbar must render when legacy options are absent.' );
		$assert( ! array_key_exists( 'aquilaHideLogoMenu', $GLOBALS ), 'Toolbar must not read or create a logo global.' );
	} finally {
		restore_error_handler();
		remove_filter( 'pre_option_aquila_settings', $empty_legacy );
		remove_filter( 'pre_option_aquila_admin_theme_profile', $modern_profile );
		remove_filter( 'pre_option_aquilaAppearanceSettings', $enabled );
	}

	$legacy_file = realpath( dirname( AQUILA_ADMIN_THEME_FILE ) . '/admin/adminBar/admin-bar-links.php' );
	$assert( ! $legacy_file || ! in_array( $legacy_file, get_included_files(), true ), 'Current runtime must not load legacy admin bar code.' );

	// #13: site registration and activation cannot initialise the admin workspace
	// or create Aquila options, even for an authenticated network user.
	delete_option( 'aquila_admin_theme_profile' );
	foreach ( array( 'wp-signup.php', 'wp-activate.php' ) as $route ) {
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Set or restore the native WordPress global required by this isolated regression fixture.
		$GLOBALS['pagenow'] = $route;
		$assert( Plugin::registration_request(), $route . ' must be recognised as a public registration route.' );
		Plugin::boot();
		$assert( false === get_option( 'aquila_admin_theme_profile', false ), $route . ' must not write an Aquila settings profile.' );
	}
	foreach ( array( 'admin-ajax.php', 'admin-post.php' ) as $route ) {
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Set or restore the native WordPress global required by this isolated regression fixture.
		$GLOBALS['pagenow'] = $route;
		$_REQUEST['action'] = 'prosites_registration';
		Plugin::boot();
		$assert( false === get_option( 'aquila_admin_theme_profile', false ), $route . ' must not initialise Aquila for another plugin.' );
	}
	$background_request = Closure::bind(
		static function () {
			return Plugin::unrelated_background_request();
		},
		null,
		Plugin::class
	);
	$_REQUEST['action'] = 'aquila_settings_export';
	$assert( ! $background_request(), 'Aquila admin-post handlers must remain available.' );
	$_REQUEST['action'] = array( 'malformed' );
	$assert( $background_request(), 'Malformed background actions must not boot Aquila.' );
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Set or restore the native WordPress global required by this isolated regression fixture.
	$GLOBALS['pagenow'] = 'index.php';
	$assert( ! Plugin::registration_request(), 'Ordinary routes must not be excluded from the workspace.' );
} finally {
	if ( false === $profile ) {
		delete_option( 'aquila_admin_theme_profile' );
	} else {
		update_option( 'aquila_admin_theme_profile', $profile );
	}
	if ( null === $aquila_pagenow ) {
		unset( $GLOBALS['pagenow'] );
	} else {
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Set or restore the native WordPress global required by this isolated regression fixture.
		$GLOBALS['pagenow'] = $aquila_pagenow;
	}
	if ( $had_action ) {
		$_REQUEST['action'] = $old_action;
	} else {
		unset( $_REQUEST['action'] );
	}
	if ( $had_global ) {
		$GLOBALS['aquilaHideLogoMenu'] = $old_global;
	} else {
		unset( $GLOBALS['aquilaHideLogoMenu'] );
	}
	wp_set_current_user( $old_user );
}

WP_CLI::success( $checks . ' issue regression checks passed.' );
