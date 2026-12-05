#!/bin/sh
# Startet eine Rolle des ContractLens-Images: web (FrankenPHP), worker (Queue) oder scheduler.
# Jede Rolle cacht zuerst Konfiguration, Routen und Views; nur "web" führt Migrationen aus.
set -e

cd /app

role="${1:-web}"
export CONTRACTLENS_ROLE="$role"

# Lokale Demo (docker-compose.demo.yml): ohne APP_KEY wird beim ersten Start einer erzeugt und im
# Storage-Volume abgelegt, damit Web, Worker und Scheduler denselben Schlüssel nutzen.
if [ -z "$APP_KEY" ] && [ "$CONTRACTLENS_AUTO_KEY" = "true" ]; then
    keyfile=storage/app/private/.app-key
    mkdir -p storage/app/private
    if [ ! -s "$keyfile" ]; then
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$keyfile"
        chmod 600 "$keyfile"
    fi
    APP_KEY="$(cat "$keyfile")"
    export APP_KEY
fi

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY fehlt. Erzeugen mit: docker compose -f docker-compose.prod.yml run --rm --no-deps web php artisan key:generate --show" >&2
    exit 1
fi

mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs

case "$role" in
    web)
        php artisan optimize
        php artisan migrate --force
        exec frankenphp run --config /etc/frankenphp/Caddyfile
        ;;
    worker)
        php artisan optimize
        # Beendet sich nach einer Stunde sauber; Docker startet ihn neu (restart: unless-stopped).
        exec php artisan queue:work --tries=1 --timeout=120 --sleep=3 --max-time=3600
        ;;
    scheduler)
        php artisan optimize
        exec php artisan schedule:work
        ;;
    *)
        exec "$@"
        ;;
esac
