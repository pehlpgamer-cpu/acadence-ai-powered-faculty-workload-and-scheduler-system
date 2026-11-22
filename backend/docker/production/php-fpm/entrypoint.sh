#!/bin/sh
# One image, three roles (CONTAINER_ROLE): app (php-fpm), worker (queue), scheduler.
# Only the app container migrates, so workers never race the schema.
set -e

ROLE="${CONTAINER_ROLE:-app}"
echo "Initializing Laravel container (${ROLE})..."

if [ "${APP_DEBUG:-false}" = "true" ] && [ "${APP_ENV:-production}" = "production" ]; then
    echo "Refusing to start: APP_DEBUG must be false in production." >&2
    exit 1
fi

# Initialize storage if the persistent volume is empty.
if [ -d /var/www/storage-init ] && [ ! "$(ls -A /var/www/storage)" ]; then
    echo "Initializing storage directory..."
    cp -R /var/www/storage-init/. /var/www/storage
fi

if [ "${ROLE}" = "app" ]; then
    echo "Running database migrations..."
    php artisan migrate --force
fi

echo "Caching configuration, routes and events..."
php artisan config:cache
php artisan route:cache
php artisan event:cache

echo "Starting: $*"
exec "$@"
