# syntax=docker/dockerfile:1
# One image for any container host (Railway, Render, Fly) and for local use.

# 1. PHP dependencies (also needed by the frontend build: Ziggy ships its JS in vendor/)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# 2. Frontend assets
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# 3. Runtime: FrankenPHP serves public/ and runs PHP in one process
FROM dunglas/frankenphp:1-php8.4 AS app
RUN install-php-extensions pdo_pgsql pdo_mysql intl zip opcache
# The base image gives the binary a file capability so it can bind ports below
# 1024. Hosts that forbid added capabilities (Render) then refuse to start it
# ("Operation not permitted"). We listen on a high port, so drop it.
RUN setcap -r /usr/local/bin/frankenphp
WORKDIR /app
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/start.sh /usr/local/bin/start
RUN chmod +x /usr/local/bin/start \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr PORT=8080
EXPOSE 8080
CMD ["start"]
