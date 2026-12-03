<?php
/**
 * Opt-in network defaults and locks. Existing site rows are never rewritten.
 *
 * @package Aquila_Admin_Theme
 */

namespace Aquila\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Apply reviewed network policies without destroying site preferences.
 */
final class Network {
	const OPTION  = 'aquila_network_settings';
	const HISTORY = 'aquila_network_history';

	/**
	 * Register the WordPress hooks for this component.
	 */
	public static function boot() {
		add_action( 'network_admin_menu', array( __CLASS__, 'menu' ) );
		foreach ( array( 'save', 'export', 'preview', 'import', 'restore', 'reset' ) as $action ) {
			add_action( 'admin_post_aquila_network_' . $action, array( __CLASS__, $action ) );
		}
	}

	/**
	 * Read this component's saved settings without applying display defaults.
	 */
	public static function raw() {
		return is_multisite() ? get_network_option( get_current_network_id(), self::OPTION, false ) : false;
	}

	/**
	 * Read historical page-colour policies under the moved Colours control.
	 *
	 * @param array $state Saved policy state.
	 */
	private static function moved_fields( $state ) {
		if ( ! is_array( $state ) || ! is_array( $state['rules'] ?? null ) || ! is_array( $state['rules']['aquilaAppearanceSettings'] ?? null ) || ! array_key_exists( 'full_color', $state['rules']['aquilaAppearanceSettings'] ) ) {
			return $state;
		}
		$colours = $state['rules']['aquilaColourSettings'] ?? array();
		if ( is_array( $colours ) && ! array_key_exists( 'full_color', $colours ) ) {
			$state['rules']['aquilaColourSettings'] = $colours + array( 'full_color' => $state['rules']['aquilaAppearanceSettings']['full_color'] );
		}
		return $state;
	}

	/**
	 * Resolve a network policy rule for a setting.
	 *
	 * @param string $group Option group name.
	 * @param string $key Setting or destination identifier.
	 */
	public static function rule( $group, $key ) {
		$state = self::moved_fields( self::raw() );
		if ( ! is_array( $state ) || ! in_array( $state['enabled'] ?? false, array( 1, '1', true ), true ) || ! is_array( $state['rules'] ?? null ) || ! is_array( $state['rules'][ $group ] ?? null ) || ! is_array( $state['rules'][ $group ][ $key ] ?? null ) ) {
			return null;
		}
		$rule  = $state['rules'][ $group ][ $key ];
		$field = Settings::schema( 'analytics_provider' === $key )[ $group ][ $key ] ?? null;
		if ( ! $field || ! array_key_exists( 'value', $rule ) || is_wp_error( Settings::parse( $field, $rule['value'] ) ) ) {
			return null;
		}
		return $rule;
	}

	/**
	 * Determine whether a setting is locked by network policy.
	 *
	 * @param string $group Option group name.
	 * @param string $key Setting or destination identifier.
	 */
	public static function locked( $group, $key ) {
		$rule = self::rule( $group, $key );
		return $rule && in_array( $rule['lock'] ?? false, array( 1, '1', true ), true );
	}

	/**
	 * Resolve the effective setting under the network policy.
	 *
	 * @param string $group Option group name.
	 * @param string $key Setting or destination identifier.
	 * @param mixed  $site_value Value saved by the individual site.
	 * @param bool   $exists Whether the individual site has saved a value.
	 */
	public static function effective( $group, $key, $site_value, $exists ) {
		$rule = self::rule( $group, $key );
		return $rule && ( is_network_admin() || ! $exists || in_array( $rule['lock'] ?? false, array( 1, '1', true ), true ) ) ? $rule['value'] : $site_value;
	}

	/**
	 * Calculate a revision hash for conflict detection.
	 */
	public static function hash() {
		return hash( 'sha256', maybe_serialize( array( self::raw() ) ) );
	}

