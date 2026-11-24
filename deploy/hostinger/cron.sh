#!/bin/sh
set -eu

cd "$(dirname "$0")"
php=/opt/alt/php84/usr/bin/php

# Keep the maintenance schedule running even while the previous worker is busy.
"$php" artisan schedule:run --no-interaction
exec flock -n -E 0 storage/framework/acadence-queue.lock \
    "$php" artisan queue:work database --stop-when-empty --max-time=50 \
    --tries=3 --backoff=10 --timeout=600 --no-interaction
