<?php
/**
 * Site-scoped, current-user workspace preferences. Never grants capabilities.
 *
 * @package Aquila_Admin_Theme
 */

namespace Aquila\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Manage per-user workspace preferences.
 */
final class Workspace {
	/**
	 * Register the WordPress hooks for this component.
	 */
	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_aquila_workspace', array( __CLASS__, 'save' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'account_link' ), 9999 );
	}

	/**
	 * Return the user-meta key for workspace preferences.
	 */
	public static function meta_key() {
		return $GLOBALS['wpdb']->get_blog_prefix() . 'aquila_workspace';
	}

	/**
	 * Read this component's saved settings without applying display defaults.
	 */
	public static function raw() {
		$value = get_user_meta( get_current_user_id(), self::meta_key(), true );
		return is_array( $value ) ? $value : array();
	}

	/**
	 * Return the available personal dashboard panels.
	 */
	public static function panels() {
		return array(
			'welcome'     => __( 'Welcome banner', 'aquila-admin-theme' ),
			'stats'       => __( 'Site totals', 'aquila-admin-theme' ),
			'performance' => __( 'Publishing activity', 'aquila-admin-theme' ),
			'commerce'    => __( 'WooCommerce overview', 'aquila-admin-theme' ),
			'actions'     => __( 'Quick actions', 'aquila-admin-theme' ),
			'analytics'   => __( 'Analytics', 'aquila-admin-theme' ),
			'favourites'  => __( 'Favourites', 'aquila-admin-theme' ),
		);
	}

	/**
	 * Return the default personal workspace preferences.
	 */
	public static function defaults() {
		return array(
			'mode'           => 'inherit',
			'density'        => 'inherit',
			'font_size'      => 0,
			'group_notices'  => 'inherit',
			'toolbar_custom' => 0,
			'toolbar_pins'   => array(),
			'toolbar_order'  => array(),
			'toolbar_hidden' => array(),
			'toolbar_more'   => array(),
			'panels_order'   => array_keys( self::panels() ),
			'hidden_panels'  => array(),
			'quick_actions'  => array( 'post', 'page', 'product', 'customize', 'plugins', 'updates', 'profile' ),
			'favourites'     => array(),
		);
	}

	/**
	 * IDs are opaque existing item keys, never URLs, HTML, capabilities or selectors.
	 *
	 * @param mixed $input Submitted values to validate.
	 */
	public static function ids( $input ) {
		if ( is_string( $input ) ) {
			$input = preg_split( '/[\s,]+/', $input );
		}
		if ( ! is_array( $input ) ) {
			return array();
		}
		$out = array();
		foreach ( array_slice( $input, 0, 100 ) as $id ) {
			if ( is_string( $id ) && false === strpos( $id, '//' ) && preg_match( '/^[a-zA-Z0-9_.:\/-]{1,100}$/D', $id ) ) {
				$out[] = $id;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Validate submitted settings while preserving unrelated saved values.
	 *
	 * @param mixed $input Submitted values to validate.
	 * @param array $saved Previously saved preferences.
	 */
	public static function sanitize( $input, $saved = array() ) {
		if ( ! is_array( $input ) ) {
			return $saved;
		}
		$choices = array(
			'mode'          => array( 'inherit', 'brand', 'light', 'dark', 'system' ),
			'density'       => array( 'inherit', 'comfortable', 'compact' ),
			'group_notices' => array( 'inherit', 'on', 'off' ),
		);
		foreach ( $choices as $key => $values ) {
			if ( isset( $input[ $key ] ) && in_array( $input[ $key ], $values, true ) ) {
				$saved[ $key ] = $input[ $key ];
			}
		}
		if ( isset( $input['font_size'] ) && is_scalar( $input['font_size'] ) && in_array( (string) $input['font_size'], array( '0', '13', '14', '15', '16', '17', '18' ), true ) ) {
			$saved['font_size'] = (int) $input['font_size'];
		}
		if ( isset( $input['toolbar_custom'] ) && in_array( $input['toolbar_custom'], array( 0, 1, '0', '1' ), true ) ) {
			$saved['toolbar_custom'] = (int) $input['toolbar_custom'];
		}
		foreach ( array( 'toolbar_pins', 'toolbar_order', 'toolbar_hidden', 'toolbar_more', 'panels_order', 'hidden_panels', 'quick_actions', 'favourites' ) as $key ) {
			if ( array_key_exists( $key, $input ) && ( is_array( $input[ $key ] ) || is_string( $input[ $key ] ) ) ) {
				$saved[ $key ] = self::ids( $input[ $key ] );
			}
		}
		return $saved;
	}

	/**
	 * Resolve a validated effective value.
	 *
	 * @param string $key Setting or destination identifier.
	 */
	public static function get( $key ) {
		$defaults = self::defaults();
		$values   = self::sanitize( self::raw() );
		if ( 'group_notices' === $key && Network::locked( 'aquilaWorkspaceSettings', 'group_notices' ) ) {
			return 'inherit';
		}
		if ( in_array( $key, array( 'mode', 'density', 'font_size' ), true ) && Network::locked( 'aquilaWorkspaceSettings', 'default_' . $key ) ) {
			return $defaults[ $key ];
		}
		if ( in_array( $key, array( 'toolbar_pins', 'toolbar_order', 'toolbar_hidden', 'toolbar_more' ), true ) && Network::locked( 'aquilaWorkspaceSettings', $key ) ) {
			return Settings::get( 'aquilaWorkspaceSettings', $key );
		}
		if ( in_array( $key, array( 'mode', 'density', 'font_size' ), true ) && ! Settings::get( 'aquilaWorkspaceSettings', 'allow_personal' ) ) {
			return $defaults[ $key ];
		}
		return $values[ $key ] ?? ( $defaults[ $key ] ?? null );
	}

	/**
	 * Resolve a personal display preference.
	 *
	 * @param string $key Setting or destination identifier.
	 */
	public static function display( $key ) {
		$value = self::get( $key );
		return 'inherit' === $value || 0 === $value ? Settings::get( 'aquilaWorkspaceSettings', 'default_' . $key ) : $value;
	}

	/**
	 * Register this component's administration menu.
	 */
	public static function menu() {
		add_submenu_page( 'index.php', __( 'My workspace', 'aquila-admin-theme' ), __( 'My workspace', 'aquila-admin-theme' ), 'read', 'aquilaWorkspace', array( __CLASS__, 'page' ) );
	}

	/**
	 * Add the personal workspace shortcut to the account menu.
	 *
	 * @param \WP_Admin_Bar $bar WordPress toolbar instance.
	 */
	public static function account_link( $bar ) {
		if ( Plugin::active() && isset( self::actions()['workspace'] ) ) {
			$bar->add_node(
				array(
					'id'     => 'aquila-workspace',
					'parent' => 'user-actions',
					'title'  => __( 'My workspace', 'aquila-admin-theme' ),
					'href'   => admin_url( 'index.php?page=aquilaWorkspace' ),
				)
			);
		}
	}

	/**
	 * Authorize and save the submitted settings.
	 */
	public static function save() {
		Settings::require_post();
		if ( ! current_user_can( 'read' ) ) {
			wp_die( esc_html__( 'You cannot change these preferences.', 'aquila-admin-theme' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'aquila_workspace' );
		$input  = isset( $_POST['prefs'] ) && is_array( $_POST['prefs'] ) ? wp_unslash( $_POST['prefs'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated field by field below.
		$result = self::store( $input, isset( $_POST['reset_preferences'] ) );
		if ( is_wp_error( $result ) ) {
			wp_die(
				esc_html( $result->get_error_message() ),
				'',
				array(
					'response'  => 500,
					'back_link' => true,
				)
			);
		}
		wp_safe_redirect( admin_url( 'index.php?page=aquilaWorkspace&saved=1' ) );
		exit;
	}

	/**
	 * A no-op is successful; a failed store must not display a saved confirmation.
	 *
	 * @param mixed $input Submitted values to validate.
	 * @param bool  $reset Whether to reset personal preferences.
	 */
	private static function store( $input, $reset ) {
		$user = get_current_user_id();
		$key  = self::meta_key();
		try {
			if ( $reset ) {
				delete_user_meta( $user, $key );
				$saved = ! metadata_exists( 'user', $user, $key );
			} else {
				$next = self::sanitize( $input, self::raw() );
				// Metadata APIs unslash values; preserve opaque extension strings and JSON.
				update_user_meta( $user, $key, map_deep( $next, 'addslashes_strings_only' ) );
				$saved = Settings::values_equal( get_user_meta( $user, $key, true ), $next );
			}
		} catch ( \Throwable $error ) {
			$saved = false;
		}
		return $saved ? true : new \WP_Error( 'workspace_write', __( 'Your preferences could not be saved. Try again shortly.', 'aquila-admin-theme' ) );
	}

	/**
	 * Return the permitted actions for the current user.
	 */
	public static function actions() {
		$items = array();
		foreach ( array(
			'post'    => __( 'New post', 'aquila-admin-theme' ),
			'page'    => __( 'New page', 'aquila-admin-theme' ),
			'product' => __( 'Add product', 'aquila-admin-theme' ),
		) as $type => $label ) {
			$object = get_post_type_object( $type );
			if ( $object ) {
				$items[ $type ] = array(
					'label'      => $label,
					'capability' => $object->cap->create_posts,
					'url'        => admin_url( 'post-new.php' . ( 'post' === $type ? '' : '?post_type=' . $type ) ),
					'icon'       => 'edit',
					'parent'     => 'post' === $type ? 'edit.php' : 'edit.php?post_type=' . $type,
					'slug'       => 'post-new.php' . ( 'post' === $type ? '' : '?post_type=' . $type ),
				);
			}
		}
		$items += array(
			'customize' => array(
				'label'      => __( 'Customise', 'aquila-admin-theme' ),
				'capability' => 'edit_theme_options',
				'url'        => admin_url( wp_is_block_theme() ? 'site-editor.php' : 'customize.php' ),
				'icon'       => 'admin-appearance',
				'parent'     => 'themes.php',
				'slug'       => wp_is_block_theme() ? 'site-editor.php' : 'customize.php',
			),
			'plugins'   => array(
				'label'      => __( 'Add plugin', 'aquila-admin-theme' ),
				'capability' => 'install_plugins',
				'url'        => self_admin_url( 'plugin-install.php' ),
				'icon'       => 'admin-plugins',
				'parent'     => 'plugins.php',
				'slug'       => 'plugin-install.php',
			),
			'updates'   => array(
				'label'      => __( 'Check updates', 'aquila-admin-theme' ),
				'capability' => 'update_core',
				'url'        => self_admin_url( 'update-core.php' ),
				'icon'       => 'update',
				'parent'     => 'index.php',
				'slug'       => 'update-core.php',
			),
			'media'     => array(
				'label'      => __( 'Upload media', 'aquila-admin-theme' ),
				'capability' => 'upload_files',
				'url'        => admin_url( 'media-new.php' ),
				'icon'       => 'upload',
				'parent'     => 'upload.php',
				'slug'       => 'media-new.php',
			),
			'profile'   => array(
				'label'      => __( 'My profile', 'aquila-admin-theme' ),
				'capability' => 'read',
				'url'        => admin_url( 'profile.php' ),
				'icon'       => 'admin-users',
				'parent'     => 'users.php',
				'slug'       => 'profile.php',
			),
			'workspace' => array(
				'label'      => __( 'My workspace', 'aquila-admin-theme' ),
				'capability' => 'read',
				'url'        => admin_url( 'index.php?page=aquilaWorkspace' ),
				'icon'       => 'admin-generic',
				'parent'     => 'index.php',
				'slug'       => 'aquilaWorkspace',
			),
		);
		$items  = apply_filters( 'aquila_workspace_actions', $items );
		if ( ! is_array( $items ) ) {
			return array();
		}
		return array_filter( $items, array( Compatibility::class, 'action_allowed' ) );
	}

	/**
	 * Return the permitted action links.
	 *
	 * @param string $key Setting or destination identifier.
	 */
	public static function action_links( $key ) {
		$available = self::actions();
		foreach ( self::get( $key ) as $id ) {
			if ( ! isset( $available[ $id ] ) || ( 'profile' === $id && 'quick_actions' === $key && current_user_can( 'edit_posts' ) ) ) {
				continue;
			}
			$item = $available[ $id ];
			echo '<a href="' . esc_url( $item['url'] ) . '"><span class="dashicons dashicons-' . esc_attr( $item['icon'] ?? 'admin-links' ) . '" aria-hidden="true"></span><span>' . esc_html( $item['label'] ) . '</span></a>';
		}
	}

	/**
	 * Return the permitted choices for a workspace field.
	 *
	 * @param string $key Setting or destination identifier.
	 */
	public static function field_choices( $key ) {
		if ( in_array( $key, array( 'toolbar_pins', 'toolbar_order', 'toolbar_hidden', 'toolbar_more' ), true ) ) {
			return Toolbar::catalog();
		}
		if ( 'excluded_screens' === $key ) {
			return Compatibility::screens();
		}
		if ( 'panels_order' === $key ) {
			return array_diff_key( self::panels(), Dashboard::widget_panels() );
		}
		if ( 'hidden_panels' === $key ) {
			return self::panels();
		}
		$labels = array();
		foreach ( self::actions() as $id => $item ) {
			$labels[ $id ] = $item['label'];
		}
		return $labels;
	}

	/**
	 * Accessible ordering buttons complement optional dragging. Hidden fields carry stable keys.
	 *
	 * @param string $name Field name or supported identifier.
	 * @param mixed  $value Candidate field value.
	 * @param array  $choices Permitted control choices.
	 * @param string $id HTML control identifier.
	 * @param bool   $ordered Whether destination order is significant.
	 */
	public static function list_field( $name, $value, $choices, $id, $ordered = null ) {
		$ordered = null === $ordered ? false !== strpos( $id, 'order' ) : $ordered;
		$value   = self::ids( $value );
		echo '<input type="hidden" name="' . esc_attr( $name ) . '[]" value="">';
		$available = array_keys( $choices );
		if ( $ordered ) {
			$choices = array_replace( array_fill_keys( $value, '' ), $choices );
		}
		echo '<ul class="aq-choice-list ' . ( $ordered ? 'aq-sort-list' : '' ) . '" id="' . esc_attr( $id ) . '">';
		foreach ( $choices as $key => $label ) {
			if ( '' === $label ) {
				continue;
			}
			echo '<li draggable="' . ( $ordered ? 'true' : 'false' ) . '"><label>';
			if ( $ordered ) {
				echo '<input type="hidden" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $key ) . '">';
			} else {
				echo '<input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $key ) . '" ' . checked( in_array( $key, $value, true ), true, false ) . '> ';
			}
			echo '<span>' . esc_html( $label ) . '</span></label>';
			if ( $ordered ) {
				echo '<span class="aq-sort-buttons"><button type="button" class="button aq-move-up" aria-label="' . esc_attr( sprintf( /* translators: %s: shortcut or panel name. */ __( 'Move %s up', 'aquila-admin-theme' ), $label ) ) . '">↑</button><button type="button" class="button aq-move-down" aria-label="' . esc_attr( sprintf( /* translators: %s: shortcut or panel name. */ __( 'Move %s down', 'aquila-admin-theme' ), $label ) ) . '">↓</button></span>';
			}
			echo '</li>';
		}
		echo '</ul>';
		foreach ( array_diff( $value, $available ) as $unavailable ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $unavailable ) . '">';
		}
		if ( ! $choices ) {
			echo '<p class="description">' . esc_html__( 'Visit an admin screen with toolbar shortcuts, then return here. Saved unavailable choices are retained.', 'aquila-admin-theme' ) . '</p>';
		}
	}

	/**
	 * Render a personal workspace selection control.
	 *
	 * @param string $key Setting or destination identifier.
	 * @param string $label Visible control label.
	 * @param array  $choices Permitted control choices.
	 */
	private static function select( $key, $label, $choices ) {
		echo '<p><label for="aq-pref-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label> <select id="aq-pref-' . esc_attr( $key ) . '" name="prefs[' . esc_attr( $key ) . ']">';
		foreach ( $choices as $value => $text ) {
			echo '<option value="' . esc_attr( $value ) . '" ' . selected( self::get( $key ), $value, false ) . '>' . esc_html( $text ) . '</option>';
		}
		echo '</select></p>';
	}

	/**
	 * Render the authorized settings page for this component.
	 */
	public static function page() {
		if ( ! current_user_can( 'read' ) ) {
			return;
		}
		echo '<div class="wrap aq-settings"><h1>' . esc_html__( 'My workspace', 'aquila-admin-theme' ) . '</h1><p>' . esc_html__( 'Personal preferences apply only to your account on this site. Site branding and access permissions stay under administrator control.', 'aquila-admin-theme' ) . '</p>';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only confirmation after a nonce-protected save.
		if ( isset( $_GET['saved'] ) ) {
			echo '<div class="notice notice-success" role="status"><p>' . esc_html__( 'Your workspace preferences have been saved.', 'aquila-admin-theme' ) . '</p></div>';
		}
		SettingsTools::display_summary();
		echo '<form class="aq-card aq-settings-form aq-track-changes" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post"><input type="hidden" name="action" value="aquila_workspace">';
		wp_nonce_field( 'aquila_workspace' );
		echo '<h2 id="aq-display">' . esc_html__( 'Display', 'aquila-admin-theme' ) . '</h2>';
		if ( Settings::get( 'aquilaWorkspaceSettings', 'allow_personal' ) ) {
			self::select(
				'density',
				__( 'Spacing', 'aquila-admin-theme' ),
				array(
					'inherit'     => __( 'Site default', 'aquila-admin-theme' ),
					'comfortable' => __( 'Comfortable', 'aquila-admin-theme' ),
					'compact'     => __( 'Compact', 'aquila-admin-theme' ),
				)
			);
			self::select(
				'font_size',
				__( 'Text size', 'aquila-admin-theme' ),
				array(
					0  => __( 'Site default', 'aquila-admin-theme' ),
					13 => '13 px',
					14 => '14 px',
					15 => '15 px',
					16 => '16 px',
					17 => '17 px',
					18 => '18 px',
				)
			);
		} else {
			echo '<p>' . esc_html__( 'Your administrator manages display preferences for this site.', 'aquila-admin-theme' ) . '</p>';
		}
		self::select(
			'group_notices',
			__( 'Supported informational notices', 'aquila-admin-theme' ),
			array(
				'inherit' => __( 'Site default', 'aquila-admin-theme' ),
				'on'      => __( 'Group into a notices panel', 'aquila-admin-theme' ),
				'off'     => __( 'Show in their original positions', 'aquila-admin-theme' ),
			)
		);
		echo '<h2 id="aq-personal-toolbar">' . esc_html__( 'Toolbar', 'aquila-admin-theme' ) . '</h2><input type="hidden" name="prefs[toolbar_custom]" value="0"><label><input type="checkbox" name="prefs[toolbar_custom]" value="1" ' . checked( self::get( 'toolbar_custom' ), 1, false ) . '> ' . esc_html__( 'Use my own toolbar choices', 'aquila-admin-theme' ) . '</label><p>' . esc_html__( 'Pinned shortcuts appear when space allows. They remain available in More on smaller screens. Unavailable items stay saved without becoming accessible.', 'aquila-admin-theme' ) . '</p><h3>' . esc_html__( 'Pinned shortcuts', 'aquila-admin-theme' ) . '</h3>';
		self::list_field( 'prefs[toolbar_pins]', self::get( 'toolbar_pins' ), Toolbar::catalog(), 'aq-toolbar-pins' );
		echo '<h3>' . esc_html__( 'Shortcut order', 'aquila-admin-theme' ) . '</h3>';
		self::list_field( 'prefs[toolbar_order]', self::get( 'toolbar_order' ), Toolbar::catalog(), 'aq-toolbar-order', true );
		echo '<h3>' . esc_html__( 'Hidden shortcuts', 'aquila-admin-theme' ) . '</h3><p class="description">' . esc_html__( 'Hide selected optional actions. This changes presentation, not access permissions. Unpinned actions remain in More unless hidden here.', 'aquila-admin-theme' ) . '</p>';
		self::list_field( 'prefs[toolbar_hidden]', self::get( 'toolbar_hidden' ), Toolbar::catalog(), 'aq-toolbar-hidden' );
		echo '<h3>' . esc_html__( 'Always keep in More', 'aquila-admin-theme' ) . '</h3>';
		self::list_field( 'prefs[toolbar_more]', self::get( 'toolbar_more' ), Toolbar::catalog(), 'aq-toolbar-more' );
		foreach ( array(
			'panels_order'  => __( 'Dashboard panel order', 'aquila-admin-theme' ),
			'hidden_panels' => __( 'Hide these dashboard panels', 'aquila-admin-theme' ),
			'quick_actions' => __( 'Quick actions', 'aquila-admin-theme' ),
			'favourites'    => __( 'Favourite destinations', 'aquila-admin-theme' ),
		) as $key => $label ) {
			echo '<h2 id="aq-personal-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</h2>';
			self::list_field( 'prefs[' . $key . ']', self::get( $key ), self::field_choices( $key ), 'aq-' . $key );
			if ( 'panels_order' === $key ) {
				echo '<p class="description">' . esc_html__( 'Arrange Publishing activity, Quick actions and Favourites on the Dashboard by dragging their widget headers. WordPress saves their positions for your account.', 'aquila-admin-theme' ) . '</p>';
			}
		}
		echo '<p class="description">' . esc_html__( 'Standard WordPress dashboard widgets can still be arranged and hidden using their own controls and Screen Options.', 'aquila-admin-theme' ) . '</p>';
		submit_button( __( 'Save my workspace', 'aquila-admin-theme' ) );
		echo '</form><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="aq-reset-form"><input type="hidden" name="action" value="aquila_workspace"><input type="hidden" name="reset_preferences" value="1">';
		wp_nonce_field( 'aquila_workspace' );
		echo '<button type="submit" id="aq-pref-reset" name="aq-pref-reset" class="button button-secondary">' . esc_html__( 'Use site defaults for my workspace', 'aquila-admin-theme' ) . '</button>';
		echo '</form></div>';
	}
}
