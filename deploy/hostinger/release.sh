#!/bin/sh
set -eu

cd "$(dirname "$0")"
umask 077
php=/opt/alt/php84/usr/bin/php

case "${1:-}" in
    '') seeder=ProductionSeeder ;;
    --demo) seeder=DatabaseSeeder ;;
    *) echo "Usage: sh release.sh [--demo]" >&2; exit 2 ;;
esac
if [ "$#" -gt 1 ]; then
    echo "Usage: sh release.sh [--demo]" >&2
    exit 2
fi

test -s .env
"$php" artisan config:clear --no-interaction
if [ -n "${ACADENCE_MIGRATION_MARKER:-}" ]; then
    touch "$ACADENCE_MIGRATION_MARKER"
fi
"$php" artisan migrate --force --no-interaction
"$php" artisan db:seed --class="$seeder" --force --no-interaction
"$php" artisan config:cache --no-interaction
