<?php
/**
 * Stable sample rows for disposable CI geometry checks.
 *
 * @package Aquila_Admin_Theme
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Disposable local site required.' ); }
$user = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
	)
)[0];
for ( $number = 1; $number <= 25; ++$number ) {
	wp_insert_post(
		array(
			'post_title'   => 'Aquila layout sample ' . $number,
			'post_content' => '<p>Content for native controls.</p>',
			'post_status'  => 'draft',
			'post_author'  => $user->ID,
		)
	);
}
