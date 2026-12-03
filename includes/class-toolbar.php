<?php
/**
 * Personal shortcut order, progressive pins and native WordPress commands.
 *
 * @package Aquila_Admin_Theme
 */

namespace Aquila\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Personalize accessible toolbar destinations.
 */
final class Toolbar {
	/**
	 * Register the WordPress hooks for this component.
	 */
	public static function boot() {
		// Registered after policy plugins: move only nodes that still exist and are reachable.
		add_action( 'wp_before_admin_bar_render', array( __CLASS__, 'personalize' ), PHP_INT_MAX );
		add_action( 'admin_bar_menu', array( __CLASS__, 'environment' ), 9999 );
	}

	/**
	 * Return the cache key for the toolbar destination catalog.
	 */
	public static function catalog_key() {
		return 'aquila_toolbar_' . get_current_blog_id() . '_' . get_current_user_id();
	}

	/**
	 * Read the cached toolbar destination catalog.
	 */
	public static function catalog() {
		$items = get_transient( self::catalog_key() );
		return is_array( $items ) ? array_filter( $items, 'is_string' ) : array();
	}

	/**
	 * Use the full accessible core count label once, rather than duplicating its visible count.
	 *
	 * @param object $node Toolbar node definition.
	 */
	public static function label( $node ) {
		$title = (string) $node->title;
		if ( in_array( $node->id, array( 'comments', 'updates' ), true ) && preg_match( '~<span\b[^>]*\bclass=(["\'])[^"\']*\bscreen-reader-text\b[^"\']*\1[^>]*>(.*?)</span>~is', $title, $match ) ) {
			$title = $match[2];
		}
		$label = trim( wp_strip_all_tags( $title ), " \n\r\t\v\x00" );
		if ( ! $label && isset( $node->meta['title'] ) ) {
			$label = trim( wp_strip_all_tags( $node->meta['title'] ), " \n\r\t\v\x00" );
		}
		return $label ? html_entity_decode( $label, ENT_QUOTES, 'UTF-8' ) : __( 'Plugin shortcut', 'aquila-admin-theme' );
	}

	/**
	 * Resolve a permitted toolbar destination.
	 *
	 * @param string $key Setting or destination identifier.
	 */
	public static function choice( $key ) {
		if ( 'toolbar_order' === $key ) {
			return Workspace::get( 'toolbar_custom' ) ? Workspace::get( $key ) : array();
		}
		if ( Network::locked( 'aquilaWorkspaceSettings', $key ) ) {
			return Settings::get( 'aquilaWorkspaceSettings', $key );
		}
		return Workspace::get( 'toolbar_custom' ) ? Workspace::get( $key ) : Settings::get( 'aquilaWorkspaceSettings', $key );
	}

	/**
	 * Return the toolbar node used for grouped shortcuts.
	 */
	public static function more_node() {
		return array(
			'id'    => 'aquila-more',
			'title' => '<span class="aq-more-icon" aria-hidden="true">⋯</span><span class="ab-label">' . esc_html__( 'More', 'aquila-admin-theme' ) . '</span>',
			'meta'  => array(
				'menu_title' => __( 'More toolbar actions', 'aquila-admin-theme' ),
				'tabindex'   => 0,
			),
		);
	}

	/**
	 * Determine whether a toolbar node has a visible parent chain.
	 *
	 * @param object $node Toolbar node definition.
	 * @param array  $nodes Toolbar node collection.
	 */
	private static function reachable( $node, $nodes ) {
		$seen = array();
		while ( $node->parent && ! in_array( $node->parent, array( 'root-default', 'top-secondary' ), true ) ) {
			if ( isset( $seen[ $node->parent ] ) || ! isset( $nodes[ $node->parent ] ) ) {
				return false;
			}
			$seen[ $node->parent ] = true;
			$node                  = $nodes[ $node->parent ];
		}
		return true;
	}

