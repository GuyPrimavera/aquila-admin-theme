<?php
/**
 * Palette presets and effective display choices; saved branding is never rewritten.
 *
 * @package Aquila_Admin_Theme
 */

namespace Aquila\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Resolve appearance palettes and generate their CSS.
 */
final class Appearance {
	/**
	 * Return the default palette for dark surfaces.
	 */
	public static function dark_defaults() {
		return array(
			'aquila_primary_colour'      => '#a28cff',
			'aquila_secondary_colour'    => '#b09cff',
			'aquila_link_text_colour'    => '#b9aaff',
			'aquila_background_colour'   => '#161a25',
			'aquila_text_colour'         => '#f6f7ff',
			'aquila_muted_colour'        => '#bac2d7',
			'aquila_surface_colour'      => '#242a3b',
			'aquila_border_colour'       => '#525e78',
			'aquila_menu_back_colour'    => '#151831',
			'aquila_menu_text_colour'    => '#f5f5ff',
			'aquila_menu_hover_colour'   => '#262b4b',
			'aquila_active_text_colour'  => '#161827',
			'aquila_toolbar_colour'      => '#242a3b',
			'aquila_toolbar_text_colour' => '#f6f7ff',
			'aquila_success_colour'      => '#70d99b',
			'aquila_warning_colour'      => '#f4cc76',
			'aquila_error_colour'        => '#ff91aa',
		);
	}

