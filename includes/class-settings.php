<?php
/**
 * Settings schema and non-destructive compatibility with Aquila 1.x–4.0 beta.
 *
 * @package Aquila_Admin_Theme
 */

namespace Aquila\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Validate settings and render their administration controls.
 */
final class Settings {
	/**
	 * Record the initial defaults profile once, without rewriting legacy settings.
	 */
	public static function initialize() {
		if ( false !== get_option( 'aquila_admin_theme_profile', false ) ) {
			return;
		}
		$profile = 'modern';
		foreach ( array( 'aquila_settings', 'aquilaColourSettings', 'aquilaLogoSettings', 'aquilaAdminbarSettings' ) as $group ) {
			if ( false !== get_option( $group, false ) ) {
				$profile = 'legacy';
				break;
			}
		}
		add_option( 'aquila_admin_theme_profile', $profile, '', false );
	}

	/**
	 * Read this component's saved settings without applying display defaults.
	 *
	 * @param string $group Option group name.
	 */
	public static function raw( $group ) {
		$value = get_option( $group, array() );
		return is_array( $value ) ? $value : array();
	}

	/**
	 * Resolve defaults without rewriting saved options; cache only stable definitions.
	 *
	 * @param bool $dynamic Include current integration choices when preparing forms/validation.
	 * @return array
	 */
	public static function schema( $dynamic = true ) {
		static $schemas = array();
		$legacy         = 'legacy' === get_option( 'aquila_admin_theme_profile', 'legacy' ) ? 0 : 1;
		$cache_key      = $legacy . ':' . determine_locale();
		if ( isset( $schemas[ $cache_key ] ) ) {
			return self::dynamic_schema( $schemas[ $cache_key ], $dynamic );
		}
		$schemas[ $cache_key ] = array(
			'aquila_settings'          => array(
				'aquila_chk_pluginSupport'  => array( 'checkbox', 0, __( 'Show plugin support to Editors', 'aquila-admin-theme' ) ),
				'aquila_chk_dashBoxes'      => array( 'checkbox', $legacy, __( 'Keep standard dashboard widgets', 'aquila-admin-theme' ) ),
				'aquila_chk_postBlog'       => array( 'checkbox', $legacy, __( 'Keep the name “Posts” (otherwise use “Blog”)', 'aquila-admin-theme' ) ),
				'aquila_chk_hideFooter'     => array( 'checkbox', 0, __( 'Hide the footer credit', 'aquila-admin-theme' ) ),
				'aquila_chk_showNag'        => array( 'checkbox', $legacy, __( 'Show WordPress update notices to all users', 'aquila-admin-theme' ) ),
				'aquila_chk_abLinks'        => array( 'checkbox', $legacy, __( 'Keep all toolbar links', 'aquila-admin-theme' ) ),
				'aquila_chk_abVisible'      => array( 'checkbox', $legacy, __( 'Show the full toolbar on the public site', 'aquila-admin-theme' ) ),
				'aquila_chk_abLogoMenuHide' => array( 'checkbox', 0, __( 'Hide the public toolbar logo dropdown', 'aquila-admin-theme' ) ),
				'aquila_chk_loginDisable'   => array( 'checkbox', 0, __( 'Disable Aquila login styling', 'aquila-admin-theme' ) ),
			),
			'aquilaLogoSettings'       => array(
				'aquila_new_logo'     => array( 'image', '', __( 'Brand logo', 'aquila-admin-theme' ) ),
				'aquila_new_logo_sqr' => array( 'image', '', __( 'Compact logo', 'aquila-admin-theme' ) ),
				'logo_destination'    => array(
					'select',
					'default',
					__( 'Public toolbar logo link', 'aquila-admin-theme' ),
					array(
						'default'   => __( 'WordPress default', 'aquila-admin-theme' ),
						'dashboard' => __( 'Dashboard', 'aquila-admin-theme' ),
						'home'      => __( 'Public site', 'aquila-admin-theme' ),
						'custom'    => __( 'Custom address', 'aquila-admin-theme' ),
						'none'      => __( 'No link', 'aquila-admin-theme' ),
					),
				),
				'logo_url'            => array( 'url', '', __( 'Custom public toolbar logo address', 'aquila-admin-theme' ) ),
				'login_logo_url'      => array( 'url', '', __( 'Login logo address (blank uses the public site)', 'aquila-admin-theme' ) ),
				'login_logo_title'    => array( 'text', '', __( 'Login logo accessible name (blank uses the site name)', 'aquila-admin-theme' ) ),
				'login_background'    => array( 'image', '', __( 'Login background image', 'aquila-admin-theme' ) ),
			),
			'aquilaColourSettings'     => array(
				'aquila_primary_colour'          => array( 'color', '#6545ff', __( 'Primary accent', 'aquila-admin-theme' ) ),
				'aquila_secondary_colour'        => array( 'color', '#7555e8', __( 'Secondary accent', 'aquila-admin-theme' ) ),
				'aquila_link_text_colour'        => array( 'color', '#5934df', __( 'Links', 'aquila-admin-theme' ) ),
				'full_color'                     => array( 'checkbox', 1, __( 'Use custom page colours', 'aquila-admin-theme' ) ),
				'aquila_background_colour'       => array( 'color', '#f7f8ff', __( 'Page background', 'aquila-admin-theme' ) ),
				'aquila_text_colour'             => array( 'color', '#17182f', __( 'Main text', 'aquila-admin-theme' ) ),
				'aquila_muted_colour'            => array( 'color', '#646881', __( 'Secondary text', 'aquila-admin-theme' ) ),
				'aquila_surface_colour'          => array( 'color', '#ffffff', __( 'Card and input background', 'aquila-admin-theme' ) ),
				'aquila_border_colour'           => array( 'color', '#e1e4f5', __( 'Borders', 'aquila-admin-theme' ) ),
				'aquila_menu_back_colour'        => array( 'color', '#151831', __( 'Sidebar background', 'aquila-admin-theme' ) ),
				'aquila_menu_text_colour'        => array( 'color', '#f5f5ff', __( 'Sidebar text', 'aquila-admin-theme' ) ),
				'aquila_menu_hover_colour'       => array( 'color', '#262b4b', __( 'Sidebar hover and submenu background', 'aquila-admin-theme' ) ),
				'aquila_menu_icon_colour'        => array( 'color', '', __( 'Sidebar icons (blank follows sidebar text)', 'aquila-admin-theme' ) ),
				'aquila_menu_icon_hover_colour'  => array( 'color', '', __( 'Sidebar hover icons (blank follows sidebar text)', 'aquila-admin-theme' ) ),
				'aquila_menu_icon_active_colour' => array( 'color', '', __( 'Selected sidebar icons (blank follows selected text)', 'aquila-admin-theme' ) ),
				'aquila_button_icon_colour'      => array( 'color', '', __( 'Primary button icons (blank follows selected text)', 'aquila-admin-theme' ) ),
				'aquila_active_text_colour'      => array( 'color', '#ffffff', __( 'Selected menu and button text', 'aquila-admin-theme' ) ),
				'aquila_toolbar_colour'          => array( 'color', '#ffffff', __( 'Toolbar background', 'aquila-admin-theme' ) ),
				'aquila_toolbar_text_colour'     => array( 'color', '#24263e', __( 'Toolbar text', 'aquila-admin-theme' ) ),
				'aquila_success_colour'          => array( 'color', '#258642', __( 'Success', 'aquila-admin-theme' ) ),
				'aquila_warning_colour'          => array( 'color', '#996000', __( 'Warning', 'aquila-admin-theme' ) ),
				'aquila_error_colour'            => array( 'color', '#d63652', __( 'Error', 'aquila-admin-theme' ) ),
			),
			'aquilaWorkspaceSettings'  => array(
				'default_density'      => array(
					'select',
					'comfortable',
					__( 'Compact mode', 'aquila-admin-theme' ),
					array(
						'comfortable' => __( 'Comfortable', 'aquila-admin-theme' ),
						'compact'     => __( 'Compact', 'aquila-admin-theme' ),
					),
				),
				'default_font_size'    => array( 'number', 13, __( 'Default text size (13–18 px)', 'aquila-admin-theme' ), 13, 18 ),
				'allow_personal'       => array( 'checkbox', 1, __( 'Allow personal display preferences', 'aquila-admin-theme' ) ),
				'toolbar_pins'         => array( 'list', array(), __( 'Default pinned toolbar shortcuts', 'aquila-admin-theme' ) ),
				'toolbar_hidden'       => array( 'list', array(), __( 'Hide these toolbar shortcuts', 'aquila-admin-theme' ) ),
				'toolbar_more'         => array( 'list', array(), __( 'Keep these toolbar shortcuts in More', 'aquila-admin-theme' ) ),
				'environment_badge'    => array( 'checkbox', 0, __( 'Show the WordPress environment in the toolbar', 'aquila-admin-theme' ) ),
				'native_front_toolbar' => array( 'checkbox', 0, __( 'Use the native toolbar height on the public site (for fixed-header theme compatibility)', 'aquila-admin-theme' ) ),
				'group_notices'        => array( 'checkbox', 0, __( 'Group supported informational and promotional notices', 'aquila-admin-theme' ) ),
				'sticky_tables'        => array( 'checkbox', 1, __( 'Keep list headings visible while scrolling', 'aquila-admin-theme' ) ),
				'track_forms'          => array( 'checkbox', 1, __( 'Warn about unsaved changes in supported settings forms', 'aquila-admin-theme' ) ),
				'excluded_screens'     => array( 'list', array(), __( 'Use native WordPress styling on these screens', 'aquila-admin-theme' ) ),
				'analytics_provider'   => array( 'select', 'none', __( 'Dashboard analytics source', 'aquila-admin-theme' ), array( 'none' => __( 'No analytics panel', 'aquila-admin-theme' ) ) ),
			),
			'aquilaAppearanceSettings' => array(
				'enabled'         => array( 'checkbox', 1, __( 'Enable the admin theme', 'aquila-admin-theme' ) ),
				'dashboard'       => array( 'checkbox', 1, __( 'Enable the dashboard overview', 'aquila-admin-theme' ) ),
				'welcome'         => array( 'checkbox', 1, __( 'Welcome banner', 'aquila-admin-theme' ) ),
				'stats'           => array( 'checkbox', 1, __( 'Site totals', 'aquila-admin-theme' ) ),
				'performance'     => array( 'checkbox', 1, __( 'Publishing activity chart', 'aquila-admin-theme' ) ),
				'commerce'        => array( 'checkbox', 1, __( 'WooCommerce overview (when available)', 'aquila-admin-theme' ) ),
				'actions'         => array( 'checkbox', 1, __( 'Quick actions', 'aquila-admin-theme' ) ),
				'draft'           => array( 'checkbox', 1, __( 'Quick Draft widget', 'aquila-admin-theme' ) ),
				'health'          => array( 'checkbox', 1, __( 'Site Health widget', 'aquila-admin-theme' ) ),
				'activity'        => array( 'checkbox', 1, __( 'Recent Activity widget', 'aquila-admin-theme' ) ),
				'updates'         => array( 'checkbox', 1, __( 'WordPress Events and News widget', 'aquila-admin-theme' ) ),
				'support'         => array( 'checkbox', 1, __( 'Plugin support widget', 'aquila-admin-theme' ) ),
				'remove_howdy'    => array( 'checkbox', 1, __( 'Use the account name without “Howdy”', 'aquila-admin-theme' ) ),
				'gradients'       => array( 'checkbox', 1, __( 'Decorative gradients', 'aquila-admin-theme' ) ),
				'shadows'         => array( 'checkbox', 1, __( 'Card shadows', 'aquila-admin-theme' ) ),
				'menu_width'      => array( 'number', 232, __( 'Sidebar width (200–300 px)', 'aquila-admin-theme' ), 200, 300 ),
				'brand_name'      => array( 'text', '', __( 'Sidebar brand name', 'aquila-admin-theme' ) ),
				'footer_text'     => array( 'text', '', __( 'Footer text (blank keeps the WordPress default)', 'aquila-admin-theme' ) ),
				'welcome_title'   => array( 'text', '', __( 'Welcome heading (blank uses the site name)', 'aquila-admin-theme' ) ),
				'welcome_message' => array( 'text', '', __( 'Welcome message (blank uses the default)', 'aquila-admin-theme' ) ),
				'login_extra'     => array( 'checkbox', 0, __( 'Show extra branding and welcome text above the login form', 'aquila-admin-theme' ) ),
				'login_title'     => array( 'text', __( 'Your workspace awaits.', 'aquila-admin-theme' ), __( 'Login heading', 'aquila-admin-theme' ) ),
				'login_message'   => array( 'text', __( 'A little focus. A lot of possibility.', 'aquila-admin-theme' ), __( 'Login welcome message', 'aquila-admin-theme' ) ),
			),
			'aquilaCustomCss'          => array(
				'admin'   => array( 'css', '', __( 'Admin CSS', 'aquila-admin-theme' ) ),
				'login'   => array( 'css', '', __( 'Login CSS', 'aquila-admin-theme' ) ),
				'toolbar' => array( 'css', '', __( 'Authenticated public toolbar CSS', 'aquila-admin-theme' ) ),
			),
		);
		return self::dynamic_schema( $schemas[ $cache_key ], $dynamic );
	}

