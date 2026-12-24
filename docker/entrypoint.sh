#!/bin/sh
# Startet eine Rolle des ContractLens-Images:
#   web        FrankenPHP (führt als einzige getrennte Rolle Migrationen aus)
#   worker     Queue-Worker
#   scheduler  Zeitplan
#   all        alles in einem Container, für Hosts mit nur einem Dienst (docs/deployment-render.md)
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

case "$role" in web|worker|scheduler|all) needs_key=1 ;; *) needs_key= ;; esac

if [ -n "$needs_key" ] && [ -z "$APP_KEY" ]; then
    echo "APP_KEY fehlt. Erzeugen mit: docker compose -f docker-compose.prod.yml run --rm --no-deps web php artisan key:generate --show" >&2
    exit 1
fi

if [ ! -w storage ] || [ ! -w bootstrap/cache ]; then
    echo "storage ist nicht beschreibbar: Das Image läuft ohne root. Bestehende Volumes einmalig umstellen (docs/deployment.md, Abschnitt Update)." >&2
    exit 1
fi

mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs

run_worker() {
    # Beendet sich regelmäßig sauber und wird neu gestartet; --memory begrenzt schleichendes Wachstum.
    exec php artisan queue:work --tries=1 --timeout=120 --sleep=3 --max-time=3600 --memory=160
}

# Hält einen Hintergrundprozess am Leben, bis der Container beendet wird. Steigende Pause bei Abstürzen.
supervise() {
    name="$1"
    shift
    child=
    trap 'trap "" TERM INT; [ -n "$child" ] && kill -TERM "$child" 2>/dev/null; wait "$child" 2>/dev/null; exit 0' TERM INT
    pause=1
    while true; do
        started=$(date +%s)
        "$@" &
        child=$!
        wait "$child" && code=0 || code=$?
        [ $(($(date +%s) - started)) -ge 60 ] && pause=1
        echo "contractlens: $name beendet (Code $code), Neustart in ${pause}s" >&2
        sleep "$pause" &
        wait $! || true
        [ "$pause" -lt 30 ] && pause=$((pause * 2))
    done
}

# Minütlicher Zeitplan ohne dauerhaft laufenden zweiten PHP-Prozess (spart rund 60 MB)
schedule_loop() {
    # Direkt nach dem Start gehört die CPU dem ersten Besucher
    sleep 20 &
    wait $!
    while true; do
        php -d opcache.file_cache_only=1 artisan schedule:run --quiet || true
        sleep 60 &
        wait $!
    done
}

case "$role" in
    web)
        php artisan optimize
        php artisan migrate --force
        exec frankenphp run --config /etc/frankenphp/Caddyfile
        ;;
    worker)
        php artisan optimize
        run_worker
        ;;
    scheduler)
        php artisan optimize
        exec php artisan schedule:work
        ;;
    all)
        # Der Host beendet TLS und gibt den Port vor.
        export SERVER_NAME="${SERVER_NAME:-:${PORT:-8080}}"
        # Auf kleine Container ausgelegt (512 MB); per Umgebung überschreibbar
        export FRANKENPHP_CONFIG="${FRANKENPHP_CONFIG:-num_threads 4}"
        export GOMEMLIMIT="${GOMEMLIMIT:-64MiB}"
        # Antwort direkt vom Webserver: Ein ausgelasteter PHP-Prozess darf keinen Neustart durch den Host auslösen
        export CADDY_SERVER_EXTRA_DIRECTIVES="${CADDY_SERVER_EXTRA_DIRECTIVES:-respond /livez 200}"
        # Kurze Prozesse lesen den Bytecode direkt aus dem Image, ohne erst Shared Memory zu füllen
        cli="php -d opcache.file_cache_only=1"
        $cli artisan optimize
        # Migrationen, dann nachholen, was während des Schlafs liegen geblieben ist
        $cli artisan contractlens:boot

        (supervise worker $cli artisan queue:work --tries=1 --timeout=120 --sleep=3 --max-time=3600 --memory=160) &
        worker=$!
        (trap 'exit 0' TERM INT; schedule_loop) &
        scheduler=$!
        frankenphp run --config /etc/frankenphp/Caddyfile &
        web=$!

        # Beim Stoppen darf der Worker seinen Job zu Ende bringen; fällt der Webserver aus, endet der Container.
        stopping=
        trap 'stopping=1; kill -TERM "$web" "$worker" "$scheduler" 2>/dev/null' TERM INT
        wait "$web" && code=0 || code=$?
        # Genau ein TERM an den Worker, sonst könnte das zweite seinen Job abbrechen
        [ -n "$stopping" ] || kill -TERM "$worker" "$scheduler" 2>/dev/null || true
        wait "$web" "$worker" 2>/dev/null || true
        # 128+15: normal durch SIGTERM beendet
        [ "$code" -eq 143 ] && code=0
        exit "$code"
        ;;
    *)
        exec "$@"
        ;;
esac
