<?php
/**
 * Optional, capability-aware analytics providers. No tracking or remote calls at startup.
 *
 * @package Aquila_Admin_Theme
 */

namespace Aquila\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Expose allowlisted analytics integrations.
 */
final class Analytics {
	/**
	 * Return the available analytics provider definitions.
	 */
	public static function providers() {
		$providers = array();
		if ( defined( 'GOOGLESITEKIT_VERSION' ) ) {
			$providers['site-kit'] = array(
				'label'      => __( 'Google Site Kit', 'aquila-admin-theme' ),
				'capability' => 'googlesitekit_view_dashboard',
				'url'        => admin_url( 'admin.php?page=googlesitekit-dashboard' ),
			);
		}
		if ( doing_filter( 'aquila_analytics_providers' ) ) {
			return $providers;
		}
		try {
			$providers = apply_filters( 'aquila_analytics_providers', $providers );
		} catch ( \Throwable $error ) {
			return $providers;
		}
		if ( ! is_array( $providers ) ) {
			return array();
		}
		return array_filter(
			$providers,
			static function ( $provider ) {
				return is_array( $provider ) && isset( $provider['label'], $provider['capability'], $provider['url'] ) && is_string( $provider['label'] ) && is_string( $provider['capability'] ) && is_string( $provider['url'] );
			}
		);
	}

	/**
	 * Return the permitted choices for this control.
	 */
	public static function choices() {
		$choices = array();
		foreach ( self::providers() as $id => $provider ) {
			$choices[ $id ] = $provider['label'];
		}
		return $choices;
	}

	/**
	 * Render the component for the current user.
	 */
	public static function render() {
		$id        = Settings::get( 'aquilaWorkspaceSettings', 'analytics_provider' );
		$providers = self::providers();
		if ( ! isset( $providers[ $id ] ) || ! current_user_can( $providers[ $id ]['capability'] ) ) {
			return;
		}
		$provider = $providers[ $id ];
		$data     = null;
		try {
			if ( isset( $provider['callback'] ) && is_callable( $provider['callback'] ) ) {
				$data = call_user_func( $provider['callback'] );
			}
		} catch ( \Throwable $error ) {
			$data = null;
		}
		echo '<section class="aq-card aq-analytics" aria-labelledby="aq-analytics-title"><h2 id="aq-analytics-title">' . esc_html__( 'Analytics', 'aquila-admin-theme' ) . '</h2><p class="description">' . esc_html( $provider['label'] ) . '</p>';
		if ( is_array( $data ) && isset( $data['metrics'], $data['period'] ) && is_array( $data['metrics'] ) && is_string( $data['period'] ) ) {
			echo '<p>' . esc_html( $data['period'] ) . '</p><dl class="aq-metrics">';
			foreach ( array_slice( $data['metrics'], 0, 6 ) as $metric ) {
				if ( is_array( $metric ) && isset( $metric['label'], $metric['value'] ) && is_string( $metric['label'] ) && is_scalar( $metric['value'] ) ) {
					echo '<div><dt>' . esc_html( $metric['label'] ) . '</dt><dd>' . esc_html( (string) $metric['value'] ) . '</dd></div>';
				}
			}
			echo '</dl>';
		} else {
			echo '<p>' . esc_html__( 'Open your analytics provider for verified statistics and its reporting period.', 'aquila-admin-theme' ) . '</p>';
		}
		echo '<a href="' . esc_url( $provider['url'] ) . '">' . esc_html__( 'Open analytics reports', 'aquila-admin-theme' ) . '</a></section>';
	}
}
