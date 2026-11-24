#!/bin/sh
set -eu

cd "$(dirname "$0")"
umask 077
php=/opt/alt/php84/usr/bin/php
installed=storage/framework/hostinger-installed

if [ ! -f "$installed" ]; then
    (
        flock -n 9 || exit 0
        if [ -f "$installed" ]; then
            exit 0
        fi

        test -f .env
        chmod 600 .env
        if ! grep -q '^APP_KEY=.' .env; then
            "$php" artisan key:generate --force --no-interaction
        fi
        "$php" artisan migrate --force --no-interaction
        "$php" artisan db:seed --class=ProductionSeeder --force --no-interaction
        "$php" artisan config:cache --no-interaction
        touch "$installed"
    ) 9>storage/framework/hostinger-install.lock
fi

if [ -f "$installed" ]; then
    exec /bin/sh ./cron.sh
fi