	/**
	 * Keep late-registered provider choices fresh without filtering every settings read.
	 *
	 * @param array $schema Settings schema.
	 * @param bool  $dynamic Whether to populate dynamic choices.
	 */
	private static function dynamic_schema( $schema, $dynamic ) {
		$schema['aquilaAppearanceSettings']['brand_name'][1] = get_bloginfo( 'name' );
		if ( $dynamic && ! doing_filter( 'aquila_analytics_providers' ) ) {
			$schema['aquilaWorkspaceSettings']['analytics_provider'][3] += Analytics::choices();
		}
		$orders = array(
			'aquilaAppearanceSettings' => array(
				'enabled',
				'menu_width',
				'gradients',
				'shadows',
				'brand_name',
				'footer_text',
				'dashboard',
				'welcome_title',
				'welcome_message',
				'welcome',
				'stats',
				'performance',
				'commerce',
				'actions',
				'draft',
				'health',
				'activity',
				'updates',
				'support',
				'remove_howdy',
				'login_extra',
				'login_title',
				'login_message',
			),
			'aquilaLogoSettings'       => array( 'aquila_new_logo', 'aquila_new_logo_sqr', 'logo_destination', 'logo_url', 'login_background', 'login_logo_url', 'login_logo_title' ),
			'aquila_settings'          => array( 'aquila_chk_dashBoxes', 'aquila_chk_pluginSupport', 'aquila_chk_postBlog', 'aquila_chk_hideFooter', 'aquila_chk_showNag', 'aquila_chk_abLinks', 'aquila_chk_abVisible', 'aquila_chk_abLogoMenuHide', 'aquila_chk_loginDisable' ),
		);
		foreach ( $orders as $group => $keys ) {
			$schema[ $group ] = array_replace( array_fill_keys( $keys, null ), $schema[ $group ] );
		}
		return $schema;
	}

