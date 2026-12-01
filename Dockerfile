# ContractLens – Produktions-Image (Web, Queue-Worker und Scheduler aus demselben Image).
# FrankenPHP bringt PHP und Caddy mit: Caddy holt das HTTPS-Zertifikat automatisch (SERVER_NAME).
# Bauen: docker compose -f docker-compose.prod.yml build   ·   Anleitung: docs/deployment.md

ARG PHP_IMAGE=dunglas/frankenphp:1-php8.5-bookworm

# ---------------------------------------------------------------- Basis
FROM ${PHP_IMAGE} AS base

RUN install-php-extensions pdo_mysql intl zip pcntl

COPY docker/php/production.ini /usr/local/etc/php/conf.d/zz-contractlens.ini

WORKDIR /app

# ---------------------------------------------------------------- Build (Composer, Node, Assets)
FROM base AS build

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=node:22.19-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22.19-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

# VITE_APP_NAME landet beim Build im Seitentitel (die .env ist im Build nicht vorhanden)
ENV COMPOSER_ALLOW_SUPERUSER=1 \
    VITE_APP_NAME=ContractLens

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader

COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund

COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && php artisan package:discover --ansi \
    && php artisan wayfinder:generate --with-form \
    && npm run build \
    && rm -rf node_modules tests e2e docs .github \
    && rm -f bootstrap/cache/*.php

# ---------------------------------------------------------------- Laufzeit
FROM base AS app

ENV APP_ENV=production \
    SERVER_ROOT=/app/public

COPY --from=build /app /app
COPY docker/entrypoint.sh /usr/local/bin/contractlens
RUN chmod +x /usr/local/bin/contractlens \
    && mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs

# Healthcheck nur für die Rolle "web": steht in docker-compose.prod.yml
ENTRYPOINT ["contractlens"]
CMD ["web"]
