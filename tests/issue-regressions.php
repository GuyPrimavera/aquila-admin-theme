<?php
/** Historical GitHub issue regressions. Run only on a disposable local WordPress site. */
use Aquila\Admin\Plugin;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Use a disposable local test site.' );
}

$checks = 0;
$assert = static function ( $condition, $message ) use ( &$checks ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
	++$checks;
};

// #20: a fresh or partially populated install must never read an unset logo global.
$had_global = array_key_exists( 'aquilaHideLogoMenu', $GLOBALS );
$old_global = $had_global ? $GLOBALS['aquilaHideLogoMenu'] : null;
$old_user   = get_current_user_id();
$admin      = get_users( array( 'role' => 'administrator', 'number' => 1 ) )[0];
$profile    = get_option( 'aquila_admin_theme_profile', false );
$pagenow    = $GLOBALS['pagenow'] ?? null;
$had_action = array_key_exists( 'action', $_REQUEST );
$old_action = $had_action ? $_REQUEST['action'] : null;

$empty_legacy = static function () {
	return array();
};
$modern_profile = static function () {
	return 'modern';
};
$enabled = static function () {
	return array( 'enabled' => 1 );
};

try {
	unset( $GLOBALS['aquilaHideLogoMenu'] );
	wp_set_current_user( $admin->ID );
	add_filter( 'pre_option_aquila_settings', $empty_legacy );
	add_filter( 'pre_option_aquila_admin_theme_profile', $modern_profile );
	add_filter( 'pre_option_aquilaAppearanceSettings', $enabled );
	set_error_handler(
		static function ( $level, $message ) {
			throw new RuntimeException( $message, $level );
		}
	);
	try {
		$assert( ! Plugin::legacy( 'abLogoMenuHide' ), 'Absent legacy logo preference must default to false.' );
		$assert( ! array_key_exists( 'aquilaHideLogoMenu', $GLOBALS ), 'Reading defaults must not create a logo global.' );
		require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';
		$bar = new WP_Admin_Bar();
		$bar->add_node( array( 'id' => 'wp-logo', 'title' => 'WordPress', 'href' => admin_url( 'about.php' ) ) );
		Plugin::toolbar( $bar );
		$assert( (bool) $bar->get_node( 'wp-logo' ), 'Toolbar must render when legacy options are absent.' );
		$assert( ! array_key_exists( 'aquilaHideLogoMenu', $GLOBALS ), 'Toolbar must not read or create a logo global.' );
	} finally {
		restore_error_handler();
		remove_filter( 'pre_option_aquila_settings', $empty_legacy );
		remove_filter( 'pre_option_aquila_admin_theme_profile', $modern_profile );
		remove_filter( 'pre_option_aquilaAppearanceSettings', $enabled );
	}

	$legacy_file = realpath( dirname( AQUILA_ADMIN_THEME_FILE ) . '/admin/adminBar/adminBarLinks.php' );
	$assert( ! $legacy_file || ! in_array( $legacy_file, get_included_files(), true ), 'Current runtime must not load legacy admin bar code.' );

	// #13: site registration and activation cannot initialise the admin workspace
	// or create Aquila options, even for an authenticated network user.
	delete_option( 'aquila_admin_theme_profile' );
	foreach ( array( 'wp-signup.php', 'wp-activate.php' ) as $route ) {
		$GLOBALS['pagenow'] = $route;
		$assert( Plugin::registration_request(), $route . ' must be recognised as a public registration route.' );
		Plugin::boot();
		$assert( false === get_option( 'aquila_admin_theme_profile', false ), $route . ' must not write an Aquila settings profile.' );
	}
	foreach ( array( 'admin-ajax.php', 'admin-post.php' ) as $route ) {
		$GLOBALS['pagenow'] = $route;
		$_REQUEST['action'] = 'prosites_registration';
		Plugin::boot();
		$assert( false === get_option( 'aquila_admin_theme_profile', false ), $route . ' must not initialise Aquila for another plugin.' );
	}
	$background_request = Closure::bind( static function () { return Plugin::unrelated_background_request(); }, null, Plugin::class );
	$_REQUEST['action']  = 'aquila_settings_export';
	$assert( ! $background_request(), 'Aquila admin-post handlers must remain available.' );
	$_REQUEST['action'] = array( 'malformed' );
	$assert( $background_request(), 'Malformed background actions must not boot Aquila.' );
	$GLOBALS['pagenow'] = 'index.php';
	$assert( ! Plugin::registration_request(), 'Ordinary routes must not be excluded from the workspace.' );
} finally {
	if ( false === $profile ) {
		delete_option( 'aquila_admin_theme_profile' );
	} else {
		update_option( 'aquila_admin_theme_profile', $profile );
	}
	if ( null === $pagenow ) {
		unset( $GLOBALS['pagenow'] );
	} else {
		$GLOBALS['pagenow'] = $pagenow;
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

WP_CLI::success( $checks . ' issue #13 and #20 regressions passed.' );
