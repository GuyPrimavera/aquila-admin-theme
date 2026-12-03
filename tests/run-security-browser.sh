#!/usr/bin/env bash
set -euo pipefail
root=$(cd "$(dirname "$0")/.." && pwd)
site=${1:?Provide a disposable site}
: "${AQUILA_TEST_ARTIFACTS:?Provide an artifact directory}"
[ "${AQUILA_TEST_SITE:-}" = 1 ] || exit 1
mkdir -p "$AQUILA_TEST_ARTIFACTS"
wp --path="$site" eval-file "$root/tests/fixtures/security-data.php" setup
cleanup() {
    result=$?
    trap - EXIT
    if [ -f "$AQUILA_TEST_ARTIFACTS/.fixture.json" ]; then wp --path="$site" eval-file "$root/tests/prepare-browser.php" cleanup || result=1; fi
    wp --path="$site" eval-file "$root/tests/fixtures/security-data.php" cleanup || result=1
    exit "$result"
}
trap cleanup EXIT
wp --path="$site" eval-file "$root/tests/prepare-browser.php" setup
export AQUILA_TEST_STORAGE="$AQUILA_TEST_ARTIFACTS/.auth.json"
export AQUILA_TEST_FIXTURE="$AQUILA_TEST_ARTIFACTS/.fixture.json"
node "$root/tests/security.cjs"
