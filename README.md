# ContractLens

Vergleicht zwei Versionen einer OpenAPI-Spezifikation, klassifiziert brechende Änderungen nach 18 festen Regeln und zeigt, **welche Consumer** sie treffen – mit Release-Urteil freigeben / prüfen / blockieren.

[![CI](https://github.com/Angelorogerson/contractlens/actions/workflows/ci.yml/badge.svg)](https://github.com/Angelorogerson/contractlens/actions/workflows/ci.yml)

**Status:** Version 1.0, abgeschlossen (Dezember 2026) · **Ausprobieren:** mit Docker in einem Befehl, siehe [Selbst ausprobieren](#selbst-ausprobieren)

**Demo-Video:** _Link folgt_ (90 Sekunden; Langfassung 3 Minuten) – Drehbuch und Erzeugung: [docs/video-script.md](docs/video-script.md)

> **In English:** ContractLens compares two versions of an OpenAPI spec, classifies breaking changes with 18 deterministic rules and shows **which API consumers are actually affected**, ending in a release verdict (pass / review / block) – in the web app and as JSON for CI pipelines. Built with Laravel 13, React 19 (Inertia), TypeScript and MariaDB; tested with PHPUnit, Vitest and Playwright. The UI is available in English and German. **Try it:** `docker compose -f docker-compose.demo.yml up -d --build`, then open http://localhost:8088 and click “Try the demo”.

![Impact-Matrix: Zeilen sind Änderungen, Spalten sind Consumer; betroffene Zellen sind markiert.](docs/screenshots/impact-matrix.png)

## Problem und Lösung

Ein Feld ändert sich – wer bricht? Diff-Werkzeuge liefern lange Änderungslisten, aber die meisten Änderungen betreffen niemanden. ContractLens kombiniert eine deterministische Diff-Engine mit einem **Nutzungsregister je Consumer**: Jeder Consumer wählt in einem Baum, welche Operationen und Felder er nutzt. Daraus berechnet ContractLens eine Impact-Matrix und ein Urteil, zum Beispiel „Blockieren – 2 Breaking Changes betreffen 1 Consumer“.

## Funktionen

**MVP**

- Upload oder Einfügen von OpenAPI 3.0/3.1 (JSON/YAML) mit verständlichen Fehlern (Zeile bzw. Pfad)
- Normalisierung inklusive interner `$ref` mit Zyklenschutz, `allOf`-Merge, Platzhalter-Normalisierung
- Diff-Engine mit 18 Regeln und drei Schweregraden, Kaskadenfilter
- Consumer anlegen, Nutzung per Baum wählen (Tastatur, Suche mit `/`)
- Impact-Berechnung, Impact-Matrix (ab 375 px als Liste) und Release-Urteil
- Diff-Ansicht mit Filter nach Schweregrad und Consumer (teilbare URL)
- Login, Besitzer-Isolation, Konto-Export und -Löschung, Demo-Daten

**Umgesetzte Zusätze** (optional, Schalter in `config/contractlens.php` → `features`)

- O-01/O-02: CI-Tokens je API und CI-Endpunkt `POST /api/ci/{slug}/check` mit JSON-Urteil
- O-03: Changelog-Export als Markdown
- O-04: Änderungen mit Begründung akzeptieren (standardmäßig nur für diesen Vergleich; per Opt-in je API auch in Folgevergleichen und CI, siehe unten)
- O-05: Migrationshinweis je Consumer mit lokalem Fake-Generator, Validierung und Fallback; Opt-in pro API
- O-06: optionaler Ollama-Adapter (lokales Modell) – nur mit gefälschten HTTP-Antworten getestet, ein Lauf mit echtem Modell steht noch aus
- O-07: Kontraste in hellem und dunklem Modus geprüft

**Feature-Runde November 2026** (Dossiers, Gate und Testanleitung: [docs/features-2026-11.md](docs/features-2026-11.md))

- Diff-Suche nach Pfad und Filter nach Regel (teilbare URL), Changelog-Vorschau zum Kopieren
- Kurzinfo je Consumer als Markdown (regelbasiert, ohne KI), betroffene Consumer als Links zur Nutzungspflege
- Hinweise auf Consumer ohne erfasste Nutzung und auf verwaiste Nutzung; Nutzung von einem anderen Consumer übernehmen
- Fehlgeschlagene Vergleiche erneut starten; `php artisan contractlens:reap-stale` (stündlich geplant) löst hängende Vergleiche auf
- CI-Aufruf zum Kopieren auf API- und Token-Seite, öffentliche Seite „Regeln & Begriffe“ (`/regeln`), betroffene Consumer auf dem Dashboard

## Technologien

| Bereich         | Eingesetzt                                                                                                                   |
| --------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| Backend         | PHP 8.5, Laravel 13, Fortify (Login, 2FA, Passkeys), Datenbank-Queue, Scheduler                                              |
| Frontend        | React 19 mit React Compiler, Inertia v3, TypeScript, Tailwind CSS 4, Wayfinder (typisierte Routen), Vite                     |
| Daten           | MariaDB 11.8 oder PostgreSQL 17; Spezifikationen privat als Datei oder in der Datenbank                                      |
| Fachlicher Kern | eigene Diff-Engine ohne Framework-Abhängigkeit (`app/Domain/Spec`): Parser, Validator, Normalizer, 18 Regeln, Impact, Urteil |
| Qualität        | PHPUnit (Unit, Feature, Fixture-Suite), Vitest, Playwright mit axe, PHPStan, Pint, GitHub Actions                            |
| Betrieb         | Docker (FrankenPHP mit Caddy und automatischem HTTPS), Docker Compose mit Web, Worker, Scheduler und Datenbank               |

## Mein Beitrag

ContractLens ist ein Portfolio-Projekt von Angelo Rogerson Talom Zebaze. Idee, Fachkonzept und Entscheidungen stammen von mir; den Code hat ein KI-Codierassistent nach meinem Build-Playbook ([docs/BUILD_PLAYBOOK.md](docs/BUILD_PLAYBOOK.md)) umgesetzt, Schritt für Schritt mit Prüfungen an festen Haltepunkten.

- **Problem und Abgrenzung:** Auswahl der 18 Regeln, ihre Schweregrade und Randfälle, die Urteilslogik und was bewusst nicht gemeldet wird
- **Erwartete Ergebnisse:** die Fixtures, gegen die die Diff-Engine getestet wird (zuerst rot eingecheckt, dann grün)
- **Entscheidungen:** Architektur (eigene Engine statt Bibliothek, [ADR 0001](docs/adr/0001-eigene-diff-engine.md)), Sicherheits- und Datenschutzvorgaben, Umfang von MVP und Zusatzmodulen
- **Abnahme:** Prüfung an jedem Haltepunkt, Demo und Dokumentation

Die Commits tragen einen Co-Author-Trailer des Assistenten. Das vollständige Arbeitsprotokoll steht in [PROGRESS.md](PROGRESS.md).

## Selbst ausprobieren

Nur [Docker Desktop](https://www.docker.com/products/docker-desktop/) wird gebraucht – kein PHP, kein Node, keine Einrichtung:

```bash
git clone https://github.com/Angelorogerson/contractlens.git
cd contractlens
docker compose -f docker-compose.demo.yml up -d --build
```

Nach dem ersten Bauen (einige Minuten) <http://localhost:8088> öffnen und auf **„Demo ansehen“** klicken. Du bekommst ein eigenes Demo-Konto mit der API „Order Service“ (zwei Versionen, zwei Consumer) und dem Urteil „Blockieren“. Danach kannst du eigene OpenAPI-Dateien hochladen, Consumer anlegen und die Impact-Matrix ansehen.

Es läuft derselbe Aufbau wie im Betrieb: Web (FrankenPHP), Queue-Worker, Scheduler und MariaDB. Beenden mit `docker compose -f docker-compose.demo.yml down` (mit `-v` werden auch die Demo-Daten gelöscht). Ist Port 8088 belegt, vorne `DEMO_PORT=9090` setzen.

## Schnellstart für die Entwicklung (Windows, PowerShell)

Voraussetzungen: PHP 8.4 oder 8.5 (mit `pdo_mysql`, `intl`, `mbstring`, `fileinfo`, `zip`; `upload_max_filesize` ≥ 4M), Composer, Node 22, Docker Desktop.

```powershell
docker compose up -d --wait          # MariaDB 11.8 (Port siehe docker-compose.yml / .env)
copy .env.example .env               # DB-Zugang eintragen
composer setup                       # composer install, key:generate, migrate, npm install, npm run build
php artisan migrate --seed           # Demo „Order Service“ (v1 → v2, zwei Consumer)
composer run dev                     # Server, Queue-Worker und Vite
```

Ohne `composer run dev` brauchst du Server und Worker getrennt: `php artisan serve` und `php artisan queue:work --tries=1 --timeout=120`. Läuft kein Worker, zeigt die UI nach 30 s einen Hinweis.

Demo-Login: `CONTRACTLENS_DEMO_LOGIN=true` in `.env`, dann „Demo ansehen“ auf der Startseite. Lokal meldet der Knopf beim festen Demo-Konto aus dem Seeder an; mit `CONTRACTLENS_DEMO_MODE=visitor` bekommt jeder Besucher ein eigenes Konto, das nach 24 Stunden gelöscht wird.

## Betrieb auf einem Server (optional)

```bash
cp .env.production.example .env      # Domain, Datenbank-Passwörter und APP_KEY setzen
docker compose -f docker-compose.prod.yml up -d --build --wait
```

Startet Web (FrankenPHP mit automatischem HTTPS), Queue-Worker, Scheduler und MariaDB; alle Dienste kommen nach einem Neustart von selbst wieder hoch. Schritt für Schritt: [docs/deployment.md](docs/deployment.md). Für einen einzelnen Container mit Postgres (Render und Neon, ohne laufende Kosten): [docs/deployment-render.md](docs/deployment-render.md). Derzeit ist ContractLens nicht öffentlich gehostet; der Prüfstand dafür steht im [Audit](docs/audit/AUDIT-2026-12.md).

## Regeln

| Code | Name                                | Schweregrad           | Definition                                                                                         |
| ---- | ----------------------------------- | --------------------- | -------------------------------------------------------------------------------------------------- |
| R01  | Operation entfernt                  | breaking              | Eine Operation fehlt in der neuen Version, und zu ihrem Pfad gibt es dort keine Operation mehr.    |
| R02  | Methode entfernt                    | breaking              | Eine Operation fehlt, zu ihrem Pfad existiert aber noch eine andere Methode.                       |
| R03  | Pflicht-Parameter neu               | breaking              | Ein neuer Query-, Header- oder Cookie-Parameter ist Pflicht.                                       |
| R04  | Parameter wird Pflicht              | breaking              | Ein bisher optionaler Parameter ist jetzt Pflicht.                                                 |
| R05  | Parametertyp geändert               | breaking / kompatibel | Typ eines Parameters, Request-Bodys oder Request-Felds geändert; reine Erweiterung ist kompatibel. |
| R06  | Request-Body-Pflichtfeld neu        | breaking              | Ein Feld im Request-Body ist neu und Pflicht oder jetzt Pflicht.                                   |
| R07  | Response-Feld entfernt              | breaking              | Ein Response-Feld fehlt, obwohl sein Elternobjekt weiter existiert.                                |
| R08  | Response-Feldtyp geändert           | breaking / kompatibel | Typ der Response oder eines Felds geändert; reine Einengung ist kompatibel.                        |
| R09  | Response-Feld nicht mehr garantiert | breaking              | Ein Response-Feld war Pflicht und ist jetzt optional.                                              |
| R10  | Enum-Wert entfernt (Request)        | breaking              | Ein erlaubter Enum-Wert eines Parameters oder Request-Felds fällt weg.                             |
| R11  | Enum-Wert neu (Response)            | potenziell breaking   | Ein Response-Feld kann einen neuen Enum-Wert liefern.                                              |
| R12  | Statuscode entfernt                 | breaking / potenziell | Ein Statuscode entfällt; `2xx`/`3xx` breaking, sonst potenziell.                                   |
| R13  | Authentifizierung verschärft        | breaking / potenziell | Operation verlangt neu Auth oder keine alte Alternative reicht mehr; Teil entfällt → potenziell.   |
| R14  | Request-Einschränkung verschärft    | potenziell breaking   | Engere oder neue Grenze, neues/geändertes `pattern`/`format` an Parameter oder Request-Feld.       |
| R15  | Enum im Request neu                 | breaking              | Ein bisher freier Parameter oder ein Request-Feld erlaubt nur noch feste Werte (`enum`/`const`).   |
| R16  | JSON-Medientyp entfernt             | breaking              | Request-Body oder Response bietet einen bisherigen JSON-Medientyp nicht mehr an.                   |
| R17  | Neu abgekündigt                     | kompatibel            | Operation, Parameter oder Feld ist neu `deprecated: true`; ändert das Urteil nicht.                |
| R18  | oneOf/anyOf-Variante geändert       | potenziell breaking   | Eine Variante (per `$ref`-Name oder Typ + Property-Namen erkannt) entfällt oder ändert sich.       |

Randfälle und Fixture-Ordner: [docs/rules.md](docs/rules.md).

## Urteilslogik und Impact

**Impact:** Operations- und requestseitige Änderungen (R01–R06, R10, R13–R15) treffen jeden Consumer, der die Operation nutzt. Responseseitige Änderungen (R07–R09, R11, R12) treffen nur, wer das Feld oder einen Oberbegriff davon nutzt. R16–R18 richten sich nach dem Ort: an Operation, Parameter oder Request wie requestseitig, in der Response wie responseseitig. Verglichen wird segmentweise: `price` trifft nicht `priceNet`.

**Urteil** (offene, also nicht akzeptierte Änderungen):

- **blockieren:** mindestens eine breaking-Änderung trifft einen Consumer – oder es gibt gar keine Consumer und mindestens eine breaking-Änderung
- **prüfen:** breaking ohne registrierten Betroffenen, oder eine potenzielle Änderung trifft einen Consumer (ohne Consumer: jede potenzielle Änderung)
- **freigeben:** sonst

**Akzeptanzen übernehmen (Opt-in je API, Standard aus):** Ohne Opt-in gilt eine Akzeptanz nur in ihrem Vergleich, und der CI-Check zählt jede Änderung als offen (Entscheidungen E-33/E-37). Mit dem Schalter „Akzeptanzen in Folgevergleiche und CI übernehmen“ auf der API-Seite legt jedes Akzeptieren zusätzlich eine **Signatur-Akzeptanz** an: sha256 über kanonisches JSON aus Regelcode, Ort, vorher und nachher. Gültigkeit wählbar (30 Tage, 90 Tage – Standard – oder ohne Ablauf). Bei jeder Urteilsberechnung (neuer Vergleich, Neubewertung) gelten offene Änderungen mit aktiver Signatur als akzeptiert und werden als „übernommen aus früherem Vergleich“ gekennzeichnet, auch im Changelog. Direkt gesetzte Akzeptanzen werden nie überschrieben. Zurücknehmen oder Widerrufen (Liste auf der API-Seite) öffnet übernommene Akzeptanzen wieder; abgelaufene werden beim nächsten Aufruf der API-, Vergleichs- oder Dashboard-Seite wieder geöffnet. E-33 und E-37 sind **nur bei eingeschaltetem Opt-in** aufgehoben.

## Grenzen

- nur interne `$ref`; kein Swagger 2.0 und keine OpenAPI 3.2 (werden mit Meldung abgelehnt)
- `oneOf`/`anyOf` werden nur über ihre Varianten verglichen (R18: entfernt oder geändert, potenziell), nicht Feld für Feld; neue Varianten und ein Wechsel zwischen Komposition und festem Typ werden nicht gemeldet
- ignorierte Schlüsselwörter (E-22): `additionalProperties`, `not`, `discriminator`, `multipleOf`, `uniqueItems` usw.; `pattern`, `format` und Grenzen nur auf der Request-Seite (R14)
- R13 kennt nur Namen und Scopes der Security-Schemata; geänderte Schema-Definitionen (z. B. anderer Header-Name) werden nicht erkannt
- Hinzufügungen (neue Operation, neues optionales Feld, neuer Statuscode) werden nicht gemeldet
- nur JSON-Medientypen
- Parameter-Schemas werden flach verglichen
- Limits: 2 MB je Datei, 200 000 Knoten, 20 000 Fingerprints

## Architektur

Diagramm und Schichten: [docs/architecture.md](docs/architecture.md). Entscheidungen: [eigene Engine](docs/adr/0001-eigene-diff-engine.md), [Hosting und Postgres](docs/adr/0002-render-und-postgres.md), [Ablage der Spezifikationen](docs/adr/0003-spec-ablage.md).

## Tests

- **Unit:** Domain-Klassen und die Fixture-Suite `DiffEngineFixtureTest` mit 57 Fällen (54 Regel-Fixtures + 3 Engine-Fälle) unter `tests/Fixtures/specs`, dazu Normalizer- und Validierungs-Fixtures
- **Feature:** Upload, Jobs, Policies, Rate Limits, CI-Endpunkt, Export/Löschung, KI-Hinweis (PHPUnit gegen MariaDB, in der CI zusätzlich gegen PostgreSQL)
- **Frontend:** Vitest für Location-, Filter- und Baum-Logik
- **E2E:** Playwright-Hauptablauf und axe (hell und dunkel, Deutsch und Englisch, Handybreite) in `e2e/`

```powershell
composer test                              # Pint, Typprüfung, PHPUnit
npx vitest run
npx playwright test --project=chromium     # braucht .env.e2e (aus .env.e2e.example)
```

TDD-Nachweis: Die Fixture-Suite wurde zuerst rot eingecheckt (Commit `501387b`, S-06) und mit S-13 (`09b7b4c`) grün.

## Sicherheit

- Besitzer-Isolation über Policies mit 404 für Fremde und gescopte Route-Bindings
- Upload: Größe, Endung, UTF-8/NUL-Prüfung; YAML ohne Objekte/Konstanten/Tags; Tiefen- und Knotenlimits; `$ref` nur intern
- Rate Limits: Uploads 10/min, CI 30/min, KI-Hinweise 20/Tag, Baum 120/min, Export 5/min, Demo-Login 10/min
- Logging ohne Inhalte aus Spezifikationen (Positivliste), Spezifikationen privat unter `storage/app/private`
- CI-Tokens nur als sha256 gespeichert, Klartext einmalig angezeigt; Ablauf nach 30/90/180 Tagen (Standard 90) oder unbefristet, Rotation mit 24 h Übergangszeit
- keine Web-Fonts, keine CDNs
- Content-Security-Policy mit Nonce; das Image läuft ohne root
- Mengengrenzen je Konto (APIs, Versionen, Consumer, Tokens) und Rechengrenzen gegen verschachtelte Schemas
- Sicherheits-Header (`nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, HSTS bei HTTPS) für alle Antworten
- Feature-Schalter werden serverseitig durchgesetzt: abgeschaltete Zusatzmodule antworten mit 404
- Öffentliche Demo: eigenes befristetes Konto je Besucher, keine Selbstregistrierung, Kontodaten im Demo-Konto gesperrt, Obergrenze gleichzeitiger Demo-Konten
- **Bei jeder öffentlichen Demo `APP_DEBUG=false` setzen** (Vorlage: `.env.production.example`).

## CI-Nutzung

Token unter Einstellungen → CI-Tokens erzeugen (Laufzeit 30, 90 oder 180 Tage, Standard 90, oder „ohne Ablauf“), dann:

```bash
curl -sS -X POST "http://127.0.0.1:8000/api/ci/order-service-k3m9qa/check" \
  -H "Authorization: Bearer $CONTRACTLENS_TOKEN" -H "Accept: application/json" \
  -F "spec=@openapi.yaml" -o result.json --fail-with-body   # 401/404/422/429 → Exit-Code ≠ 0
jq -e '.verdict == "pass" or .verdict == "review"' result.json   # block (oder kein Urteil) → Exit-Code 1
```

Bei Erfolg antwortet der Endpunkt immer mit 200, das Urteil steht im Body ([Schema](docs/schemas/ci-check-result.schema.json)). Fehler: 401 `invalid_token`, 404 `not_found`, 409 `no_base_version` bzw. `base_unavailable` (Basis muss neu analysiert werden, Datei fehlt), 422 `invalid_spec` (mit `issues`), 429 `rate_limited`. Gespeichert wird nichts.

**Ablauf und Rotation:** Ein abgelaufenes Token erhält **dieselbe** Antwort wie ein falsches oder widerrufenes (401 `invalid_token`); der CI-Vertrag ändert sich dadurch nicht. Die Tokens-Seite zeigt das Ablaufdatum, warnt ab 14 Tagen Restlaufzeit und markiert abgelaufene Tokens. **Rotieren** erzeugt ein neues Token mit gleichem Namen, gleicher API und gleicher Laufzeit (Klartext einmalig sichtbar); das alte gilt noch 24 Stunden, damit du das Secret in der Pipeline austauschen kannst. Läuft das alte ohnehin früher ab, bleibt das frühere Datum. Tokens von vor der Ablauf-Funktion bleiben unbefristet.

**Systemstatus:** Unter `/status` (Sidebar unten) siehst du, wann Queue-Worker und Scheduler zuletzt aktiv waren, wie viele Jobs warten und wie viele fehlgeschlagen sind (nur die Anzahl). `GET /status.json` liefert dasselbe für ein Monitoring (angemeldet, HTTP 503 bei Status `error`).

Jede Änderung trägt `accepted` (bool), `counts.accepted` zählt die akzeptierten. Ohne Opt-in der API ist `accepted` immer `false`. Mit Opt-in zählen Änderungen mit aktiver Signatur-Akzeptanz als akzeptiert: Sie fließen nicht in `verdict`, `counts.breaking/potential/compatible/breaking_affecting` und `affected_consumers` ein. Damit stimmen App und Pipeline überein.

## KI-Hinweis

Migrationshinweise sind pro API abschaltbar (Opt-in, Standard aus). Verarbeitet werden nur die strukturierten Änderungen (Regel, Ort, vorher/nachher), keine Consumer-Namen und nicht die Spezifikation selbst. Standard ist ein lokaler Fake-Generator ohne Netzwerk. Optional kann ein lokales Ollama-Modell genutzt werden (`CONTRACTLENS_AI_DRIVER=ollama`, `OLLAMA_MODEL`). Jede Ausgabe wird gegen ein Schema und die Änderungs-IDs geprüft (keine doppelten IDs, keine Steuer- oder Bidi-Zeichen), sonst greifen Standardtexte – auch wenn der Job abbricht oder das Modell nicht antwortet (Timeout 30 s je Versuch). In der Oberfläche ist jede Ausgabe gekennzeichnet: „KI-Vorschlag – ungeprüft“ bei einem Sprachmodell, „regelbasierte Standardtexte“ beim Fake-Treiber oder Rückfall. Hinweis zur Datensparsamkeit: Pfade, Feldnamen und Enum-Werte der Änderungen sind Teil der Eingabe.

## Lizenz

[MIT](LICENSE) © 2026 Angelo Rogerson Talom Zebaze
