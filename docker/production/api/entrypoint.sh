#!/bin/sh
set -eu

if [ -f /run/secrets/app_key ] && [ -z "${APP_KEY:-}" ]; then
  export APP_KEY="$(cat /run/secrets/app_key)"
fi

if [ ! -f .env ] && [ -f /run/secrets/laravel_env ]; then
  cp /run/secrets/laravel_env .env
fi

mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache || true

if [ "${RUN_MIGRATIONS:-0}" = "1" ]; then
  su-exec www-data php artisan migrate --force --no-interaction
fi

if [ "${WARMUP_CONFIG:-1}" = "1" ]; then
  su-exec www-data php artisan config:cache || true
  su-exec www-data php artisan route:cache || true
  su-exec www-data php artisan view:cache || true
fi

exec "$@"
