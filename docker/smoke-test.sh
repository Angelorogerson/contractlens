#!/usr/bin/env bash
# Startet das Image wie auf Render (Rolle „all“, 512 MB, eine Postgres-Datenbank) und prüft den Demo-Ablauf.
#   docker/smoke-test.sh <image> <postgres-url> [cpus]
# Netzwerk: standardmäßig das des Hosts (Linux/CI); lokal z. B. NETWORK=mein-netz setzen.
set -euo pipefail

image="$1"
db_url="$2"
cpus="${3:-1}"
name="contractlens-smoke-$$"
port="${PORT:-8089}"
network="${NETWORK:-host}"
base="http://127.0.0.1:$port"
jar="$(mktemp)"
publish=()
[ "$network" = host ] || publish=(-p "127.0.0.1:$port:$port")

cleanup() {
    code=$?
    [ "$code" -eq 0 ] || docker logs --tail 80 "$name" >&2 || true
    docker rm -f "$name" > /dev/null 2>&1 || true
    rm -f "$jar"
}
trap cleanup EXIT

start=$(date +%s)
docker run -d --name "$name" --network "$network" "${publish[@]}" --memory=512m --memory-swap=512m --cpus="$cpus" \
    -e PORT="$port" -e APP_KEY="base64:$(head -c 32 /dev/urandom | base64)" -e APP_URL="$base" \
    -e DB_CONNECTION=pgsql -e DB_URL="$db_url" \
    -e SESSION_DRIVER=database -e QUEUE_CONNECTION=database -e CACHE_STORE=database -e LOG_CHANNEL=stderr \
    -e CONTRACTLENS_SPEC_STORE=database -e CONTRACTLENS_DEMO_LOGIN=true -e CONTRACTLENS_DEMO_MODE=visitor \
    -e CONTRACTLENS_REGISTRATION=false -e CONTRACTLENS_PASSWORD_RESET=false \
    "$image" all > /dev/null

until curl -fsS -o /dev/null "$base/livez" 2> /dev/null; do
    [ $(($(date +%s) - start)) -lt 300 ] || { echo "FEHLER: nach 300 s nicht bereit" >&2; exit 1; }
    [ "$(docker inspect -f '{{.State.Running}}' "$name")" = true ] || { echo "FEHLER: Container beendet" >&2; exit 1; }
    sleep 1
done
echo "bereit nach $(($(date +%s) - start)) s"

user="$(docker exec "$name" id -un)"
[ "$user" != root ] || { echo "FEHLER: läuft als root" >&2; exit 1; }
echo "Benutzer: $user"

health="$(curl -fsS "$base/health")"
echo "health: $health"
grep -q '"database":"ok"' <<< "$health"

curl -fsSI "$base/" | grep -qi '^content-security-policy:'

# Demo-Login wie im Browser: Sitzung und CSRF-Cookie holen, dann anmelden
curl -fsS -c "$jar" -o /dev/null "$base/"
token="$(awk '$6 == "XSRF-TOKEN" { print $7 }' "$jar" | sed 's/%3D/=/g; s/%2B/+/g; s/%2F/\//g')"
curl -fsS -b "$jar" -c "$jar" -H "X-XSRF-TOKEN: $token" -X POST -o /dev/null -w 'Demo-Login: %{http_code} in %{time_total} s\n' "$base/demo-login"
curl -fsS -b "$jar" "$base/dashboard" -w 'Dashboard: %{http_code} in %{time_total} s\n' | grep -E 'Order Service|^Dashboard' | sed 's/.*Order Service.*/Order Service gefunden/'

echo "Speicher: $(docker stats --no-stream --format '{{.MemUsage}}' "$name")"
[ "$(docker inspect -f '{{.State.OOMKilled}}' "$name")" = false ]

stop=$(date +%s)
docker stop -t 30 "$name" > /dev/null
echo "beendet nach $(($(date +%s) - stop)) s, Code $(docker inspect -f '{{.State.ExitCode}}' "$name")"
[ "$(docker inspect -f '{{.State.ExitCode}}' "$name")" = 0 ]
