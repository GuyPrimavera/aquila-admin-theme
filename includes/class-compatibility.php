<?php
/**
 * Optional plugin adapters and visibility checks. Access remains owned by WordPress.
 *
 * @package Aquila_Admin_Theme
 */

namespace Aquila\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Coordinate native screens and third-party integrations.
 */
final class Compatibility {
	/**
	 * Determine whether WordPress recovery mode is active.
	 */
	public static function recovering() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only recovery view; no option is changed.
		return is_admin() && isset( $_GET['aquila_native'] ) && '1' === $_GET['aquila_native'] && current_user_can( 'manage_options' );
	}

	/**
	 * Determine whether the current screen is excluded from content styling.
	 */
	public static function excluded() {
		if ( self::recovering() ) {
			return true;
		}
		if ( ! function_exists( 'get_current_screen' ) ) {
			return false;
		}
		$screen = get_current_screen();
		return $screen && ! in_array( $screen->id, array( 'settings_page_aquilaSettings', 'dashboard_page_aquilaWorkspace' ), true ) && in_array( $screen->id, Settings::get( 'aquilaWorkspaceSettings', 'excluded_screens' ), true );
	}

	/**
	 * Custom page colours are on by default; switching off restores native content styling.
	 */
	public static function content_native() {
		return ! Settings::on( 'full_color' );
	}

	/**
	 * Return the supported compatibility screen definitions.
	 */
	public static function screens() {
		$screens = array(
			'dashboard'          => __( 'Dashboard', 'aquila-admin-theme' ),
			'edit-post'          => __( 'Posts list', 'aquila-admin-theme' ),
			'edit-page'          => __( 'Pages list', 'aquila-admin-theme' ),
			'post'               => __( 'Post editor', 'aquila-admin-theme' ),
			'page'               => __( 'Page editor', 'aquila-admin-theme' ),
			'upload'             => __( 'Media Library', 'aquila-admin-theme' ),
			'plugins'            => __( 'Plugins', 'aquila-admin-theme' ),
			'themes'             => __( 'Themes', 'aquila-admin-theme' ),
			'profile'            => __( 'Profile', 'aquila-admin-theme' ),
			'site-health'        => __( 'Site Health', 'aquila-admin-theme' ),
			'options-general'    => __( 'General settings', 'aquila-admin-theme' ),
			'options-writing'    => __( 'Writing settings', 'aquila-admin-theme' ),
			'options-discussion' => __( 'Discussion settings', 'aquila-admin-theme' ),
			'edit-product'       => __( 'Products list', 'aquila-admin-theme' ),
		);
		foreach ( (array) ( $GLOBALS['submenu'] ?? array() ) as $parent => $items ) {
			foreach ( (array) $items as $item ) {
				if ( is_array( $item ) && isset( $item[0], $item[2] ) && is_string( $item[2] ) && function_exists( 'get_plugin_page_hookname' ) ) {
					$hook = get_plugin_page_hookname( $item[2], $parent );
					if ( isset( $GLOBALS['_registered_pages'][ $hook ] ) && false === strpos( $hook, 'aquila' ) ) {
						$screens[ $hook ] = wp_strip_all_tags( $item[0] );
					}
				}
			}
		}
		return $screens;
	}

	/**
	 * Check whether a supplied admin action is permitted.
	 *
	 * @param array $item Action definition.
	 */
	public static function action_allowed( $item ) {
		if ( ! is_array( $item ) || ! isset( $item['label'], $item['url'], $item['capability'] ) || ! is_string( $item['label'] ) || ! is_string( $item['url'] ) || ! is_string( $item['capability'] ) || ! current_user_can( $item['capability'] ) ) {
			return false;
		}
		foreach ( array( 'parent', 'slug', 'icon' ) as $key ) {
			if ( isset( $item[ $key ] ) && ! is_string( $item[ $key ] ) ) {
				return false; }
		}
		if ( ! self::admin_destination( $item['url'] ) ) {
			return false;
		}
		$policy = '\\EditorMenuWidgetAccess\\RolePolicy';
		if ( is_callable( array( $policy, 'hides_menu' ) ) ) {
			try {
				if ( $policy::hides_menu( wp_get_current_user(), (string) ( $item['parent'] ?? '' ), (string) ( $item['slug'] ?? '' ) ) || $policy::hides_menu( wp_get_current_user(), '', (string) ( $item['parent'] ?? '' ) ) ) {
					return false;
				}
				if ( 'customize.php' === ( $item['slug'] ?? '' ) && $policy::hides_area( wp_get_current_user(), 'customize' ) ) {
					return false;
				}
			} catch ( \Throwable $error ) {
				return false;
			}
		}
		return (bool) apply_filters( 'aquila_workspace_action_allowed', true, $item );
	}

	/**
	 * Shortcuts stay within the current site's or current user's canonical admin area.
	 *
	 * @param string $destination Proposed administration destination.
	 */
	private static function admin_destination( $destination ) {
		$url = wp_parse_url( $destination );
		if ( ! is_array( $url ) || ! isset( $url['scheme'], $url['host'], $url['path'] ) || ! in_array( strtolower( $url['scheme'] ), array( 'http', 'https' ), true ) || isset( $url['user'] ) || isset( $url['pass'] ) || false !== strpos( rawurldecode( $url['path'] ), '..' ) || false !== strpos( $url['path'], '\\' ) ) {
			return false;
		}
		foreach ( array_unique( array( admin_url(), self_admin_url(), network_admin_url(), user_admin_url() ) ) as $base ) {
			$admin = wp_parse_url( $base );
			if ( ! is_array( $admin ) || ! isset( $admin['scheme'], $admin['host'], $admin['path'] ) ) {
				continue;
			}
			$port       = $url['port'] ?? ( 'https' === strtolower( $url['scheme'] ) ? 443 : 80 );
			$admin_port = $admin['port'] ?? ( 'https' === strtolower( $admin['scheme'] ) ? 443 : 80 );
			if ( strtolower( $url['scheme'] ) === strtolower( $admin['scheme'] ) && strtolower( $url['host'] ) === strtolower( $admin['host'] ) && $port === $admin_port && 0 === strpos( $url['path'], $admin['path'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Return the active plugin slugs, including network plugins.
	 */
	private static function active_plugins() {
		return array_merge( (array) get_option( 'active_plugins', array() ), array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	}

	/**
	 * Allowlisted integrations only; never enumerate unrelated installed plugins.
	 */
	public static function support_versions() {
		$known    = array(
			'woocommerce/woocommerce.php'         => 'WooCommerce',
			'jetpack/jetpack.php'                 => 'Jetpack',
			'wordfence/wordfence.php'             => 'Wordfence',
			'wpforms-lite/wpforms.php'            => 'WPForms Lite',
			'wordpress-seo/wp-seo.php'            => 'Yoast SEO',
			'insert-headers-and-footers/ihaf.php' => 'WPCode',
			'duplicate-post/duplicate-post.php'   => 'Duplicate Post',
			'wp-menu-icons/wp-menu-icons.php'     => 'WP Menu Icons',
			'enhanced-media-library/enhanced-media-library.php' => 'Enhanced Media Library',
			'wp-all-import/plugin.php'            => 'WP All Import',
			'wp-seopress/seopress.php'            => 'SEOPress',
			'editor-menu-and-widget-access/editor-menu-and-widget-access.php' => 'Editor Menu and Widget Access',
		);
		$versions = array();
		foreach ( array_intersect( array_keys( $known ), self::active_plugins() ) as $file ) {
			$path = WP_PLUGIN_DIR . '/' . $file;
			if ( ! is_readable( $path ) ) {
				continue;
			}
			$data                        = get_file_data( $path, array( 'version' => 'Version' ), 'plugin' );
			$version                     = preg_replace( '/[^a-z0-9.+_-]/i', '', $data['version'] );
			$versions[ $known[ $file ] ] = substr( $version, 0, 40 );
		}
		return $versions;
	}

	/**
	 * Load the assets needed by compatible toolbar controls.
	 */
	public static function toolbar_assets() {
		$active = self::active_plugins();
		foreach ( array(
			'yoast'  => array( 'wordpress-seo/wp-seo.php', 'wordpress-seo-premium/wp-seo-premium.php' ),
			'wpcode' => array( 'insert-headers-and-footers/ihaf.php', 'wpcode-premium/wpcode-premium.php' ),
		) as $name => $files ) {
			if ( array_intersect( $files, $active ) ) {
				wp_enqueue_style( 'aquila-compat-' . $name, plugins_url( 'assets/compat/' . $name . '.css', AQUILA_ADMIN_THEME_FILE ), array( 'aquila-toolbar' ), Plugin::asset_version( 'compat/' . $name . '.css' ) ); }
		}
	}

	/**
	 * Enqueue this component's assets for the current screen.
	 *
	 * @param string $hook Current administration screen hook.
	 */
	public static function assets( $hook ) {
		$active = self::active_plugins();
		self::toolbar_assets();
		$adapters = in_array( 'woocommerce/woocommerce.php', $active, true ) ? array( 'woocommerce' ) : array();
		if ( false !== strpos( $hook, 'wpforms' ) ) {
			$adapters[] = 'wpforms';
		}
		if ( false !== strpos( $hook, 'jetpack' ) && in_array( 'jetpack/jetpack.php', $active, true ) ) {
			$adapters[] = 'jetpack';
		}
		if ( in_array( 'wordfence/wordfence.php', $active, true ) ) {
			$adapters[] = 'wordfence';
		}
		if ( in_array( 'duplicate-post/duplicate-post.php', $active, true ) ) {
			$adapters[] = 'duplicate-post';
		}
		foreach ( array(
			'akismet'                => 'akismet/akismet.php',
			'wp-menu-icons'          => 'wp-menu-icons/wp-menu-icons.php',
			'enhanced-media-library' => 'enhanced-media-library/enhanced-media-library.php',
			'wp-all-import'          => 'wp-all-import/plugin.php',
			'seopress'               => 'wp-seopress/seopress.php',
		) as $name => $file ) {
			if ( in_array( $file, $active, true ) ) {
				$adapters[] = $name; }
		}
		$template = get_template();
		if ( is_string( $template ) && in_array( strtolower( $template ), array( 'zephyr', 'impreza' ), true ) ) {
			$adapters[] = 'upsolution';
		}
		if ( array_intersect( $adapters, array( 'wp-menu-icons', 'enhanced-media-library', 'wp-all-import' ) ) ) {
			wp_enqueue_script( 'aquila-compat-controls', plugins_url( 'assets/compat/controls.js', AQUILA_ADMIN_THEME_FILE ), array(), Plugin::asset_version( 'compat/controls.js' ), true );
			wp_localize_script(
				'aquila-compat-controls',
				'aquilaCompat',
				array(
					'imports' => __( 'Import history', 'aquila-admin-theme' ),
					'icon'    => __( 'Choose menu icon', 'aquila-admin-theme' ),
				)
			);
		}
		foreach ( $adapters as $name ) {
			wp_enqueue_style( 'aquila-compat-' . $name, plugins_url( 'assets/compat/' . $name . '.css', AQUILA_ADMIN_THEME_FILE ), array( 'aquila-components' ), Plugin::asset_version( 'compat/' . $name . '.css' ) );
		}
		do_action( 'aquila_compatibility_assets', $hook );
	}

	/**
	 * Return the selectors used for compatible notices.
	 */
	public static function notice_selectors() {
		// Explicit, optional offers only. Do not select all notices or vendor wrappers.
		$selectors = apply_filters( 'aquila_groupable_notice_selectors', array( '#duplicate-post-notice', '#wpforms-notice-bar', '.astra-notice-wrapper[id$="-optin-notice"]', '[data-aquila-notice="information"]', '[data-aquila-notice="promotion"]' ) );
		return is_array( $selectors ) ? array_values( array_filter( $selectors, 'is_string' ) ) : array();
	}
}
