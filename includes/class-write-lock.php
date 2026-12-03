<?php
/**
 * Coordinate settings mutations across requests on the same WordPress network.
 *
 * @package Aquila_Admin_Theme
 */

namespace Aquila\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Serialize settings mutations across concurrent database connections.
 */
final class Write_Lock {
	/**
	 * Name of the lock held by this connection.
	 *
	 * @var string
	 */
	private static $held = '';

	/**
	 * Acquire the connection-owned lock for settings mutations.
	 *
	 * @param string $busy_code Error code returned when the settings lock is busy.
	 */
	public static function acquire( $busy_code = 'settings_busy' ) {
		global $wpdb;

		$scope = DB_NAME . ':' . $wpdb->base_prefix . ':' . get_current_network_id();
		$name  = 'aquila:' . substr( hash( 'sha256', $scope ), 0, 48 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- A connection-owned lock is atomic and cannot use the object cache.
		if ( self::$held || '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $name ) ) ) {
			return new \WP_Error( $busy_code, __( 'Another settings change is in progress. Try again shortly.', 'aquila-admin-theme' ) );
		}

		self::$held = $name;

		// Earlier hooks may have read settings before the preceding writer finished.
		try {
			wp_cache_delete_multiple( array_merge( Backups::groups(), array( Backups::OPTION, 'alloptions', 'notoptions' ) ), 'options' );
			if ( is_multisite() ) {
				$network = get_current_network_id();
				wp_cache_delete_multiple( array( "$network:" . Network::OPTION, "$network:" . Network::HISTORY, "$network:notoptions" ), 'site-options' );
			}
		} catch ( \Throwable $error ) {
			self::release();
			return new \WP_Error( $busy_code, __( 'Another settings change is in progress. Try again shortly.', 'aquila-admin-theme' ) );
		}
		return true;
	}

	/**
	 * Release the settings lock held by this database connection.
	 */
	public static function release() {
		global $wpdb;
		if ( self::$held ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Only the owning database connection can release the lock.
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', self::$held ) );
			self::$held = '';
		}
	}

	/**
	 * Execute a settings operation while holding the write lock.
	 *
	 * @param callable $operation Operation to execute under the settings lock.
	 * @param string   $busy_code Error code returned when the settings lock is busy.
	 */
	public static function run( callable $operation, $busy_code = 'settings_busy' ) {
		$lock = self::acquire( $busy_code );
		if ( is_wp_error( $lock ) ) {
			return $lock;
		}
		try {
			return $operation();
		} finally {
			self::release();
		}
	}
}