	/**
	 * Return the saved revision history.
	 */
	public static function history() {
		$items = get_network_option( get_current_network_id(), self::HISTORY, array() );
		return is_array( $items ) ? array_slice(
			array_filter(
				$items,
				static function ( $item ) {
					return is_array( $item ) && isset( $item['id'], $item['time'] ) && is_string( $item['id'] ) && is_numeric( $item['time'] ) && array_key_exists( 'settings', $item );
				}
			),
			0,
			10
		) : array();
	}

	/**
	 * Validate only known fields; policy cannot contain arbitrary option names.
	 *
	 * @param mixed $input Submitted values to validate.
	 */
	public static function validate( $input ) {
		if ( ! is_array( $input ) || ! in_array( $input['enabled'] ?? null, array( 0, 1, '0', '1', true, false ), true ) || ! is_array( $input['rules'] ?? null ) ) {
			return new \WP_Error( 'network_format', __( 'Choose a valid network configuration.', 'aquila-admin-theme' ) );
		}
		$input = self::moved_fields( $input );
		$out   = array(
			'enabled' => $input['enabled'] ? 1 : 0,
			'rules'   => array(),
		);
		foreach ( Settings::schema() as $group => $fields ) {
			if ( isset( $input['rules'][ $group ] ) && ! is_array( $input['rules'][ $group ] ) ) {
				return new \WP_Error( 'network_group', __( 'A network section is invalid. No settings were changed.', 'aquila-admin-theme' ) );
			}
			if ( 'aquilaCustomCss' === $group && ! current_user_can( 'edit_css' ) ) {
				$existing = self::view()['rules'][ $group ] ?? array();
				if ( isset( $input['rules'][ $group ] ) && $input['rules'][ $group ] !== $existing ) {
					return new \WP_Error( 'network_css', __( 'You cannot edit custom CSS.', 'aquila-admin-theme' ) );
				}
				if ( $existing ) {
					$out['rules'][ $group ] = $existing;
				}
				continue;
			}
			foreach ( $fields as $key => $field ) {
				$rule = $input['rules'][ $group ][ $key ] ?? null;
				if ( null === $rule || ( is_array( $rule ) && isset( $rule['set'] ) && in_array( $rule['set'], array( 0, '0', false ), true ) ) ) {
					continue;
				}
				if ( ! is_array( $rule ) || ! array_key_exists( 'value', $rule ) || ! in_array( $rule['lock'] ?? 0, array( 0, 1, '0', '1', true, false ), true ) ) {
					return new \WP_Error( 'network_value', __( 'A network setting is invalid. No settings were changed.', 'aquila-admin-theme' ) );
				}
				$value = Settings::parse( $field, $rule['value'] );
				if ( is_wp_error( $value ) ) {
					return $value;
				}
				if ( 'css' === $field[0] && ! current_user_can( 'edit_css' ) ) {
					return new \WP_Error( 'network_css', __( 'You cannot edit custom CSS.', 'aquila-admin-theme' ) );
				}
				$out['rules'][ $group ][ $key ] = array(
					'value' => $value,
					'lock'  => ! empty( $rule['lock'] ) ? 1 : 0,
				);
			}
		}
		return $out;
	}

	/**
	 * Serialize policy writes with site saves that depend on the policy.
	 *
	 * @param mixed  $input Submitted values to validate.
	 * @param string $expected Expected revision token.
	 * @param bool   $remove Whether to remove the saved policy.
	 */
	public static function apply( $input, $expected, $remove = false ) {
		return Write_Lock::run(
			static function () use ( $input, $expected, $remove ) {
				return self::apply_locked( $input, $expected, $remove );
			},
			'network_busy'
		);
	}

