#!/bin/sh
# Container entrypoint: prepare the app, then serve it.
set -e

# Hosts that generate a raw base64 key (e.g. Render) leave off Laravel's "base64:" prefix.
if [ -n "$APP_KEY" ] && [ "${APP_KEY#base64:}" = "$APP_KEY" ]; then
    export APP_KEY="base64:$APP_KEY"
fi

# Render publishes the service's public URL; use it when APP_URL is not set.
if [ -z "$APP_URL" ] && [ -n "$RENDER_EXTERNAL_URL" ]; then
    export APP_URL="$RENDER_EXTERNAL_URL"
fi

# A hosted deployment sets APP_KEY. For a quick local run, make one up
# (sessions then reset whenever the container restarts).
if [ -z "$APP_KEY" ]; then
    APP_KEY="$(php artisan key:generate --show --no-ansi)"
    export APP_KEY
fi

php artisan package:discover --ansi
php artisan migrate --force
# Seeds the two demo accounts and sample documents. Safe to repeat.
php artisan db:seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec frankenphp run --config /etc/frankenphp/Caddyfile
