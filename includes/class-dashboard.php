<?php
/**
 * Real site data with native dashboard forms and capability-aware actions.
 *
 * @package Aquila_Admin_Theme
 */

namespace Aquila\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Render capability-aware administration dashboard panels.
 */
final class Dashboard {
	/**
	 * Return the enabled dashboard panel definitions.
	 */
	public static function widget_panels() {
		return array(
			'performance' => 'publishing',
			'actions'     => 'actions',
			'favourites'  => 'favourites',
		);
	}

	/**
	 * Register the WordPress hooks for this component.
	 */
	public static function boot() {
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'widgets' ), 100 );
		add_action( 'all_admin_notices', array( __CLASS__, 'render' ), 20 );
	}

	/**
	 * Register the dashboard widgets visible to the current user.
	 */
	public static function widgets() {
		if ( ! Plugin::active() ) {
			return; }
		if ( Settings::on( 'dashboard' ) ) {
			remove_action( 'welcome_panel', 'wp_welcome_panel' );
			$callbacks = self::widget_panels();
			$labels    = Workspace::panels();
			$order     = array_unique( array_merge( Workspace::get( 'panels_order' ), array_keys( $callbacks ) ) );
			foreach ( $order as $panel ) {
				if ( ! isset( $callbacks[ $panel ] ) || ( 'favourites' !== $panel && ! Settings::on( $panel ) ) ) {
					continue;
				}
				if ( in_array( $panel, Workspace::get( 'hidden_panels' ), true ) && ! Network::locked( 'aquilaAppearanceSettings', $panel ) ) {
					continue;
				}
				if ( 'performance' === $panel && ! current_user_can( 'edit_posts' ) ) {
					continue;
				}
				wp_add_dashboard_widget( 'aquila-' . $callbacks[ $panel ], $labels[ $panel ], array( __CLASS__, $callbacks[ $panel ] ), null, null, 'actions' === $panel ? 'side' : 'normal', 'high' );
			}
		}
		$widgets = array(
			'dashboard_quick_press' => array( 'side', 'draft' ),
			'dashboard_site_health' => array( 'normal', 'health' ),
			'dashboard_activity'    => array( 'normal', 'activity' ),
			'dashboard_primary'     => array( 'side', 'updates' ),
		);
		foreach ( $widgets as $id => $info ) {
			if ( ! Plugin::legacy( 'dashBoxes' ) || ! Settings::on( $info[1] ) ) {
				remove_meta_box( $id, 'dashboard', $info[0] );
			}
		}
		if ( ! Plugin::legacy( 'dashBoxes' ) || Settings::on( 'dashboard' ) ) {
			remove_meta_box( 'dashboard_right_now', 'dashboard', 'normal' );
		}
		if ( Settings::on( 'support' ) && ( current_user_can( 'manage_options' ) || ( Plugin::legacy( 'pluginSupport' ) && current_user_can( 'edit_others_pages' ) ) ) ) {
			wp_add_dashboard_widget( 'aquila-plugin-support', __( 'Plugin support', 'aquila-admin-theme' ), array( __CLASS__, 'support' ), null, null, 'column3' );
		}
	}

	/**
	 * Return the markup for a supported dashboard icon.
	 *
	 * @param string $name Field name or supported identifier.
	 */
	public static function icon( $name ) {
		echo '<span class="dashicons dashicons-' . esc_attr( $name ) . '" aria-hidden="true"></span>';
	}

	/**
	 * Render a dashboard action only when the user has its capability.
	 *
	 * @param string $capability Required WordPress capability.
	 * @param string $url Destination URL.
	 * @param string $label Visible control label.
	 * @param string $icon Supported icon identifier.
	 * @param string $css_class Additional control class.
	 */
	private static function action( $capability, $url, $label, $icon, $css_class = '' ) {
		$slug   = basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		$parent = in_array( $slug, array( 'customize.php', 'site-editor.php' ), true ) ? 'themes.php' : ( 'post-new.php' === $slug ? 'edit.php' : '' );
		if ( ! Compatibility::action_allowed(
			array(
				'capability' => $capability,
				'url'        => $url,
				'label'      => $label,
				'parent'     => $parent,
				'slug'       => $slug,
			)
		) ) {
			return;
		}
		echo '<a class="' . esc_attr( $css_class ) . '" href="' . esc_url( $url ) . '">';
		self::icon( $icon );
		echo '<span>' . esc_html( $label ) . '</span></a>';
	}

	/**
	 * Render the component for the current user.
	 */
	public static function render() {
		$screen = get_current_screen();
		if ( ! Plugin::active() || ! $screen || 'dashboard' !== $screen->id || ! Settings::on( 'dashboard' ) ) {
			return;
		}
		echo '<div class="aq-dashboard"><div class="aq-dashboard-title"><h1>' . esc_html__( 'Dashboard', 'aquila-admin-theme' ) . '</h1><span>' . esc_html( wp_date( get_option( 'date_format' ) ) ) . '</span></div>';

		echo '<div class="aq-overview-grid aq-personal-dashboard">';
		$order = array_unique( array_merge( Workspace::get( 'panels_order' ), array_keys( Workspace::panels() ) ) );
		foreach ( $order as $panel ) {
			if ( isset( self::widget_panels()[ $panel ] ) ) {
				continue;
			}
			if ( in_array( $panel, Workspace::get( 'hidden_panels' ), true ) && ! Network::locked( 'aquilaAppearanceSettings', $panel ) ) {
				continue;
			}
			if ( 'analytics' === $panel ) {
				Analytics::render();
			} elseif ( Settings::on( $panel ) ) {
				switch ( $panel ) {
					case 'welcome':
						self::welcome();
						break;
					case 'stats':
						self::stats();
						break;
					case 'commerce':
						// phpcs:ignore WordPress.WP.Capabilities.Unknown -- WooCommerce registers this reporting capability; preserve its permission boundary.
						if ( function_exists( 'wc_get_orders' ) && current_user_can( 'view_woocommerce_reports' ) ) {
							self::commerce();
						} break;
				}
			}
		}
		echo '</div></div>';
	}

	/**
	 * Render the dashboard welcome panel.
	 */
	private static function welcome() {
		$title = Settings::on( 'welcome_title' );
		if ( ! $title ) {
			/* translators: %s: site name. */
			$title = sprintf( __( 'Welcome to %s!', 'aquila-admin-theme' ), get_bloginfo( 'name' ) );
		}
		$message = Settings::on( 'welcome_message' );
		if ( ! $message ) {
			/* translators: %s: WordPress version. */
			$message = sprintf( __( 'Your site is running WordPress %s. Here’s what’s happening today.', 'aquila-admin-theme' ), get_bloginfo( 'version' ) );
		}
		?>
		<section class="aq-welcome aq-card" aria-labelledby="aq-welcome-title">
			<div class="aq-welcome-copy"><span class="aq-eyebrow"><?php esc_html_e( 'MAKE YOURSELF AT HOME', 'aquila-admin-theme' ); ?></span>
				<h2 id="aq-welcome-title"><?php echo esc_html( $title ); ?></h2>
				<p><?php echo esc_html( $message ); ?></p>
				<div class="aq-welcome-buttons">
					<?php self::action( 'edit_theme_options', self::design_url(), __( 'Edit your site', 'aquila-admin-theme' ), 'admin-appearance', 'button button-primary aq-site-editor' ); ?>
					<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Visit site', 'aquila-admin-theme' ); ?> <?php self::icon( 'external' ); ?></a>
				</div>
			</div>
			<div class="aq-welcome-art" aria-hidden="true"><div class="aq-art-window"><div class="aq-art-dots"><i></i><i></i><i></i></div><div class="aq-art-body"><span class="dashicons dashicons-wordpress"></span><div><i></i><i></i><i></i></div></div></div></div>
			<div class="aq-get-started"><h3><?php esc_html_e( 'Make it yours', 'aquila-admin-theme' ); ?></h3>
				<?php
				self::action( 'edit_posts', admin_url( 'post-new.php' ), __( 'Create something new', 'aquila-admin-theme' ), 'yes-alt' );
				self::action( 'edit_theme_options', self::design_url(), __( 'Customise your site', 'aquila-admin-theme' ), 'yes-alt' );
				self::action( 'manage_options', admin_url( 'options-general.php?page=aquilaSettings' ), __( 'Personalise your workspace', 'aquila-admin-theme' ), 'yes-alt' );
				if ( ! current_user_can( 'edit_posts' ) ) {
					self::action( 'read', admin_url( 'profile.php' ), __( 'Update your profile', 'aquila-admin-theme' ), 'yes-alt' );
				}
				?>
			</div>
		</section>
		<?php
	}

	/**
	 * Resolve the permitted site design destination.
	 */
	private static function design_url() {
		return admin_url( wp_is_block_theme() ? 'site-editor.php' : 'customize.php' );
	}

	/**
	 * Render an accessible dashboard statistic.
	 *
	 * @param string $label Visible control label.
	 * @param mixed  $value Candidate field value.
	 * @param string $caption Accessible statistic description.
	 * @param string $icon Supported icon identifier.
	 * @param string $url Destination URL.
	 */
	private static function stat( $label, $value, $caption, $icon, $url ) {
		echo '<a class="aq-card aq-stat" href="' . esc_url( $url ) . '"><span class="aq-stat-icon">';
		self::icon( $icon );
		echo '</span><span class="aq-stat-copy"><span>' . esc_html( $label ) . '</span><strong>' . esc_html( number_format_i18n( $value ) ) . '</strong><small>' . esc_html( $caption ) . '</small></span></a>';
	}

	/**
	 * Render the available site statistics.
	 */
	private static function stats() {
		echo '<section class="aq-stats" aria-label="' . esc_attr__( 'Site at a glance', 'aquila-admin-theme' ) . '">';
		foreach ( array(
			'post' => 'admin-post',
			'page' => 'admin-page',
		) as $type => $icon ) {
			$object = get_post_type_object( $type );
			if ( $object && current_user_can( $object->cap->edit_posts ) ) {
				$count = wp_count_posts( $type, 'readable' );
				self::stat( $object->labels->name, $count->publish, __( 'Published', 'aquila-admin-theme' ), $icon, admin_url( 'edit.php?post_type=' . $type ) );
			}
		}
		if ( current_user_can( 'upload_files' ) ) {
			$media = wp_count_attachments();
			unset( $media->trash );
			self::stat( __( 'Media', 'aquila-admin-theme' ), array_sum( (array) $media ), __( 'Library items', 'aquila-admin-theme' ), 'format-image', admin_url( 'upload.php' ) );
		}
		if ( current_user_can( 'moderate_comments' ) ) {
			$comments = wp_count_comments();
			/* translators: %s: number of comments awaiting moderation. */
			self::stat( __( 'Comments', 'aquila-admin-theme' ), $comments->approved, sprintf( __( '%s awaiting review', 'aquila-admin-theme' ), number_format_i18n( $comments->moderated ) ), 'admin-comments', admin_url( 'edit-comments.php' ) );
		}
		$product = get_post_type_object( 'product' );
		if ( $product && current_user_can( $product->cap->edit_posts ) ) {
			$products = wp_count_posts( 'product', 'readable' );
			self::stat( __( 'Products', 'aquila-admin-theme' ), $products->publish, __( 'Published products', 'aquila-admin-theme' ), 'cart', admin_url( 'edit.php?post_type=product' ) );
		}
		if ( current_user_can( 'list_users' ) ) {
			$users = count_users();
			self::stat( __( 'People', 'aquila-admin-theme' ), $users['total_users'], __( 'Site members', 'aquila-admin-theme' ), 'groups', admin_url( 'users.php' ) );
		}
		echo '</section>';
	}

	/**
	 * Aggregate published content only, bounded to fourteen days in the site timezone.
	 */
	public static function publishing() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		global $wpdb;
		$today     = current_datetime()->setTime( 0, 0 );
		$start     = $today->modify( '-13 days' );
		$cache_key = 'publishing_' . md5( $start->format( 'c' ) . ':' . wp_cache_get_last_changed( 'posts' ) );
		$rows      = wp_cache_get( $cache_key, 'aquila-admin' );
		if ( ! is_array( $rows ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- One bounded date aggregation avoids fourteen separate post queries; core post changes invalidate the cache key.
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT DATE(post_date) AS day, COUNT(*) AS total FROM {$wpdb->posts} WHERE post_type = %s AND post_status = %s AND post_date >= %s AND post_date < %s GROUP BY DATE(post_date)",
					'post',
					'publish',
					$start->format( 'Y-m-d H:i:s' ),
					$today->modify( '+1 day' )->format( 'Y-m-d H:i:s' )
				),
				OBJECT_K
			);
			$rows = is_array( $rows ) ? $rows : array();
			wp_cache_set( $cache_key, $rows, 'aquila-admin', 5 * MINUTE_IN_SECONDS );
		}
		$values = array();
		$labels = array();
		for ( $i = 0; $i < 14; $i++ ) {
			$day      = $start->modify( '+' . $i . ' days' );
			$key      = $day->format( 'Y-m-d' );
			$values[] = isset( $rows[ $key ] ) && is_object( $rows[ $key ] ) && isset( $rows[ $key ]->total ) && is_numeric( $rows[ $key ]->total ) ? max( 0, (int) $rows[ $key ]->total ) : 0;
			$labels[] = wp_date( get_option( 'date_format' ), $day->getTimestamp() );
		}
		$maximum = max( 1, max( $values ) );
		$points  = array();
		foreach ( $values as $i => $value ) {
			$points[] = ( 20 + $i * 40 ) . ',' . ( 132 - 106 * $value / $maximum );
		}
		?>
		<div class="aq-dashboard-widget aq-publishing">
			<div class="aq-card-heading"><span class="aq-period"><?php esc_html_e( 'Last 14 days', 'aquila-admin-theme' ); ?></span></div>
			<div class="aq-chart-summary"><div><strong><?php echo esc_html( number_format_i18n( array_sum( $values ) ) ); ?></strong><span><?php esc_html_e( 'Posts published', 'aquila-admin-theme' ); ?></span></div><span class="aq-live-label"><?php self::icon( 'yes-alt' ); ?><?php esc_html_e( 'From your site', 'aquila-admin-theme' ); ?></span></div>
			<svg class="aq-chart" viewBox="0 0 560 152" role="img" aria-labelledby="aq-chart-title"><title id="aq-chart-title"><?php esc_html_e( 'Daily published posts over the last fourteen days. Exact values follow in the accessible data table.', 'aquila-admin-theme' ); ?></title>
				<defs><linearGradient id="aq-chart-fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="currentColor" stop-opacity=".22"/><stop offset="100%" stop-color="currentColor" stop-opacity="0"/></linearGradient></defs>
				<?php
				foreach ( array( 26, 61, 97, 132 ) as $line ) :
					?>
					<line class="aq-gridline" x1="20" x2="540" y1="<?php echo (int) $line; ?>" y2="<?php echo (int) $line; ?>"/><?php endforeach; ?>
				<polygon points="20,132 <?php echo esc_attr( implode( ' ', $points ) ); ?> 540,132" fill="url(#aq-chart-fill)"/>
				<polyline points="<?php echo esc_attr( implode( ' ', $points ) ); ?>" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
				<?php
				foreach ( $points as $i => $point ) :
					$xy = explode( ',', $point );
					?>
					<circle cx="<?php echo esc_attr( $xy[0] ); ?>" cy="<?php echo esc_attr( $xy[1] ); ?>" r="3" fill="currentColor"><title><?php echo esc_html( $labels[ $i ] . ': ' . $values[ $i ] ); ?></title></circle><?php endforeach; ?>
			</svg>
			<div class="aq-chart-labels"><span><?php echo esc_html( $labels[0] ); ?></span><span><?php echo esc_html( $labels[13] ); ?></span></div>
			<details class="aq-chart-data"><summary><?php esc_html_e( 'View daily totals', 'aquila-admin-theme' ); ?></summary><table class="widefat"><caption class="screen-reader-text"><?php esc_html_e( 'Daily published posts', 'aquila-admin-theme' ); ?></caption><thead><tr><th scope="col"><?php esc_html_e( 'Date', 'aquila-admin-theme' ); ?></th><th scope="col"><?php esc_html_e( 'Posts', 'aquila-admin-theme' ); ?></th></tr></thead><tbody>
			<?php
			foreach ( $values as $i => $value ) :
				?>
				<tr><th scope="row"><?php echo esc_html( $labels[ $i ] ); ?></th><td><?php echo esc_html( number_format_i18n( $value ) ); ?></td></tr><?php endforeach; ?></tbody></table></details>
		</div>
		<?php
	}

	/**
	 * Use WooCommerce's order API for HPOS compatibility; never query order posts.
	 *
	 * @throws \UnexpectedValueException When WooCommerce returns malformed data; handled within this method.
	 */
	private static function commerce() {
		$cache_key = 'aquila_commerce_v1';
		$data      = get_transient( $cache_key );
		if ( ! self::valid_commerce_data( $data ) ) {
			try {
				$orders = wc_get_orders(
					array(
						'status'    => wc_get_is_paid_statuses(),
						'date_paid' => '>' . ( time() - 30 * DAY_IN_SECONDS ),
						'limit'     => 100,
						'paginate'  => true,
						'orderby'   => 'date',
						'order'     => 'DESC',
					)
				);
				if ( ! is_object( $orders ) || ! isset( $orders->total, $orders->orders ) || ! is_array( $orders->orders ) ) {
					throw new \UnexpectedValueException( 'Unexpected WooCommerce order response.' );
				}
				$data = array(
					'orders'   => (int) $orders->total,
					'revenue'  => 0.0,
					'currency' => get_woocommerce_currency(),
					'complete' => $orders->total <= 100,
				);
				foreach ( $orders->orders as $order ) {
					if ( ! $order instanceof \WC_Order ) {
						throw new \UnexpectedValueException( 'Unexpected WooCommerce order object.' );
					}
					if ( $order->get_currency() !== $data['currency'] ) {
						$data['complete'] = false;
					}
					$data['revenue'] += (float) $order->get_total() - (float) $order->get_total_refunded();
				}
				set_transient( $cache_key, $data, 5 * MINUTE_IN_SECONDS );
			} catch ( \Throwable $exception ) {
				$data = null;
			}
		}
		?>
		<section class="aq-card aq-commerce" aria-labelledby="aq-commerce-title">
			<div class="aq-card-heading"><h2 id="aq-commerce-title"><?php self::icon( 'cart' ); ?><?php esc_html_e( 'WooCommerce overview', 'aquila-admin-theme' ); ?></h2><span class="aq-period"><?php esc_html_e( 'Last 30 days', 'aquila-admin-theme' ); ?></span></div>
			<?php if ( $data ) : ?>
				<div class="aq-commerce-totals"><div><strong><?php echo esc_html( number_format_i18n( $data['orders'] ) ); ?></strong><span><?php esc_html_e( 'Paid orders', 'aquila-admin-theme' ); ?></span></div>
				<div><strong><?php echo $data['complete'] ? wp_kses_post( wc_price( $data['revenue'], array( 'currency' => $data['currency'] ) ) ) : '-'; ?></strong><span><?php esc_html_e( 'Order value after refunds', 'aquila-admin-theme' ); ?></span></div></div>
				<p class="aq-muted"><?php echo esc_html( $data['complete'] ? __( 'Paid in the last 30 days. Includes tax and shipping; refreshed every five minutes.', 'aquila-admin-theme' ) : __( 'Open Analytics for complete revenue totals on high-volume or multi-currency stores.', 'aquila-admin-theme' ) ); ?></p>
				<?php
			else :
				?>
				<p><?php esc_html_e( 'Store data is temporarily unavailable. You can still open your reports below.', 'aquila-admin-theme' ); ?></p><?php endif; ?>
			<a class="aq-report-link" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-admin&path=/analytics/overview' ) ); ?>"><?php esc_html_e( 'Open store analytics', 'aquila-admin-theme' ); ?> <span aria-hidden="true">→</span></a>
			<div class="aq-commerce-decoration" aria-hidden="true"><?php self::icon( 'chart-bar' ); ?></div>
		</section>
		<?php
	}

	/**
	 * Validate the structure and numeric bounds of a cached store overview.
	 *
	 * @param array $data Cached store overview.
	 */
	private static function valid_commerce_data( $data ) {
		return is_array( $data )
			&& isset( $data['orders'], $data['revenue'], $data['currency'], $data['complete'] )
			&& is_int( $data['orders'] ) && $data['orders'] >= 0
			&& is_numeric( $data['revenue'] ) && is_finite( (float) $data['revenue'] )
			&& is_string( $data['currency'] ) && (bool) preg_match( '/^[A-Z0-9_-]{1,32}$/D', $data['currency'] )
			&& is_bool( $data['complete'] );
	}

	/**
	 * Return the permitted actions for the current user.
	 */
	public static function actions() {
		echo '<div class="aq-dashboard-widget aq-actions"><div class="aq-action-grid">';
		Workspace::action_links( 'quick_actions' );
		echo '</div></div>';
	}

	/**
	 * Render the user's favourite destinations.
	 */
	public static function favourites() {
		echo '<div class="aq-dashboard-widget aq-favourites"><div class="aq-action-grid">';
		Workspace::action_links( 'favourites' );
		echo '</div><p><a href="' . esc_url( admin_url( 'index.php?page=aquilaWorkspace#aq-personal-favourites' ) ) . '">' . esc_html__( 'Choose your favourite destinations', 'aquila-admin-theme' ) . '</a></p></div>';
	}

	/**
	 * Render the configured support information.
	 */
	public static function support() {
		if ( ! current_user_can( 'manage_options' ) && ! ( Plugin::legacy( 'pluginSupport' ) && current_user_can( 'edit_others_pages' ) ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		echo '<p class="aq-muted">' . esc_html__( 'Help for the plugins that power your site.', 'aquila-admin-theme' ) . '</p><ul class="aq-support-list">';
		foreach ( get_plugins() as $file => $plugin ) {
			if ( is_plugin_active( $file ) || is_plugin_active_for_network( $file ) ) {
				$name    = ! empty( $plugin['Name'] ) ? $plugin['Name'] : basename( dirname( $file ) );
				$version = ! empty( $plugin['Version'] ) ? $plugin['Version'] : __( 'Version unavailable', 'aquila-admin-theme' );
				$url     = ! empty( $plugin['PluginURI'] ) ? esc_url( $plugin['PluginURI'] ) : '';
				echo '<li>';
				if ( $url ) {
					echo '<a class="aq-plugin-details" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">';
				} else {
					echo '<span class="aq-plugin-details">';
				}
				echo '<span class="aq-plugin-name" title="' . esc_attr( $name ) . '">' . esc_html( $name ) . '</span><span class="aq-plugin-version">' . esc_html( $version ) . '</span>';
				if ( $url ) {
					echo '<span class="aq-plugin-external" aria-hidden="true">↗</span>';
				}
				echo $url ? '</a></li>' : '</span></li>';
			}
		}
		echo '</ul>';
	}
}
