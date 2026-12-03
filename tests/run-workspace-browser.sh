#!/usr/bin/env bash
set -euo pipefail
export AQUILA_TEST_SITE=${AQUILA_TEST_SITE:-1}
exec bash "$(dirname "$0")/run-browser.sh" "${1:?Provide the disposable WordPress path}" workspace
