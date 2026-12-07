#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-10000}"

if [ -n "${RENDER_EXTERNAL_URL:-}" ] && [ -z "${APP_URL:-}" ]; then
    export APP_URL="${RENDER_EXTERNAL_URL}"
fi

if [ -n "${APP_KEY:-}" ] && [[ "${APP_KEY}" != base64:* ]] && [ "${#APP_KEY}" -ne 32 ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(hash("sha256", getenv("APP_KEY"), true));')"
fi

# Bind Apache to Render's dynamic PORT
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p storage/app/public storage/app/private storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

if [ "${DB_CONNECTION:-}" = "sqlite" ] && [ -n "${DB_DATABASE:-}" ] && [ "${DB_DATABASE}" != ":memory:" ]; then
    mkdir -p "$(dirname "${DB_DATABASE}")"
    touch "${DB_DATABASE}"
    chown www-data:www-data "${DB_DATABASE}"
fi

php artisan package:discover --ansi || true
php artisan config:clear
php artisan route:cache
php artisan view:cache
php artisan migrate --force

if [ "${RUN_DEMO_SEED:-false}" = "true" ]; then
    php artisan db:seed --force
fi

exec apache2-foreground