	/**
	 * Apply a validated change while holding the write lock.
	 *
	 * @param mixed  $input Submitted values to validate.
	 * @param string $expected Expected revision token.
	 * @param bool   $remove Whether to remove the saved policy.
	 * @throws \RuntimeException When a write or store query fails; handled within this method.
	 */
	private static function apply_locked( $input, $expected, $remove = false ) {
		if ( ! is_multisite() || ! current_user_can( 'manage_network_options' ) ) {
			return new \WP_Error( 'network_forbidden', __( 'You cannot manage network settings.', 'aquila-admin-theme' ) );
		}
		$network = get_current_network_id();
		try {
			if ( ! is_string( $expected ) || ! hash_equals( self::hash(), $expected ) ) {
				return new \WP_Error( 'network_stale', __( 'Network settings changed. Reload and review them before saving.', 'aquila-admin-theme' ) );
			}
			$next = $remove && false === $input ? false : self::validate( $input );
			if ( is_wp_error( $next ) ) {
				return $next;
			}
			$before = self::raw();
			if ( $next === $before ) {
				return true;
			}
			$history     = array_merge(
				array(
					array(
						'id'       => wp_generate_uuid4(),
						'time'     => time(),
						'user'     => get_current_user_id(),
						'settings' => $before,
					),
				),
				self::history()
			);
				$history = array_slice( $history, 0, 10 );
			if ( strlen( maybe_serialize( $next ) ) > 262144 || ! update_network_option( $network, self::HISTORY, $history ) || ! Settings::values_equal( $history, get_network_option( $network, self::HISTORY ) ) ) {
				return new \WP_Error( 'network_backup', __( 'The network backup could not be saved. No settings were changed.', 'aquila-admin-theme' ) );
			}
			try {
				if ( false === $next ) {
					delete_network_option( $network, self::OPTION );
				} else {
					update_network_option( $network, self::OPTION, $next );
				}
				if ( self::raw() !== $next ) {
					throw new \RuntimeException( 'Network storage verification failed.' );
				}
			} catch ( \Throwable $error ) {
				if ( false === $before ) {
					delete_network_option( $network, self::OPTION );
				} else {
					update_network_option( $network, self::OPTION, $before );
				}
				return new \WP_Error( 'network_write', __( 'Network settings could not be saved. The previous configuration is available in network backups.', 'aquila-admin-theme' ) );
			}
			return true;
		} catch ( \Throwable $error ) {
			return new \WP_Error( 'network_write', __( 'Network settings could not be saved. Check the network backups before retrying.', 'aquila-admin-theme' ) );
		}
	}

