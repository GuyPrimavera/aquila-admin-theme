<?php
/**
 * Legacy administration post to blog.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;

$aquila_options = get_option( 'aquila_settings' );
// phpcs:ignore Universal.Operators.StrictComparisons -- Preserve legacy checkbox values saved as either integers, strings or booleans.
if ( ! isset( $aquila_options['aquila_chk_postBlog'] ) || 1 != $aquila_options['aquila_chk_postBlog'] ) {
	/**
	 * Apply legacy Blog labels to the native publishing menu.
	 */
	function aquila_admin_post_to_blog() {

		global $menu, $submenu;
		if ( isset( $menu[5][5] ) && 'menu-posts' === $menu[5][5] && current_user_can( 'edit_posts' ) ) {
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- This legacy admin hook intentionally updates the native menu labels.
			$menu[5][0] = 'Blog';
			if ( isset( $submenu['edit.php'][5] ) ) {
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- This legacy admin hook intentionally updates the native menu labels.
				$submenu['edit.php'][5][0] = __( 'Blog', 'aquila-admin-theme' );
			}
			if ( isset( $submenu['edit.php'][10] ) ) {
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- This legacy admin hook intentionally updates the native menu labels.
				$submenu['edit.php'][10][0] = __( 'Add Blog Post', 'aquila-admin-theme' );
			}
			if ( isset( $submenu['edit.php'][16] ) ) {
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- This legacy admin hook intentionally updates the native menu labels.
				$submenu['edit.php'][16][0] = __( 'Blog Tags', 'aquila-admin-theme' );
			}
		}
	}
	/**
	 * Translate the post-type labels into the legacy Blog terminology.
	 */
	function aquila_admin_blog_object() {

		global $wp_post_types;
		$labels                     = &$wp_post_types['post']->labels;
		$labels->name               = __( 'Blog', 'aquila-admin-theme' );
		$labels->singular_name      = __( 'Blog Post', 'aquila-admin-theme' );
		$labels->add_new            = __( 'Add Blog Post', 'aquila-admin-theme' );
		$labels->add_new_item       = __( 'Add Blog Post', 'aquila-admin-theme' );
		$labels->edit_item          = __( 'Edit Blog Post', 'aquila-admin-theme' );
		$labels->new_item           = __( 'Blog Post', 'aquila-admin-theme' );
		$labels->view_item          = __( 'View Blog Post', 'aquila-admin-theme' );
		$labels->search_items       = __( 'Search Blog Posts', 'aquila-admin-theme' );
		$labels->not_found          = __( 'No Blog Posts found', 'aquila-admin-theme' );
		$labels->not_found_in_trash = __( 'No Blog Posts found in Trash', 'aquila-admin-theme' );
		$labels->all_items          = __( 'All Blog Posts', 'aquila-admin-theme' );
		$labels->menu_name          = __( 'Blog', 'aquila-admin-theme' );
		$labels->name_admin_bar     = __( 'Blog', 'aquila-admin-theme' );
	}
	add_action( 'admin_menu', 'aquila_admin_post_to_blog' );
	add_action( 'init', 'aquila_admin_blog_object' );
}

// Format meta box.
/**
 * Remove incompatible metaboxes from the legacy publishing screen.
 */
function aquila_admin_blog_meta_boxes() {
	remove_meta_box( 'formatdiv', 'post', 'normal' );
	remove_meta_box( 'mymetabox_revslider_0', 'post', 'normal' );
}
add_action( 'admin_menu', 'aquila_admin_blog_meta_boxes' );