	/**
	 * Return the bundled colour presets.
	 */
	public static function presets() {
		static $presets = null;
		if ( null !== $presets ) {
			return $presets;
		}
		$light = array();
		foreach ( Settings::colour_fields() as $key => $field ) {
			$light[ $key ] = $field[1];
		}
		$presets = array(
			'light'  => $light,
			'ocean'  => array_merge(
				$light,
				array(
					'aquila_primary_colour'    => '#007c91',
					'aquila_secondary_colour'  => '#005f73',
					'aquila_link_text_colour'  => '#006879',
					'aquila_menu_back_colour'  => '#102a35',
					'aquila_menu_hover_colour' => '#204452',
				)
			),
			'forest' => array_merge(
				$light,
				array(
					'aquila_primary_colour'    => '#26734d',
					'aquila_secondary_colour'  => '#215c40',
					'aquila_link_text_colour'  => '#256746',
					'aquila_menu_back_colour'  => '#132b22',
					'aquila_menu_hover_colour' => '#244737',
				)
			),
			'dark'   => array_merge( $light, self::dark_defaults() ),
		);
		// Existing preset IDs/values stay intact; each new scheme starts from a complete base.
		$presets['sapphire']   = array_merge(
			$light,
			array(
				'aquila_primary_colour'    => '#1d4ed8',
				'aquila_secondary_colour'  => '#1e40af',
				'aquila_link_text_colour'  => '#1e40af',
				'aquila_background_colour' => '#f1f5ff',
				'aquila_menu_back_colour'  => '#111e3c',
				'aquila_menu_hover_colour' => '#23395d',
				'aquila_border_colour'     => '#7c8ba7',
			)
		);
		$presets['sky']        = array_merge(
			$light,
			array(
				'aquila_primary_colour'    => '#0369a1',
				'aquila_secondary_colour'  => '#075985',
				'aquila_link_text_colour'  => '#075985',
				'aquila_background_colour' => '#f0f9ff',
				'aquila_menu_back_colour'  => '#102c3d',
				'aquila_menu_hover_colour' => '#20465c',
				'aquila_border_colour'     => '#6f8d9f',
			)
		);
		$presets['teal']       = array_merge(
			$light,
			array(
				'aquila_primary_colour'    => '#0f766e',
				'aquila_secondary_colour'  => '#115e59',
				'aquila_link_text_colour'  => '#115e59',
				'aquila_background_colour' => '#f0fdfa',
				'aquila_menu_back_colour'  => '#112e2c',
				'aquila_menu_hover_colour' => '#224b46',
				'aquila_border_colour'     => '#6c8e86',
			)
		);
		$presets['mint']       = array_merge(
			$light,
			array(
				'aquila_primary_colour'    => '#047857',
				'aquila_secondary_colour'  => '#065f46',
				'aquila_link_text_colour'  => '#065f46',
				'aquila_background_colour' => '#f2fcf7',
				'aquila_menu_back_colour'  => '#142e24',
				'aquila_menu_hover_colour' => '#28503c',
				'aquila_border_colour'     => '#779281',
			)
		);
		$presets['olive']      = array_merge(
			$light,
			array(
				'aquila_primary_colour'    => '#3f6212',
				'aquila_secondary_colour'  => '#365314',
				'aquila_link_text_colour'  => '#365314',
				'aquila_background_colour' => '#f7faef',
				'aquila_menu_back_colour'  => '#252e17',
				'aquila_menu_hover_colour' => '#3e4d29',
				'aquila_border_colour'     => '#84916f',
			)
		);
		$presets['amber']      = array_merge(
			$light,
			array(
				'aquila_primary_colour'    => '#92400e',
				'aquila_secondary_colour'  => '#78350f',
				'aquila_link_text_colour'  => '#78350f',
				'aquila_background_colour' => '#fff9ef',
				'aquila_menu_back_colour'  => '#332316',
				'aquila_menu_hover_colour' => '#503a26',
				'aquila_border_colour'     => '#9b846b',
			)
		);
		$presets['coral']      = array_merge(
			$light,
			array(
				'aquila_primary_colour'    => '#b93825',
				'aquila_secondary_colour'  => '#9a2e20',
				'aquila_link_text_colour'  => '#9a2e20',
				'aquila_background_colour' => '#fff5f0',
				'aquila_menu_back_colour'  => '#361f1c',
				'aquila_menu_hover_colour' => '#55332d',
				'aquila_border_colour'     => '#a18078',
			)
		);
		$presets['rose']       = array_merge(
			$light,
			array(
				'aquila_primary_colour'    => '#be123c',
				'aquila_secondary_colour'  => '#9f1239',
				'aquila_link_text_colour'  => '#9f1239',
				'aquila_background_colour' => '#fff1f3',
				'aquila_menu_back_colour'  => '#351924',
				'aquila_menu_hover_colour' => '#542b3e',
				'aquila_border_colour'     => '#a17f90',
			)
		);
		$presets['magenta']    = array_merge(
			$light,
			array(
				'aquila_primary_colour'    => '#a21caf',
				'aquila_secondary_colour'  => '#86198f',
				'aquila_link_text_colour'  => '#86198f',
				'aquila_background_colour' => '#fdf4ff',
				'aquila_menu_back_colour'  => '#2f1835',
				'aquila_menu_hover_colour' => '#4d2c56',
				'aquila_border_colour'     => '#957fa1',
			)
		);
		$presets['slate']      = array_merge(
			$light,
			array(
				'aquila_primary_colour'    => '#475569',
				'aquila_secondary_colour'  => '#334155',
				'aquila_link_text_colour'  => '#334155',
				'aquila_background_colour' => '#f4f6f8',
				'aquila_menu_back_colour'  => '#17202e',
				'aquila_menu_hover_colour' => '#303d50',
				'aquila_border_colour'     => '#7c8a9c',
			)
		);
		$presets['midnight']   = array_merge(
			$presets['dark'],
			array(
				'aquila_primary_colour'      => '#93c5fd',
				'aquila_secondary_colour'    => '#60a5fa',
				'aquila_link_text_colour'    => '#bfdbfe',
				'aquila_background_colour'   => '#101827',
				'aquila_surface_colour'      => '#1e293b',
				'aquila_text_colour'         => '#f1f5f9',
				'aquila_muted_colour'        => '#b8c5d8',
				'aquila_border_colour'       => '#60748f',
				'aquila_menu_back_colour'    => '#0b1220',
				'aquila_menu_hover_colour'   => '#25354d',
				'aquila_menu_text_colour'    => '#f1f5f9',
				'aquila_toolbar_colour'      => '#1e293b',
				'aquila_toolbar_text_colour' => '#f1f5f9',
			)
		);
		$presets['deep-ocean'] = array_merge(
			$presets['dark'],
			array(
				'aquila_primary_colour'      => '#67e8f9',
				'aquila_secondary_colour'    => '#22d3ee',
				'aquila_link_text_colour'    => '#a5f3fc',
				'aquila_background_colour'   => '#0b2027',
				'aquila_surface_colour'      => '#153640',
				'aquila_text_colour'         => '#ecfeff',
				'aquila_muted_colour'        => '#b3d5dc',
				'aquila_border_colour'       => '#658e97',
				'aquila_menu_back_colour'    => '#07191f',
				'aquila_menu_hover_colour'   => '#204750',
				'aquila_menu_text_colour'    => '#ecfeff',
				'aquila_toolbar_colour'      => '#153640',
				'aquila_toolbar_text_colour' => '#ecfeff',
			)
		);
		$presets['pine']       = array_merge(
			$presets['dark'],
			array(
				'aquila_primary_colour'      => '#86efac',
				'aquila_secondary_colour'    => '#4ade80',
				'aquila_link_text_colour'    => '#bbf7d0',
				'aquila_background_colour'   => '#102019',
				'aquila_surface_colour'      => '#1d3529',
				'aquila_text_colour'         => '#f0fdf4',
				'aquila_muted_colour'        => '#b9d1c2',
				'aquila_border_colour'       => '#628772',
				'aquila_menu_back_colour'    => '#0c1912',
				'aquila_menu_hover_colour'   => '#294c39',
				'aquila_menu_text_colour'    => '#f0fdf4',
				'aquila_toolbar_colour'      => '#1d3529',
				'aquila_toolbar_text_colour' => '#f0fdf4',
			)
		);
		$presets['burgundy']   = array_merge(
			$presets['dark'],
			array(
				'aquila_primary_colour'      => '#fda4af',
				'aquila_secondary_colour'    => '#fb7185',
				'aquila_link_text_colour'    => '#fecdd3',
				'aquila_background_colour'   => '#25151d',
				'aquila_surface_colour'      => '#3c2530',
				'aquila_text_colour'         => '#fff1f2',
				'aquila_muted_colour'        => '#dac0ca',
				'aquila_border_colour'       => '#936978',
				'aquila_menu_back_colour'    => '#1c1016',
				'aquila_menu_hover_colour'   => '#553541',
				'aquila_menu_text_colour'    => '#fff1f2',
				'aquila_toolbar_colour'      => '#3c2530',
				'aquila_toolbar_text_colour' => '#fff1f2',
			)
		);
		$presets['aubergine']  = array_merge(
			$presets['dark'],
			array(
				'aquila_primary_colour'      => '#d8b4fe',
				'aquila_secondary_colour'    => '#c084fc',
				'aquila_link_text_colour'    => '#e9d5ff',
				'aquila_background_colour'   => '#201728',
				'aquila_surface_colour'      => '#35263f',
				'aquila_text_colour'         => '#faf5ff',
				'aquila_muted_colour'        => '#d0bddb',
				'aquila_border_colour'       => '#876d9d',
				'aquila_menu_back_colour'    => '#170f1e',
				'aquila_menu_hover_colour'   => '#4d385d',
				'aquila_menu_text_colour'    => '#faf5ff',
				'aquila_toolbar_colour'      => '#35263f',
				'aquila_toolbar_text_colour' => '#faf5ff',
			)
		);
		$presets['graphite']   = array_merge(
			$presets['dark'],
			array(
				'aquila_primary_colour'      => '#cbd5e1',
				'aquila_secondary_colour'    => '#94a3b8',
				'aquila_link_text_colour'    => '#e2e8f0',
				'aquila_background_colour'   => '#17191e',
				'aquila_surface_colour'      => '#272a31',
				'aquila_text_colour'         => '#f8fafc',
				'aquila_muted_colour'        => '#c0c6d0',
				'aquila_border_colour'       => '#737b8a',
				'aquila_menu_back_colour'    => '#101217',
				'aquila_menu_hover_colour'   => '#3b404a',
				'aquila_menu_text_colour'    => '#f8fafc',
				'aquila_toolbar_colour'      => '#272a31',
				'aquila_toolbar_text_colour' => '#f8fafc',
			)
		);

		foreach ( $presets as $name => $palette ) {
			foreach ( Settings::colour_fallbacks() as $key => $fallback ) {
				if ( empty( $palette[ $key ] ) ) {
					$palette[ $key ] = $palette[ $fallback ];
				}
			}
			$presets[ $name ] = $palette;
		}
		return $presets;
	}

