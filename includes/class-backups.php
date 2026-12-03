<?php
/**
 * Versioned settings history and reviewed imports. Never changes capabilities or other plugins.
 *
 * @package Aquila_Admin_Theme
 */

namespace Aquila\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Validate, review and restore settings snapshots.
 */
final class Backups {
	const OPTION     = 'aquila_settings_history';
	const JSON_LIMIT = 2 * MB_IN_BYTES;
	/**
	 * Whether the component is applying a settings change.
	 *
	 * @var bool
	 */
	private static $writing = false;

	/**
	 * Register the WordPress hooks for this component.
	 */
	public static function boot() {
		foreach ( array_keys( Settings::schema( false ) ) as $group ) {
			add_filter( 'pre_update_option_' . $group, array( __CLASS__, 'before_save' ), 10, 3 );
		}
		foreach ( array( 'export', 'preview', 'import', 'restore', 'reset' ) as $action ) {
			add_action( 'admin_post_aquila_settings_' . $action, array( __CLASS__, $action ) );
		}
	}

	/**
	 * Report whether a settings mutation is in progress.
	 */
	public static function writing() {
		return self::$writing;
	}

	/**
	 * Return the option groups included in backups.
	 */
	public static function groups() {
		return array_merge( array_keys( Settings::schema( false ) ), array( 'aquilaAdminbarSettings', 'aquila_admin_theme_profile', 'aquilaDarkColourSettings' ) );
	}

	/**
	 * Read the current restorable settings snapshot.
	 */
	public static function snapshot() {
		$snapshot = array();
		foreach ( self::groups() as $group ) {
			$snapshot[ $group ] = get_option( $group, null );
		}
		return $snapshot;
	}

	/**
	 * Return the saved revision history.
	 */
	public static function history() {
		$history = get_option( self::OPTION, array() );
		return is_array( $history ) ? array_slice(
			array_filter(
				$history,
				static function ( $item ) {
					return is_array( $item ) && isset( $item['id'], $item['time'], $item['settings'], $item['reason'] ) && is_string( $item['id'] ) && is_numeric( $item['time'] ) && is_array( $item['settings'] ) && is_string( $item['reason'] );
				}
			),
			0,
			10
		) : array();
	}

	/**
	 * Capture the current settings before a change.
	 *
	 * @param string $reason Reason recorded with the settings revision.
	 */
	public static function capture( $reason ) {
		try {
			$entry = array(
				'id'             => wp_generate_uuid4(),
				'time'           => time(),
				'user'           => get_current_user_id(),
				'reason'         => sanitize_text_field( $reason ),
				'schema'         => 1,
				'plugin_version' => AQUILA_ADMIN_THEME_VERSION,
				'settings'       => self::snapshot(),
			);
			if ( strlen( maybe_serialize( $entry ) ) > 1048576 ) {
				return new \WP_Error( 'backup_size', __( 'The settings backup is too large. No settings were changed.', 'aquila-admin-theme' ) );
			}
			$history = array_merge( array( $entry ), self::history() );
			$history = array_slice( $history, 0, 10 );
			if ( ! update_option( self::OPTION, $history, false ) || ! Settings::values_equal( $history, get_option( self::OPTION ) ) ) {
				return new \WP_Error( 'backup_failed', __( 'The settings backup could not be saved. No settings were changed.', 'aquila-admin-theme' ) );
			}
			return $entry['id'];
		} catch ( \Throwable $error ) {
			return new \WP_Error( 'backup_failed', __( 'The settings backup could not be saved. No settings were changed.', 'aquila-admin-theme' ) );
		}
	}

	/**
	 * Capture a revision before WordPress saves an option.
	 *
	 * @param mixed $value Candidate field value.
	 * @param mixed $old_value Value before the option update.
	 * @param mixed $option Option name being updated.
	 */
	public static function before_save( $value, $old_value, $option ) {
		if ( self::$writing || Settings::values_equal( $value, $old_value ) ) {
			return $value;
		}
		$backup = self::capture( __( 'Before saving settings', 'aquila-admin-theme' ) );
		if ( is_wp_error( $backup ) ) {
			add_settings_error( $option, 'aquila_backup_failed', $backup->get_error_message() );
			return $old_value;
		}
		return $value;
	}

