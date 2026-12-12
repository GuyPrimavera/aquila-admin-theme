#!/usr/bin/env bash
# A fresh, disposable CI database only. Never call on a working installation.
set -euo pipefail
site=${1:?Provide a fresh path}
profile=${2:?Provide visual, jetpack, dark-surfaces or security}
[ ! -e "$site/wp-config.php" ] || exit 1
wp core download --path="$site" --version=7.1.5
wp config create --path="$site" --dbname=aquila_test --dbuser=root --dbpass=root --dbhost=127.0.0.1 --extra-php <<'PHP'
define('WP_ENVIRONMENT_TYPE', 'local');
define('AUTOMATIC_UPDATER_DISABLED', true);
define('DISABLE_WP_CRON', true);
define('JETPACK_DEV_DEBUG', true);
PHP
wp core install --path="$site" --url=http://127.0.0.1:8080 --title=Aquila --admin_user=admin --admin_password=test-only --admin_email=admin@example.test --skip-email
wp plugin install /tmp/aquila-artifact/aquila-admin-theme-4.0.2.zip --activate --path="$site"
wp plugin install classic-editor --activate --path="$site"
case "$profile" in
  visual) wp language core install it_IT ar --path="$site" ;;
  jetpack) wp plugin install jetpack wordfence woocommerce --activate --path="$site" ;;
  dark-surfaces) wp plugin install akismet duplicate-post wordfence admin-menu-editor custom-post-type-permalinks --activate --force --path="$site" ;;
  security) wp plugin install all-in-one-wp-security-and-firewall loginpress --activate --path="$site" ;;
  *) exit 1 ;;
esac
if [ "$profile" = jetpack ] || [ "$profile" = dark-surfaces ]; then
    wp config set WP_HTTP_BLOCK_EXTERNAL true --raw --path="$site"
    wp config set WP_ACCESSIBLE_HOSTS 127.0.0.1 --path="$site"
fi
mkdir -p "$site/wp-content/mu-plugins"
cat > "$site/wp-content/mu-plugins/aquila-ci.php" <<'PHP'
<?php
add_filter('pre_wp_mail', '__return_false');
add_filter('automatic_updater_disabled', '__return_true');
add_filter('action_scheduler_allow_async_request_runner', '__return_false');
// Test the requested integration screen, not WooCommerce's first-admin-visit redirect.
add_filter('woocommerce_prevent_automatic_wizard_redirect', '__return_true');
PHP
nohup env PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8080 -t "$site" >/tmp/aquila-server.log 2>&1 &
