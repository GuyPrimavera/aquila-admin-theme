<?php
/**
 * Read-only settings discovery and allowlisted, administrator-only support details.
 *
 * @package Aquila_Admin_Theme
 */

namespace Aquila\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Explain effective settings and produce allowlisted support details.
 */
final class SettingsTools {
	/**
	 * Explain inheritance without changing saved or effective settings.
	 *
	 * @param string $group Option group name.
	 * @param string $key Setting or destination identifier.
	 */
	public static function source( $group, $key ) {
		$rule = Network::rule( $group, $key );
		$raw  = Settings::raw( $group );
		if ( Network::locked( $group, $key ) ) {
			return __( 'Source: locked network value. Your saved site choice is retained.', 'aquila-admin-theme' );
		}
		if ( $rule && ( is_network_admin() || ! array_key_exists( $key, $raw ) ) ) {
			return __( 'Source: network default.', 'aquila-admin-theme' );
		}
		if ( isset( Settings::colour_fallbacks()[ $key ] ) && empty( $raw[ $key ] ) ) {
			return __( 'Source: matching text colour, unless a network colour is set.', 'aquila-admin-theme' );
		}
		if ( array_key_exists( $key, $raw ) ) {
			$field = Settings::schema( 'analytics_provider' === $key )[ $group ][ $key ] ?? null;
			if ( $field && is_wp_error( Settings::parse( $field, $raw[ $key ] ) ) ) {
				return __( 'Source: saved site choice is invalid; a safe fallback is displayed.', 'aquila-admin-theme' );
			}
			return __( 'Source: saved site choice.', 'aquila-admin-theme' );
		}
		return __( 'Source: plugin default for this installation.', 'aquila-admin-theme' );
	}

	/**
	 * Explain the effective personal display without exporting preference payloads.
	 *
	 * @param string $key Setting or destination identifier.
	 */
	public static function display_source( $key ) {
		if ( ! in_array( $key, array( 'mode', 'density', 'font_size' ), true ) ) {
			return '';
		}
		$group = 'aquilaWorkspaceSettings';
		if ( ! Network::locked( $group, 'default_' . $key ) && Settings::get( $group, 'allow_personal' ) ) {
			$value = Workspace::get( $key );
			if ( 'inherit' !== $value && 0 !== $value ) {
				return __( 'Source: your personal preference.', 'aquila-admin-theme' );
			}
		}
		return self::source( $group, 'default_' . $key );
	}

	/**
	 * Summarize effective display settings.
	 */
	public static function display_summary() {
		echo '<table class="widefat aq-display-summary"><caption>' . esc_html__( 'Your effective display choices', 'aquila-admin-theme' ) . '</caption><thead><tr><th scope="col">' . esc_html__( 'Setting', 'aquila-admin-theme' ) . '</th><th scope="col">' . esc_html__( 'Effective value', 'aquila-admin-theme' ) . '</th></tr></thead><tbody>';
		foreach ( array(
			'density'   => __( 'Spacing', 'aquila-admin-theme' ),
			'font_size' => __( 'Text size', 'aquila-admin-theme' ),
		) as $key => $label ) {
			$value  = Workspace::display( $key );
			$labels = array(
				'brand'       => __( 'Saved brand colours', 'aquila-admin-theme' ),
				'light'       => __( 'Light', 'aquila-admin-theme' ),
				'dark'        => __( 'Dark', 'aquila-admin-theme' ),
				'system'      => __( 'Follow the device', 'aquila-admin-theme' ),
				'comfortable' => __( 'Comfortable', 'aquila-admin-theme' ),
				'compact'     => __( 'Compact', 'aquila-admin-theme' ),
			);
			$value  = $labels[ $value ] ?? $value;

			echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Describe a setting's dependent control.
	 *
	 * @param string $group Option group name.
	 * @param string $key Setting or destination identifier.
	 */
	public static function dependency( $group, $key ) {
		$message = '';
		if ( 'aquilaAppearanceSettings' === $group && in_array( $key, array( 'draft', 'health', 'activity', 'updates' ), true ) ) {
			$message = __( 'Requires “Keep standard dashboard widgets” in Behaviour. Screen Options also controls visibility for each user.', 'aquila-admin-theme' );
		}
		if ( 'aquilaAppearanceSettings' === $group && in_array( $key, array( 'login_title', 'login_message' ), true ) ) {
			$message = __( 'Displayed only when extra login text is enabled and Aquila login styling is active.', 'aquila-admin-theme' );
		}
		if ( $message ) {
			echo '<p class="description aq-setting-dependency">' . esc_html( $message ) . '</p>';
		}
	}

	/**
	 * Server-render the index; search is optional and never submits or hides form fields.
	 */
	public static function search() {
		$schema = Settings::schema( false );
		echo '<div class="aq-settings-search" hidden><label for="aq-settings-query">' . esc_html__( 'Find a setting', 'aquila-admin-theme' ) . '</label><input type="search" id="aq-settings-query" autocomplete="off" aria-controls="aq-settings-results" aria-describedby="aq-settings-search-hint"><p id="aq-settings-search-hint" class="description">' . esc_html__( 'Search all settings tabs. Choosing a result opens its field; save any changes before leaving this tab.', 'aquila-admin-theme' ) . '</p><p id="aq-search-status" class="screen-reader-text" role="status" aria-live="polite"></p><ul id="aq-settings-results" hidden>';
		foreach ( Settings::tabs() as $tab => $info ) {
			foreach ( $schema[ $info[0] ] ?? array() as $key => $field ) {
				$url = add_query_arg(
					array(
						'page' => 'aquilaSettings',
						'tab'  => $tab,
					),
					admin_url( 'options-general.php' )
				) . '#' . rawurlencode( $key );
				echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( $field[2] . ' - ' . $info[1] ) . '</a></li>';
			}
		}
		echo '</ul></div>';
	}

	/**
	 * No URLs, option payloads, users, paths, tokens or arbitrary plugin inventories.
	 */
	public static function report() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return array();
		}
		return array(
			'aquila'       => AQUILA_ADMIN_THEME_VERSION,
			'wordpress'    => get_bloginfo( 'version' ),
			'php'          => PHP_VERSION,
			'multisite'    => is_multisite(),
			'locale'       => determine_locale(),
			'environment'  => wp_get_environment_type(),
			'appearance'   => Appearance::mode(),
			'density'      => Workspace::display( 'density' ),
			'text_size'    => Workspace::display( 'font_size' ),
			'personal'     => (bool) Settings::get( 'aquilaWorkspaceSettings', 'allow_personal' ),
			'custom_css'   => defined( 'AQUILA_DISABLE_CUSTOM_CSS' ) && AQUILA_DISABLE_CUSTOM_CSS ? 'suspended' : 'available',
			'integrations' => Compatibility::support_versions(),
		);
	}