	/**
	 * Require a permitted administrator and a valid request.
	 */
	private static function authorize() {
		if ( ! is_multisite() || ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( 'You cannot manage network settings.', 'aquila-admin-theme' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Finish an operation with its result notice and redirect.
	 *
	 * @param mixed $result Operation result.
	 */
	private static function complete( $result ) {
		if ( is_wp_error( $result ) ) {
			wp_die(
				esc_html( $result->get_error_message() ),
				'',
				array(
					'response'  => in_array( $result->get_error_code(), array( 'network_stale', 'network_busy' ), true ) ? 409 : 400,
					'back_link' => true,
				)
			);
		}
		wp_safe_redirect( network_admin_url( 'settings.php?page=aquilaNetwork&saved=1' ) );
		exit;
	}

	/**
	 * Authorize and save the submitted settings.
	 */
	public static function save() {
		self::authorize();
		Settings::require_post();
		check_admin_referer( 'aquila_network_save' );
		if ( empty( $_POST['network_complete'] ) ) {
			self::complete( new \WP_Error( 'network_form', __( 'The network form was incomplete. No settings were changed. Reload and try again.', 'aquila-admin-theme' ) ) );
		}
		$input    = isset( $_POST['policy'] ) && is_array( $_POST['policy'] ) ? wp_unslash( $_POST['policy'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- All fields validated by apply().
		$expected = isset( $_POST['expected'] ) && is_string( $_POST['expected'] ) ? sanitize_text_field( wp_unslash( $_POST['expected'] ) ) : '';
		self::complete( self::apply( $input, $expected ) );
	}

	/**
	 * Safe presentation of corrupt historical data; the raw row is retained.
	 */
	private static function view() {
		$stored = self::moved_fields( self::raw() );
		$state  = array(
			'enabled' => is_array( $stored ) && in_array( $stored['enabled'] ?? false, array( 1, '1', true ), true ) ? 1 : 0,
			'rules'   => array(),
		);
		if ( ! is_array( $stored ) || ! is_array( $stored['rules'] ?? null ) ) {
			return $state;
		}
		foreach ( Settings::schema() as $group => $fields ) {
			if ( ! is_array( $stored['rules'][ $group ] ?? null ) ) {
				continue;
			}
			foreach ( $fields as $key => $field ) {
				$rule = $stored['rules'][ $group ][ $key ] ?? null;
				if ( ! is_array( $rule ) || ! array_key_exists( 'value', $rule ) ) {
					continue;
				}
				$value = Settings::parse( $field, $rule['value'] );
				if ( ! is_wp_error( $value ) ) {
					$state['rules'][ $group ][ $key ] = array(
						'value' => $value,
						'lock'  => in_array( $rule['lock'] ?? false, array( 1, '1', true ), true ) ? 1 : 0,
					);
				}
			}
		}
		return $state;
	}

	/**
	 * Build the structured settings export document.
	 */
	public static function document() {
		return array(
			'format'         => 'aquila-network-settings',
			'schema'         => 1,
			'plugin_version' => AQUILA_ADMIN_THEME_VERSION,
			'policy'         => self::view(),
		);
	}

	/**
	 * Download the authorized settings export.
	 */
	public static function export() {
		self::authorize();
		check_admin_referer( 'aquila_network_export' );
		$json = Write_Lock::run(
			static function () {
				return Backups::encode_export( self::document() );
			},
			'network_busy'
		);
		if ( is_wp_error( $json ) ) {
			self::complete( $json );
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="aquila-network-settings.json"' );
		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download.
		exit;
	}

	/**
	 * Return the user-specific import preview storage key.
	 */
	private static function import_key() {
		return 'aquila_network_import_' . get_current_network_id() . '_' . get_current_user_id();
	}

	/**
	 * Apply and preview share type, token, policy and stale-state validation.
	 *
	 * @param string $token User-specific preview token.
	 */
	private static function import_state( $token ) {
		$state   = get_site_transient( self::import_key() );
		$invalid = new \WP_Error( 'network_stale', __( 'This network preview has expired. Preview the file again.', 'aquila-admin-theme' ) );
		if ( ! is_string( $token ) || '' === $token || ! is_array( $state ) || ! isset( $state['policy'] ) || ! is_array( $state['policy'] ) ) {
			return $invalid;
		}
		foreach ( array( 'token', 'hash' ) as $key ) {
			if ( ! isset( $state[ $key ] ) || ! is_string( $state[ $key ] ) ) {
				return $invalid;
			}
		}
		if ( ! hash_equals( $state['token'], hash( 'sha256', $token ) ) || ! hash_equals( $state['hash'], self::hash() ) ) {
			return $invalid;
		}
		$policy = self::validate( $state['policy'] );
		if ( is_wp_error( $policy ) ) {
			return $policy;
		}
		$state['policy'] = $policy;
		return $state;
	}

	/**
	 * Render the preview of a proposed settings change.
	 */
	public static function preview() {
		self::authorize();
		Settings::require_post();
		check_admin_referer( 'aquila_network_preview' );
		if ( empty( $_FILES['network_import']['tmp_name'] ) || ! is_string( $_FILES['network_import']['tmp_name'] ) || UPLOAD_ERR_OK !== ( $_FILES['network_import']['error'] ?? UPLOAD_ERR_NO_FILE ) || ! is_uploaded_file( $_FILES['network_import']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated upload.
			self::complete( new \WP_Error( 'network_upload', __( 'Choose a network JSON export.', 'aquila-admin-theme' ) ) );
		}
		$json     = file_get_contents( $_FILES['network_import']['tmp_name'], false, null, 0, Backups::JSON_LIMIT + 1 ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bounded validated upload.
		$document = is_string( $json ) && strlen( $json ) <= Backups::JSON_LIMIT ? json_decode( $json, true, 32 ) : null;
		if ( ! is_array( $document ) || 'aquila-network-settings' !== ( $document['format'] ?? '' ) || 1 !== ( $document['schema'] ?? null ) ) {
			self::complete( new \WP_Error( 'network_format', __( 'Choose a network JSON export no larger than 2 MB.', 'aquila-admin-theme' ) ) );
		}
		$token = Write_Lock::run(
			static function () use ( $document ) {
				$policy = self::validate( $document['policy'] ?? null );
				if ( is_wp_error( $policy ) ) {
					return $policy;
				}
				$token = wp_generate_password( 32, false, false );
				$state = array(
					'policy' => $policy,
					'hash'   => self::hash(),
					'token'  => hash( 'sha256', $token ),
				);
				if ( ! set_site_transient( self::import_key(), $state, 15 * MINUTE_IN_SECONDS ) ) {
					return new \WP_Error( 'network_stale', __( 'This network preview has expired. Preview the file again.', 'aquila-admin-theme' ) );
				}
				return $token;
			},
			'network_busy'
		);
		if ( is_wp_error( $token ) ) {
			self::complete( $token );
		}
		wp_safe_redirect( add_query_arg( 'review', $token, network_admin_url( 'settings.php?page=aquilaNetwork' ) ) );
		exit;
	}

	/**
	 * Apply a previously reviewed import.
	 */
	public static function import() {
		self::authorize();
		Settings::require_post();
		check_admin_referer( 'aquila_network_import' );
		$token = isset( $_POST['token'] ) && is_string( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		self::complete(
			Write_Lock::run(
				static function () use ( $token ) {
					$state = self::import_state( $token );
					if ( is_wp_error( $state ) ) {
						return $state;
					}
					$result = self::apply_locked( $state['policy'], $state['hash'] );
					if ( true === $result ) {
						delete_site_transient( self::import_key() );
					}
					return $result;
				},
				'network_busy'
			)
		);
	}

	/**
	 * Restore a selected settings revision after authorization.
	 */
	public static function restore() {
		self::authorize();
		Settings::require_post();
		check_admin_referer( 'aquila_network_restore' );
		$id       = isset( $_POST['backup'] ) && is_string( $_POST['backup'] ) ? sanitize_text_field( wp_unslash( $_POST['backup'] ) ) : '';
		$expected = isset( $_POST['expected'] ) && is_string( $_POST['expected'] ) ? sanitize_text_field( wp_unslash( $_POST['expected'] ) ) : '';
		foreach ( self::history() as $entry ) {
			if ( $id === $entry['id'] ) {
				self::complete( self::apply( $entry['settings'], $expected, false === $entry['settings'] ) );
			}
		}
		self::complete( new \WP_Error( 'network_backup', __( 'That network backup is no longer available.', 'aquila-admin-theme' ) ) );
	}

	/**
	 * Reset the requested settings after authorization.
	 */
	public static function reset() {
		self::authorize();
		Settings::require_post();
		check_admin_referer( 'aquila_network_reset' );
		$expected = isset( $_POST['expected'] ) && is_string( $_POST['expected'] ) ? sanitize_text_field( wp_unslash( $_POST['expected'] ) ) : '';
		if ( empty( $_POST['confirm_reset'] ) ) {
			self::complete( new \WP_Error( 'network_confirm', __( 'Confirm the network reset first.', 'aquila-admin-theme' ) ) );
		}
		self::complete(
			self::apply(
				array(
					'enabled' => 0,
					'rules'   => array(),
				),
				$expected
			)
		);
	}

	/**
	 * Register this component's administration menu.
	 */
	public static function menu() {
		add_submenu_page( 'settings.php', __( 'Aquila network settings', 'aquila-admin-theme' ), __( 'Aquila', 'aquila-admin-theme' ), 'manage_network_options', 'aquilaNetwork', array( __CLASS__, 'page' ) );
	}

	/**
	 * Render the operation form with its security fields.
	 *
	 * @param string $action Allowlisted operation name.
	 */
	private static function form( $action ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( 'preview' === $action ? ' enctype="multipart/form-data"' : '' ) . '><input type="hidden" name="action" value="aquila_network_' . esc_attr( $action ) . '"><input type="hidden" name="expected" value="' . esc_attr( self::hash() ) . '">';
		wp_nonce_field( 'aquila_network_' . $action );
	}

	/**
	 * Format a policy value for the review table.
	 *
	 * @param array $field Field schema definition.
	 * @param array $rule Resolved network rule.
	 */
	private static function review_value( $field, $rule ) {
		if ( ! is_array( $rule ) || ! array_key_exists( 'value', $rule ) ) {
			return __( 'Use the site’s choice', 'aquila-admin-theme' );
		}
		$value = $rule['value'];
		if ( 'checkbox' === $field[0] ) {
			$value = $value ? __( 'Enabled', 'aquila-admin-theme' ) : __( 'Disabled', 'aquila-admin-theme' );
		} elseif ( 'select' === $field[0] ) {
			$value = $field[3][ $value ] ?? $value;
		} elseif ( is_array( $value ) ) {
			$value = implode( ', ', Workspace::ids( $value ) );
		}
		return ( '' === $value ? __( 'Blank', 'aquila-admin-theme' ) : (string) $value ) . ' - ' . ( ! empty( $rule['lock'] ) ? __( 'Locked', 'aquila-admin-theme' ) : __( 'Default; site choices allowed', 'aquila-admin-theme' ) );
	}

	/**
	 * Render the network policy review table.
	 *
	 * @param array $policy Validated network policy.
	 */
	private static function review_table( $policy ) {
		$current = self::view();
		echo '<div class="aq-json-review"><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Setting', 'aquila-admin-theme' ) . '</th><th>' . esc_html__( 'Current', 'aquila-admin-theme' ) . '</th><th>' . esc_html__( 'Imported', 'aquila-admin-theme' ) . '</th></tr></thead><tbody>';
		echo '<tr><th>' . esc_html__( 'Network defaults and locks', 'aquila-admin-theme' ) . '</th><td>' . esc_html( $current['enabled'] ? __( 'Enabled', 'aquila-admin-theme' ) : __( 'Disabled', 'aquila-admin-theme' ) ) . '</td><td>' . esc_html( ! empty( $policy['enabled'] ) ? __( 'Enabled', 'aquila-admin-theme' ) : __( 'Disabled', 'aquila-admin-theme' ) ) . '</td></tr>';
		foreach ( Settings::schema() as $group => $fields ) {
			foreach ( $fields as $key => $field ) {
				$old = $current['rules'][ $group ][ $key ] ?? null;
				$new = $policy['rules'][ $group ][ $key ] ?? null;
				if ( $old !== $new ) {
					echo '<tr><th>' . esc_html( $field[2] ) . '</th><td>' . esc_html( self::review_value( $field, $old ) ) . '</td><td>' . esc_html( self::review_value( $field, $new ) ) . '</td></tr>';
				}
			}
		}
		echo '</tbody></table></div>';
	}

	/**
	 * Render the authorized settings page for this component.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			return;
		}
		$state = self::view();
		echo '<div class="wrap aq-settings"><h1>' . esc_html__( 'Aquila network settings', 'aquila-admin-theme' ) . '</h1><p>' . esc_html__( 'Network defaults apply only where a site has no saved choice. Locked values override site and personal choices without deleting them. Disabling network defaults restores each site’s saved choices.', 'aquila-admin-theme' ) . '</p>';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Feedback only; writes require POST and nonce.
		if ( isset( $_GET['saved'] ) ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Network settings saved. Site settings were retained.', 'aquila-admin-theme' ) . '</p></div>';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only per-user, per-network preview.
		$token = isset( $_GET['review'] ) && is_string( $_GET['review'] ) ? sanitize_text_field( wp_unslash( $_GET['review'] ) ) : '';
		if ( $token ) {
			$preview = self::import_state( $token );
			if ( is_wp_error( $preview ) ) {
				echo '<div class="notice notice-error"><p>' . esc_html( $preview->get_error_message() ) . '</p></div>';
			} else {
				echo '<section class="aq-card aq-settings-form"><h2>' . esc_html__( 'Review network import', 'aquila-admin-theme' ) . '</h2><p>' . esc_html__( 'Only this network policy will change. Site settings are retained. Review the values and locks below before applying.', 'aquila-admin-theme' ) . '</p>';
				self::review_table( $preview['policy'] );
				self::form( 'import' );
				echo '<input type="hidden" name="token" value="' . esc_attr( $token ) . '">';
				submit_button( __( 'Apply reviewed network import', 'aquila-admin-theme' ) );
				echo '</form></section>';
			}
		}
		echo '<section class="aq-card aq-settings-form">';
		self::form( 'save' );
		echo '<input type="hidden" name="policy[enabled]" value="0"><p><label><input type="checkbox" name="policy[enabled]" value="1" ' . checked( ! empty( $state['enabled'] ), true, false ) . '> ' . esc_html__( 'Enable network defaults and locks', 'aquila-admin-theme' ) . '</label></p>';
		foreach ( Settings::schema() as $group => $fields ) {
			if ( 'aquilaCustomCss' === $group && ! current_user_can( 'edit_css' ) ) {
				continue;
			}
			echo '<details class="aq-network-section"><summary>' . esc_html( Settings::group_label( $group ) ) . '</summary><table class="form-table" role="presentation"><tbody>';
			foreach ( $fields as $key => $field ) {
				$rule   = $state['rules'][ $group ][ $key ] ?? null;
				$prefix = 'policy[rules][' . $group . '][' . $key . ']';
				$id     = 'network-' . $group . '-' . $key;
				echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $field[2] ) . '</label></th><td><div class="aq-network-rule"><input type="hidden" name="' . esc_attr( $prefix . '[set]' ) . '" value="0"><label><input type="checkbox" name="' . esc_attr( $prefix . '[set]' ) . '" value="1" ' . checked( is_array( $rule ), true, false ) . '> ' . esc_html__( 'Use network value', 'aquila-admin-theme' ) . '</label><input type="hidden" name="' . esc_attr( $prefix . '[lock]' ) . '" value="0"><label><input type="checkbox" name="' . esc_attr( $prefix . '[lock]' ) . '" value="1" ' . checked( ! empty( $rule['lock'] ), true, false ) . '> ' . esc_html__( 'Lock on all sites', 'aquila-admin-theme' ) . '</label></div>';
				Settings::field( $group, $key, $field, $prefix . '[value]', is_array( $rule ) ? $rule['value'] : $field[1], $id );
				echo '</td></tr>';
			}
			echo '</tbody></table></details>';
		}
		submit_button( __( 'Save network settings', 'aquila-admin-theme' ) );
		echo '<input type="hidden" name="network_complete" value="1">';
		echo '</form></section><section class="aq-card aq-settings-form"><h2>' . esc_html__( 'Network export and import', 'aquila-admin-theme' ) . '</h2><p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=aquila_network_export' ), 'aquila_network_export' ) ) . '">' . esc_html__( 'Export network JSON', 'aquila-admin-theme' ) . '</a></p>';
		self::form( 'preview' );
		echo '<p><label for="network-import">' . esc_html__( 'Network JSON export (up to 2 MB)', 'aquila-admin-theme' ) . '</label> <input id="network-import" type="file" name="network_import" accept="application/json,.json" required></p>';
		submit_button( __( 'Preview network import', 'aquila-admin-theme' ), 'secondary' );
		echo '</form><h2>' . esc_html__( 'Network backups', 'aquila-admin-theme' ) . '</h2>';
		foreach ( self::history() as $entry ) {
			self::form( 'restore' );
			echo '<input type="hidden" name="backup" value="' . esc_attr( $entry['id'] ) . '"><p>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $entry['time'] ) ) . '</p>';
			submit_button( __( 'Restore this network configuration', 'aquila-admin-theme' ), 'secondary' );
			echo '</form>';
		}
		self::form( 'reset' );
		echo '<p><label><input type="checkbox" name="confirm_reset" value="1" required> ' . esc_html__( 'Remove network defaults and locks. Existing site choices are retained. A network backup is created first.', 'aquila-admin-theme' ) . '</label></p>';
		submit_button( __( 'Reset network configuration', 'aquila-admin-theme' ), 'secondary' );
		echo '</form></section></div>';
	}
}