	/**
	 * Apply the current user's toolbar preferences.
	 */
	public static function personalize() {
		global $wp_admin_bar;
		if ( ! Plugin::active() || ! $wp_admin_bar instanceof \WP_Admin_Bar ) {
			return;
		}
		$nodes     = (array) $wp_admin_bar->get_nodes();
		$items     = array();
		$labels    = array();
		$optional  = array();
		$protected = array( 'aquila-brand-menu-source', 'menu-toggle', 'my-account', 'my-sites', 'recovery-mode', 'aquila-more', 'aquila-environment', 'aquila-workspace' );
		foreach ( $nodes as $node ) {
			if ( $node->group || in_array( $node->id, $protected, true ) || ! in_array( $node->parent, array( false, '', 'root-default', 'aquila-more' ), true ) || ! self::reachable( $node, $nodes ) ) {
				continue;
			}
			$optional[ $node->id ] = $node;
			if ( 'aquila-more' === $node->parent ) {
				$items[ $node->id ] = $node;
			}
			$labels[ $node->id ] = self::label( $node );
		}
		if ( is_admin() && $labels && self::catalog() !== $labels ) {
			set_transient( self::catalog_key(), $labels, HOUR_IN_SECONDS );
		}
		foreach ( array_intersect( self::choice( 'toolbar_more' ), array_keys( $optional ) ) as $id ) {
			$node = $optional[ $id ];
			if ( ! $wp_admin_bar->get_node( 'aquila-more' ) ) {
				$wp_admin_bar->add_node( self::more_node() );
			}
			$node->parent = 'aquila-more';
			$wp_admin_bar->add_node( $node );
			$items[ $id ] = $node;
		}
		$order = array_unique( array_merge( self::choice( 'toolbar_pins' ), self::choice( 'toolbar_order' ), array_keys( $items ) ) );
		foreach ( $order as $id ) {
			if ( isset( $items[ $id ] ) ) {
				$wp_admin_bar->remove_node( $id );
				$wp_admin_bar->add_node( $items[ $id ] );
			}
		}
		$hidden = array_intersect( self::choice( 'toolbar_hidden' ), array_keys( $optional ) );
		foreach ( $nodes as $node ) {
			$cursor = $node;
			$seen   = array();
			while ( $cursor ) {
				if ( in_array( $cursor->id, $hidden, true ) ) {
					$wp_admin_bar->remove_node( $node->id );
					break;
				}
				if ( ! $cursor->parent || isset( $seen[ $cursor->parent ] ) ) {
					break;
				}
				$seen[ $cursor->parent ] = true;
				$cursor                  = $nodes[ $cursor->parent ] ?? null;
			}
		}
		$remaining = array_filter(
			(array) $wp_admin_bar->get_nodes(),
			static function ( $node ) {
				return 'aquila-more' === $node->parent;
			}
		);
		if ( ! $remaining ) {
			$wp_admin_bar->remove_node( 'aquila-more' );
		}
	}

	/**
	 * Add the environment indicator to the toolbar.
	 *
	 * @param \WP_Admin_Bar $bar WordPress toolbar instance.
	 */
	public static function environment( $bar ) {
		if ( Plugin::active() && Settings::get( 'aquilaWorkspaceSettings', 'environment_badge' ) ) {
			$environment = wp_get_environment_type();
			$labels      = array(
				'local'       => __( 'Local', 'aquila-admin-theme' ),
				'development' => __( 'Development', 'aquila-admin-theme' ),
				'staging'     => __( 'Staging', 'aquila-admin-theme' ),
				'production'  => __( 'Production', 'aquila-admin-theme' ),
			);
			$label       = $labels[ $environment ] ?? $labels['production'];
			$bar->add_node(
				array(
					'id'    => 'aquila-environment',
					'title' => '<span class="aq-environment aq-environment-' . esc_attr( $environment ) . '">' . esc_html( $label ) . '</span>',
					'href'  => admin_url( 'index.php?page=aquilaWorkspace' ),
					'meta'  => array( 'title' => $label ),
				)
			);
		}
	}

	/**
	 * Return the permitted command-palette destinations.
	 */
	public static function commands() {
		$commands = array(
			array(
				'name'  => 'aquila/workspace',
				'label' => __( 'Open my workspace preferences', 'aquila-admin-theme' ),
				'url'   => admin_url( 'index.php?page=aquilaWorkspace' ),
			),
		);
		if ( ! isset( Workspace::actions()['workspace'] ) ) {
			$commands = array(); }
		if ( current_user_can( 'manage_options' ) ) {
			$commands[] = array(
				'name'  => 'aquila/appearance',
				'label' => __( 'Change Aquila appearance', 'aquila-admin-theme' ),
				'url'   => admin_url( 'options-general.php?page=aquilaSettings' ),
			);
			$commands[] = array(
				'name'  => 'aquila/backups',
				'label' => __( 'Open Aquila settings backups', 'aquila-admin-theme' ),
				'url'   => admin_url( 'options-general.php?page=aquilaSettings&tab=backups' ),
			);
		}
		return $commands;
	}
}
