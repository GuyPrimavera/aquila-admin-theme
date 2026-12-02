#!/usr/bin/env bash
set -euo pipefail
root=$(cd "$(dirname "$0")/.." && pwd)
site=${1:?Provide a fresh disposable WordPress path}
[ "${AQUILA_TEST_SITE:-}" = 1 ] || exit 1
: "${AQUILA_TEST_ARTIFACTS:?Provide an artifact directory}"
mkdir -p "$AQUILA_TEST_ARTIFACTS"
wp --path="$site" eval-file "$root/tests/fixtures/dark-surfaces.php"
export AQUILA_TEST_PALETTES="$AQUILA_TEST_ARTIFACTS/surface-palettes.json"
wp --path="$site" eval-file "$root/tests/fixtures/surface-palettes.php"
bash "$root/tests/run-browser.sh" "$site" dark-surfaces
bash "$root/tests/run-browser.sh" "$site" dark-notices
