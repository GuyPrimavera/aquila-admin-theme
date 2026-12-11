<?php
/**
 * Hook registration and the admin shell. No output or user lookups at file load.
 *
 * @package Aquila_Admin_Theme
 */

namespace Aquila\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Register the Aquila runtime and its WordPress integrations.
 */
final class Plugin {
	/**
	 * Register the WordPress hooks for this component.
	 */
	public static function boot() {
		load_plugin_textdomain( 'aquila-admin-theme', false, dirname( plugin_basename( AQUILA_ADMIN_THEME_FILE ) ) . '/lang/' );
		// Login requests need their own hooks, even when no user is authenticated.
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'login_assets' ) );
		add_filter( 'login_message', array( __CLASS__, 'login_message' ) );
		add_filter( 'login_headerurl', array( __CLASS__, 'login_url' ) );
		add_filter( 'login_headertext', array( __CLASS__, 'login_title' ) );

		// Public signup/activation requests must not run the admin workspace. In
		// particular, no Aquila option should be written during site registration.
		if ( self::registration_request() || self::unrelated_background_request() || ( ! is_user_logged_in() && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) ) {
			return;
		}

		if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			Settings::initialize();
			Network::boot();
			Backups::boot();
			Experience::boot();
		}
		Workspace::boot();
		Toolbar::boot();
		add_action( 'admin_init', array( Settings::class, 'register' ) );
		add_action( 'load-options.php', array( Settings::class, 'lock_submission' ) );
		add_action( 'admin_menu', array( Settings::class, 'menu' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( AQUILA_ADMIN_THEME_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ), 99 );
		add_action( 'customize_controls_enqueue_scripts', array( __CLASS__, 'customizer_assets' ), 99 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'front_assets' ), 99 );
		add_action( 'wp_footer', array( __CLASS__, 'toolbar_toggle' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'toolbar' ), 10000 );
		add_action( 'admin_bar_menu', array( __CLASS__, 'settings_link' ), 10001 );
		add_action( 'wp_before_admin_bar_render', array( __CLASS__, 'finalize_toolbar' ), PHP_INT_MAX - 1 );
		add_filter( 'body_class', array( __CLASS__, 'front_classes' ) );
		add_action( 'init', array( __CLASS__, 'post_labels' ), 20 );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer' ) );
		add_action( 'admin_menu', array( __CLASS__, 'notices' ) );
		if ( Settings::on( 'enabled' ) ) {
			add_filter( 'admin_body_class', array( __CLASS__, 'admin_classes' ) );
			add_action( 'adminmenu', array( __CLASS__, 'brand' ) );
			Dashboard::boot();
		}
	}

	/**
	 * Core multisite registration runs on the public side, sometimes while logged in.
	 */
	public static function registration_request() {
		return ! is_admin() && in_array( $GLOBALS['pagenow'] ?? '', array( 'wp-signup.php', 'wp-activate.php' ), true );
	}

	/**
	 * Aquila has no AJAX endpoints and only owns its named admin-post actions.
	 */
	private static function unrelated_background_request() {
		$page = $GLOBALS['pagenow'] ?? '';
		if ( 'admin-ajax.php' === $page ) {
			return true;
		}
		if ( 'admin-post.php' !== $page ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This only selects which hooks to register; handlers verify nonces and capabilities.
		$action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		return ! preg_match( '/^aquila_(?:workspace|settings_(?:export|preview|import|restore|reset)|network_(?:save|export|preview|import|restore|reset))$/D', $action );
	}

	/**
	 * Declare the supported WooCommerce storage features.
	 */
	public static function commerce_compatibility() {
		if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', AQUILA_ADMIN_THEME_FILE, true );
		}
	}

	/**
	 * Determine whether Aquila styling is active for this request.
	 */
	public static function active() {
		return Settings::on( 'enabled' ) && ( ! is_admin() || ! Compatibility::excluded() );
	}

	/**
	 * Resolve a legacy checkbox while preserving installation defaults.
	 *
	 * @param string $key Setting or destination identifier.
	 */
	public static function legacy( $key ) {
		return Settings::get( 'aquila_settings', 'aquila_chk_' . $key );
	}

	/**
	 * Return the permitted action links.
	 *
	 * @param array $links Existing action links.
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=aquilaSettings' ) ) . '">' . esc_html__( 'Settings', 'aquila-admin-theme' ) . '</a>' );
		return $links;
	}

	/**
	 * Content versions also refresh assets when replacing an unpublished same-version ZIP.
	 *
	 * @param string $file Asset path relative to the plugin.
	 */
	public static function asset_version( $file ) {
		if ( ! is_string( $file ) || false !== strpos( $file, '..' ) || ! preg_match( '~^[a-z0-9/_-]+\.(?:css|js)$~i', $file ) ) {
			return AQUILA_ADMIN_THEME_VERSION;
		}
		static $versions = array();
		if ( ! isset( $versions[ $file ] ) ) {
			$path = dirname( AQUILA_ADMIN_THEME_FILE ) . '/assets/' . $file;
			// A file can disappear during an update; fall back without a filesystem warning.
			$digest            = is_readable( $path ) ? @hash_file( 'sha256', $path ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Guard a concurrent asset replacement, not runtime failures.
			$versions[ $file ] = AQUILA_ADMIN_THEME_VERSION . ( $digest ? '-' . substr( $digest, 0, 12 ) : '' );
		}
		return $versions[ $file ];
	}

	/**
	 * Enqueue a stylesheet and its scoped custom properties.
	 *
	 * @param string $handle Registered asset handle.
	 * @param string $file Asset path relative to the plugin.
	 * @param string $scope CSS or request scope.
	 * @param array  $dependencies Asset dependency handles.
	 */
	private static function style( $handle, $file, $scope = ':root', $dependencies = array() ) {
		wp_enqueue_style( $handle, plugins_url( 'assets/' . $file, AQUILA_ADMIN_THEME_FILE ), $dependencies, self::asset_version( $file ) );
		static $scopes = array();
		if ( ! isset( $scopes[ $scope ] ) ) {
			$login        = (bool) did_action( 'login_enqueue_scripts' );
			$personal     = ! $login;
			$page_colours = $login || ( is_admin() && ! Compatibility::content_native() );
			wp_add_inline_style( $handle, $scope . '{' . self::variables( $personal, $page_colours ) . '}' . ( Compatibility::recovering() ? '' : Appearance::system_css( $scope, $personal, $page_colours ) ) );
			$scopes[ $scope ] = true;
		}
	}

	/**
	 * Build the validated CSS custom properties.
	 *
	 * @param bool $personal Whether to apply personal preferences.
	 * @param bool $page_colours Whether to include page surface colours.
	 */
	public static function variables( $personal = true, $page_colours = true ) {
		$css      = '';
		$recovery = Compatibility::recovering() ? Appearance::presets()['light'] : array();
		foreach ( Settings::colour_fields() as $colour_key => $field ) {
			$css .= '--aq-' . Appearance::token( $colour_key ) . ':' . ( $recovery[ $colour_key ] ?? Appearance::colour( $colour_key, $personal ) ) . ';';
		}
		$hex = substr( $recovery['aquila_primary_colour'] ?? Appearance::colour( 'aquila_primary_colour', $personal ), 1 );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$rgb  = implode( ',', array_map( 'hexdec', str_split( $hex, 2 ) ) );
		$css .= '--aq-primary-rgb:' . $rgb . ';';
		$css .= '--aq-menu-width:' . ( 'compact' === Workspace::display( 'density' ) ? 160 : Settings::on( 'menu_width' ) ) . 'px;--aq-radius:' . 14 . 'px;';
		$css .= '--aq-shadow:0 2px 4px rgba(' . $rgb . ',.06);';
		$css .= '--aq-accent-fill:linear-gradient(110deg,var(--aq-primary),var(--aq-secondary));--aq-banner-fill:linear-gradient(115deg,var(--aq-surface),color-mix(in srgb,var(--aq-primary) 10%,var(--aq-surface)));';
		if ( ! Settings::on( 'shadows' ) ) {
			$css .= '--aq-shadow:none;';
		}
		if ( ! Settings::on( 'gradients' ) ) {
			$css .= '--aq-accent-fill:var(--aq-primary);--aq-banner-fill:var(--aq-surface);--aq-decoration-opacity:0;--aq-login-fill:none;';
		}
		$font_size = $personal && is_user_logged_in() ? Workspace::display( 'font_size' ) : Settings::get( 'aquilaWorkspaceSettings', 'default_font_size' );
		$css      .= '--aq-font-size:' . (int) $font_size . 'px;';
		$density   = $personal && is_user_logged_in() ? Workspace::display( 'density' ) : Settings::get( 'aquilaWorkspaceSettings', 'default_density' );
		$css      .= '--aq-toolbar-height:' . ( 'compact' === $density ? 32 : 64 ) . 'px;';
		if ( $page_colours ) {
			$css .= 'color-scheme:' . Appearance::colour_scheme( $recovery['aquila_surface_colour'] ?? Appearance::colour( 'aquila_surface_colour', $personal ) ) . ';';
		}
		return $css;
	}

	/**
	 * Enqueue the toolbar pin controls.
	 */
	private static function pin_assets() {
		wp_enqueue_script( 'aquila-pins', plugins_url( 'assets/toolbar-pins.js', AQUILA_ADMIN_THEME_FILE ), array(), self::asset_version( 'toolbar-pins.js' ), true );
		wp_localize_script( 'aquila-pins', 'aquilaToolbar', array( 'pins' => array_values( array_diff( Toolbar::choice( 'toolbar_pins' ), Toolbar::choice( 'toolbar_more' ), Toolbar::choice( 'toolbar_hidden' ) ) ) ) );
	}

	/**
	 * Enqueue the administration assets for the current screen.
	 *
	 * @param string $hook Current administration screen hook.
	 */
	public static function admin_assets( $hook ) {
		if ( self::active() ) {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			self::style( 'aquila-toolbar', 'toolbar.css' );
			$content_native = Compatibility::content_native();
			if ( ! $content_native ) {
				self::style( 'aquila-controls', 'controls.css' ); }
			if ( ! $content_native ) {
				self::style( 'aquila-settings', 'settings.css', ':root', array( 'aquila-controls' ) ); }
			if ( $content_native ) {
				self::style( 'aquila-shell', 'shell.css', ':root', array( 'aquila-toolbar' ) );
				self::style( 'aquila-navigation', 'navigation.css', ':root', array( 'aquila-shell' ) );
				self::style( 'aquila-safe-controls', 'safe-controls.css', ':root', array( 'aquila-navigation' ) );
				if ( $screen && 'dashboard' === $screen->id && Settings::on( 'dashboard' ) ) {
					self::style( 'aquila-dashboard-native', 'dashboard-native.css', ':root', array( 'aquila-safe-controls' ) );
				}
				if ( in_array( $hook, array( 'settings_page_aquilaSettings', 'dashboard_page_aquilaWorkspace', 'settings_page_aquilaNetwork' ), true ) ) {
					self::style( 'aquila-controls', 'controls.css', ':root', array( 'aquila-navigation' ) );
					self::style( 'aquila-settings', 'settings.css', ':root', array( 'aquila-controls' ) );
					self::style( 'aquila-settings-native', 'settings-native.css', ':root', array( 'aquila-settings' ) );
				}
				if ( 'toplevel_page_us-theme-options' === $hook ) {
					self::style( 'aquila-upsolution-native', 'compat/upsolution-native.css', ':root', array( 'aquila-navigation' ) );
				}
			} else {
				self::style( 'aquila-admin', 'admin.css', ':root', array( 'aquila-toolbar', 'aquila-settings' ) );
				self::style( 'aquila-components', 'components.css', ':root', array( 'aquila-admin' ) );
				self::style( 'aquila-navigation', 'navigation.css', ':root', array( 'aquila-components' ) );
				Compatibility::assets( $hook );
				Experience::assets();
			}
			self::pin_assets();
			if ( $screen && 'dashboard' === $screen->id ) {
				self::style( 'aquila-dashboard-support', 'dashboard-support.css' );
			}
			wp_enqueue_script( 'aquila-admin', plugins_url( 'assets/admin.js', AQUILA_ADMIN_THEME_FILE ), array(), self::asset_version( 'admin.js' ), true );
		}
		if ( in_array( $hook, array( 'dashboard', 'settings_page_aquilaSettings', 'dashboard_page_aquilaWorkspace', 'settings_page_aquilaNetwork' ), true ) ) {
			// Settings stay accessible even when the theme is disabled.
			if ( ! self::active() ) {
				self::style( 'aquila-settings', 'settings.css' );
				wp_enqueue_style( 'aquila-workspace', plugins_url( 'assets/workspace.css', AQUILA_ADMIN_THEME_FILE ), array( 'aquila-settings' ), self::asset_version( 'workspace.css' ) );
				wp_enqueue_script( 'aquila-workspace', plugins_url( 'assets/workspace.js', AQUILA_ADMIN_THEME_FILE ), array(), self::asset_version( 'workspace.js' ), true );
				wp_localize_script(
					'aquila-workspace',
					'aquilaWorkspace',
					array(
						'pins'         => array(),
						'groupNotices' => false,
						'trackForms'   => true,
						'nativeForms'  => false,
						'labels'       => array(
							'sections'    => __( 'On this page', 'aquila-admin-theme' ),
							'unsaved'     => __( 'You have unsaved changes.', 'aquila-admin-theme' ),
							'saved'       => __( 'No unsaved changes.', 'aquila-admin-theme' ),
							'invalid'     => __( 'Check these fields before saving.', 'aquila-admin-theme' ),
							'moved'       => __( 'The order has changed. Save to keep this order.', 'aquila-admin-theme' ),
							'scrollTable' => __( 'Scrollable table', 'aquila-admin-theme' ),
							'tableHint'   => __( 'More columns are available. Scroll within the table to view them.', 'aquila-admin-theme' ),
						),
					)
				);
			}
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_media();
			wp_enqueue_script( 'aquila-settings', plugins_url( 'assets/settings.js', AQUILA_ADMIN_THEME_FILE ), array( 'jquery', 'wp-color-picker', 'media-views' ), self::asset_version( 'settings.js' ), true );
			wp_localize_script(
				'aquila-settings',
				'aquilaSettings',
				array(
					'title'          => __( 'Choose a brand image', 'aquila-admin-theme' ),
					'button'         => __( 'Use this image', 'aquila-admin-theme' ),
					'presets'        => Appearance::presets(),
					'surfaceColours' => Settings::surface_colours(),
					'nativeSurfaces' => array(
						'aquila_background_colour' => '#f0f0f1',
						'aquila_text_colour'       => '#1d2327',
						'aquila_muted_colour'      => '#50575e',
						'aquila_surface_colour'    => '#ffffff',
						'aquila_border_colour'     => '#c3c4c7',
					),
					/* translators: %s: selected colour preset name. */
					'selectedPreset' => __( 'Selected preset: %s', 'aquila-admin-theme' ),
					'customPalette'  => __( 'Custom colours', 'aquila-admin-theme' ),
					'noResults'      => __( 'No matching settings.', 'aquila-admin-theme' ),
					/* translators: %s: number of matching settings. */
					'searchCount'    => __( 'Matching settings: %s', 'aquila-admin-theme' ),
					'copied'         => __( 'Report copied.', 'aquila-admin-theme' ),
					'copyFallback'   => __( 'Select and copy the report below using your keyboard.', 'aquila-admin-theme' ),
					'inheritColours' => Settings::colour_fallbacks(),
					'contrast'       => __( 'Contrast checks', 'aquila-admin-theme' ),
					'pairs'          => array(
						array(
							'label'      => __( 'Main text on cards', 'aquila-admin-theme' ),
							'foreground' => 'aquila_text_colour',
							'background' => 'aquila_surface_colour',
						),
						array(
							'label'      => __( 'Secondary text on cards', 'aquila-admin-theme' ),
							'foreground' => 'aquila_muted_colour',
							'background' => 'aquila_surface_colour',
						),
						array(
							'label'      => __( 'Links on cards', 'aquila-admin-theme' ),
							'foreground' => 'aquila_link_text_colour',
							'background' => 'aquila_surface_colour',
						),
						array(
							'label'      => __( 'Text on primary buttons', 'aquila-admin-theme' ),
							'foreground' => 'aquila_active_text_colour',
							'background' => 'aquila_primary_colour',
						),
						array(
							'label'      => __( 'Sidebar text', 'aquila-admin-theme' ),
							'foreground' => 'aquila_menu_text_colour',
							'background' => 'aquila_menu_back_colour',
						),
						array(
							'label'      => __( 'Primary button icons', 'aquila-admin-theme' ),
							'foreground' => 'aquila_button_icon_colour',
							'background' => 'aquila_primary_colour',
						),
						array(
							'label'      => __( 'Sidebar icons', 'aquila-admin-theme' ),
							'foreground' => 'aquila_menu_icon_colour',
							'background' => 'aquila_menu_back_colour',
						),
						array(
							'label'      => __( 'Sidebar hover icons', 'aquila-admin-theme' ),
							'foreground' => 'aquila_menu_icon_hover_colour',
							'background' => 'aquila_menu_hover_colour',
						),
						array(
							'label'      => __( 'Toolbar text', 'aquila-admin-theme' ),
							'foreground' => 'aquila_toolbar_text_colour',
							'background' => 'aquila_toolbar_colour',
						),
					),
					'passes'         => __( 'Meets the recommended contrast', 'aquila-admin-theme' ),
					'warning'        => __( 'Low contrast: consider a different colour pair', 'aquila-admin-theme' ),
				)
			);
		}
		if ( self::active() && ! Compatibility::content_native() ) {
			self::custom_css( 'admin', 'aquila-navigation' );
		}
	}

	/**
	 * Add Aquila's administration body classes.
	 *
	 * @param mixed $classes Existing body classes.
	 */
	public static function admin_classes( $classes ) {
		if ( ! self::active() ) {
			return $classes; }
		$classes .= ' aquila-admin aq-density-' . Workspace::display( 'density' );
		if ( Compatibility::content_native() ) {
			$classes .= ' aq-content-native'; }
		if ( Settings::get( 'aquilaWorkspaceSettings', 'sticky_tables' ) ) {
			$classes .= ' aq-sticky-tables'; }
		if ( Settings::on( 'dashboard' ) ) {
			$classes .= ' aquila-dashboard-enabled';
		}
		return $classes;
	}

	/**
	 * Add the settings shortcut to the toolbar.
	 *
	 * @param \WP_Admin_Bar $bar WordPress toolbar instance.
	 */
	public static function settings_link( $bar ) {
		if ( ! current_user_can( 'manage_options' ) || ! $bar->get_node( 'wp-logo' ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'     => 'aquila-settings',
				'parent' => 'wp-logo',
				'title'  => __( 'Aquila settings', 'aquila-admin-theme' ),
				'href'   => admin_url( 'options-general.php?page=aquilaSettings' ),
			)
		);
		// Keep the shortcut immediately below About WordPress, retaining other links.
		$after_about = false;
		foreach ( (array) $bar->get_nodes() as $node ) {
			if ( 'wp-logo' !== $node->parent ) {
				continue;
			}
			if ( 'about' === $node->id ) {
				$after_about = true;
				continue;
			}
			if ( $after_about && ! $node->group && 'aquila-settings' !== $node->id ) {
				$bar->remove_node( $node->id );
				$bar->add_node( $node );
			}
		}
	}

	/**
	 * Render the configured site brand.
	 */
	public static function brand() {

		if ( ! class_exists( 'WP_Admin_Bar', false ) || ! self::active() ) {
			return;
		}
		
		$logo    = Settings::get( 'aquilaLogoSettings', 'aquila_new_logo' );
		$compact = Settings::get( 'aquilaLogoSettings', 'aquila_new_logo_sqr' );
		$name    = Settings::on( 'brand_name' );
		echo '<li class="aq-brand"><button type="button" class="aq-brand-toggle" aria-expanded="false" aria-controls="aq-brand-menu" data-brand-name="' . esc_attr( $name ) . '" aria-label="' . esc_attr( $name . ' v' . get_bloginfo( 'version' ) ) . '">';
		if ( $logo ) {
			echo '<img class="aq-brand-full" src="' . esc_url( $logo ) . '" alt="' . esc_attr( $name ) . '">';
		} else {
			echo '<span class="dashicons dashicons-wordpress aq-brand-full" aria-hidden="true"></span><span class="aq-brand-name">' . esc_html( $name ) . '</span>';
		}
		if ( $compact || $logo ) {
			echo '<img class="aq-brand-compact" src="' . esc_url( $compact ? $compact : $logo ) . '" alt="' . esc_attr( $name ) . '">';
		} else {
			echo '<span class="dashicons dashicons-wordpress aq-brand-compact" aria-hidden="true"></span>';
		}
		echo ' <span class="aq-version">v' . esc_html( get_bloginfo( 'version' ) ) . '</span></button>';
		// The sidebar is printed before the toolbar. Provide core links until its final menu is ready.
		$menu = new \WP_Admin_Bar();
		wp_admin_bar_wp_menu( $menu );
		self::settings_link( $menu );
		echo '<div id="aq-brand-menu" class="aq-brand-menu"><ul>';
		foreach ( array( 'wp-logo', 'wp-logo-external' ) as $parent ) {
			foreach ( (array) $menu->get_nodes() as $node ) {
				if ( $parent === $node->parent && ! $node->group && $node->href ) {
					echo '<li><a href="' . esc_url( $node->href ) . '">' . esc_html( wp_strip_all_tags( $node->title ) ) . '</a></li>';
				}
			}
		}
		echo '</ul></div></li>';
	}

	/**
	 * Customize the WordPress toolbar for this request.
	 *
	 * @param \WP_Admin_Bar $bar WordPress toolbar instance.
	 */
	public static function toolbar( $bar ) {
		if ( ! self::active() ) {
			return;
		}
		self::filter_toolbar_links( $bar );
		if ( ! is_admin() && self::legacy( 'abLogoMenuHide' ) ) {
			foreach ( (array) $bar->get_nodes() as $node ) {
				if ( 'wp-logo' === $node->parent || 'wp-logo-external' === $node->parent ) {
					$bar->remove_node( $node->id );
				}
			}
		}
		$logo = $bar->get_node( 'wp-logo' );
		if ( $logo ) {
			$destination = Settings::get( 'aquilaLogoSettings', 'logo_destination' );
			if ( 'default' !== $destination ) {
				$links      = array(
					'dashboard' => admin_url(),
					'home'      => home_url( '/' ),
					'custom'    => Settings::get( 'aquilaLogoSettings', 'logo_url' ),
					'none'      => false,
				);
				$logo->href = $links[ $destination ] ?? false;
				if ( ! $logo->href ) {
					$logo->meta['tabindex'] = 0;
				}
				$bar->add_node( $logo );
			}
		}
		if ( Settings::on( 'remove_howdy' ) ) {
			$account = $bar->get_node( 'my-account' );
			if ( $account ) {
				$account->title = '<span class="display-name">' . esc_html( wp_get_current_user()->display_name ) . '</span>' . get_avatar( get_current_user_id(), 32 );
				$bar->add_node( $account );
			}
		}
		$logo = Settings::get( 'aquilaLogoSettings', 'aquila_new_logo_sqr' );
		if ( ! $logo ) {
			$logo = Settings::get( 'aquilaLogoSettings', 'aquila_new_logo' );
		}
		if ( $logo ) {
			$node = $bar->get_node( 'wp-logo' );
			if ( $node ) {
				$node->title = '<img class="aq-toolbar-logo" src="' . esc_url( $logo ) . '" alt="' . esc_attr( Settings::on( 'brand_name' ) ) . '">';
				$bar->add_node( $node );
			}
		}
		self::group_toolbar_links( $bar );
	}

	/**
	 * Apply the saved visibility preference to early and late plugin nodes alike.
	 *
	 * @param \WP_Admin_Bar $bar WordPress toolbar instance.
	 */
	private static function filter_toolbar_links( $bar ) {
		if ( self::legacy( 'abLinks' ) ) {
			return;
		}
		$keep = array( 'wp-logo', 'site-name', 'menu-toggle', 'my-account', 'my-sites', 'recovery-mode', 'view', 'edit' );
		foreach ( (array) $bar->get_nodes() as $node ) {
			if ( ! $node->group && ( ! $node->parent || in_array( $node->parent, array( 'root-default', 'top-secondary' ), true ) ) && ! in_array( $node->id, $keep, true ) ) {
				$bar->remove_node( $node->id );
			}
		}
	}

	/**
	 * Keep third-party actions available without wrapping the fixed-height toolbar.
	 *
	 * @param \WP_Admin_Bar $bar WordPress toolbar instance.
	 */
	private static function group_toolbar_links( $bar ) {
		$core  = array( 'wp-logo', 'site-name', 'my-sites', 'menu-toggle', 'updates', 'comments', 'new-content', 'edit', 'view', 'customize', 'site-editor', 'command-palette', 'recovery-mode', 'aquila-environment', 'aquila-more' );
		$extra = array();
		foreach ( (array) $bar->get_nodes() as $node ) {
			if ( ! $node->group && ( ! $node->parent || 'root-default' === $node->parent ) && ! in_array( $node->id, $core, true ) ) {
				$extra[] = $node;
			}
		}
		if ( ! $extra ) {
			return;
		}
		$bar->add_node( Toolbar::more_node() );
		foreach ( $extra as $node ) {
			$node->parent = 'aquila-more';
			$bar->add_node( $node );
		}
	}

	/**
	 * Finish toolbar customization after other plugins register their items.
	 */
	public static function finalize_toolbar() {
		global $wp_admin_bar;
		if ( self::active() && $wp_admin_bar instanceof \WP_Admin_Bar ) {
			self::filter_toolbar_links( $wp_admin_bar );
			self::group_toolbar_links( $wp_admin_bar );
			if ( is_admin() ) {
				self::relocate_brand_menu( $wp_admin_bar );
			}
		}
	}

	/**
	 * Keep the native menu tree and plugin additions for transfer to the sidebar.
	 *
	 * @param \WP_Admin_Bar $bar WordPress toolbar instance.
	 */
	public static function relocate_brand_menu( $bar ) {
		$logo = $bar->get_node( 'wp-logo' );
		if ( ! $logo ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'aquila-brand-menu-source',
				'title' => '',
				'meta'  => array( 'class' => 'aq-brand-menu-source' ),
			)
		);
		foreach ( (array) $bar->get_nodes() as $node ) {
			if ( 'wp-logo' === $node->parent ) {
				$node->parent = 'aquila-brand-menu-source';
				$bar->add_node( $node );
			}
		}
		$bar->remove_node( 'wp-logo' );
	}

	/**
	 * Enqueue the public toolbar assets for permitted users.
	 */
	public static function front_assets() {
		if ( Settings::on( 'enabled' ) && is_user_logged_in() && current_user_can( 'read' ) && apply_filters( 'aquila_frontend_admin_panel', false ) ) {
			wp_enqueue_style( 'dashicons' );
			self::style( 'aquila-frontend-panel', 'frontend-panel.css', '.aquila-admin-panel', array( 'dashicons' ) );
		}
		if ( ! Settings::on( 'enabled' ) || ! is_admin_bar_showing() ) {
			return;
		}
		self::style( 'aquila-toolbar', 'toolbar.css', '#wpadminbar,#aq-toolbar-toggle' );
		Compatibility::toolbar_assets();
		// Keep the native toolbar accessible without JavaScript. Collapse progressively.
		remove_action( 'wp_head', '_admin_bar_bump_cb' );
		$height = 'compact' === Workspace::display( 'density' ) ? 32 : 64;
		if ( Settings::get( 'aquilaWorkspaceSettings', 'native_front_toolbar' ) ) {
			$height = 32;
			wp_add_inline_style( 'aquila-toolbar', '#wpadminbar,#aq-toolbar-toggle{--aq-toolbar-height:32px}#wpadminbar img.aq-toolbar-logo{max-height:24px}@media(max-width:782px){#wpadminbar,#aq-toolbar-toggle{--aq-toolbar-height:46px}}' );
		}
		wp_add_inline_style( 'aquila-toolbar', 'html{margin-top:' . $height . 'px!important;--wp-admin--admin-bar--height:' . $height . 'px}@media(max-width:782px){html{margin-top:46px!important;--wp-admin--admin-bar--height:46px}}html.aq-toolbar-hidden{margin-top:0!important;--wp-admin--admin-bar--height:0px}' );
		self::pin_assets();
		wp_enqueue_script( 'aquila-toolbar', plugins_url( 'assets/admin.js', AQUILA_ADMIN_THEME_FILE ), array(), self::asset_version( 'admin.js' ), true );
		self::custom_css( 'toolbar', 'aquila-toolbar' );
	}

	/**
	 * Add Aquila's public toolbar body classes.
	 *
	 * @param mixed $classes Existing body classes.
	 */
	public static function front_classes( $classes ) {
		if ( Settings::on( 'enabled' ) && is_admin_bar_showing() && Settings::get( 'aquilaWorkspaceSettings', 'native_front_toolbar' ) ) {
			$classes[] = 'aq-toolbar-native-height'; }
		if ( Settings::on( 'enabled' ) && is_admin_bar_showing() && ! self::legacy( 'abVisible' ) ) {
			$classes[] = 'aq-toolbar-collapsed';
		}
		return $classes;
	}

	/**
	 * Render the toolbar visibility control.
	 */
	public static function toolbar_toggle() {
		if ( Settings::on( 'enabled' ) && is_admin_bar_showing() && ! self::legacy( 'abVisible' ) ) {
			echo '<button id="aq-toolbar-toggle" type="button" aria-controls="wpadminbar" aria-expanded="false"><span class="dashicons dashicons-wordpress" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Toggle admin toolbar', 'aquila-admin-theme' ) . '</span></button>';
		}
	}

	/**
	 * Enqueue the configured login styling.
	 */
	public static function login_assets() {
		if ( self::legacy( 'loginDisable' ) ) {
			return;
		}
		self::style( 'aquila-login', 'login.css' );
		self::style( 'aquila-controls', 'controls.css' );
		$logo = Settings::get( 'aquilaLogoSettings', 'aquila_new_logo' );
		if ( $logo ) {
			// JSON quoting escapes quotes, backslashes and HTML delimiters inside the CSS string.
			wp_add_inline_style( 'aquila-login', '.login h1 a{background-image:url(' . wp_json_encode( esc_url_raw( $logo ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ');width:100%;background-size:contain;}' );
		}
		$background = Settings::get( 'aquilaLogoSettings', 'login_background' );
		if ( $background ) {
			wp_add_inline_style( 'aquila-login', 'body.login{background-image:url(' . wp_json_encode( $background, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ');background-size:cover;background-position:center;background-attachment:fixed;}' );
		}
		self::custom_css( 'login', 'aquila-login' );
	}

	/**
	 * Resolve the login logo destination.
	 *
	 * @param string $url Destination URL.
	 */
	public static function login_url( $url ) {
		$custom = Settings::get( 'aquilaLogoSettings', 'login_logo_url' );
		return self::legacy( 'loginDisable' ) ? $url : ( $custom ? $custom : home_url( '/' ) );
	}

	/**
	 * Resolve the login logo accessible title.
	 *
	 * @param string $title Accessible title.
	 */
	public static function login_title( $title ) {
		$custom = Settings::get( 'aquilaLogoSettings', 'login_logo_title' );
		return self::legacy( 'loginDisable' ) ? $title : ( $custom ? $custom : get_bloginfo( 'name' ) );
	}

	/**
	 * Add the configured login message.
	 *
	 * @param string $message Existing message markup.
	 */
	public static function login_message( $message ) {
		$message = is_string( $message ) ? $message : '';
		if ( self::legacy( 'loginDisable' ) || ! Settings::on( 'login_extra' ) ) {
			return $message;
		}
		$title = Settings::on( 'login_title' );
		$copy  = Settings::on( 'login_message' );
		$html  = '<div class="aq-login-heading"><span>' . esc_html( Settings::on( 'brand_name' ) ) . '</span>';
		$html .= '' !== $title ? '<h2>' . esc_html( $title ) . '</h2>' : '';
		$html .= '' !== $copy ? '<p>' . esc_html( $copy ) . '</p>' : '';
		return $html . '</div>' . ( is_string( $message ) ? $message : '' );
	}

	/**
	 * Enqueue the Customizer compatibility styles.
	 */
	public static function customizer_assets() {
		if ( self::active() ) {
			self::style( 'aquila-customizer', 'customizer.css' );
		}
	}

	/**
	 * Apply the configured blog terminology to post labels.
	 */
	public static function post_labels() {
		if ( ! is_admin() || self::legacy( 'postBlog' ) ) {
			return;
		}
		$post_type = get_post_type_object( 'post' );
		if ( $post_type ) {
			$post_type->labels->name           = __( 'Blog', 'aquila-admin-theme' );
			$post_type->labels->menu_name      = __( 'Blog', 'aquila-admin-theme' );
			$post_type->labels->all_items      = __( 'All Blog Posts', 'aquila-admin-theme' );
			$post_type->labels->singular_name  = __( 'Blog Post', 'aquila-admin-theme' );
			$post_type->labels->add_new_item   = __( 'Add Blog Post', 'aquila-admin-theme' );
			$post_type->labels->edit_item      = __( 'Edit Blog Post', 'aquila-admin-theme' );
			$post_type->labels->name_admin_bar = __( 'Blog Post', 'aquila-admin-theme' );
		}
	}

	/**
	 * Resolve the configured administration footer.
	 *
	 * @param string $text Existing footer text.
	 */
	public static function footer( $text ) {
		return self::legacy( 'hideFooter' ) ? '' : ( Settings::on( 'footer_text' ) ? esc_html( Settings::on( 'footer_text' ) ) : $text );
	}

	/**
	 * Attach the validated custom CSS for the requested scope.
	 *
	 * @param string $scope CSS or request scope.
	 * @param string $dependency Style handle to attach the generated CSS to.
	 */
	private static function custom_css( $scope, $dependency ) {
		if ( defined( 'AQUILA_DISABLE_CUSTOM_CSS' ) && AQUILA_DISABLE_CUSTOM_CSS ) {
			return;
		}
		$css = Settings::get( 'aquilaCustomCss', $scope );
		if ( $css ) {
			$handle = 'aquila-custom-' . $scope;
			wp_register_style( $handle, false, array( $dependency ), AQUILA_ADMIN_THEME_VERSION );
			wp_enqueue_style( $handle );
			wp_add_inline_style( $handle, $css );
		}
	}

	/**
	 * Render the applicable administration notices.
	 */
	public static function notices() {
		if ( ! self::legacy( 'showNag' ) && ! current_user_can( 'manage_options' ) ) {
			remove_action( 'admin_notices', 'update_nag', 3 );
		}
	}
}
