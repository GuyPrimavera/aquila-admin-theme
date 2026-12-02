#!/usr/bin/env bash
# One fixture lifecycle per suite; never overlap suites on a database.
set -euo pipefail
root=$(cd "$(dirname "$0")/.." && pwd)
site=${1:?Provide the disposable WordPress path}
suite=${2:?Provide a suite}
case "$suite" in brand-menu|dashboard-metaboxes|write-safety|deep-audit|compact-colours|settings-refresh|workspace|ui-polish|ui-audit|review|release|spacing|mobile-spacing|frontend|accessibility|improvements|visual|jetpack|auth-security|localisation|presets|dark-surfaces|dark-notices|network) ;; *) echo 'Unsupported suite' >&2; exit 1 ;; esac
: "${AQUILA_TEST_ARTIFACTS:?Provide an artifact directory}"
: "${AQUILA_TEST_SITE:?Set AQUILA_TEST_SITE=1}"
[ "$AQUILA_TEST_SITE" = 1 ] || exit 1
[ "$(wp --path="$site" eval 'echo wp_get_environment_type();')" = local ] || { echo 'Disposable local sites only' >&2; exit 1; }
mkdir -p "$AQUILA_TEST_ARTIFACTS"
if [ "$suite" = dark-notices ]; then export AQUILA_TEST_RESET_POINTERS=1; fi
wp --path="$site" eval-file "$root/tests/prepare-browser.php" setup
cleanup() {
    result=$?
    trap - EXIT
    if [ "$suite" = release ]; then wp --path="$site" eval-file "$root/tests/fixtures/release-data.php" cleanup || result=1; fi
    wp --path="$site" eval-file "$root/tests/prepare-browser.php" cleanup || result=1
    exit "$result"
}
trap cleanup EXIT
export AQUILA_TEST_STORAGE="$AQUILA_TEST_ARTIFACTS/.auth.json"
export AQUILA_TEST_FIXTURE="$AQUILA_TEST_ARTIFACTS/.fixture.json"
if [ "$suite" = release ]; then wp --path="$site" eval-file "$root/tests/fixtures/release-data.php"; fi
cd "$root"
if [ "$suite" = visual ]; then npm run test:visual; else node "tests/$suite.cjs"; fi