	/**
	 * Resolve a validated effective value.
	 *
	 * @param string $group Option group name.
	 * @param string $key Setting or destination identifier.
	 */
	public static function get( $group, $key ) {
		$schema = self::schema( false );
		$field  = $schema[ $group ][ $key ] ?? null;
		$value  = self::raw( $group );
		$exists = array_key_exists( $key, $value );
		if ( 'aquilaColourSettings' === $group && 'full_color' === $key && ! $exists ) {
			$legacy = self::raw( 'aquilaAppearanceSettings' );
			if ( array_key_exists( 'full_color', $legacy ) ) {
				$value[ $key ] = $legacy['full_color'];
				$exists        = true;
			}
		}
		$value     = Network::effective( $group, $key, $value[ $key ] ?? null, $exists );
		$value     = null === $value ? ( $field[1] ?? null ) : $value;
		$fallbacks = self::colour_fallbacks();
		if ( isset( $fallbacks[ $key ] ) && ( '' === $value || ! is_string( $value ) || ! sanitize_hex_color( $value ) ) ) {
			return self::get( $group, $fallbacks[ $key ] );
		}
		if ( $field && 'brand_name' === $key && ( ! is_scalar( $value ) || '' === trim( (string) $value, " \n\r\t\v\x00" ) ) ) {
			return $field[1];
		}
		if ( $field && 'list' === $field[0] ) {
			return Workspace::ids( $value );
		}
		if ( $field && 'select' === $field[0] ) {
			$choices = 'analytics_provider' === $key ? array( 'none' => '' ) + Analytics::choices() : $field[3];
			return is_string( $value ) && isset( $choices[ $value ] ) ? $value : $field[1];
		}
		// Invalid historical values remain stored, but cannot break the rendered page.
		if ( $field && 'color' === $field[0] ) {
			return is_string( $value ) && sanitize_hex_color( $value ) ? $value : $field[1];
		}
		if ( $field && 'number' === $field[0] ) {
			return is_scalar( $value ) && is_numeric( $value ) && is_finite( (float) $value ) ? max( $field[3], min( $field[4], (int) $value ) ) : $field[1];
		}
		if ( $field && 'checkbox' === $field[0] ) {
			return in_array( $value, array( 1, '1', true ), true );
		}
		if ( $field && in_array( $field[0], array( 'css', 'url', 'image' ), true ) ) {
			$parsed = self::parse( $field, $value );
			return is_wp_error( $parsed ) ? $field[1] : $parsed;
		}
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Resolve an appearance setting using its default.
	 *
	 * @param string $key Setting or destination identifier.
	 */
	public static function on( $key ) {
		return self::get( 'full_color' === $key ? 'aquilaColourSettings' : 'aquilaAppearanceSettings', $key );
	}

	/**
	 * Determine whether page surface colours are enabled.
	 */
	public static function surface_colours() {
		return array( 'aquila_background_colour', 'aquila_text_colour', 'aquila_muted_colour', 'aquila_surface_colour', 'aquila_border_colour' );
	}

	/**
	 * Palette consumers must never treat the page-colour toggle as a colour token.
	 */
	public static function colour_fields() {
		return array_filter(
			self::schema( false )['aquilaColourSettings'],
			static function ( $field ) {
				return 'color' === $field[0];
			}
		);
	}

	/**
	 * Calculate a revision hash for conflict detection.
	 *
	 * @param string $group Option group name.
	 */
	public static function hash( $group ) {
		$state = array( get_option( $group, null ) );
		if ( 'aquilaColourSettings' === $group && ! array_key_exists( 'full_color', self::raw( $group ) ) ) {
			// An older installation still reads this toggle from the appearance row.
			$legacy  = self::raw( 'aquilaAppearanceSettings' );
			$state[] = array_key_exists( 'full_color', $legacy ) ? array( $legacy['full_color'] ) : array();
		}
		return hash( 'sha256', maybe_serialize( $state ) );
	}

	/**
	 * Compare persisted types and object contents without relying on instance identity.
	 *
	 * @param mixed $left First value to compare.
	 * @param mixed $right Second value to compare.
	 */
	public static function values_equal( $left, $right ) {
		return $left === $right || maybe_serialize( array( $left ) ) === maybe_serialize( array( $right ) );
	}

	/**
	 * Options.php verifies the Settings API nonce before invoking this callback.
	 *
	 * @param string $group Option group name.
	 */
	private static function stale_form( $group ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verification is performed by the WordPress Settings API, not by sanitisation.
		if ( ! isset( $_POST['aquila_expected'] ) ) {
			return false;
		}
		return ! is_string( $_POST['aquila_expected'] ) || ! hash_equals( self::hash( $group ), wp_unslash( $_POST['aquila_expected'] ) ) || empty( $_POST['aquila_complete'] ) || ( isset( $_POST['aquila_network_expected'] ) && ( ! is_string( $_POST['aquila_network_expected'] ) || ! hash_equals( Network::hash(), wp_unslash( $_POST['aquila_network_expected'] ) ) ) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Require a POST request for a settings mutation.
	 */
	public static function require_post() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( 'POST' !== $method ) {
			header( 'Allow: POST' );
			wp_die( esc_html__( 'Submit this form using POST.', 'aquila-admin-theme' ), '', array( 'response' => 405 ) );
		}
	}

	/**
	 * Lock the normal Settings API request through its final write and redirect.
	 */
	public static function lock_submission() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verify the matching Settings API nonce once the Aquila group has been identified.
		$action = isset( $_POST['action'] ) && is_string( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';
		if ( 'update' !== $action || ! isset( $_POST['option_page'] ) || ! is_string( $_POST['option_page'] ) ) {
			return;
		}
		$page  = sanitize_text_field( wp_unslash( $_POST['option_page'] ) );
		$group = 'aquilaGeneralSettings' === $page ? 'aquila_settings' : $page;
		if ( ! isset( self::schema( false )[ $group ] ) ) {
			return;
		}
		check_admin_referer( $page . '-options' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot manage Aquila settings.', 'aquila-admin-theme' ), '', array( 'response' => 403 ) );
		}
		$lock = Write_Lock::acquire();
		if ( is_wp_error( $lock ) ) {
			wp_die(
				esc_html( $lock->get_error_message() ),
				'',
				array(
					'response'  => 409,
					'back_link' => true,
				)
			);
		}
		add_action( 'shutdown', array( Write_Lock::class, 'release' ) );
		if ( ! isset( $_POST['aquila_expected'], $_POST['aquila_network_expected'] ) || self::stale_form( $group ) ) {
			wp_die(
				esc_html__( 'Settings changed since this form was opened, or the form was incomplete. Reload and review the current values before saving. No changes were applied.', 'aquila-admin-theme' ),
				'',
				array(
					'response'  => 409,
					'back_link' => true,
				)
			);
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Return the fallback relationships between colour fields.
	 */
	public static function colour_fallbacks() {
		return array(
			'aquila_menu_icon_colour'        => 'aquila_menu_text_colour',
			'aquila_menu_icon_hover_colour'  => 'aquila_menu_text_colour',
			'aquila_menu_icon_active_colour' => 'aquila_active_text_colour',
			'aquila_button_icon_colour'      => 'aquila_active_text_colour',
		);
	}

	/**
	 * Pure validation shared by site settings, network policy and imports.
	 *
	 * @param array $field Field schema definition.
	 * @param mixed $value Candidate field value.
	 */
	public static function parse( $field, $value ) {
		if ( 'list' === $field[0] ) {
			return is_array( $value ) || is_string( $value ) ? Workspace::ids( $value ) : new \WP_Error( 'setting', __( 'Choose a valid list of items.', 'aquila-admin-theme' ) );
		}
		if ( ! is_scalar( $value ) ) {
			return new \WP_Error( 'setting', __( 'Enter a valid setting. The previous value was retained.', 'aquila-admin-theme' ) );
		}
		switch ( $field[0] ) {
			case 'checkbox':
				if ( in_array( $value, array( 0, 1, '0', '1', false, true ), true ) ) {
					return $value ? 1 : 0;
				}
				break;
			case 'select':
				if ( isset( $field[3][ $value ] ) ) {
					return (string) $value;
				}
				break;
			case 'color':
				if ( '' === $value && '' === $field[1] ) {
					return '';
				}
				$colour = sanitize_hex_color( $value );
				if ( $colour ) {
					return $colour;
				}
				break;
			case 'image':
			case 'url':
				if ( '' === $value ) {
					return '';
				}
				$url   = esc_url_raw( $value, array( 'http', 'https' ) );
				$parts = wp_parse_url( $url );
				if ( $url && is_array( $parts ) && ! empty( $parts['host'] ) && isset( $parts['scheme'] ) && in_array( $parts['scheme'], array( 'http', 'https' ), true ) ) {
					return $url;
				}
				break;
			case 'number':
				if ( is_numeric( $value ) && is_finite( (float) $value ) ) {
					return max( $field[3], min( $field[4], (int) $value ) );
				}
				break;
			case 'css':
				if ( is_string( $value ) && strlen( $value ) <= 65536 && ! preg_match( '/\x00|<\/?[A-Za-z!]/', $value ) ) {
					return $value;
				}
				break;
			default:
				return sanitize_text_field( $value );
		}
		/* translators: %s: setting label. */
		return new \WP_Error( 'setting', sprintf( __( 'Invalid value for %s. The previous value was retained.', 'aquila-admin-theme' ), $field[2] ) );
	}

	/**
	 * Merge by key so older extensions and fields on other tabs survive a save.
	 *
	 * @param string $group Option group name.
	 * @param mixed  $input Submitted values to validate.
	 */
	public static function sanitize( $group, $input ) {
		if ( Backups::writing() ) {
			return $input; }
		$saved = self::raw( $group );
		if ( self::stale_form( $group ) ) {
			add_settings_error( $group, 'aquila_stale', __( 'Settings changed since this form was opened, or the form was incomplete. Reload and review the current values before saving. No changes were applied.', 'aquila-admin-theme' ) );
			return $saved;
		}
		if ( ! is_array( $input ) ) {
			return $saved;
		}
		$schema = self::schema();
		foreach ( $schema[ $group ] ?? array() as $key => $field ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}
			if ( Network::locked( $group, $key ) ) {
				continue;
			}
			if ( 'css' === $field[0] && ! current_user_can( 'edit_css' ) ) {
				add_settings_error( $group, $key, __( 'You cannot edit custom CSS. The previous value was retained.', 'aquila-admin-theme' ) );
				continue;
			}
			$value = self::parse( $field, $input[ $key ] );
			if ( is_wp_error( $value ) ) {
				add_settings_error( $group, $key, $value->get_error_message() );
			} else {
				$saved[ $key ] = $value;
			}
		}
		return $saved;
	}

	/**
	 * Register the option groups and their validation callbacks.
	 */
	public static function register() {
		foreach ( self::schema( false ) as $group => $fields ) {
			// Keep the historical general option group for old bookmarks/forms.
			$option_group = 'aquila_settings' === $group ? 'aquilaGeneralSettings' : $group;
			register_setting(
				$option_group,
				$group,
				array(
					'type'              => 'array',
					'sanitize_callback' => static function ( $input ) use ( $group ) {
						return self::sanitize( $group, $input );
					},
				)
			);
		}
	}

	/**
	 * Return the translated label for an option group.
	 *
	 * @param string $group Option group name.
	 */
	public static function group_label( $group ) {
		$labels = array(
			'aquila_settings'          => __( 'Behaviour', 'aquila-admin-theme' ),
			'aquilaLogoSettings'       => __( 'Logos & login images', 'aquila-admin-theme' ),
			'aquilaColourSettings'     => __( 'Colours', 'aquila-admin-theme' ),
			'aquilaAppearanceSettings' => __( 'Design and layout', 'aquila-admin-theme' ),
			'aquilaWorkspaceSettings'  => __( 'Workspace defaults', 'aquila-admin-theme' ),
			'aquilaCustomCss'          => __( 'Custom CSS', 'aquila-admin-theme' ),
		);
		return $labels[ $group ] ?? $group;
	}

	/**
	 * Register this component's administration menu.
	 */
	public static function menu() {
		add_options_page( __( 'Aquila Settings', 'aquila-admin-theme' ), __( 'Aquila', 'aquila-admin-theme' ), 'manage_options', 'aquilaSettings', array( __CLASS__, 'page' ) );
	}

	/**
	 * Accessible sections shared by navigation and settings search.
	 */
	public static function tabs() {
		$tabs = array(
			'appearance'      => array( 'aquilaAppearanceSettings', __( 'Design & layout', 'aquila-admin-theme' ) ),
			'coloursettings'  => array( 'aquilaColourSettings', __( 'Colours', 'aquila-admin-theme' ) ),
			'logosettings'    => array( 'aquilaLogoSettings', __( 'Logos & login images', 'aquila-admin-theme' ) ),
			'workspace'       => array( 'aquilaWorkspaceSettings', __( 'Workspace defaults', 'aquila-admin-theme' ) ),
			'generalsettings' => array( 'aquila_settings', __( 'Behaviour', 'aquila-admin-theme' ) ),
			'customcss'       => array( 'aquilaCustomCss', __( 'Custom CSS', 'aquila-admin-theme' ) ),
			'backups'         => array( '', __( 'Backups & import', 'aquila-admin-theme' ) ),
			'help'            => array( '', __( 'Help & diagnostics', 'aquila-admin-theme' ) ),
		);
		if ( ! current_user_can( 'edit_css' ) ) {
			unset( $tabs['customcss'] );
		}
		return $tabs;
	}

	/**
	 * Render the authorized settings page for this component.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tabs = self::tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection; saving uses the Settings API nonce.
		$tab   = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'appearance';
		$tab   = isset( $tabs[ $tab ] ) ? $tab : 'appearance';
		$group = $tabs[ $tab ][0];
		?>
		<div class="wrap aq-settings">
			<div class="aq-settings-heading"><span class="aq-eyebrow">AQUILA / <?php echo esc_html( AQUILA_ADMIN_THEME_VERSION ); ?></span>
			<h1><?php esc_html_e( 'Your workspace, your way.', 'aquila-admin-theme' ); ?></h1>
			<p><?php esc_html_e( 'Tune the colours, branding and everyday details of your admin area.', 'aquila-admin-theme' ); ?></p></div>
			<hr class="wp-header-end">
			<?php // WordPress options-head.php renders Settings API feedback above this page. ?>
			<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Aquila settings', 'aquila-admin-theme' ); ?>">
				<?php foreach ( $tabs as $id => $info ) : ?>
					<a class="nav-tab <?php echo $id === $tab ? 'nav-tab-active' : ''; ?>" <?php echo $id === $tab ? 'aria-current="page"' : ''; ?> href="
					<?php
					echo esc_url(
						add_query_arg(
							array(
								'page' => 'aquilaSettings',
								'tab'  => $id,
							),
							admin_url( 'options-general.php' )
						)
					);
					?>
										"><?php echo esc_html( $info[1] ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php
			SettingsTools::search();
			if ( 'help' === $tab ) {
				SettingsTools::page();
				echo '</div>';
				return;
			}
			if ( 'backups' === $tab ) {
				Backups::page();
				echo '</div>';
				return; }
			?>
			<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post" class="aq-card aq-settings-form">
				<input type="hidden" name="aquila_expected" value="<?php echo esc_attr( self::hash( $group ) ); ?>">
				<input type="hidden" name="aquila_network_expected" value="<?php echo esc_attr( Network::hash() ); ?>">
				<?php
				if ( 'aquilaColourSettings' === $group ) {
					Appearance::preview(); }
				?>
				<?php settings_fields( 'aquila_settings' === $group ? 'aquilaGeneralSettings' : $group ); ?>
				<?php if ( 'aquila_settings' === $group ) : ?>
					<p class="description"><?php esc_html_e( 'Existing Aquila preferences are kept during upgrades. Standard widgets must be enabled here for the individual dashboard widget switches to take effect.', 'aquila-admin-theme' ); ?></p>
				<?php endif; ?>
				<table class="form-table" role="presentation"><colgroup><col class="aq-field-label"><col></colgroup><tbody>
					<?php foreach ( self::schema()[ $group ] as $key => $field ) : ?>
						<?php self::section( $group, $key ); ?>
						<tr<?php echo 'aquilaColourSettings' === $group && in_array( $key, self::surface_colours(), true ) ? ' class="aq-surface-colour-row"' : ''; ?>><th scope="row"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[2] ); ?></label></th><td>
							<?php
							if ( Network::locked( $group, $key ) ) {
								echo '<fieldset disabled>'; }
							?>
							<?php
							$surface = 'aquilaColourSettings' === $group && in_array( $key, self::surface_colours(), true );
							if ( $surface ) {
								echo '<fieldset class="aq-page-colour-controls"' . ( self::on( 'full_color' ) ? '' : ' disabled' ) . '>';
							}
							self::field( $group, $key, $field );
							if ( $surface ) {
								echo '</fieldset>';
							}
							?>
							<?php SettingsTools::dependency( $group, $key ); ?>
							<?php
							if ( Network::locked( $group, $key ) ) {
								echo '</fieldset><p class="description">' . esc_html__( 'Managed by your network administrator. Your saved site choice is retained.', 'aquila-admin-theme' ) . '</p>'; }
							?>
						</td></tr>
					<?php endforeach; ?>
				</tbody></table>
				<?php submit_button(); ?>
				<input type="hidden" name="aquila_complete" value="1">
			</form>
			<?php Backups::reset_form( $group ); ?>
			<p class="description"><?php esc_html_e( 'Changes apply to this site. Disabling or removing Aquila keeps its saved settings. Dashboard actions always follow the user’s WordPress permissions.', 'aquila-admin-theme' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Render a settings section heading and description.
	 *
	 * @param string $group Option group name.
	 * @param string $key Setting or destination identifier.
	 */
	private static function section( $group, $key ) {
		$sections = array(
			'aquilaAppearanceSettings' => array(
				'enabled'      => __( 'Theme and layout', 'aquila-admin-theme' ),
				'brand_name'   => __( 'Site identity', 'aquila-admin-theme' ),
				'dashboard'    => __( 'Dashboard overview and welcome', 'aquila-admin-theme' ),
				'welcome'      => __( 'Overview panels', 'aquila-admin-theme' ),
				'draft'        => __( 'Standard WordPress widgets', 'aquila-admin-theme' ),
				'remove_howdy' => __( 'Toolbar', 'aquila-admin-theme' ),
				'login_extra'  => __( 'Login welcome', 'aquila-admin-theme' ),
			),
			'aquilaLogoSettings'       => array(
				'aquila_new_logo'  => __( 'Brand images', 'aquila-admin-theme' ),
				'logo_destination' => __( 'Public toolbar logo link', 'aquila-admin-theme' ),
				'login_background' => __( 'Login screen', 'aquila-admin-theme' ),
			),
			'aquila_settings'          => array(
				'aquila_chk_dashBoxes'    => __( 'Dashboard widgets and support', 'aquila-admin-theme' ),
				'aquila_chk_postBlog'     => __( 'Labels, footer and notices', 'aquila-admin-theme' ),
				'aquila_chk_abLinks'      => __( 'Toolbar visibility', 'aquila-admin-theme' ),
				'aquila_chk_loginDisable' => __( 'Login styling', 'aquila-admin-theme' ),
			),
			'aquilaColourSettings'     => array(
				'aquila_primary_colour'   => __( 'Accents', 'aquila-admin-theme' ),
				'full_color'              => __( 'Page and surfaces', 'aquila-admin-theme' ),
				'aquila_menu_back_colour' => __( 'Navigation', 'aquila-admin-theme' ),
				'aquila_toolbar_colour'   => __( 'Toolbar', 'aquila-admin-theme' ),
				'aquila_success_colour'   => __( 'Status', 'aquila-admin-theme' ),
			),
			'aquilaWorkspaceSettings'  => array(
				'default_density'  => __( 'Spacing and text', 'aquila-admin-theme' ),
				'toolbar_pins'     => __( 'Toolbar shortcuts', 'aquila-admin-theme' ),
				'group_notices'    => __( 'Notices and forms', 'aquila-admin-theme' ),
				'excluded_screens' => __( 'Compatibility and data', 'aquila-admin-theme' ),
			),
		);
		if ( isset( $sections[ $group ][ $key ] ) ) {
			echo '<tr class="aq-section-heading"><td colspan="2"><h2 id="aq-section-' . esc_attr( $key ) . '">' . esc_html( $sections[ $group ][ $key ] ) . '</h2></td></tr>';
		}
	}

	/**
	 * Render a field using its validated schema and value.
	 *
	 * @param string $group Option group name.
	 * @param string $key Setting or destination identifier.
	 * @param array  $field Field schema definition.
	 * @param string $name Field name or supported identifier.
	 * @param mixed  $value Candidate field value.
	 * @param string $id HTML control identifier.
	 */
	public static function field( $group, $key, $field, $name = null, $value = null, $id = null ) {
		$name = null === $name ? $group . '[' . $key . ']' : $name;
		if ( null === $value && isset( self::colour_fallbacks()[ $key ] ) ) {
			$raw   = self::raw( $group );
			$value = Network::effective( $group, $key, $raw[ $key ] ?? '', array_key_exists( $key, $raw ) );
			$value = is_string( $value ) && sanitize_hex_color( $value ) ? $value : '';
		}
		$value = null === $value ? self::get( $group, $key ) : $value;
		$id    = null === $id ? $key : $id;
		if ( 'aquilaWorkspaceSettings' === $group && 'default_density' === $key ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="comfortable"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="compact" aria-describedby="aq-compact-description" ' . checked( $value, 'compact', false ) . '>';
			echo '<p class="description" id="aq-compact-description">' . esc_html__( 'Use the standard 32 px WordPress toolbar and 160 px sidebar, and reduce spacing in the dashboard, admin lists and settings forms. Users can override this in My workspace when personal display preferences are allowed.', 'aquila-admin-theme' ) . '</p>';
		} elseif ( 'aquilaColourSettings' === $group && 'full_color' === $key ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" aria-describedby="aq-full-color-description" ' . checked( $value, true, false ) . '>';
			echo '<p class="description" id="aq-full-color-description">' . esc_html__( 'Apply the page and surface colours below across the admin area. Switch off to use WordPress page colours. Your custom colours are kept and become editable again when you switch this on.', 'aquila-admin-theme' ) . '</p>';
		} elseif ( 'select' === $field[0] ) {
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( $field[3] as $id => $label ) {
				echo '<option value="' . esc_attr( $id ) . '" ' . selected( $value, $id, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'list' === $field[0] ) {
			Workspace::list_field( $name, $value, Workspace::field_choices( $key ), $id );
		} elseif ( 'checkbox' === $field[0] ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( $value, true, false ) . '>';
		} elseif ( 'css' === $field[0] ) {
			echo '<textarea class="large-text code" rows="8" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" maxlength="65536" spellcheck="false">' . esc_textarea( $value ) . '</textarea><p class="description">' . esc_html__( 'CSS only, up to 64 KB. HTML is not accepted. Disable overrides temporarily with AQUILA_DISABLE_CUSTOM_CSS in wp-config.php.', 'aquila-admin-theme' ) . '</p>';
		} elseif ( 'image' === $field[0] ) {
			echo '<div class="aq-logo-field"><input class="regular-text" type="url" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"> <button type="button" class="button aq-upload">' . esc_html__( 'Choose image', 'aquila-admin-theme' ) . '</button> <button type="button" class="button aq-clear">' . esc_html__( 'Remove', 'aquila-admin-theme' ) . '</button><img class="aq-logo-preview" alt="' . esc_attr( $field[2] ) . '" ' . ( $value ? 'src="' . esc_url( $value ) . '"' : 'hidden' ) . '></div>';
		} else {
			echo '<input type="' . ( 'number' === $field[0] ? 'number' : ( 'url' === $field[0] ? 'url' : 'text' ) ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="' . ( 'color' === $field[0] ? 'aq-color' : 'regular-text' ) . '"';
			if ( 'number' === $field[0] ) {
				echo ' min="' . (int) $field[3] . '" max="' . (int) $field[4] . '"';
			}
			echo '>';
		}
	}
}