	/**
	 * Render the authorized settings page for this component.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<section class="aq-card aq-settings-form" aria-labelledby="aq-help-title"><h2 id="aq-help-title">' . esc_html__( 'Troubleshooting', 'aquila-admin-theme' ) . '</h2><p>' . esc_html__( 'Preview the report before copying it. It contains software versions and display choices, but no passwords, tokens, site addresses, saved CSS or branding text. Nothing is sent automatically.', 'aquila-admin-theme' ) . '</p>';
		echo '<p><label for="aq-report-screen">' . esc_html__( 'Screen to troubleshoot', 'aquila-admin-theme' ) . '</label> <select id="aq-report-screen"><option value="">' . esc_html__( 'Not specified', 'aquila-admin-theme' ) . '</option>';
		foreach ( Compatibility::screens() as $id => $label ) {
			// Dynamic plugin menu identifiers can contain arbitrary query strings: do not export them.
			if ( ! preg_match( '/^[a-z0-9_-]{1,80}$/i', $id ) ) {
				continue;
			}
			echo '<option value="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select></p><label for="aq-support-report">' . esc_html__( 'Report preview', 'aquila-admin-theme' ) . '</label><textarea class="large-text code" rows="14" id="aq-support-report" readonly>' . esc_textarea( wp_json_encode( self::report(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ) . '</textarea><p><button type="button" class="button aq-copy-report" hidden>' . esc_html__( 'Copy report', 'aquila-admin-theme' ) . '</button></p><p id="aq-copy-status" role="status" aria-live="polite"></p>';
		echo '<h3>' . esc_html__( 'Your effective display', 'aquila-admin-theme' ) . '</h3><p>' . esc_html__( 'My workspace can override spacing and text size when personal preferences are allowed. Colours are shared across this site. A network lock takes precedence.', 'aquila-admin-theme' ) . '</p>';
		self::display_summary();
		echo '<p><a href="' . esc_url( admin_url( 'index.php?page=aquilaWorkspace' ) ) . '">' . esc_html__( 'Open My workspace', 'aquila-admin-theme' ) . '</a> · <a href="' . esc_url( admin_url( 'options-general.php?page=aquilaSettings&aquila_native=1' ) ) . '">' . esc_html__( 'Open native recovery view', 'aquila-admin-theme' ) . '</a></p>';
		echo '<h3>' . esc_html__( 'Compatibility scope', 'aquila-admin-theme' ) . '</h3><p>' . esc_html__( 'An active adapter is not proof that every feature of that plugin has been tested. Public integration tests cover specific recorded workflows. Commercial integrations, connected services and manual screen-reader testing require separate verification. A native-style screen exclusion is a workaround, not a compatibility guarantee.', 'aquila-admin-theme' ) . '</p></section>';
	}
}
