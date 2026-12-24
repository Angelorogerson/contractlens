# Deployment: öffentliche Demo auf einem Linux-Server

Ziel: Ein Besucher öffnet eine URL, klickt „Demo ansehen“ und bekommt ein eigenes Konto mit dem Order Service. Das Konto wird nach 24 Stunden automatisch gelöscht. Eine Registrierung gibt es nicht.

## Aufbau

Ein Docker-Image, vier Dienste (`docker-compose.prod.yml`):

| Dienst      | Aufgabe                                                                                                                    |
| ----------- | -------------------------------------------------------------------------------------------------------------------------- |
| `web`       | FrankenPHP (PHP + Caddy): liefert die App aus, holt das HTTPS-Zertifikat automatisch, führt beim Start die Migrationen aus |
| `worker`    | `queue:work` – analysiert hochgeladene Versionen und vergleicht sie                                                        |
| `scheduler` | `schedule:work` – löscht regelmäßig abgelaufene Demo-Konten, löst hängende Vergleiche auf, Lebenszeichen für `/status`     |
| `mariadb`   | Datenbank, nur im internen Docker-Netz erreichbar                                                                          |

Alle Dienste haben `restart: unless-stopped` und starten nach einem Neustart des Servers von selbst. Dauerhafte Daten liegen in Volumes: Datenbank (`mariadb-data`), hochgeladene Spezifikationen und Logs (`storage`), Zertifikate (`caddy-data`).

## Voraussetzungen

- Linux-Server mit mindestens 1 GB RAM (2 GB empfohlen), öffentliche IPv4-Adresse, Ports 80 und 443 offen
- Docker Engine mit Compose-Plugin
- eine Domain oder Subdomain, deren A-Eintrag auf die Server-IP zeigt (für das automatische HTTPS-Zertifikat)

## Erstes Deployment

```bash
git clone https://github.com/Angelorogerson/contractlens.git contractlens
cd contractlens
cp .env.production.example .env
```

In `.env` setzen:

- `APP_URL=https://deine-domain`
- `SERVER_NAME=deine-domain`
- `DB_PASSWORD` und `DB_ROOT_PASSWORD`, je einen langen Zufallswert, zum Beispiel aus `openssl rand -base64 32`

Dann das Image bauen und den Schlüssel erzeugen:

```bash
docker compose -f docker-compose.prod.yml build
docker compose -f docker-compose.prod.yml run --rm --no-deps web php artisan key:generate --show
```

Die ausgegebene Zeile als `APP_KEY=` in `.env` eintragen. Danach starten:

```bash
docker compose -f docker-compose.prod.yml up -d --wait
```

## Prüfen

- `https://deine-domain/up` antwortet mit 200.
- Auf der Startseite gibt es „Demo ansehen“, aber kein „Konto anlegen“.
- Nach dem Klick erscheint das Dashboard mit dem Order Service und dem Hinweis „Demo-Konto“.
- Im Demo-Konto eine Version hochladen: Sie wird nach wenigen Sekunden analysiert (Worker läuft).
- `/status` zeigt Worker und Scheduler als aktiv.
- `docker compose -f docker-compose.prod.yml exec web php artisan contractlens:preflight` meldet „bestanden“.
- `docker compose -f docker-compose.prod.yml ps` zeigt vier laufende Dienste, `web` und `mariadb` als „healthy“.

## Update

```bash
git pull
docker compose -f docker-compose.prod.yml up -d --build --wait
```

Migrationen laufen beim Start von `web` automatisch.

**Einmalig beim Wechsel von einem Stand vor dem 24.12.2026:** Das Image läuft nicht mehr als root. Bestehende Volumes gehören aber noch root, deshalb vor dem Start den Besitzer ändern:

```bash
docker compose -f docker-compose.prod.yml build
docker compose -f docker-compose.prod.yml run --rm --no-deps --user root --entrypoint chown web -R www-data:www-data /app/storage /data /config
```

Für die lokale Demo gilt dasselbe mit `docker-compose.demo.yml` (dort nur `/app/storage`), oder die Volumes mit `down -v` neu anlegen.

## Backup

```bash
docker compose -f docker-compose.prod.yml exec mariadb sh -c 'mariadb-dump -u root -p"$MARIADB_ROOT_PASSWORD" contractlens' > backup.sql
```

Für die Demo ist ein Backup kaum nötig: Alle Inhalte sind Demo-Daten, die nach 24 Stunden gelöscht werden.

## Logs und Fehlersuche

```bash
docker compose -f docker-compose.prod.yml logs -f web worker scheduler
docker compose -f docker-compose.prod.yml exec web sh -c 'tail -n 50 storage/logs/laravel-*.log'
```

`APP_DEBUG` muss `false` bleiben, sonst sehen Besucher Stacktraces.

## Einstellungen für die Demo

| Variable                              | Wirkung                                                                                         |
| ------------------------------------- | ----------------------------------------------------------------------------------------------- |
| `CONTRACTLENS_DEMO_LOGIN=true`        | Knopf „Demo ansehen“                                                                            |
| `CONTRACTLENS_DEMO_MODE=visitor`      | eigenes Konto je Besucher (`shared` = ein gemeinsames Konto aus dem Seeder, nur lokal sinnvoll) |
| `CONTRACTLENS_DEMO_LIFETIME_HOURS=24` | Lebensdauer eines Demo-Kontos                                                                   |
| `CONTRACTLENS_DEMO_MAX_VISITORS=200`  | höchstens so viele gleichzeitig offene Demo-Konten; danach eine Meldung                         |
| `CONTRACTLENS_REGISTRATION=false`     | keine Selbstregistrierung                                                                       |
| `CONTRACTLENS_DEMO_DAILY_PER_IP=20`   | neue Demo-Konten je Adresse und Tag                                                             |
| `CONTRACTLENS_PASSWORD_RESET=false`   | „Passwort vergessen“ aus, solange keine Mails verschickt werden                                 |
| `CONTRACTLENS_LEGAL_*`                | Angaben für Impressum und Datenschutz                                                           |
| `CONTRACTLENS_SPEC_STORE`             | `disk` (Volume) oder `database` (Host ohne dauerhafte Platte)                                   |
| `TRUSTED_PROXIES`                     | nur nötig, wenn vor dem Container noch ein weiterer Proxy oder Load-Balancer steht              |

## Nicht automatisch geprüft

Lokal geprüft wurden der Build, alle vier Dienste, Demo-Login, Upload über den Worker, `/status`, `/up` und der Neustart aller Dienste (über HTTP auf einem Testport). Nicht geprüft wurden ein echtes HTTPS-Zertifikat mit einer echten Domain und der Betrieb auf einem Linux-Server: Beides geht erst auf dem Zielserver.
