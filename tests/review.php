<?php
/**
 * Code-review regressions. Disposable local databases only.
 *
 * @package Aquila_Admin_Theme
 */

use Aquila\Admin\Analytics;
use Aquila\Admin\Appearance;
use Aquila\Admin\Backups;
use Aquila\Admin\Compatibility;
use Aquila\Admin\Network;
use Aquila\Admin\Plugin;
use Aquila\Admin\Settings;
use Aquila\Admin\Workspace;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Use a disposable local test site.' );
}
$checks   = 0;
$assert   = static function ( $ok, $message ) use ( &$checks ) {
	if ( ! $ok ) {
		throw new RuntimeException( esc_html( $message ) );
	}
	++$checks;
};
$invoke   = static function ( $class_name, $method, ...$args ) {
	$reflection = new ReflectionMethod( $class_name, $method );
	$reflection->setAccessible( true );
	return $reflection->invoke( null, ...$args );
};
$before   = Backups::snapshot();
$history  = get_option( Backups::OPTION, null );
$old_user = get_current_user_id();
$admin    = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
	)
)[0];
wp_set_current_user( $admin->ID );
$meta_exists                = metadata_exists( 'user', $admin->ID, Workspace::meta_key() );
$meta                       = Workspace::raw();
$network_before             = Network::raw();
$network_history            = get_network_option( get_current_network_id(), Network::HISTORY, null );
$transient                  = 'aquila_import_' . get_current_blog_id() . '_' . $admin->ID;
$network_transient          = 'aquila_network_import_' . get_current_network_id() . '_' . $admin->ID;
$original_transient         = get_transient( $transient );
$original_network_transient = get_site_transient( $network_transient );
$token                      = 'review-preview-token';
$state                      = static function ( $changes ) use ( $token ) {
	return array(
		'token'        => hash( 'sha256', $token ),
		'hash'         => hash( 'sha256', maybe_serialize( Backups::snapshot() ) ),
		'network_hash' => Network::hash(),
		'changes'      => $changes,
	);
};
try {
	$loaded = AQUILA_ADMIN_THEME_FILE;
	// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Convert PHP diagnostics into failures in this guarded regression test.
	set_error_handler(
		static function ( $level, $message ) {
			throw new RuntimeException( esc_html( $message ) );
		}
	);
	try {
		include AQUILA_ADMIN_THEME_FILE;
	} finally {
		restore_error_handler();
	}
	$assert( AQUILA_ADMIN_THEME_FILE === $loaded, 'Loading the bootstrap twice must be harmless.' );
	$palettes                                   = Appearance::presets();
	$original_accent                            = $palettes['light']['aquila_primary_colour'];
	$palettes['light']['aquila_primary_colour'] = '#010203';
	$assert( Appearance::presets()['light']['aquila_primary_colour'] === $original_accent, 'Returned palettes must not expose mutable cached references.' );
	$allowed = static function ( $url ) {
		return Compatibility::action_allowed(
			array(
				'label'      => 'Review action',
				'capability' => 'read',
				'url'        => $url,
			)
		);
	};
	$assert( $allowed( admin_url( 'edit.php' ) ), 'Canonical admin shortcut must work.' );
	$assert( $allowed( self_admin_url( 'update-core.php' ) ), 'Self/network admin shortcut must work.' );
	$base   = wp_parse_url( admin_url() );
	$origin = $base['scheme'] . '://' . $base['host'] . ( isset( $base['port'] ) ? ':' . $base['port'] : '' );
	foreach ( array(
		'ftp://' . $base['host'] . $base['path'] . 'edit.php',
		$base['scheme'] . '://' . $base['host'] . ':65500' . $base['path'] . 'edit.php',
		$base['scheme'] . '://user:password@' . $base['host'] . ( isset( $base['port'] ) ? ':' . $base['port'] : '' ) . $base['path'] . 'edit.php',
		$origin . '/public-page/',
		$origin . '/wp-admin-other/edit.php',
		$origin . $base['path'] . '%2e%2e/public.php',
		$origin . $base['path'] . '../public.php',
		$origin . $base['path'] . '\\..\\public.php',
		'https://other.example.test/wp-admin/edit.php',
	) as $bad ) {
		$assert( ! $allowed( $bad ), 'Noncanonical shortcut destination must be rejected.' );
	}
	$assert( $allowed( admin_url( 'edit.php?s=hello%20world' ) ), 'Admin query strings remain valid.' );

	Settings::schema( false );
	$provider = static function ( $items ) {
		$items['late-review'] = array(
			'label'      => 'Review provider',
			'capability' => 'read',
			'url'        => admin_url( 'index.php' ),
			'enabled'    => Settings::on( 'enabled' ),
		);
		Settings::schema();
		Settings::get( 'aquilaWorkspaceSettings', 'analytics_provider' );
		return $items;
	};
	add_filter( 'aquila_analytics_providers', $provider );
	try {
		$assert( isset( Settings::schema()['aquilaWorkspaceSettings']['analytics_provider'][3]['late-review'] ), 'Schema must include late providers without recursion.' );
		$choice = Settings::sanitize( 'aquilaWorkspaceSettings', array( 'analytics_provider' => 'late-review' ) );
		$assert( 'late-review' === $choice['analytics_provider'], 'Late provider choice must save.' );
		update_option( 'aquilaWorkspaceSettings', $choice );
		$assert( 'late-review' === Settings::get( 'aquilaWorkspaceSettings', 'analytics_provider' ), 'Late provider must remain selected.' );
	} finally {
		remove_filter( 'aquila_analytics_providers', $provider );
	}
	$assert( 'none' === Settings::get( 'aquilaWorkspaceSettings', 'analytics_provider' ), 'Unavailable provider has a safe effective fallback.' );
	$assert( 'late-review' === get_option( 'aquilaWorkspaceSettings' )['analytics_provider'], 'Unavailable provider must remain stored.' );
	$broken_provider = static function () {
		throw new RuntimeException( esc_html( 'Unavailable provider' ) );
	};
	add_filter( 'aquila_analytics_providers', $broken_provider );
	try {
		$assert( array() === Analytics::providers(), 'A failed optional provider must not break startup.' );
		$assert( is_array( Settings::schema() ), 'Schema remains usable after provider failure.' );
	} finally {
		remove_filter( 'aquila_analytics_providers', $broken_provider );
	}
		$assert( '' === Settings::get( 'unknown-review-group', 'brand_name' ), 'Unknown setting must not emit a null-offset warning.' );
		$provider_reads = 0;
		$count_provider = static function ( $items ) use ( &$provider_reads ) {
			++$provider_reads;
			return $items;
		};
	add_filter( 'aquila_analytics_providers', $count_provider );
	try {
		Plugin::variables();
		$assert( 0 === $provider_reads, 'Colour output must not repeatedly resolve unrelated provider choices.' );
	} finally {
		remove_filter( 'aquila_analytics_providers', $count_provider );
	}

		$valid = $state(
			array(
				'aquilaAppearanceSettings' => array(
					'enabled'    => 1,
					'brand_name' => 'Review brand',
				),
			)
		);
	set_transient( $transient, $valid, 60 );
	$assert( 'Review brand' === $invoke( Backups::class, 'import_state', $token )['changes']['aquilaAppearanceSettings']['brand_name'], 'Valid preview must be accepted.' );
	foreach ( array(
		'token'        => array( 'bad' ),
		'hash'         => array( 'bad' ),
		'network_hash' => array( 'bad' ),
		'changes'      => 'bad',
	) as $key => $bad ) {
		$broken         = $valid;
		$broken[ $key ] = $bad;
		set_transient( $transient, $broken, 60 );
		$assert( is_wp_error( $invoke( Backups::class, 'import_state', $token ) ), 'Malformed preview field must fail safely: ' . $key );
	}
	foreach ( array( array( 'active_plugins' => array() ), array( 'aquilaAppearanceSettings' => null ) ) as $bad ) {
		$broken            = $valid;
		$broken['changes'] = $bad;
		set_transient( $transient, $broken, 60 );
		$assert( is_wp_error( $invoke( Backups::class, 'import_state', $token ) ), 'Preview group must be a known settings array.' );
	}
	foreach ( array( array( 'brand_name' => array( 'bad' ) ), array( 'unknown_extension' => 'replacement' ) ) as $bad ) {
		$broken = $state( array( 'aquilaAppearanceSettings' => $bad ) );
		set_transient( $transient, $broken, 60 );
		$assert( is_wp_error( $invoke( Backups::class, 'import_state', $token ) ), 'Corrupt cached values cannot bypass validation or overwrite extensions.' );
	}
	$raw                 = Settings::raw( 'aquilaAppearanceSettings' );
	$legacy              = $raw;
	$legacy['radius']    = array( 'legacy-invalid' );
	$legacy['extension'] = (object) array( 'retain' => 'original' );
	update_option( 'aquilaAppearanceSettings', $legacy );
	$partial = $state( array( 'aquilaAppearanceSettings' => array( 'brand_name' => 'Partial review' ) ) );
	set_transient( $transient, $partial, 60 );
	$merged = $invoke( Backups::class, 'import_state', $token )['changes']['aquilaAppearanceSettings'];
	$assert( $merged['radius'] === $legacy['radius'], 'Unchanged malformed historical fields must be preserved.' );
	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Compare trusted in-memory fixtures without deserializing external input.
	$assert( serialize( $merged['extension'] ) === serialize( $legacy['extension'] ), 'Omitted extension data must survive preview normalization.' );
	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Compare trusted persisted fixtures by value without requiring identical object instances.
	$assert( serialize( Settings::raw( 'aquilaAppearanceSettings' ) ) === serialize( $legacy ), 'Reading a preview must not rewrite settings.' );
	update_option( 'aquilaAppearanceSettings', $raw );
	$valid = $state(
		array(
			'aquilaAppearanceSettings' => array(
				'enabled'    => 1,
				'brand_name' => 'Review brand',
			),
		)
	);
	set_transient( $transient, $valid, 60 );
	$assert( is_wp_error( $invoke( Backups::class, 'import_state', 'wrong-token' ) ), 'Wrong preview token must fail.' );
	ob_start();
	$invoke( Backups::class, 'review', $token );
	$html = ob_get_clean();
	$assert( false === strpos( $html, 'Enable the admin theme' ), 'Unchanged checkbox must not appear as a false import difference.' );
	$assert( false !== strpos( $html, 'Review brand' ), 'Actual preview difference must remain visible.' );
	update_option( 'aquilaLogoSettings', array( 'logo_url' => 'https://example.test/new' ) );
	$assert( 'import_stale' === $invoke( Backups::class, 'import_state', $token )->get_error_code(), 'A site change must invalidate a reviewed preview.' );

	update_option( 'aquilaAppearanceSettings', array( 'brand_name' => 'Original' ) );
	update_option( 'aquilaLogoSettings', array( 'logo_url' => 'https://example.test/original' ) );
	$fail = static function () {
		update_option( 'aquilaLogoSettings', array( 'logo_url' => 'https://example.test/concurrent' ) );
		throw new RuntimeException( esc_html( 'Simulated failed second write' ) );
	};
	add_filter( 'pre_update_option_aquilaColourSettings', $fail );
	try {
		$result = Backups::apply(
			array(
				'aquilaAppearanceSettings' => array( 'brand_name' => 'Attempted' ),
				'aquilaColourSettings'     => array( 'aquila_primary_colour' => '#112233' ),
			),
			'Review rollback'
		);
	} finally {
		remove_filter( 'pre_update_option_aquilaColourSettings', $fail );
	}
		$assert( is_wp_error( $result ), 'Failed multi-section write must return a controlled error.' );
		$assert( 'Original' === get_option( 'aquilaAppearanceSettings' )['brand_name'], 'An owned completed write must roll back.' );
		$assert( 'https://example.test/concurrent' === get_option( 'aquilaLogoSettings' )['logo_url'], 'Rollback must not overwrite an unrelated concurrent edit.' );
		$assert( ! Backups::writing(), 'Writing state must be restored after failure.' );
		$object_value = array(
			'brand_name' => 'Object extension',
			'extension'  => (object) array( 'path' => 'C:\\review\\settings' ),
		);
		$assert( true === Backups::apply( array( 'aquilaAppearanceSettings' => $object_value ), 'Review object value' ), 'Object extension values must be verified by contents, not identity.' );
		$assert( Settings::values_equal( $object_value, get_option( 'aquilaAppearanceSettings' ) ), 'Object extension contents must survive an applied update.' );
		update_option( 'aquilaAppearanceSettings', array( 'brand_name' => 'Original' ) );
		$external = static function ( $name, $old, $value ) {
			if ( 'aquilaAppearanceSettings' === $name && 'Attempted' === ( $value['brand_name'] ?? '' ) ) {
				update_option( $name, array( 'brand_name' => 'Later writer' ) );
			}
		};
	$fail         = static function () {
		throw new RuntimeException( esc_html( 'Simulated second-write failure' ) );
	};
	add_action( 'updated_option', $external, 10, 3 );
	add_filter( 'pre_update_option_aquilaColourSettings', $fail );
	try {
		$result = Backups::apply(
			array(
				'aquilaAppearanceSettings' => array( 'brand_name' => 'Attempted' ),
				'aquilaColourSettings'     => array( 'aquila_primary_colour' => '#223344' ),
			),
			'Review later writer'
		);
	} finally {
		remove_action( 'updated_option', $external, 10 );
		remove_filter( 'pre_update_option_aquilaColourSettings', $fail );
	}
		$assert( is_wp_error( $result ), 'Concurrent failed write must report incomplete restoration.' );
		$assert( 'Later writer' === get_option( 'aquilaAppearanceSettings' )['brand_name'], 'Rollback must not overwrite a later edit to a touched section.' );
		$nested  = null;
		$reenter = static function () use ( &$nested ) {
			$nested = Backups::apply( array(), 'Nested review write' );
		};
	add_action( 'update_option_aquilaAppearanceSettings', $reenter );
	try {
		$assert( true === Backups::apply( array( 'aquilaAppearanceSettings' => array( 'brand_name' => 'Outer writer' ) ), 'Review nesting' ), 'Outer update must succeed.' );
	} finally {
		remove_action( 'update_option_aquilaAppearanceSettings', $reenter );
	}
		$assert( is_wp_error( $nested ) && 'settings_busy' === $nested->get_error_code(), 'Re-entrant compound writes must be rejected safely.' );

		$extended                     = Workspace::raw();
		$extended['extension_path']   = 'C:\\review\\preferences';
		$extended['extension_object'] = (object) array( 'json' => '{"path":"C:\\\\review"}' );
		update_user_meta( $admin->ID, Workspace::meta_key(), map_deep( $extended, 'addslashes_strings_only' ) );
		$assert( true === $invoke( Workspace::class, 'store', array( 'density' => 'compact' ), false ), 'Preference write must succeed.' );
		$assert( Workspace::raw()['extension_path'] === $extended['extension_path'], 'Saving preferences must not strip backslashes from extension data.' );
		$assert( Settings::values_equal( $extended['extension_object'], Workspace::raw()['extension_object'] ), 'Object extension preferences must be verified by value.' );
		$assert( true === $invoke( Workspace::class, 'store', array( 'density' => 'compact' ), false ), 'No-op preference save is successful.' );
		$fail_meta = static function ( $check, $id, $key ) {
			return Workspace::meta_key() === $key ? false : $check;
		};
	add_filter( 'update_user_metadata', $fail_meta, 10, 3 );
	try {
		$assert( is_wp_error( $invoke( Workspace::class, 'store', array( 'density' => 'comfortable' ), false ) ), 'Rejected preference store must not report success.' );
	} finally {
		remove_filter( 'update_user_metadata', $fail_meta, 10 );
	}
		$assert( 'compact' === Workspace::raw()['density'], 'A failed preference store must retain saved data.' );
		add_filter( 'delete_user_metadata', $fail_meta, 10, 3 );
	try {
		$assert( is_wp_error( $invoke( Workspace::class, 'store', array(), true ) ), 'Failed preference reset must not report success.' );
	} finally {
				remove_filter( 'delete_user_metadata', $fail_meta, 10 );
	}
			$assert( true === $invoke( Workspace::class, 'store', array(), true ), 'Preference reset must succeed.' );
			$assert( true === $invoke( Workspace::class, 'store', array(), true ), 'Resetting absent preferences is a successful no-op.' );

	if ( is_multisite() ) {
		$subsite_admin = static function ( $url ) {
			return str_replace( '/wp-admin/', '/review-subsite/wp-admin/', $url );
		};
		add_filter( 'admin_url', $subsite_admin );
		try {
			$assert( $allowed( network_admin_url( 'plugins.php' ) ), 'Canonical network admin links remain valid outside a subsite prefix.' );
			$assert( $allowed( user_admin_url( 'profile.php' ) ), 'Canonical user admin links remain valid outside a subsite prefix.' );
		} finally {
			remove_filter( 'admin_url', $subsite_admin );
		}
		$valid = $state( array( 'aquilaColourSettings' => array( 'aquila_primary_colour' => '#112233' ) ) );
		set_transient( $transient, $valid, 60 );
		$policy = array(
			'enabled' => 1,
			'rules'   => array(
				'aquilaColourSettings' => array(
					'aquila_primary_colour' => array(
						'value' => '#556677',
						'lock'  => 1,
					),
				),
			),
		);
		$latent = get_option( 'aquilaColourSettings' );
		$assert( true === Network::apply( $policy, Network::hash() ), 'Network policy fixture must save.' );
		$assert( 'import_stale' === $invoke( Backups::class, 'import_state', $token )->get_error_code(), 'A new network lock must invalidate the site import preview.' );
		$assert( get_option( 'aquilaColourSettings' ) === $latent, 'A new lock must retain the latent site palette.' );
		$valid = array(
			'token'  => hash( 'sha256', $token ),
			'hash'   => Network::hash(),
			'policy' => $policy,
		);
		set_site_transient( $network_transient, $valid, 60 );
		$assert( is_array( $invoke( Network::class, 'import_state', $token ) ), 'Valid network preview must be accepted.' );
		foreach ( array(
			'token'  => array(),
			'hash'   => array(),
			'policy' => 'bad',
		) as $key => $bad ) {
			$broken         = $valid;
			$broken[ $key ] = $bad;
			set_site_transient( $network_transient, $broken, 60 );
			$assert( is_wp_error( $invoke( Network::class, 'import_state', $token ) ), 'Corrupt network preview must fail without warnings.' );
		}
		set_site_transient( $network_transient, $valid, 60 );
		$policy['enabled'] = 0;
		Network::apply( $policy, Network::hash() );
		$assert( is_wp_error( $invoke( Network::class, 'import_state', $token ) ), 'Network changes invalidate its import preview.' );
	}
} finally {
	foreach ( $before as $group => $value ) {
		if ( null === $value ) {
			delete_option( $group );
		} else {
			update_option( $group, $value );
		}
	}
	if ( null === $history ) {
		delete_option( Backups::OPTION );
	} else {
		update_option( Backups::OPTION, $history );
	}
	if ( $meta_exists ) {
		update_user_meta( $admin->ID, Workspace::meta_key(), map_deep( $meta, 'addslashes_strings_only' ) );
	} else {
		delete_user_meta( $admin->ID, Workspace::meta_key() );
	}
	if ( is_multisite() ) {
		if ( false === $network_before ) {
			delete_network_option( get_current_network_id(), Network::OPTION );
		} else {
			update_network_option( get_current_network_id(), Network::OPTION, $network_before );
		}if ( null === $network_history ) {
			delete_network_option( get_current_network_id(), Network::HISTORY );
		} else {
			update_network_option( get_current_network_id(), Network::HISTORY, $network_history );
		}
	}
	if ( false === $original_transient ) {
		delete_transient( $transient );
	} else {
		set_transient( $transient, $original_transient, 60 );
	}
	if ( false === $original_network_transient ) {
		delete_site_transient( $network_transient );
	} else {
		set_site_transient( $network_transient, $original_network_transient, 60 );
	}
	wp_set_current_user( $old_user );
}
WP_CLI::success( $checks . ' code-review regression assertions passed; test state restored.' );