	/**
	 * Require a permitted administrator and a valid request.
	 */
	private static function authorize() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot manage Aquila settings.', 'aquila-admin-theme' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Stop the request with an actionable error.
	 *
	 * @param mixed $error Error to display.
	 * @param int   $status HTTP response status.
	 */
	private static function fail( $error, $status = 400 ) {
		wp_die(
			esc_html( is_wp_error( $error ) ? $error->get_error_message() : $error ),
			esc_html__( 'Aquila settings', 'aquila-admin-theme' ),
			array(
				'response'  => (int) $status,
				'back_link' => true,
			)
		);
	}

	/**
	 * Build the structured settings export document.
	 */
	public static function document() {
		$settings = array();
		foreach ( Settings::schema() as $group => $fields ) {
			foreach ( $fields as $key => $field ) {
				$settings[ $group ][ $key ] = Settings::get( $group, $key );
			}
		}
		return array(
			'format'         => 'aquila-settings',
			'schema'         => 1,
			'plugin_version' => AQUILA_ADMIN_THEME_VERSION,
			'settings'       => $settings,
		);
	}

	/**
	 * Bound downloadable JSON by the very same limit enforced on upload.
	 *
	 * @param array $document Structured export document.
	 */
	public static function encode_export( $document ) {
		$json = wp_json_encode( $document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( ! is_string( $json ) || strlen( $json ) > self::JSON_LIMIT ) {
			return new \WP_Error( 'export_size', __( 'These settings could not be exported as a JSON file within the 2 MB limit.', 'aquila-admin-theme' ) );
		}
		return $json;
	}

	/**
	 * Download the authorized settings export.
	 */
	public static function export() {
		self::authorize();
		check_admin_referer( 'aquila_settings_export' );
		$json = Write_Lock::run(
			static function () {
				return self::encode_export( self::document() );
			}
		);
		if ( is_wp_error( $json ) ) {
			self::fail( $json, 'settings_busy' === $json->get_error_code() ? 409 : 400 );
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="aquila-settings-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Encoded JSON download.
		exit;
	}

	/**
	 * Validate an import document before it can be applied.
	 *
	 * @param string $json JSON import document.
	 */
	public static function prepare_import( $json ) {
		if ( ! is_string( $json ) || strlen( $json ) > self::JSON_LIMIT ) {
			return new \WP_Error( 'import_size', __( 'Choose an Aquila JSON export no larger than 2 MB.', 'aquila-admin-theme' ) );
		}
		$document = json_decode( $json, true, 32 );
		if ( ! is_array( $document ) || 'aquila-settings' !== ( $document['format'] ?? '' ) || 1 !== ( $document['schema'] ?? 0 ) || ! isset( $document['settings'] ) || ! is_array( $document['settings'] ) ) {
			return new \WP_Error( 'import_format', __( 'This is not a supported Aquila settings export.', 'aquila-admin-theme' ) );
		}
		// Older exports stored the page-colour switch under Design & layout.
		$legacy  = $document['settings']['aquilaAppearanceSettings'] ?? null;
		$colours = $document['settings']['aquilaColourSettings'] ?? array();
		if ( is_array( $legacy ) && array_key_exists( 'full_color', $legacy ) && is_array( $colours ) && ! array_key_exists( 'full_color', $colours ) ) {
			$document['settings']['aquilaColourSettings'] = $colours + array( 'full_color' => $legacy['full_color'] );
		}
		$changes = array();
		foreach ( Settings::schema() as $group => $fields ) {
			if ( ! array_key_exists( $group, $document['settings'] ) || null === $document['settings'][ $group ] ) {
				continue;
			}
			if ( ! is_array( $document['settings'][ $group ] ) ) {
				return new \WP_Error( 'import_group', __( 'The import contains an invalid settings section.', 'aquila-admin-theme' ) );
			}
			$input = array_intersect_key( $document['settings'][ $group ], $fields );
			foreach ( array_keys( $input ) as $key ) {
				if ( Network::locked( $group, $key ) ) {
					unset( $input[ $key ] );
				}
			}
			if ( ! $input ) {
				continue;
			}
			foreach ( $input as $key => $value ) {
				if ( ( 'checkbox' === $fields[ $key ][0] && ! in_array( $value, array( 0, 1, '0', '1', true, false ), true ) ) || ( 'list' === $fields[ $key ][0] && ( ! is_array( $value ) || Workspace::ids( $value ) !== array_values( $value ) ) ) ) {
					return new \WP_Error( 'import_value', __( 'The import contains invalid choices. No settings were changed.', 'aquila-admin-theme' ) );
				}
				if ( 'checkbox' === $fields[ $key ][0] ) {
					$input[ $key ] = $value ? 1 : 0;
				}
			}
			$before    = count( get_settings_errors() );
			$candidate = Settings::sanitize( $group, $input );
			if ( count( get_settings_errors() ) > $before ) {
				return new \WP_Error( 'import_value', __( 'The import contains invalid values. No settings were changed.', 'aquila-admin-theme' ) );
			}
			foreach ( $input as $key => $value ) {
				$effective = 'checkbox' === $fields[ $key ][0] ? (bool) $candidate[ $key ] : $candidate[ $key ];
				if ( Settings::get( $group, $key ) !== $effective ) {
					$changes[ $group ] = $candidate;
					break;
				}
			}
		}
		return $changes;
	}

	/**
	 * Validate and apply a settings change under the write lock.
	 *
	 * @param array  $changes Validated option-group changes.
	 * @param string $reason Reason recorded with the settings revision.
	 */
	public static function apply( $changes, $reason ) {
		return Write_Lock::run(
			static function () use ( $changes, $reason ) {
				return self::apply_locked( $changes, $reason );
			}
		);
	}

	/**
	 * Apply a validated change while holding the write lock.
	 *
	 * @param array  $changes Validated option-group changes.
	 * @param string $reason Reason recorded with the settings revision.
	 * @throws \RuntimeException When a write or store query fails; handled within this method.
	 */
	private static function apply_locked( $changes, $reason ) {
		if ( ! current_user_can( 'manage_options' ) || ! is_array( $changes ) || array_diff( array_keys( $changes ), self::groups() ) ) {
			return new \WP_Error( 'settings_forbidden', __( 'These settings cannot be applied.', 'aquila-admin-theme' ) );
		}
		if ( self::$writing ) {
			return new \WP_Error( 'settings_busy', __( 'Another settings change is in progress. Try again shortly.', 'aquila-admin-theme' ) );
		}
		if ( array_key_exists( 'aquilaCustomCss', $changes ) && ! Settings::values_equal( get_option( 'aquilaCustomCss', null ), $changes['aquilaCustomCss'] ) && ! current_user_can( 'edit_css' ) ) {
			return new \WP_Error( 'css_forbidden', __( 'You cannot restore or change custom CSS.', 'aquila-admin-theme' ) );
		}
		$before = self::snapshot();
		$backup = self::capture( $reason );
		if ( is_wp_error( $backup ) ) {
			return $backup;
		}
		$attempted     = array();
		self::$writing = true;
		try {
			foreach ( $changes as $group => $value ) {
				$attempted[ $group ] = $value;
				if ( null === $value ) {
					delete_option( $group );
				} else {
					update_option( $group, $value );
				}
				if ( ! Settings::values_equal( get_option( $group, null ), $value ) ) {
					throw new \RuntimeException( 'Settings storage verification failed.' );
				}
			}
		} catch ( \Throwable $error ) {
			$restored = true;
			foreach ( array_reverse( $attempted, true ) as $old_group => $attempted_value ) {
				try {
					$old     = $before[ $old_group ];
					$current = get_option( $old_group, null );
					if ( Settings::values_equal( $current, $old ) ) {
						continue; }
					// Do not overwrite a later edit or an option outside this operation.
					if ( ! Settings::values_equal( $current, $attempted_value ) ) {
						$restored = false;
						continue;
					}
					if ( null === $old ) {
						delete_option( $old_group );
					} else {
						update_option( $old_group, $old ); }
					$restored = Settings::values_equal( get_option( $old_group, null ), $old ) && $restored;
				} catch ( \Throwable $rollback_error ) {
					$restored = false;
				}
			}
			return new \WP_Error( 'settings_write', $restored ? __( 'The settings could not be saved. The previous configuration was restored; a backup is also available.', 'aquila-admin-theme' ) : __( 'The settings could not be fully restored automatically. The previous configuration is available in Aquila settings backups.', 'aquila-admin-theme' ) );

		} finally {
			self::$writing = false;
		}
		return true;
	}

	/**
	 * Render the preview of a proposed settings change.
	 */
	public static function preview() {
		self::authorize();
		Settings::require_post();
		check_admin_referer( 'aquila_settings_preview' );
		if ( empty( $_FILES['aquila_import']['tmp_name'] ) || ! is_string( $_FILES['aquila_import']['tmp_name'] ) || UPLOAD_ERR_OK !== ( $_FILES['aquila_import']['error'] ?? UPLOAD_ERR_NO_FILE ) || ! is_uploaded_file( $_FILES['aquila_import']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated upload; file name and path are never saved or executed.
			self::fail( __( 'Choose a JSON export to preview.', 'aquila-admin-theme' ) );
		}
		$json  = file_get_contents( $_FILES['aquila_import']['tmp_name'], false, null, 0, self::JSON_LIMIT + 1 ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bounded read of a validated local upload.
		$token = Write_Lock::run(
			static function () use ( $json ) {
				$changes = self::prepare_import( $json );
				if ( is_wp_error( $changes ) ) {
					return $changes;
				}
				$token = strtolower( wp_generate_password( 32, false, false ) );
				$state = array(
					'changes'      => $changes,
					'token'        => hash( 'sha256', $token ),
					'hash'         => hash( 'sha256', maybe_serialize( self::snapshot() ) ),
					'network_hash' => Network::hash(),
				);
				if ( ! set_transient( self::import_key(), $state, 15 * MINUTE_IN_SECONDS ) ) {
					return new \WP_Error( 'import_preview', __( 'This import preview is no longer available.', 'aquila-admin-theme' ) );
				}
				return $token;
			}
		);
		if ( is_wp_error( $token ) ) {
			self::fail( $token, 'settings_busy' === $token->get_error_code() ? 409 : 400 );
		}
		wp_safe_redirect( add_query_arg( 'review', $token, admin_url( 'options-general.php?page=aquilaSettings&tab=backups' ) ) );
		exit;
	}

	/**
	 * Return the user-specific import preview storage key.
	 */
	private static function import_key() {
		return 'aquila_import_' . get_current_blog_id() . '_' . get_current_user_id();
	}

	/**
	 * A cached preview is untrusted state; both review and apply validate the same contract.
	 *
	 * @param string $token User-specific preview token.
	 */
	private static function import_state( $token ) {
		$state   = get_transient( self::import_key() );
		$invalid = new \WP_Error( 'import_preview', __( 'This import preview is no longer available.', 'aquila-admin-theme' ) );
		if ( ! is_string( $token ) || '' === $token || ! is_array( $state ) ) {
			return $invalid;
		}
		foreach ( array( 'token', 'hash', 'network_hash' ) as $key ) {
			if ( ! isset( $state[ $key ] ) || ! is_string( $state[ $key ] ) ) {
				return $invalid;
			}
		}
		$schema = Settings::schema();
		if ( ! isset( $state['changes'] ) || ! is_array( $state['changes'] ) || array_diff( array_keys( $state['changes'] ), array_keys( $schema ) ) || ! hash_equals( $state['token'], hash( 'sha256', $token ) ) ) {
			return $invalid;
		}
		if ( ! hash_equals( $state['hash'], hash( 'sha256', maybe_serialize( self::snapshot() ) ) ) || ! hash_equals( $state['network_hash'], Network::hash() ) ) {
			return new \WP_Error( 'import_stale', __( 'The preview expired or settings changed since preview. Preview the file again before applying it.', 'aquila-admin-theme' ) );
		}
		foreach ( $state['changes'] as $group => $values ) {
			if ( ! is_array( $values ) ) {
				return $invalid;
			}
			$candidate = Settings::raw( $group );
			foreach ( $values as $key => $value ) {
				// Preserve unchanged legacy/extension values, including their original types.
				if ( array_key_exists( $key, $candidate ) && Settings::values_equal( $candidate[ $key ], $value ) ) {
					continue;
				}
				if ( ! isset( $schema[ $group ][ $key ] ) || Network::locked( $group, $key ) ) {
					return $invalid;
				}
				$parsed = Settings::parse( $schema[ $group ][ $key ], $value );
				if ( is_wp_error( $parsed ) ) {
					return $invalid;
				}
				$candidate[ $key ] = $parsed;
			}
			$state['changes'][ $group ] = $candidate;
		}
		return $state;
	}

	/**
	 * Render the proposed changes before applying an import.
	 *
	 * @param string $token User-specific preview token.
	 */
	private static function review( $token ) {
		$state = self::import_state( $token );
		if ( is_wp_error( $state ) ) {
			self::fail( $state, 409 );
		}
		$changes = $state['changes'];
		echo '<section class="aq-card aq-settings-form" aria-labelledby="aq-import-review-title"><h2 id="aq-import-review-title">' . esc_html__( 'Review settings import', 'aquila-admin-theme' ) . '</h2><p>' . esc_html__( 'Only recognised Aquila settings are merged. Existing extension keys, access rules and the original upgrade profile are preserved. Nothing has been saved yet.', 'aquila-admin-theme' ) . '</p><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Setting', 'aquila-admin-theme' ) . '</th><th>' . esc_html__( 'Current', 'aquila-admin-theme' ) . '</th><th>' . esc_html__( 'Imported', 'aquila-admin-theme' ) . '</th></tr></thead><tbody>';
		foreach ( $changes as $group => $values ) {
			$raw = Settings::raw( $group );
			foreach ( Settings::schema()[ $group ] as $key => $field ) {
				if ( ! array_key_exists( $key, $values ) ) {
					continue;
				}
				if ( array_key_exists( $key, $raw ) && Settings::values_equal( $raw[ $key ], $values[ $key ] ) ) {
					continue;
				}
				$current = Settings::get( $group, $key );
				$next    = 'checkbox' === $field[0] ? (bool) $values[ $key ] : $values[ $key ];
				if ( $current !== $next ) {
					echo '<tr><th>' . esc_html( $field[2] ) . '</th><td>' . esc_html( wp_json_encode( $current ) ) . '</td><td>' . esc_html( wp_json_encode( $next ) ) . '</td></tr>';
				}
			}
		}
		echo '</tbody></table><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="aquila_settings_import"><input type="hidden" name="token" value="' . esc_attr( $token ) . '">';
		wp_nonce_field( 'aquila_settings_import' );
		if ( $changes ) {
			submit_button( __( 'Apply reviewed import', 'aquila-admin-theme' ) );
		} else {
			echo '<p>' . esc_html__( 'There are no changes to apply.', 'aquila-admin-theme' ) . '</p>';
		}
		echo '<a href="' . esc_url( admin_url( 'options-general.php?page=aquilaSettings&tab=backups' ) ) . '">' . esc_html__( 'Cancel import', 'aquila-admin-theme' ) . '</a></form></section>';
	}

	/**
	 * Apply a previously reviewed import.
	 */
	public static function import() {
		self::authorize();
		Settings::require_post();
		check_admin_referer( 'aquila_settings_import' );
		$token = isset( $_POST['token'] ) && is_string( $_POST['token'] ) ? sanitize_key( wp_unslash( $_POST['token'] ) ) : '';
		self::complete(
			Write_Lock::run(
				static function () use ( $token ) {
					$state = self::import_state( $token );
					if ( is_wp_error( $state ) ) {
						return $state;
					}
					$result = self::apply_locked( $state['changes'], __( 'Before importing settings', 'aquila-admin-theme' ) );
					if ( true === $result ) {
						delete_transient( self::import_key() );
					}
					return $result;
				}
			)
		);
	}

	/**
	 * Calculate the current settings revision token.
	 */
	private static function revision() {
		return hash( 'sha256', maybe_serialize( array( self::snapshot(), Network::hash() ) ) );
	}

	/**
	 * Render a revision token for stale-form detection.
	 *
	 * @param string $revision Previously reviewed revision token.
	 */
	private static function revision_field( $revision ) {
		echo '<input type="hidden" name="aquila_revision" value="' . esc_attr( $revision ) . '">';
	}

	/**
	 * Restore and reset verify their revision inside the same lock as the write.
	 *
	 * @param callable $operation Operation to execute under the settings lock.
	 */
	private static function change_reviewed( callable $operation ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Both callers verify their action nonce.
		$expected = isset( $_POST['aquila_revision'] ) && is_string( $_POST['aquila_revision'] ) ? sanitize_text_field( wp_unslash( $_POST['aquila_revision'] ) ) : '';
		return Write_Lock::run(
			static function () use ( $expected, $operation ) {
				if ( ! hash_equals( self::revision(), $expected ) ) {
					return new \WP_Error( 'settings_stale', __( 'Settings changed since this form was opened, or the form was incomplete. Reload and review the current values before saving. No changes were applied.', 'aquila-admin-theme' ) );
				}
				return $operation();
			}
		);
	}

	/**
	 * Restore a selected settings revision after authorization.
	 */
	public static function restore() {
		self::authorize();
		Settings::require_post();
		check_admin_referer( 'aquila_settings_restore' );
		$id = isset( $_POST['backup'] ) && is_string( $_POST['backup'] ) ? sanitize_text_field( wp_unslash( $_POST['backup'] ) ) : '';
		self::complete(
			self::change_reviewed(
				static function () use ( $id ) {
					foreach ( self::history() as $entry ) {
						if ( $id === $entry['id'] ) {
							return self::apply_locked( array_intersect_key( $entry['settings'], array_flip( self::groups() ) ), __( 'Before restoring a backup', 'aquila-admin-theme' ) );
						}
					}
					return new \WP_Error( 'backup_missing', __( 'That backup is no longer available.', 'aquila-admin-theme' ) );
				}
			)
		);
	}

	/**
	 * Reset the requested settings after authorization.
	 */
	public static function reset() {
		self::authorize();
		Settings::require_post();
		check_admin_referer( 'aquila_settings_reset' );
		$group  = isset( $_POST['group'] ) && is_string( $_POST['group'] ) ? sanitize_text_field( wp_unslash( $_POST['group'] ) ) : '';
		$schema = Settings::schema();
		if ( ( 'all' !== $group && ! isset( $schema[ $group ] ) ) || empty( $_POST['confirm_reset'] ) ) {
			self::fail( __( 'Choose a settings section and confirm its reset.', 'aquila-admin-theme' ) );
		}
		self::complete(
			self::change_reviewed(
				static function () use ( $group ) {
					if ( 'all' === $group ) {
						return self::reset_all_locked();
					}
					$defaults = Settings::raw( $group );
					foreach ( Settings::schema()[ $group ] as $key => $field ) {
						$defaults[ $key ] = $field[1];
					}
					return self::apply_locked( array( $group => $defaults ), __( 'Before resetting a section', 'aquila-admin-theme' ) );
				}
			)
		);
	}

	/**
	 * Reset site configuration only after apply() has durably saved a full snapshot.
	 */
	public static function reset_all() {
		return Write_Lock::run(
			static function () {
				return self::reset_all_locked();
			}
		);
	}

	/**
	 * Reset all supported settings while holding the write lock.
	 */
	private static function reset_all_locked() {
		$defaults                               = array_fill_keys( self::groups(), null );
		$defaults['aquila_admin_theme_profile'] = 'modern';
		return self::apply_locked( $defaults, __( 'Before restoring all defaults', 'aquila-admin-theme' ) );
	}

	/**
	 * Finish an operation with its result notice and redirect.
	 *
	 * @param mixed $result Operation result.
	 */
	private static function complete( $result ) {
		if ( is_wp_error( $result ) ) {
			$code = $result->get_error_code();
			if ( in_array( $code, array( 'settings_busy', 'settings_stale', 'import_stale', 'import_preview' ), true ) ) {
				self::fail( $result, 409 );
			}
			self::fail( $result, 'backup_missing' === $code ? 404 : 400 );
		}
		wp_safe_redirect( admin_url( 'options-general.php?page=aquilaSettings&tab=backups&applied=1' ) );
		exit;
	}

	/**
	 * Render the authorized reset form for an option group.
	 *
	 * @param string $group Option group name.
	 */
	public static function reset_form( $group ) {
		echo '<details class="aq-reset-form"><summary>' . esc_html__( 'Reset this section', 'aquila-admin-theme' ) . '</summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="aquila_settings_reset"><input type="hidden" name="group" value="' . esc_attr( $group ) . '">';
		wp_nonce_field( 'aquila_settings_reset' );
		self::revision_field( self::revision() );
		echo '<p><label><input type="checkbox" name="confirm_reset" value="1" required> ' . esc_html__( 'Reset this section to its defaults. Other sections and extension settings are retained. A backup will be created first.', 'aquila-admin-theme' ) . '</label></p>';
		submit_button( __( 'Reset this section', 'aquila-admin-theme' ), 'secondary', 'aq-reset-submit', false );
		echo '</form></details>';
	}

	/**
	 * Render the authorized settings page for this component.
	 */
	public static function page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only, per-user preview; applying still requires a POST nonce.
		if ( isset( $_GET['review'] ) && is_string( $_GET['review'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Per-user transient and token checked by review().
			self::review( sanitize_key( wp_unslash( $_GET['review'] ) ) );
			return;
		}
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only feedback following authenticated POST.
		if ( isset( $_GET['applied'] ) ) {
			echo '<div class="notice notice-success" role="status"><p>' . esc_html__( 'Your settings have been applied. The previous configuration is available below.', 'aquila-admin-theme' ) . '</p></div>';
		}
		echo '<section class="aq-card aq-settings-form"><h2>' . esc_html__( 'Export settings', 'aquila-admin-theme' ) . '</h2><p>' . esc_html__( 'Download this site’s Aquila settings. User preferences, passwords and other plugins’ settings are excluded.', 'aquila-admin-theme' ) . '</p><a class="button" download="aquila-settings.json" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=aquila_settings_export' ), 'aquila_settings_export' ) ) . '">' . esc_html__( 'Download JSON export', 'aquila-admin-theme' ) . '</a><h2>' . esc_html__( 'Import settings', 'aquila-admin-theme' ) . '</h2><form enctype="multipart/form-data" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="aquila_settings_preview">';
		wp_nonce_field( 'aquila_settings_preview' );
		echo '<p><label for="aquila_import">' . esc_html__( 'Aquila JSON export (up to 2 MB)', 'aquila-admin-theme' ) . '</label> <input type="file" id="aquila_import" name="aquila_import" accept="application/json,.json" required></p>';
		submit_button( __( 'Preview import', 'aquila-admin-theme' ), 'secondary', 'submit', false );
		echo '</form></section><section class="aq-card aq-settings-form"><h2>' . esc_html__( 'Settings backups', 'aquila-admin-theme' ) . '</h2><p>' . esc_html__( 'The ten most recent configurations are retained for this site. Restoring creates another backup first. These backups cover Aquila settings only, not the WordPress database or site files.', 'aquila-admin-theme' ) . '</p>';
		$history  = self::history();
		$revision = self::revision();
		if ( ! $history ) {
			echo '<p>' . esc_html__( 'A backup will appear here when Aquila settings are next changed.', 'aquila-admin-theme' ) . '</p>';
		}
		foreach ( $history as $entry ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="aq-backup-row"><input type="hidden" name="action" value="aquila_settings_restore"><input type="hidden" name="backup" value="' . esc_attr( $entry['id'] ) . '"><span>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $entry['time'] ) . ' - ' . $entry['reason'] ) . '</span> ';
			wp_nonce_field( 'aquila_settings_restore' );
			self::revision_field( $revision );
			submit_button( __( 'Restore this configuration', 'aquila-admin-theme' ), 'secondary', 'aq-restore-' . $entry['id'], false );
			echo '</form>';
		}
		echo '</section><section class="aq-card aq-settings-form aq-reset-form"><h2>' . esc_html__( 'Restore all defaults', 'aquila-admin-theme' ) . '</h2><p>' . esc_html__( 'Start again with Aquila’s factory settings for this site, including colours, branding, layout, behaviour and custom CSS. A backup of the complete current configuration is saved before anything changes. If the backup cannot be saved, the reset will not run.', 'aquila-admin-theme' ) . '</p><p class="description">' . esc_html__( 'Your backup history and personal workspace preferences are retained. Network policies still apply.', 'aquila-admin-theme' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="aquila_settings_reset"><input type="hidden" name="group" value="all">';
		wp_nonce_field( 'aquila_settings_reset' );
		self::revision_field( $revision );
		echo '<p><label><input type="checkbox" name="confirm_reset" value="1" required> ' . esc_html__( 'I want to restore all Aquila site settings to their defaults.', 'aquila-admin-theme' ) . '</label></p>';
		echo '<button type="submit" id="aq-reset-all" name="aq-reset-all" class="button button-secondary">' . esc_html__( 'Back up and restore all defaults', 'aquila-admin-theme' ) . '</button>';
		echo '</form></section>';
	}
}