	/**
	 * One site palette applies everywhere, including accounts with old mode preferences.
	 *
	 * @param bool $personal Whether to apply personal preferences.
	 */
	public static function mode( $personal = true ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Preserve the public integration signature.
		return 'brand';
	}

	/**
	 * Resolve a validated colour for the requested role.
	 *
	 * @param string $key Setting or destination identifier.
	 * @param bool   $personal Whether to apply personal preferences.
	 */
	public static function colour( $key, $personal = true ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Preserve the public integration signature.
		return Settings::get( 'aquilaColourSettings', $key );
	}

	/**
	 * Native controls should follow the effective surface, including dark brand presets.
	 *
	 * @param string $colour Validated colour value.
	 */
	public static function colour_scheme( $colour ) {
		if ( ! is_string( $colour ) || ! preg_match( '/^#(?:[a-f0-9]{3}|[a-f0-9]{6})$/i', $colour ) ) {
			return 'light';
		}
		$hex = substr( $colour, 1 );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$channels  = array_map(
			static function ( $channel ) {
				$value = hexdec( $channel ) / 255;
				return $value <= 0.04045 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 );
			},
			str_split( $hex, 2 )
		);
		$luminance = $channels[0] * 0.2126 + $channels[1] * 0.7152 + $channels[2] * 0.0722;
		return $luminance < 0.179 ? 'dark' : 'light';
	}

	/**
	 * Retained for integrations; device preferences no longer activate a second palette.
	 *
	 * @param string $scope CSS or request scope.
	 * @param bool   $personal Whether to apply personal preferences.
	 * @param bool   $page_colours Whether to include page surface colours.
	 */
	public static function system_css( $scope, $personal = true, $page_colours = true ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Preserve the public integration signature.
		return '';
	}

	/**
	 * Map a setting name to its CSS custom property.
	 *
	 * @param string $key Setting or destination identifier.
	 */
	public static function token( $key ) {
		$name = str_replace( array( 'aquila_', '_colour' ), '', $key );
		$map  = array(
			'link_text'  => 'link',
			'menu_back'  => 'menu',
			'menu_text'  => 'menu-text',
			'menu_hover' => 'menu-hover',
		);
		return $map[ $name ] ?? str_replace( '_', '-', $name );
	}

	/**
	 * Labels use the same stable IDs as the palettes supplied to the preview.
	 */
	public static function preset_labels() {
		return array(
			'light'      => __( 'Aquila purple', 'aquila-admin-theme' ),
			'ocean'      => __( 'Ocean', 'aquila-admin-theme' ),
			'forest'     => __( 'Forest', 'aquila-admin-theme' ),
			'dark'       => __( 'Dark', 'aquila-admin-theme' ),
			'sapphire'   => __( 'Sapphire', 'aquila-admin-theme' ),
			'sky'        => __( 'Sky', 'aquila-admin-theme' ),
			'teal'       => __( 'Teal', 'aquila-admin-theme' ),
			'mint'       => __( 'Mint', 'aquila-admin-theme' ),
			'olive'      => __( 'Olive', 'aquila-admin-theme' ),
			'amber'      => __( 'Amber', 'aquila-admin-theme' ),
			'coral'      => __( 'Coral', 'aquila-admin-theme' ),
			'rose'       => __( 'Rose', 'aquila-admin-theme' ),
			'magenta'    => __( 'Magenta', 'aquila-admin-theme' ),
			'slate'      => __( 'Slate', 'aquila-admin-theme' ),
			'midnight'   => __( 'Midnight', 'aquila-admin-theme' ),
			'deep-ocean' => __( 'Deep ocean', 'aquila-admin-theme' ),
			'pine'       => __( 'Pine', 'aquila-admin-theme' ),
			'burgundy'   => __( 'Burgundy', 'aquila-admin-theme' ),
			'aubergine'  => __( 'Aubergine', 'aquila-admin-theme' ),
			'graphite'   => __( 'Graphite', 'aquila-admin-theme' ),
		);
	}

	/**
	 * Render the preview of a proposed settings change.
	 */
	public static function preview() {
		echo '<div class="aq-appearance-tools"><h2 id="aq-presets-heading">' . esc_html__( 'Choose your colours', 'aquila-admin-theme' ) . '</h2><p class="description">' . esc_html__( 'Choose one preset, then adjust any colours below to make it your own. Light and dark presets use the same settings. Select Save Changes to apply your palette.', 'aquila-admin-theme' ) . '</p><div class="aq-preset-grid" role="group" aria-labelledby="aq-presets-heading" hidden>';
		foreach ( self::preset_labels() as $id => $label ) {
			$palette = self::presets()[ $id ];
			$style   = '';
			foreach ( $palette as $key => $colour ) {
				$style .= '--aq-' . self::token( $key ) . ':' . $colour . ';';
			}
			echo '<button type="button" class="aq-preset-card" data-preset="' . esc_attr( $id ) . '" aria-pressed="false"><span class="aq-preset-mini" style="' . esc_attr( $style ) . '" aria-hidden="true"><span class="aq-preset-mini-sidebar"><i></i><i></i><i></i></span><span class="aq-preset-mini-page"><span class="aq-preset-mini-toolbar"></span><span class="aq-preset-mini-content"><i></i><i></i><b></b></span></span></span><span class="aq-preset-name">' . esc_html( $label ) . '</span></button>';
		}
		echo '</div><p id="aq-preset-status" role="status" aria-live="polite"></p><button type="button" class="button" id="aq-preview-reset" hidden>' . esc_html__( 'Revert unsaved colours', 'aquila-admin-theme' ) . '</button><noscript><p>' . esc_html__( 'Enable JavaScript to preview presets, or enter your own colours below.', 'aquila-admin-theme' ) . '</p></noscript>';
		echo '<div id="aq-colour-preview" class="aq-colour-preview"><span class="aq-preview-nav">' . esc_html__( 'Navigation', 'aquila-admin-theme' ) . '</span><div><h3>' . esc_html__( 'Your workspace preview', 'aquila-admin-theme' ) . '</h3><p>' . esc_html__( 'Main text, secondary text and links.', 'aquila-admin-theme' ) . '</p><a href="#aq-contrast-results">' . esc_html__( 'View contrast results', 'aquila-admin-theme' ) . '</a> <span class="aq-preview-button">' . esc_html__( 'Primary action', 'aquila-admin-theme' ) . '</span></div></div><div id="aq-contrast-results" role="status" aria-live="polite"></div></div>';
	}
}
