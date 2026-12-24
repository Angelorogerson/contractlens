# ContractLens – Produktions-Image (Web, Queue-Worker und Scheduler aus demselben Image).
# FrankenPHP bringt PHP und Caddy mit: Caddy holt das HTTPS-Zertifikat automatisch (SERVER_NAME).
# Bauen: docker compose -f docker-compose.prod.yml build   ·   Anleitung: docs/deployment.md

# Basis-Images sind per Digest festgelegt; Dependabot schlägt neue Stände vor.
FROM composer:2@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e AS composer
FROM node:22-bookworm-slim@sha256:c88745c2d38bc82ba20d2bdfdb18423b1d2b8968dbcfc6dbae140044ed14b31e AS node

# ---------------------------------------------------------------- Basis
FROM dunglas/frankenphp:1-php8.5-bookworm@sha256:76608c4ca1a1fb42fcc7bda36e50efbcf65d907222c006967323aebeafc538fb AS base

RUN install-php-extensions pdo_mysql pdo_pgsql intl zip pcntl opcache


WORKDIR /app

# ---------------------------------------------------------------- Build (Composer, Node, Assets)
FROM base AS build

COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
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
# Läuft ohne root: Schreibrechte nur auf Laufzeitordner und Caddys Zertifikatsablage. Die Capability für
# Ports unter 1024 entfällt, weil sie auf manchen Hosts den Start verhindert (Docker erlaubt sie ab 20.10 ohnehin).
RUN chmod +x /usr/local/bin/contractlens \
    && setcap -r /usr/local/bin/frankenphp \
    && mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs /data/caddy /config/caddy \
    && chown -R www-data:www-data storage bootstrap/cache /data /config

# Bytecode vorab erzeugen; zur Laufzeit entstehende Dateien (Konfigurations-Cache, Views) gehören nicht hinein
COPY docker/php/production.ini /usr/local/etc/php/conf.d/zz-contractlens.ini
RUN mkdir -p /opt/opcache /tmp/warm \
    && touch /tmp/warm/db.sqlite \
    && APP_KEY="base64:$(head -c 32 /dev/urandom | base64)" APP_URL=http://localhost DB_CONNECTION=sqlite DB_DATABASE=/tmp/warm/db.sqlite \
       CACHE_STORE=database QUEUE_CONNECTION=database SESSION_DRIVER=database LOG_CHANNEL=stderr CONTRACTLENS_SPEC_STORE=database \
       CONTRACTLENS_DEMO_LOGIN=true CONTRACTLENS_DEMO_MODE=visitor \
       php -d opcache.file_cache_read_only=0 docker/php/warm-opcache.php \
    && rm -rf /tmp/warm /opt/opcache/*/app/bootstrap/cache /opt/opcache/*/app/storage /opt/opcache/*/app/docker \
    && find storage bootstrap/cache -type f ! -name .gitignore -delete \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R a+rX /opt/opcache

USER www-data

EXPOSE 80 443 8080

# Healthcheck nur für die Rolle "web": steht in docker-compose.prod.yml
ENTRYPOINT ["contractlens"]
CMD ["web"]
