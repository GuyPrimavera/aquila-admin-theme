<?php
/**
 * Show native onboarding notices on a fresh disposable integration site.
 *
 * @package Aquila_Admin_Theme
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'AQUILA_TEST_SITE' ) || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Use an explicitly disposable local test site.' );
}
if ( ! class_exists( 'wfConfig' ) || ! class_exists( 'Akismet' ) || ! in_array( 'duplicate-post/duplicate-post.php', get_option( 'active_plugins', array() ), true ) ) {
	WP_CLI::error( 'Activate Wordfence, Akismet and Duplicate Post on the disposable site.' );
}
wfConfig::set( 'onboardingAttempt1', wfOnboardingController::ONBOARDING_SKIPPED );
wfConfig::set( 'onboardingAttempt2', '' );
update_site_option( 'duplicate_post_show_notice', 1 );
