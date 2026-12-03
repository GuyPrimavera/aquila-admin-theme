#!/usr/bin/env bash
set -euo pipefail
root=$(cd "$(dirname "$0")/.." && pwd)
cd "$root"
template=$(mktemp)
trap 'rm -f "$template"' EXIT
wp i18n make-pot . "$template" --domain=aquila-admin-theme --include=aquila-admin-theme.php,includes,assets --exclude=assets/compat --skip-js
for catalogue in lang/*.po; do
    msgfmt --check --check-format -o /dev/null "$catalogue"
done
python3 bin/translation-coverage.py --check-template "$template"
