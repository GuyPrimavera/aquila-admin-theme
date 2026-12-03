<?php
/**
 * Progressive enhancements for native lists, settings, media and maintenance screens.
 *
 * @package Aquila_Admin_Theme
 */

namespace Aquila\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Provide accessible settings guidance and interface controls.
 */
final class Experience {
	/**
	 * Register the WordPress hooks for this component.
	 */
	public static function boot() {
		add_action( 'admin_notices', array( __CLASS__, 'maintenance_help' ) );
	}

	/**
	 * Enqueue this component's assets for the current screen.
	 */
	public static function assets() {
		wp_enqueue_style( 'aquila-workspace', plugins_url( 'assets/workspace.css', AQUILA_ADMIN_THEME_FILE ), array( 'aquila-navigation' ), Plugin::asset_version( 'workspace.css' ) );
		wp_enqueue_script( 'aquila-workspace', plugins_url( 'assets/workspace.js', AQUILA_ADMIN_THEME_FILE ), array(), Plugin::asset_version( 'workspace.js' ), true );
		$screen = get_current_screen();
		$group  = Workspace::get( 'group_notices' );
		wp_localize_script(
			'aquila-workspace',
			'aquilaWorkspace',
			array(
				'noticeSelectors' => Compatibility::notice_selectors(),
				'groupNotices'    => 'inherit' === $group ? Settings::get( 'aquilaWorkspaceSettings', 'group_notices' ) : 'on' === $group,
				'trackForms'      => Settings::get( 'aquilaWorkspaceSettings', 'track_forms' ),
				'nativeForms'     => $screen && in_array( $screen->id, array( 'options-general', 'options-writing', 'options-reading', 'options-discussion', 'options-media', 'options-permalink', 'profile' ), true ),
				'storageKey'      => 'aquila-' . get_current_blog_id() . '-' . get_current_user_id(),
				'locale'          => str_replace( '_', '-', determine_locale() ),
				'labels'          => array(
					'notices'     => __( 'Information and offers', 'aquila-admin-theme' ),
					/* translators: %s: localised count of selected list items. */
					'selected'    => __( 'Items selected: %s', 'aquila-admin-theme' ),
					'scrollTable' => __( 'Scrollable table', 'aquila-admin-theme' ),
					'tableHint'   => __( 'More columns are available. Scroll within the table to view them.', 'aquila-admin-theme' ),
					'unsaved'     => __( 'You have unsaved changes.', 'aquila-admin-theme' ),
					'saved'       => __( 'No unsaved changes.', 'aquila-admin-theme' ),
					'sections'    => __( 'On this page', 'aquila-admin-theme' ),
					'invalid'     => __( 'Check these fields before saving.', 'aquila-admin-theme' ),
					'moved'       => __( 'The order has changed. Save to keep this order.', 'aquila-admin-theme' ),
				),
			)
		);
		if ( ! function_exists( 'wp_admin_bar_command_palette_menu' ) && ( ! $screen || ! $screen->is_block_editor() ) ) {
			return;
		}
		$dependencies = array( 'wp-data' );
		if ( wp_script_is( 'wp-commands', 'registered' ) ) {
			$dependencies[] = 'wp-commands';
		}
		wp_enqueue_script( 'aquila-commands', plugins_url( 'assets/commands.js', AQUILA_ADMIN_THEME_FILE ), $dependencies, Plugin::asset_version( 'commands.js' ), true );
		wp_localize_script( 'aquila-commands', 'aquilaCommands', Toolbar::commands() );
	}

	/**
	 * Render the maintenance and recovery guidance.
	 */
	public static function maintenance_help() {
		$screen = get_current_screen();
		if ( ! Plugin::active() || ! $screen || 'update-core' !== $screen->id || ! current_user_can( 'update_core' ) ) {
			return;
		}
		echo '<div class="notice notice-info aq-maintenance-help"><p>' . esc_html__( 'WordPress manages the update process. Keep this page open until it finishes, and review any failure messages before retrying. Aquila settings backups do not replace a full site backup.', 'aquila-admin-theme' ) . ' <a href="' . esc_url( admin_url( 'site-health.php' ) ) . '">' . esc_html__( 'Open Site Health', 'aquila-admin-theme' ) . '</a> · <a href="' . esc_url( admin_url( 'options-general.php?page=aquilaSettings&tab=backups' ) ) . '">' . esc_html__( 'Aquila settings backups', 'aquila-admin-theme' ) . '</a></p></div>';
	}
}
