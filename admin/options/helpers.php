<?php
/**
 * Legacy settings helpers.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

// Create checkboxes.
/**
 * Provide the legacy checkbox integration.
 *
 * @param string $option_group WordPress option group name.
 * @param string $option_name Option field name.
 * @param string $help_text Allowed help markup.
 */
function aquila_checkbox( string $option_group, string $option_name, string $help_text ): void {
	$get_option = get_option( $option_group );
	if ( isset( $get_option[ $option_name ] ) ) {
		$option_value = $get_option[ $option_name ];
	} else {
		$option_value = 0;
	}
	echo '<input type="checkbox" name="' . esc_attr( $option_group ) . '[' . esc_attr( $option_name ) . ']" ' . checked( $option_value, 1, false ) . ' value="1">';
	echo '<label for="' . esc_attr( $option_group ) . '[' . esc_attr( $option_name ) . ']">' . wp_kses_post( $help_text ) . '</label>';
}

// Create image uploaders.
/**
 * Provide the legacy img upload integration.
 *
 * @param string $option_group WordPress option group name.
 * @param string $option_name Option field name.
 */
function aquila_img_upload( string $option_group, string $option_name ): void {
	$options                = get_option( $option_group );
	$aquila_colour_settings = get_option( 'aquilaColourSettings' );
	$aquila_menu_back       = sanitize_hex_color( $aquila_colour_settings['aquila_menu_back_colour'] ?? '#212121' );
	if ( ! $aquila_menu_back ) {
		$aquila_menu_back = '#212121';
	}
	if ( isset( $options[ $option_name ] ) ) {
		$img_src = $options[ $option_name ];
	} else {
		$img_src = '';
	}
	echo '<input class="aquilaNewLogoUrl" type="text" name="' . esc_attr( $option_group ) . '[' . esc_attr( $option_name ) . ']" value="' . esc_attr( $img_src ) . '" style="margin-bottom:10px; clear:right; display: none;">
	<a href="#" class="button aquilaNewLogoUpload">' . esc_html__( 'Upload logo', 'aquila-admin-theme' ) . '</a>';

	if ( (bool) $options && (bool) $img_src ) {
		echo '<a href="#" class="button aquilaNewLogoClear">' . esc_html__( 'Remove logo', 'aquila-admin-theme' ) . '</a>';
	}
	echo '<img style="background-color: ' . esc_attr( $aquila_menu_back ) . ';" class="aquilaOptionsLogo ' . esc_attr( $option_name ) . '" src="' . esc_url( $img_src ) . '" />';
}

// Create colour pickers.
/**
 * Provide the legacy colour picker integration.
 *
 * @param string $option_group WordPress option group name.
 * @param string $option_name Option field name.
 */
function aquila_colour_picker( string $option_group, string $option_name ): void {
	$options = get_option( $option_group );
	if ( isset( $options[ $option_name ] ) && ( '' !== $options[ $option_name ] ) ) {
		$colour = $options[ $option_name ];
	} else {
		switch ( $option_name ) {
			case 'aquila_primary_colour':
				$colour = '#039be5';
				break;
			case 'aquila_secondary_colour':
				$colour = '#ffeb3b';
				break;
			case 'aquila_background_colour':
				$colour = '#f5f5f5';
				break;
			case 'aquila_link_text_colour':
				$colour = '#212121';
				break;
			case 'aquila_text_colour':
				$colour = '#23282d';
				break;
			case 'aquila_menu_back_colour':
				$colour = '#212121';
				break;
			case 'aquila_menu_text_colour':
				$colour = '#ffffff';
				break;
			default:
				$colour = '#000';
		}
	}
	echo '<input type="text" class="colourPicker" name="' . esc_attr( $option_group ) . '[' . esc_attr( $option_name ) . ']" value="' . esc_attr( $colour ) . '" />';
}

// Help section helper.
/**
 * Provide the legacy help box integration.
 *
 * @param string $url Destination URL.
 * @param string $title Accessible title.
 * @param string $subtitle Supporting link description.
 */
function aquila_help_box( string $url, string $title, string $subtitle ): void {
	echo '
		<li>
			<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">
				<h3>' . esc_html( $title ) . '</h3>
				<h4>' . esc_html( $subtitle ) . '</h4>
			</a>
		</li>
	';
}

// Check checkbox values.
/**
 * Provide the legacy isset integration.
 *
 * @param string $option_key Legacy checkbox key.
 */
function aquila_isset( string $option_key ): bool {
	$aquila_options = get_option( 'aquila_settings' );
	// phpcs:ignore Universal.Operators.StrictComparisons -- Preserve legacy checkbox values saved as either integers, strings or booleans.
	return ( isset( $aquila_options[ $option_key ] ) && 1 == $aquila_options[ $option_key ] );
}
