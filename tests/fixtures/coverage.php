<?php
/**
 * Local-only request fixtures. Copy to mu-plugins ONLY while running coverage.cjs.
 *
 * @package Aquila_Admin_Theme
 */

defined( 'ABSPATH' ) || exit;
if ( 'true' !== getenv( 'IS_DDEV_PROJECT' ) && 'local' !== wp_get_environment_type() ) {
	return;
}
$aquila_test_token = get_option( 'aquila_browser_fixture_token', '' );
if ( ! is_string( $aquila_test_token ) || strlen( $aquila_test_token ) < 32 || ! isset( $_SERVER['HTTP_X_AQUILA_TEST'] ) || ! hash_equals( $aquila_test_token, sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_AQUILA_TEST'] ) ) ) ) {
	return;
}
$aquila_test_active_plugins = get_option( 'active_plugins', array() );
// Dependency plugins may self-deactivate when a dependency is simulated as absent.
// A request fixture must never persist that filtered activation list.
add_filter(
	'pre_update_option_active_plugins',
	static function () use ( $aquila_test_active_plugins ) {
		return $aquila_test_active_plugins;
	},
	PHP_INT_MAX
);
$aquila_test_case = isset( $_SERVER['HTTP_X_AQUILA_CASE'] ) ? sanitize_key( wp_unslash( $_SERVER['HTTP_X_AQUILA_CASE'] ) ) : '';
if ( 'brand-links' === $aquila_test_case ) {
	add_action(
		'admin_bar_menu',
		static function ( $bar ) {
			$bar->add_node(
				array(
					'id'     => 'aquila-test-brand-link',
					'parent' => 'wp-logo',
					'title'  => 'Plugin help',
					'href'   => 'https://example.test/help',
					'meta'   => array(
						'target' => '_blank',
						'rel'    => 'noopener',
						'title'  => 'Plugin help',
					),
				)
			);
		},
		PHP_INT_MAX
	);
}
if ( 'short-nonce' === $aquila_test_case ) {
	add_filter(
		'nonce_life',
		static function () {
			return 2;
		}
	);
}
if ( in_array( $aquila_test_case, array( 'write-state', 'short-nonce', 'pause-write' ), true ) ) {
	$marker = sys_get_temp_dir() . '/aquila-write-' . hash( 'sha256', $aquila_test_token );
	add_action(
		'admin_init',
		static function () use ( $aquila_test_case, $marker ) {
			if ( ! current_user_can( 'read' ) ) {
				return;
			}
			if ( 'short-nonce' === $aquila_test_case && 'index.php' !== basename( ( isset( $_SERVER['SCRIPT_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) : '' ) ?? '' ) ) {
				return;
			}
			if ( 'pause-write' === $aquila_test_case ) {
				$pause = static function ( $value ) use ( $marker ) {
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
					file_put_contents( $marker, 'waiting' );
					$deadline = microtime( true ) + 12;
					while ( file_exists( $marker ) && microtime( true ) < $deadline ) {
						usleep( 20000 );
						clearstatcache( true, $marker );
					}
					if ( file_exists( $marker ) ) {
						// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Local test tooling must inspect, create or restore its own fixture files and permissions directly.
						unlink( $marker );
					}
					return $value;
				};
				add_filter( 'pre_update_option_aquilaAppearanceSettings', $pause, 20 );
				add_filter( 'pre_update_site_option_aquila_network_settings', $pause, 20 );
				add_action(
					'delete_option',
					static function ( $name ) use ( $pause ) {
						if ( 'aquilaAppearanceSettings' === $name ) {
							$pause( null );
						}
					}
				);
				return;
			}
			$actions = array( 'export', 'preview', 'import', 'restore', 'reset' );
			$nonces  = array(
				'aquilaAppearanceSettings-options' => wp_create_nonce( 'aquilaAppearanceSettings-options' ),
				'aquilaCustomCss-options'          => wp_create_nonce( 'aquilaCustomCss-options' ),
				'aquila_workspace'                 => wp_create_nonce( 'aquila_workspace' ),
				'aquila_network_save'              => wp_create_nonce( 'aquila_network_save' ),
			);
			foreach ( $actions as $action ) {
				foreach ( array( 'aquila_settings_', 'aquila_network_' ) as $prefix ) {
					$nonces[ $prefix . $action ] = wp_create_nonce( $prefix . $action );
				}
			}
			$data = array( 'nonces' => $nonces );
			if ( current_user_can( 'manage_options' ) ) {
				$snapshot = \Aquila\Admin\Backups::snapshot();
				$network  = \Aquila\Admin\Network::hash();
				$data    += array(
					'appearance'       => $snapshot['aquilaAppearanceSettings'],
					'appearance_hash'  => \Aquila\Admin\Settings::hash( 'aquilaAppearanceSettings' ),
					'css_hash'         => \Aquila\Admin\Settings::hash( 'aquilaCustomCss' ),
					'revision'         => hash( 'sha256', maybe_serialize( array( $snapshot, $network ) ) ),
					'network'          => $network,
					'backup'           => \Aquila\Admin\Backups::history()[0] ?? null,
					'persistent_cache' => wp_using_ext_object_cache(),
					'multisite'        => is_multisite(),
				);
			}
			if ( is_multisite() && current_user_can( 'manage_network_options' ) ) {
				$data['network_policy'] = \Aquila\Admin\Network::raw();
				$data['network_backup'] = \Aquila\Admin\Network::history()[0] ?? null;
			}
			wp_send_json( $data );
		},
		0
	);
	return;
}
$aquila_test_general    = get_option( 'aquila_settings', array() );
$aquila_test_general    = is_array( $aquila_test_general ) ? $aquila_test_general : array();
$aquila_test_appearance = array(
	'enabled'   => 1,
	'dashboard' => 1,
);
$aquila_test_colours    = array();
if ( in_array( $aquila_test_case, array( 'dark', 'rtl', 'compact' ), true ) ) {
	$aquila_test_appearance['brand_name']    = 'A workspace with a very long brand name & <text>';
	$aquila_test_appearance['welcome_title'] = str_repeat( 'A long welcome ', 12 );
	$aquila_test_appearance['menu_width']    = 300;
	$aquila_test_appearance['radius']        = 24;
}
if ( 'dark' === $aquila_test_case ) {
	$aquila_test_colours = array(
		'aquila_background_colour'   => '#161a25',
		'aquila_surface_colour'      => '#242a3b',
		'aquila_text_colour'         => '#f6f7ff',
		'aquila_muted_colour'        => '#b7bdd3',
		'aquila_border_colour'       => '#414963',
		'aquila_toolbar_colour'      => '#242a3b',
		'aquila_toolbar_text_colour' => '#f6f7ff',
		'aquila_link_text_colour'    => '#b6a7ff',
	);
}
if ( 'broken-logo' === $aquila_test_case ) {
	add_filter(
		'pre_option_aquilaLogoSettings',
		static function () {
			return array(
				'aquila_new_logo'     => home_url( '/missing-aquila-logo.png' ),
				'aquila_new_logo_sqr' => home_url( '/missing-aquila-logo.png' ),
			);
		}
	);
}
if ( 'malformed' === $aquila_test_case ) {
	$aquila_test_appearance['menu_width'] = new stdClass();
	$aquila_test_appearance['radius']     = array( 999 );
	$aquila_test_colours                  = array(
		'aquila_primary_colour'   => array( 'unsafe' ),
		'aquila_menu_back_colour' => 'red;}body{display:none}',
		'aquila_surface_colour'   => null,
	);
}
if ( 'disabled' === $aquila_test_case ) {
	$aquila_test_appearance['enabled'] = 0;
}
if ( 'login-off' === $aquila_test_case ) {
	$aquila_test_general['aquila_chk_loginDisable'] = 1;
}
if ( 'native-front' === $aquila_test_case ) {
	$aquila_test_general['aquila_chk_abVisible']    = 0;
	$aquila_front_workspace                         = (array) get_option( 'aquilaWorkspaceSettings', array() );
	$aquila_front_workspace['native_front_toolbar'] = 1;
	add_filter(
		'pre_option_aquilaWorkspaceSettings',
		static function () use ( $aquila_front_workspace ) {
			return $aquila_front_workspace;
		}
	);
}
if ( 'collapsed' === $aquila_test_case ) {
	$aquila_test_general['aquila_chk_abVisible'] = 0;
}
if ( 'seo-legacy' === $aquila_test_case ) {
	add_filter( 'use_block_editor_for_post', '__return_false' );
	add_filter( 'seopress_can_enqueue_universal_metabox', '__return_false' );
}
if ( 'classic' === $aquila_test_case ) {
	add_filter( 'use_block_editor_for_post', '__return_false' );
	add_action(
		'after_setup_theme',
		static function () {
			add_theme_support( 'post-formats', array( 'video', 'audio' ) );
		}
	);
}
if ( 'block' === $aquila_test_case ) {
	// Exercise both editors even when Classic Editor is active, without saving its options.
	add_filter(
		'pre_option_classic-editor-replace',
		static function () {
			return 'block';
		}
	);
	add_filter(
		'pre_option_classic-editor-allow-users',
		static function () {
			return 'disallow';
		}
	);
}
if ( 'compact' === $aquila_test_case ) {
	add_filter(
		'admin_body_class',
		static function ( $classes ) {
			return $classes . ' folded';
		},
		99
	);
}
if ( 'rtl' === $aquila_test_case ) {
	add_action(
		'init',
		static function () {
			$GLOBALS['wp_locale']->text_direction = 'rtl';
		},
		0
	);
}
if ( in_array( $aquila_test_case, array( 'visual-light', 'visual-dark', 'visual-compact' ), true ) ) {
	// Core release notices outside the crop shift its contents onto fractional pixels.
	add_action(
		'admin_init',
		static function () {
			remove_action( 'admin_notices', 'update_nag', 3 );
		}
	);
	add_filter(
		'wp_get_update_data',
		static function () {
			return array(
				'counts' => array(
					'plugins'   => 0,
					'themes'    => 0,
					'wordpress' => 0,
					'total'     => 0,
				),
				'title'  => '',
			);
		}
	);
	$visual_mode    = 'visual-dark' === $aquila_test_case ? 'dark' : 'light';
	$visual_density = 'visual-compact' === $aquila_test_case ? 'compact' : 'comfortable';
	add_filter(
		'pre_option_aquila_admin_theme_profile',
		static function () {
			return 'modern';
		}
	);
	add_filter(
		'pre_option_aquilaAppearanceSettings',
		static function () {
			return array(
				'enabled'    => 1,
				'dashboard'  => 1,
				'brand_name' => 'Aquila',
			);
		},
		99
	);
	add_filter(
		'pre_option_aquilaLogoSettings',
		static function () {
			return array();
		},
		99
	);
	add_filter(
		'pre_option_aquilaColourSettings',
		static function () use ( $visual_mode ) {
			return array( 'full_color' => 1 ) + \Aquila\Admin\Appearance::presets()[ $visual_mode ];
		},
		99
	);
	add_filter(
		'pre_option_aquilaWorkspaceSettings',
		static function () use ( $visual_density ) {
			return array(
				'default_density' => $visual_density,
				'allow_personal'  => 0,
			);
		},
		99
	);
	add_filter(
		'get_user_metadata',
		static function ( $value, $id, $key ) {
			return \Aquila\Admin\Workspace::meta_key() === $key ? array( array() ) : $value;
		},
		99,
		3
	);
}
$aquila_fixture_locales = array(
	'locale-it_it' => 'it_IT',
	'locale-en_us' => 'en_US',
	'locale-en_gb' => 'en_GB',
	'locale-ar'    => 'ar',
);
if ( isset( $aquila_fixture_locales[ $aquila_test_case ] ) ) {
	// sanitize_key() lowercases the request case; WordPress locale IDs retain their region case.
	$aquila_fixture_locale = $aquila_fixture_locales[ $aquila_test_case ];
	if ( 'ar' === $aquila_fixture_locale ) {
		add_action(
			'init',
			static function () {
				$GLOBALS['wp_locale']->text_direction = 'rtl';
			},
			0
		); }
	add_filter(
		'determine_locale',
		static function () use ( $aquila_fixture_locale ) {
			return $aquila_fixture_locale;
		},
		0
	);
	add_filter(
		'locale',
		static function () use ( $aquila_fixture_locale ) {
			return $aquila_fixture_locale;
		},
		0
	);
}
if ( preg_match( '/^dark-surfaces-(brand|dark|system)-([a-z-]+?)(-rtl)?$/', $aquila_test_case, $aquila_surface_match ) ) {
	add_action(
		'plugins_loaded',
		static function () use ( $aquila_surface_match ) {
			$palettes = \Aquila\Admin\Appearance::presets();
			$palette  = $palettes[ $aquila_surface_match[2] ] ?? null;
			if ( ! $palette ) {
				return; }
			foreach ( array( 'aquilaColourSettings', 'aquilaDarkColourSettings' ) as $group ) {
				add_filter(
					'pre_option_' . $group,
					static function () use ( $palette ) {
						return $palette;
					},
					99
				);
			}
			add_filter(
				'pre_option_aquilaWorkspaceSettings',
				static function () use ( $aquila_surface_match ) {
					return array(
						'default_mode'   => $aquila_surface_match[1],
						'allow_personal' => 0,
						'group_notices'  => 0,
					);
				},
				99
			);
			if ( ! empty( $aquila_surface_match[3] ) ) {
				add_action(
					'init',
					static function () {
						$GLOBALS['wp_locale']->text_direction = 'rtl';
					},
					0
				); }
		},
		1
	);
	add_filter( 'plugins_auto_update_enabled', '__return_true', 99 );
	add_filter(
		'pre_site_transient_update_plugins',
		static function () {
			return (object) array(
				'last_checked' => time(),
				'checked'      => array( 'hello.php' => '1.0' ),
				'response'     => array(
					'hello.php' => (object) array(
						'slug'        => 'hello-dolly',
						'plugin'      => 'hello.php',
						'new_version' => '100.0',
						'url'         => admin_url( 'plugins.php' ),
						'package'     => '',
					),
				),
				'no_update'    => array(),
			);
		}
	);
}
if ( 'translation-long' === $aquila_test_case ) {
	add_action(
		'init',
		static function () {
			$GLOBALS['wp_locale']->text_direction = 'rtl';
		},
		0
	);
	add_filter(
		'gettext',
		static function ( $translation, $text, $domain ) {
			return 'aquila-admin-theme' === $domain && 'Enable the admin theme' === $text ? str_repeat( 'إعداد مساحة العمل واختبار النص الطويل ', 4 ) : $translation;
		},
		10,
		3
	);
}
if ( in_array( $aquila_test_case, array( 'jetpack-rtl', 'jetpack-compact' ), true ) ) {
	$aquila_test_appearance['menu_width']        = 'jetpack-rtl' === $aquila_test_case ? 300 : 232;
	$aquila_jetpack_workspace                    = (array) get_option( 'aquilaWorkspaceSettings', array() );
	$aquila_jetpack_workspace['default_density'] = 'jetpack-rtl' === $aquila_test_case ? 'comfortable' : 'compact';
	$aquila_jetpack_workspace['allow_personal']  = 0;
	add_filter(
		'pre_option_aquilaWorkspaceSettings',
		static function () use ( $aquila_jetpack_workspace ) {
			return $aquila_jetpack_workspace;
		}
	);
	if ( 'jetpack-rtl' === $aquila_test_case ) {
		add_action(
			'init',
			static function () {
				$GLOBALS['wp_locale']->text_direction = 'rtl';
			},
			0
		); }
}
if ( 'woo-failure' === $aquila_test_case ) {
	add_filter(
		'pre_transient_aquila_commerce_v1',
		static function () {
			return array();
		}
	);
	add_filter(
		'woocommerce_order_query_args',
		static function () {
			throw new TypeError( 'Simulated provider failure.' );
		}
	);
}
if ( 'woo-large' === $aquila_test_case ) {
	add_filter(
		'pre_transient_aquila_commerce_v1',
		static function () {
			return array(
				'orders'   => 101,
				'revenue'  => 123.0,
				'currency' => 'GBP',
				'complete' => false,
			);
		}
	);
}
if ( 'no-woo' === $aquila_test_case ) {
	add_filter(
		'option_active_plugins',
		static function () {
			return array( 'aquila-admin-theme/aquila-admin-theme.php' );
		}
	);
}
if ( 'workspace' !== $aquila_test_case ) {
	add_filter(
		'pre_option_aquila_admin_theme_profile',
		static function () {
			return 'modern';
		}
	);
	add_filter(
		'pre_option_aquila_settings',
		static function () use ( $aquila_test_general ) {
			return $aquila_test_general;
		}
	);
	add_filter(
		'pre_option_aquilaAppearanceSettings',
		static function () use ( $aquila_test_appearance ) {
			return $aquila_test_appearance;
		}
	);
	if ( $aquila_test_colours ) {
		add_filter(
			'pre_option_aquilaColourSettings',
			static function () use ( $aquila_test_colours ) {
				return $aquila_test_colours;
			}
		);
	}
}

if ( 'workspace' === $aquila_test_case ) {
	add_action(
		'admin_bar_menu',
		static function ( $bar ) {
			foreach ( array( 'a', 'b', 'secret' ) as $key ) {
				$bar->add_node(
					array(
						'id'    => 'aquila-demo-' . $key,
						'title' => 'Demo ' . strtoupper( $key ),
						'href'  => admin_url( 'index.php' ),
					)
				);
			}
			$bar->add_node(
				array(
					'id'     => 'aquila-demo-child',
					'parent' => 'aquila-demo-a',
					'title'  => 'Demo child',
					'href'   => admin_url( 'edit.php' ),
				)
			);
		},
		9998
	);
	add_action(
		'wp_before_admin_bar_render',
		static function () {
			$GLOBALS['wp_admin_bar']->remove_node( 'aquila-demo-secret' );
		},
		PHP_INT_MAX
	);
	add_action(
		'admin_notices',
		static function () {
			echo '<div id="aquila-demo-information" class="notice notice-info" data-aquila-notice="information"><p>Optional fixture information <button type="button" onclick="this.closest(\'.notice\').remove()">Dismiss fixture information</button></p></div>';
			echo '<div id="aquila-demo-critical" class="notice notice-warning" data-aquila-notice="promotion"><p>Important fixture warning</p></div>';
			echo '<div id="aquila-demo-promote" class="notice notice-info" data-aquila-notice="information"><p>Information becoming critical <button type="button" onclick="this.closest(\'.notice\').classList.add(\'notice-error\')">Make fixture critical</button></p></div>';
		}
	);
	add_filter(
		'aquila_analytics_providers',
		static function ( $providers ) {
			$providers['aquila-fixture'] = array(
				'label'      => 'Local test provider',
				'capability' => 'manage_options',
				'url'        => admin_url( 'index.php' ),
				'callback'   => static function () {
					return array(
						'period'  => 'Fixture reporting period',
						'metrics' => array(
							array(
								'label' => 'Fixture metric',
								'value' => '12',
							),
						),
					);
				},
			);
			return $providers;
		}
	);
	add_action(
		'login_form',
		static function () {
			echo '<p><label for="aquila-test-otp">Verification code</label><input id="aquila-test-otp" type="text" autocomplete="one-time-code" name="aquila_test_otp"></p>';
		}
	);
}

if ( 'integration-fields' === $aquila_test_case ) {
	add_action(
		'acf/init',
		static function () {
			if ( function_exists( 'acf_add_local_field_group' ) ) {
				acf_add_local_field_group(
					array(
						'key'      => 'group_aquila_compat',
						'title'    => 'Aquila integration fixture',
						'fields'   => array(
							array(
								'key'   => 'field_aquila_compat_text',
								'label' => 'Compatibility text',
								'name'  => 'aquila_compat_text',
								'type'  => 'text',
							),
						),
						'location' => array(
							array(
								array(
									'param'    => 'post_type',
									'operator' => '==',
									'value'    => 'post',
								),
							),
						),
					)
				);
			}
		}
	);
	add_filter( 'use_block_editor_for_post', '__return_false' );
}
if ( 'front-panel' === $aquila_test_case ) {
	add_filter( 'aquila_frontend_admin_panel', '__return_true' );
	add_action(
		'wp_footer',
		static function () {
			if ( current_user_can( 'read' ) ) {
				echo '<nav class="aquila-admin-panel" aria-label="Fixture workspace"><ul><li class="current"><a class="menu-top" href="' . esc_url( admin_url() ) . '"><span class="wp-menu-image dashicons dashicons-dashboard"></span><span>Dashboard</span></a></li></ul></nav>';
			}
		}
	);
}
if ( in_array( $aquila_test_case, array( 'performance-on', 'performance-off' ), true ) ) {
	if ( 'performance-off' === $aquila_test_case ) {
		add_filter(
			'pre_option_aquilaAppearanceSettings',
			static function () {
				return array( 'enabled' => 0 );
			},
			999
		);
	}
	add_action(
		'admin_footer',
		static function () {
			echo '<script type="application/json" id="aq-performance-data">' . wp_json_encode(
				array(
					'queries'   => get_num_queries(),
					'server_ms' => round( ( microtime( true ) - ( isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : microtime( true ) ) ) * 1000, 2 ),
					'styles'    => array_values(
						array_filter(
							wp_styles()->done,
							static function ( $handle ) {
								return 0 === strpos( $handle, 'aquila-' );
							}
						)
					),
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . '</script>';
		},
		9999
	);
}
