# PROGRESS – ContractLens

Playbook-Stand: 21.10.2026 · Aktueller Schritt: S-37 · Letzter Haltepunkt: –

**Projektstatus (05.12.2026): Version 1.0, abgeschlossen.** Alle Playbook-Schritte, die Stabilisierung und die zwölf Zusatzfunktionen sind in `main`. Ausprobieren ohne Server: `docker compose -f docker-compose.demo.yml up -d --build`. Die verbleibenden offenen Punkte unten sind bewusst nicht umgesetzt (siehe `docs/PROJEKTDOKUMENTATION.md` §20.3).

## Schrittstatus

> Hinweis (01.12.2026): Vor der Veröffentlichung wurden Autor und Committer aller Commits vereinheitlicht. Dadurch haben sich alle Commit-Hashes geändert; die Hashes in dieser Tabelle und im Protokoll beziehen sich auf den Stand davor. Jeder Commit ist über das Präfix seiner Nachricht (z. B. `S-06:`) wiederzufinden: `git log --oneline --grep "^S-06:"`.

| Schritt | Status | Beginn           | Ende  | Commit          | Bemerkung                                                                                    |
| ------- | ------ | ---------------- | ----- | --------------- | -------------------------------------------------------------------------------------------- |
| S-00    | done   | 2026-10-21 06:20 | 06:25 | –               | Abweichungen gemeldet (Docker aus, Port 3306 belegt, upload_max_filesize 2M)                 |
| S-01    | done   | 2026-10-21 06:28 | 06:40 | 530e525         |                                                                                              |
| S-02    | done   | 2026-10-21 06:40 | 06:45 | b6f83ba         | Port 3307 (AB-2)                                                                             |
| S-03    | done   | 2026-10-21 06:45 | 06:49 | 93972c9         |                                                                                              |
| S-04    | done   | 2026-10-21 06:49 | 06:50 | ff06602         | HP-1-Bericht geschrieben; Push offen (F-10)                                                  |
| S-05    | done   | 2026-10-21 06:50 | 06:52 | 8922cce         |                                                                                              |
| S-06    | done   | 2026-10-21 06:52 | 06:57 | 570799b         | roter Commit `test(red)`; HP-2-Bericht, Prüfung der `expected.json` durch den Menschen offen |
| S-07    | done   | 2026-10-21 06:57 | 07:01 | fe8765e         |                                                                                              |
| S-08    | done   | 2026-10-21 07:01 | 07:03 | 6c80469         |                                                                                              |
| S-09    | done   | 2026-10-21 07:03 | 07:05 | 7f1cef0         |                                                                                              |
| S-10    | done   | 2026-10-21 07:05 | 10:12 | 0fa7738         | vom Agenten ergänzte Normalizer-Zeilen zur Prüfung an HP-3                                   |
| S-11    | done   | 2026-10-21 10:12 | 10:14 | 08b2139         | Beginn Etappe D (Zeitmessung für HP-3)                                                       |
| S-12    | done   | 2026-10-21 10:14 | 10:16 | 1082244         |                                                                                              |
| S-13    | done   | 2026-10-21 10:16 | 10:18 | 933dbed         | 39/39 strikt grün                                                                            |
| S-14    | done   | 2026-10-21 10:18 | 10:20 | c571675         | HP-3-Bericht                                                                                 |
| S-15    | done   | 2026-10-21 10:20 | 10:25 | 9c466d8         | AB-5, AB-6                                                                                   |
| S-16    | done   | 2026-10-21 10:25 | 10:30 | 7bc744a         | Limiter uploads vorgezogen; AB-7                                                             |
| S-17    | done   | 2026-10-21 10:30 | 10:33 | a0525d4         |                                                                                              |
| S-18    | done   | 2026-10-21 10:33 | 10:39 | 40531fe         |                                                                                              |
| S-19    | done   | 2026-10-21 10:39 | 10:43 | c9d2b1a         |                                                                                              |
| S-20    | done   | 2026-10-21 10:43 | 10:46 | 7f132a8         |                                                                                              |
| S-21    | done   | 2026-10-21 10:46 | 10:49 | 335c452         |                                                                                              |
| S-22    | done   | 2026-10-21 10:49 | 10:52 | 89b36e6         | AB-8                                                                                         |
| S-23    | done   | 2026-10-21 10:52 | 10:56 | e143ca5         | HP-4-Bericht; AB-9                                                                           |
| S-24    | done   | 2026-10-21 10:56 | 11:07 | 0f7d6c8         | AB-10                                                                                        |
| S-25    | done   | 2026-10-21 11:07 | 11:17 | cae9dd1         |                                                                                              |
| S-26    | done   | 2026-10-21 11:17 | 11:22 | 567a51d         |                                                                                              |
| S-27    | done   | 2026-10-21 11:22 | 11:27 | 28f9997         | AB-11                                                                                        |
| S-28    | done   | 2026-10-21 11:27 | 11:35 | 6871341         |                                                                                              |
| S-29    | done   | 2026-10-21 11:35 | 11:39 | b2f69b9         |                                                                                              |
| S-30    | done   | 2026-10-21 11:39 | 11:48 | 9b4ce99         | OP-5 Performance                                                                             |
| S-31    | done   | 2026-10-21 11:48 | 11:52 | 317009a         |                                                                                              |
| S-32    | done   | 2026-10-21 11:52 | 11:55 | 0bba2b3         | HP-5-Bericht                                                                                 |
| O-01    | done   | 2026-10-21 11:55 | 12:03 | 7f2be81         |                                                                                              |
| O-02    | done   | 2026-10-21 12:03 | 12:16 | a940db4         |                                                                                              |
| O-03    | done   | 2026-10-21 12:16 | 12:23 | 5206643         |                                                                                              |
| O-04    | done   | 2026-10-21 12:23 | 12:29 | b096453         |                                                                                              |
| O-05    | done   | 2026-10-21 12:29 | 12:42 | 1802118         |                                                                                              |
| O-06    | done   | 2026-10-21 12:42 | 12:46 | 428e956         | HP-6-Bericht; manueller Lauf offen (OP-7)                                                    |
| O-07    | done   | 2026-10-21 12:46 | 12:49 | 5ed7761         | Messung ohne Befund; axe dunkel in S-33 (AB-12)                                              |
| S-33    | done   | 2026-10-21 12:49 | 13:04 | 317b869         | lokal 3 passed (AB-13)                                                                       |
| S-34    | done   | 2026-10-21 13:04 | 13:04 | a65277a         | CI-Lauf offen (OP-3)                                                                         |
| S-35    | done   | 2026-10-21 13:04 | 13:05 | d4de354         | Checkliste vorbereitet; Abhaken durch dich (HP-7)                                            |
| S-36    | done   | 2026-10-21 13:05 | 13:23 | 6ac4545         | Video offen (OP-10)                                                                          |
| S-37    | done   | 2026-10-21 13:23 | 13:29 | (dieser Commit) | HP-8-Bericht; Tag erst nach Freigabe                                                         |

Status-Werte: todo · in_progress · done · blocked · skipped(nur mit Freigabe)

Hinweis (Korrektur in S-36): Beginn und Ende sowie die Zeiten in den Log- und Haltepunkt-Überschriften stammen aus den Commit-Zeiten (`git log`). Vorher standen dort ab etwa S-25 geschätzte Uhrzeiten des Agenten, die nicht zur Systemzeit passten. Ende = Commit-Zeit des Schritts, Beginn = Commit-Zeit des vorherigen Schritts.

## Entscheidungen des Menschen (Chat, 2026-10-21)

- Haltepunkte HP-1 … HP-8: **durchlaufen**. Berichte werden hier geschrieben; Aufgaben, die nur der Mensch erledigen kann, bleiben als offene Punkte stehen.
- DB-Port: **3307** (lokaler scoop-MySQL belegt 3306; Alternative laut S-00).
- F-08: **alle optionalen Schritte O-01 … O-07** werden gebaut.
- F-10: Repository wird später vom Menschen angelegt; bis dahin nur lokale Commits.
- F-11: **C** – Playwright lokal unter Windows 10 versuchen; maßgeblich bleibt CI.

## Prüfprotokoll

### S-00 – 2026-10-21 06:25

- `php -v` → PHP 8.5.11 (cli, ZTS, scoop)
- `php -m` → ctype, curl, fileinfo, intl, mbstring, openssl, pdo_mysql, tokenizer, xml, zip vorhanden
- `upload_max_filesize post_max_size` → `2M 8M` (**Abweichung**: verlangt ≥ 4M; Änderung durch den Menschen in der `php.ini` der scoop-Installation)
- `composer --version` → Composer 2.10.3
- `node -v` / `npm -v` → v22.19.0 / 9.8.1
- `git --version` → 2.51.1.windows.1
- `docker info` → **Fehler** „failed to connect to the docker API“ (Daemon läuft nicht; Mensch startet Docker Desktop)
- Ports: 3306 belegt durch `mysqld` (scoop mysql-lts) → Port 3307 gewählt; 8000 belegt durch `php` (anderes Projekt); 8001 frei
- `laravel --version` → nicht installiert (wird in S-01 installiert); `gh` nicht installiert

### S-01 – 2026-10-21 06:40

- `laravel --version` → Laravel Installer 5.32.0
- `laravel new --help` → Optionen `--react`, `--phpunit`, `--npm`, `--no-boost` vorhanden ([NV]-Prüfung bestanden)
- `laravel new ContractLens --react --phpunit --npm --no-boost --database=sqlite --no-interaction` → success
- `php artisan --version` → Laravel Framework 13.38.0
- `composer show inertiajs/inertia-laravel` → v3.5.1; `npm ls react` → react@19.3.1, @inertiajs/react@3.9.1
- `composer.json` → `"php": "^8.4"`; `composer update --lock` → OK
- `php artisan test` → 40 passed (138 assertions), noch gegen SQLite
- `npm run build` (`vp build`) → Exit-Code 0 (U-02 geklärt)

**Kit-Struktur (U-08):**

- Seiten: `pages/welcome.tsx`, `pages/dashboard.tsx`, `pages/auth/{confirm-password,forgot-password,login,register,reset-password,two-factor-challenge,verify-email}.tsx`, `pages/settings/{appearance,profile,security}.tsx`
- Layouts: `layouts/app-layout.tsx`, `layouts/app/{app-header-layout,app-sidebar-layout}.tsx`, `layouts/auth-layout.tsx`, `layouts/auth/{auth-card-layout,auth-simple-layout,auth-split-layout}.tsx`, `layouts/settings/layout.tsx`
- Sidebar/Navigation: `components/app-sidebar.tsx`, `components/nav-main.tsx`, `components/nav-footer.tsx`, `components/breadcrumbs.tsx`
- shadcn-Komponenten (`components/ui/`): alert, avatar, badge, breadcrumb, button, card, checkbox, collapsible, dialog, dropdown-menu, icon, input-otp, input, label, navigation-menu, placeholder-pattern, select, separator, sheet, sidebar, skeleton, sonner, spinner, toggle-group, toggle, tooltip (**keine** Tabs-Komponente; Toaster `sonner` vorhanden, Hook `hooks/use-flash-toast.ts`)
- Routen: `routes/web.php`, `routes/settings.php`, `routes/console.php`
- Controller: `app/Http/Controllers/Settings/{ProfileController,SecurityController}.php`
- Middleware: `HandleAppearance.php`, `HandleInertiaRequests.php`; Provider: `AppServiceProvider.php`, `FortifyServiceProvider.php`
- `phpstan.neon`: Larastan, Level 7, Pfade app/, bootstrap/app.php, config/, database/, routes/
- `phpunit.xml`: SQLite `:memory:`, Queue `sync`
- Kit-Tests: `tests/Feature/Auth/{Authentication,EmailVerification,PasswordConfirmation,PasswordReset,Registration,TwoFactorChallenge,VerificationNotification}Test.php`, `tests/Feature/Settings/{ProfileUpdate,Security}Test.php`, `tests/Feature/DashboardTest.php`, `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php`
- npm-Skripte: `build` (vp build), `dev`, `check` (vp check), `check:fix`, `types:check` (tsc --noEmit); Composer-Skripte: `setup`, `dev`, `lint`, `lint:check`, `ci:check`, `types:check`, `test`
- Kit liefert `.github/workflows/tests.yml` und `.github/dependabot.yml`
- Wayfinder-Ausgaben (`resources/js/actions`, `routes`, `wayfinder`) sind im Kit gitignored und werden beim Build erzeugt

### S-02 – 2026-10-21 06:45

- `docker compose up -d --wait` → Container `contractlens-mariadb` Healthy (Compose liest `${DB_PASSWORD}` aus `.env`, kein `docker/.env.compose` nötig)
- `docker compose ps` → `Up (healthy)`, `127.0.0.1:3307->3306/tcp`
- `SHOW DATABASES` → contractlens, contractlens_e2e, contractlens_test (Init-Skript-Annahme [NV] bestätigt)
- `php artisan migrate` → 5 Kit-Migrationen DONE; `migrate:status` → 5× Ran
- `php artisan db:show` → MariaDB 11.8.9, Verbindung mariadb, Port 3307 ([NV] Befehl existiert)
- `config/database.php` mariadb: charset utf8mb4, collation utf8mb4_unicode_ci
- `.env.example` enthält keine Passwörter (DB_PASSWORD= / DB_ROOT_PASSWORD= leer)
- `php artisan test` → 40 passed (noch SQLite)

### S-03 – 2026-10-21 06:49

- `composer require symfony/yaml:^8.1` → `composer show symfony/yaml`: versions * v8.1.9
- `php artisan lang:publish` → [NV]-Befehl vorhanden, `lang/en/*` veröffentlicht; `lang/de/{validation,auth,passwords,pagination,spec}.php` angelegt
- `.env`/`.env.example`: `APP_LOCALE=de`, `APP_FALLBACK_LOCALE=en`, `QUEUE_CONNECTION=database` (Kit-Standard), `CONTRACTLENS_DEMO_LOGIN=false`, `CONTRACTLENS_AI_DRIVER=fake`; zusätzlich `APP_NAME=ContractLens` (Anzeigename statt „Laravel“)
- `config/app.php` → `timezone` = `UTC` (6.4.5 erfüllt)
- `phpunit.xml` → `DB_CONNECTION=mariadb`, `DB_DATABASE=contractlens_test` (force), SQLite-Einträge entfernt; `tests/TestCase.php` mit E-52-Sicherung
- `php artisan test --filter=ConfigTest` → 4 passed
- `composer test` → Pint passed, PHPStan 0 Fehler, PHPUnit 44 passed (143 assertions) gegen MariaDB `contractlens_test`
- `composer run dev` (U-09) → Ausgabe zeigt `[server] php artisan serve`, `[queue] php artisan queue:listen --tries=1 --timeout=0`, `[vite] npm run dev`; Server „running on http://127.0.0.1:8000“, Vite+ v0.3.0. Nach 25 s beendet.
    - Vorfall: Beim Aufräumen hat der Agent versehentlich den Prozessbaum eines anderen Projekts (`Desktop\claude\Workcheck`, `composer run dev` seit 16.10.) beendet. Dem Menschen gemeldet.

### S-04 – 2026-10-21 06:50

- `.gitignore` ergänzt: `.env.*` mit Ausnahmen `!.env.example`, `!.env.e2e.example`; `docker/.env.compose`, `/playwright-report`, `/test-results`, `/blob-report`
- `storage/app/private/.gitignore` → `*` und `!.gitignore` (Kit, passt)
- `git check-ignore -v .env` → `.gitignore:15:.env	.env`
- `git check-ignore -v .env.e2e` → `.gitignore:45:.env.*	.env.e2e`
- `git status --short` → keine `.env`-Datei
- `.github/workflows/ci.yml` nach 12.7 angelegt; Kit-Workflow `tests.yml` entfernt (AB-4)

### S-05 – 2026-10-21 06:52

- Rot-Lauf vor der Implementierung: `php artisan test --filter="LocationTest|FingerprintsTest"` → 26 Tests, 25 errors + 1 failure, Meldung „Class "App\Domain\Spec\Model\Location" not found“ u. ä.
- Grün: `php artisan test --filter="LocationTest|FingerprintsTest"` → 26 passed (51 assertions); `LocationTest` 20 Fälle, `FingerprintsTest` 6 Fälle
- `composer test` → Pint OK, PHPStan 0 Fehler, 70 passed
- `grep -rlF 'Illuminate\' app/Domain` → keine Treffer
- Festlegung des Agenten (zur Prüfung an HP-2/HP-3): `Fingerprint::toLine` schreibt bei `type = null` die Art (`operation` bzw. `response` bei Responses ohne Inhalt), passend zum Beispiel `GET /orders/{}: operation` aus 8.4.2; `, required` entfällt nur bei `operation`.
- Festlegung: `Location::normalizeInput` akzeptiert als Abschnitt `param`, `param.<in>`, `param.<in>.<name>`, `request…`, `response`, `response.<status>…` (virtuelle Gruppen aus 10.4.7 eingeschlossen).

### S-06 – 2026-10-21 06:57

- 36 Regel-Fixtures + 3 Engine-Fixtures: `find tests/Fixtures/specs -mindepth 2 -maxdepth 2 -type d | wc -l` → 39
- Alle 117 Fixture-Dateien parsen ohne Exception (`Yaml::parseFile` bzw. `json_decode` mit `JSON_THROW_ON_ERROR`)
- Demo-Kopien byte-gleich (SHA-256): v1 `83507b59…53b60d2`, v2 `3cfb885a…41ddec` je in `database/seeders/demo/` und `_engine/demo_order_service/`
- Strikt (`CONTRACTLENS_FIXTURES_STRICT=true` aus der Shell): `Tests: 39, errors=39` („not implemented“) → Shell-Variable wird von `phpunit.xml` (ohne `force`) **nicht** überschrieben ([NV] geprüft)
- Nicht-strikt: 39 incomplete
- `composer test` → Pint OK, PHPStan 0 Fehler, PHPUnit grün (39 incomplete)
- Hinweis Stubs: PHPStan (Level 7) meldet ungenutzte Konstruktorparameter bzw. Properties. Die Stubs halten die Werte deshalb vorübergehend als `public readonly`; die Implementierungsschritte stellen auf `private readonly` um.
- Die Fixtures wurden mit einem einmaligen Generator-Skript (außerhalb des Repos) aus den Tabellen in 8.6 erzeugt. Gemeinsame Zusätze: Operationen unter `/orders/{id}` erhalten in R02/b und R07–R12 einen Pfadparameter `id` auf Pfadebene (alt und neu gleich, erzeugt keine Änderung); R06-Fixtures haben `requestBody.required: true` (alt und neu gleich).

### S-07 – 2026-10-21 07:01

- Symfony-Meldungstexte geprüft (`vendor/symfony/yaml/ParserState.php`): „Maximum nesting depth of %d exceeded.“, „Maximum number of collection aliases (%d) exceeded. …“ → Regex aus 12.3.3 passt
- Probe: `broken.yaml` → `ParseException`, `getParsedLine()` = 4 ✓; `billion_laughs.yaml` parst ohne Symfony-Fehler (80 Aliase < 128) → greift `SpecLimits` (Schlüssel `spec.limit.nodes`)
- Rot: `php artisan test --filter="SpecParserTest|SpecLimitsTest"` → 17 Tests, 16 errors („Class … not found“)
- Grün: 17 passed (33 assertions); `test_billion_laughs_is_rejected` < 2 s
- `DiffEngineFixtureTest` → weiterhin 39 incomplete (Validator/Normalizer fehlen)
- `composer test` → Pint OK, PHPStan 0 Fehler, 126 passed (39 incomplete)
- Festlegung: `json_decode` erhält `depth = maxDepth + 1`, weil PHP für 64 Verschachtelungsebenen `depth = 65` verlangt (gemessen). So gilt für JSON und YAML dieselbe Grenze (64 ok, 65 → `spec.limit.depth`); ein JSON-Tiefenfehler wird als Limit statt als Syntaxfehler gemeldet.
- `ValidationIssue` und `SpecValidationException` sind schon hier vollständig angelegt (S-07 braucht das Issue `root_not_object`); S-08 nutzt sie unverändert.
- Zusätzliche Tests über das Minimum hinaus: YAML-Tiefe > 64, JSON-Syntaxfehler ohne Zeile (E-13)

### S-08 – 2026-10-21 07:03

- Ungültige Fixtures angelegt: `swagger2.yaml`, `openapi32.yaml`, `external_ref.yaml`, `empty_paths.yaml`, `missing_ref.yaml`
- Rot: `php artisan test --filter=SpecValidatorTest` → 15 Tests, 14 errors („not implemented“), 1 failure (Übersetzung fehlt)
- Grün: 15 passed (105 assertions): V01–V11 je ein Fall, `test_stops_after_20_issues`, `test_issue_path_format`, `test_all_issue_keys_have_translations`, gültige 3.1-Spec
- `composer test` → Pint OK, PHPStan 0 Fehler, 141 passed (39 incomplete)
- Festlegungen: Der V08/V09-Pfad ist der Pfad des Objekts, das `$ref` enthält (wie im Beispiel 12.3.3); `#` allein gilt als V09. V11 nutzt bis S-09 eine private Kopie der Pfadregel im Validator (die Kopie in `Location` ist privat).

### S-09 – 2026-10-21 07:05

- Rot: `php artisan test --filter="PathNormalizerTest|RefResolverTest"` → 13 errors („Class … not found“)
- Grün: `php artisan test --filter="PathNormalizerTest|RefResolverTest|LocationTest|SpecValidatorTest"` → 48 passed
- Kette mit 51 Gliedern → `spec.limit.ref_depth`; 50 Glieder erlaubt. Zyklus → `CycleMarker`, Test < 1 s
- `Location::normalizeInput` und `SpecValidator` (V11) nutzen jetzt `PathNormalizer`; beide privaten Kopien entfernt
- `composer test` → Pint OK, PHPStan 0 Fehler, 154 passed (39 incomplete)
- Festlegung: Gliederzählung = Anzahl aufgelöster `$ref`-Werte inklusive Startreferenz; `resolve()` wirft, wenn `depth + 1 > 50`. Der Cache greift erst nach Zyklus- und Tiefenprüfung.

### S-10 – 2026-10-21 10:12

- 12 Normalizer-Fixtures (24 Dateien) unter `tests/Fixtures/normalizer/`
- Rot: `NormalizerTest` → errors „not implemented“; Grün: `php artisan test tests/Unit/Domain/Spec/Normalization/NormalizerTest.php` → 17 passed (12 Fixtures + allOf, oneOf, Rundreise, Fingerprint-Limit, Laufzeit)
- `DiffEngineFixtureTest` → `_engine/identical` und `_engine/json_vs_yaml` grün, 37 incomplete
- Laufzeit: Demo-Spec v2 normalisiert in 2,35 ms je Durchlauf (21 Fingerprints), Ziel < 200 ms
- `composer test` → Pint OK, PHPStan 0 Fehler, 171 passed (37 incomplete)
- [NV] Header-Ausnahmen (5.4): OpenAPI 3.0.3/3.1.x, Parameter Object → `in`: „If in is "header" and the name field is "Accept", "Content-Type" or "Authorization", the parameter definition SHALL be ignored.“ → Ausnahme bleibt (Quelle Q25; aus der Spezifikation bekannt, nicht online erneut abgerufen)
- **Vom Agenten ergänzte Erwartungszeilen** (Kernzeilen aus 12.3.2 vorgegeben, Rest nach 8.4 hergeleitet; Prüfung an HP-3):
    - jeweils die Operationszeile `METHOD /pfad: operation` und die Statuszeile `… › response.<S>: <typ>, required` in n02–n12
    - n03: `…response.200.name: string` (Reihenfolge child vor name, alphabetisch)
    - n08: Request-Wurzel `POST /users › request: object, required` (requestBody.required: true), `response.201: object, required`
    - n09/n10: Responses ohne Inhalt als `GET /orders › response.200: response, required` bzw. `POST /x › response.204: response, required` (Typ null → Art, siehe S-05)
    - n11: `…response.200[].id: string`
- Festlegungen: Bei JSON-Medientyp ohne `schema` erhält Body bzw. Response den Typ `any`; vorhandener Inhalt ohne JSON-Medientyp → `unknown` + `non_json` auch bei Responses („Medienwahl wie in 3.“). Schema-Tiefenlimit greift, wenn die Location mehr als 32 Segmente hat. Typkonflikt im allOf-Merge → `unknown (composite)` ohne Kinder. Doppelte Statusschlüssel nach Großschreibung (`2xx`/`2XX`): der erste gilt.

### S-11 – 2026-10-21 10:14

- `RuleHelpers` (`displayLocation`, `opKeysOfPath` u. a.), R01–R04, `DefaultRules`, `DiffEngine::compare` (Sortierung Schweregrad → Location byteweise per `strcmp` → Code); Kaskadenfilter noch Durchreicher
- `AppServiceProvider`: `Limits` und `DiffEngine` als Singleton
- `php artisan test --filter=DiffEngineFixtureTest` → 39 Tests: 14 grün (r01–r04 je 3 + 2 Engine-Fälle), 25 incomplete, 0 failed; `r01/b` liefert DELETE vor GET
- `composer test` → grün (171 passed, 25 incomplete)
- Festlegung `displayLocation`: Anzeige der Operation und der Pfadparameter aus der neuen Version, solange die Operation dort existiert, sonst aus der alten (8.5 „Originalpfad der neuen Version, bei entfernten Elementen den der alten“; passt zu 12.5, z. B. `GET /orders/{id} › response.200.note`)

## Haltepunkt HP-2 – 2026-10-21 06:57

Erledigte Schritte: S-05, S-06
Prüfergebnisse:

- `php artisan test --filter=DiffEngineFixtureTest` (strikt) → 39 errors (rot, wie verlangt)
- `php artisan test --filter=DiffEngineFixtureTest` → 39 incomplete
- `composer test` → grün
  Abweichungen vom Playbook: keine (zusätzlich zu AB-1 … AB-4)
  Offene Punkte / Fragen an dich: Prüfe jede `expected.json` gegen die Regeldefinition in 8.6. Liste aller Fixtures (Ordner `tests/Fixtures/specs/`):
- r01_operation_removed: a_single `[R01 GET /orders/{}]` · b_two_methods `[R01 DELETE /orders/{}, R01 GET /orders/{}]` · c_placeholder_renamed `[]`
- r02_method_removed: a_post_removed `[R02 POST /orders]` · b_put_to_patch `[R02 PUT /orders/{}]` · c_method_added `[]`
- r03_required_parameter_added: a_query `[R03 GET /orders › param.query.tenant]` · b_optional_query `[]` · c_header_case `[R03 GET /orders › param.header.x-request-id]`
- r04_parameter_became_required: a_explicit `[R04 GET /orders › param.query.status]` · b_relaxed `[]` · c_default_false `[R04 GET /orders › param.query.status]`
- r05_parameter_type_changed: a_int_to_string `[R05 breaking GET /orders › param.query.limit]` · b_int_to_number `[R05 compatible …limit]` · c_body_nullable_31 `[R05 compatible POST /orders › request.note]`
- r06_required_request_field_added: a_new_required `[R06 POST /orders › request.customerId]` · b_new_optional_object `[]` · c_became_required `[R06 POST /orders › request.email]`
- r07_response_field_removed: a_nested_price `[R07 GET /orders/{} › response.200.items[].price]` · b_object_removed `[R07 …response.200.customer]` · c_allof_refactor `[]`
- r08_response_field_type_changed: a_number_to_string `[R08 breaking …response.200.price]` · b_number_to_integer `[R08 compatible …price]` · c_nullable_added_30 `[R08 breaking …response.200.note]`
- r09_response_field_no_longer_required: a_price `[R09 …response.200.price]` · b_became_required `[]` · c_required_list_removed `[R09 …response.200.id, R09 …response.200.price]`
- r10_request_enum_value_removed: a_query `[R10 GET /orders › param.query.status, after.removed=["shipped"]]` · b_value_added `[]` · c_enum_dropped `[]`
- r11_response_enum_value_added: a_refunded `[R11 potential GET /orders/{} › response.200.status]` · b_value_removed `[]` · c_request_only `[]`
- r12_response_status_removed: a_200_to_201 `[R12 breaking GET /orders/{} › response.200]` · b_404_removed `[R12 potential GET /orders/{} › response.404]` · c_status_added `[]`
- _engine: identical `[]` · json_vs_yaml `[]` · demo_order_service (6 Einträge wie 12.5: R03, R08, R07, R11, R12, R05)
  Was du jetzt prüfen sollst: alle `expected.json`; Korrekturen übernimmt der Agent als `S-06: test(red): Fixture-Korrekturen nach HP-2`.

## Haltepunkt HP-1 – 2026-10-21 06:50

Erledigte Schritte: S-00 … S-04
Prüfergebnisse:

- `php artisan --version` → Laravel Framework 13.38.0
- `docker compose ps` → contractlens-mariadb healthy (127.0.0.1:3307)
- `composer test` → Pint OK, PHPStan 0 Fehler, 44 Tests passed gegen MariaDB
- `npm run build` → Exit-Code 0
- `git check-ignore` → `.env` und `.env.e2e` ignoriert
  Abweichungen vom Playbook: AB-1 (OneDrive-Ordner), AB-2 (Port 3307), AB-3 (HP ohne Stopp), AB-4 (Kit-Workflow `tests.yml` ersetzt)
  Offene Punkte / Fragen an dich: GitHub-Repository anlegen (F-10), dann `git remote add origin <URL>` und `git push -u origin main` (dein Login). Der CI-Lauf (8.4 + 8.5, MariaDB-Health-Check [NV]) ist erst danach prüfbar. Hinweis: Der Schritt `npx vitest run` im CI wird erst ab S-24 (Vitest-Installation) grün.
  Was du jetzt prüfen sollst: Repo anlegen und pushen; Actions-Lauf beider PHP-Versionen ansehen.

### S-12 – 2026-10-21 10:16

- Rot: `php artisan test --filter=TypeCoverageTest` → 5 errors („Class … not found“)
- `TypeCoverage::covers/comparable`, R05–R08 implementiert und in `DefaultRules` eingetragen
- `php artisan test --filter="TypeCoverageTest|DiffEngineFixtureTest"` → 44 Tests: TypeCoverage 5 grün; Fixtures r01–r08 (24) + 2 Engine-Fälle grün, 13 incomplete, 0 failed
- `composer test` → grün (176 passed, 13 incomplete)

### S-13 – 2026-10-21 10:18

- Rot: `php artisan test --filter=CascadeFilterTest` → 5 errors („Class … not found“)
- `CascadeFilter` (Ursachen R01, R02, R05, R06, R07, R08, R12; echter Segment-Präfix) in `DiffEngine` eingesetzt; R09–R12 implementiert und registriert
- `phpunit.xml`: `CONTRACTLENS_FIXTURES_STRICT=true`
- `php artisan test --filter="CascadeFilterTest|DiffEngineFixtureTest"` → 44 passed: **39/39 Fixtures im strikten Modus grün** (DoD-3) + 5 CascadeFilter-Fälle
- `_engine/demo_order_service` → exakt die 6 Änderungen aus 12.5, auch die Display-Locations stimmen (`GET /orders/{id} › param.header.x-tenant`, `…items[].price`, `…note`, `GET /orders › response.200[].status`, `GET /orders/{id} › response.404`, `GET /orders › param.query.limit`)
- `grep -rlF 'Illuminate\' app/Domain/Spec` → keine Treffer (Domain framework-frei)
- `composer test` → Pint OK, PHPStan 0 Fehler, 181 passed
- Zeit seit S-11 (Beginn 09:40): ca. 45 min für alle 12 Regeln (Kürzungsregel 8/12 nicht nötig)

### S-14 – 2026-10-21 10:20

- Rot: `php artisan test --filter="ImpactCalculatorTest|VerdictCalculatorTest"` → 19 errors („Class … not found“)
- Grün: 19 passed (I-1 … I-8, Sortierung/Serialisierung; V-1, V-1b … V-8, zusätzlich „potenziell ohne Consumer → review“)
- V-1b (Demo) → `block`, breakingOpen 3, breakingAffecting 2, breakingConsumerIds [2], potentialOpen 2, affectedConsumerIds [1, 2]
- `composer test` → Pint OK, PHPStan 0 Fehler, 200 passed
- Ergänzung: `VerdictResult` trägt zusätzlich `consumerCount` und liefert `bannerParams()` (`breaking`, `consumers`, `potential` nach 8.7), damit Seiten, Changelog und CI denselben Bannertext erzeugen

## Haltepunkt HP-3 – 2026-10-21 10:20

Erledigte Schritte: S-07 … S-14
Prüfergebnisse:

- `php artisan test --filter=DiffEngineFixtureTest` → 39/39 grün im strikten Modus (alle 12 Regeln: R01–R12)
- `php artisan test --filter="ImpactCalculatorTest|VerdictCalculatorTest"` → 19 passed
- `composer test` → grün (200 passed)
- Laufzeiten: Demo-Normalisierung 2,35 ms; gesamte Unit-Suite < 2 s; Etappe D (S-11 … S-14) ca. 60 min
  Abweichungen vom Playbook: keine neuen
  Offene Punkte / Fragen an dich: Kürzung nicht nötig (12/12 grün). Bitte prüfe die vom Agenten ergänzten Normalizer-Erwartungen (Liste unter S-10) und die Festlegung „Typ null → Art in `toLine`“ (S-05).
  Was du jetzt prüfen sollst: `tests/Fixtures/normalizer/*.expected.txt`, dazu weiterhin HP-2 (`expected.json`).

### S-15 – 2026-10-21 10:25

- `php artisan make:migration` in der Reihenfolge apis, api_versions, comparisons, changes, consumers, consumer_usages
- `php artisan migrate` → 6× DONE; `migrate:rollback --step=6` → 6× DONE; erneut `migrate` → DONE
- Enums `VersionStatus`, `ComparisonStatus`; Models mit Fillable, Casts, Relationen; `User::apis()`; Slug nach E-07 (`random_int` über `[a-z0-9]`, bis zu 5 Wiederholungen, leerer Basis-Slug → `api`)
- `php artisan test --filter=ModelRelationsTest` → 5 passed (4 Pflichtmethoden + Relationen)
- `SHOW CREATE TABLE changes`: `before`/`after` als `longtext … COLLATE utf8mb4_bin … CHECK (json_valid(…))` (INFERENCE aus 7.1 bestätigt), `KEY changes_comparison_id_severity_index (comparison_id, severity)`, FK `ON DELETE CASCADE`, Tabelle `utf8mb4_unicode_ci`
- `composer test` → Pint OK, PHPStan 0 Fehler, 205 Tests (196 passed, 9 skipped wegen AB-5)

### S-16 – 2026-10-21 10:30

- `ApiPolicy` (`view`, `update` → `Response::denyAsNotFound()`), automatisch per Namenskonvention gefunden ([NV] geprüft: Isolationstests liefern 404, kein `Gate::policy` nötig)
- Routen aus 9.1 (ohne optionale) in `Route::middleware('auth')->scopeBindings()->group(…)`; `php artisan route:list --path=apis` → 12 Routen mit den Namen aus 9.1
- Controller-Gerüste (Platzhalterseiten, `abort(501)`, Baum `{"nodes": []}`), Platzhalter-TSX für `apis/create`, `apis/show`, `versions/create`, `comparisons/show`, `comparisons/impact`, `consumers/edit`
- `php artisan test --filter=ApiIsolationTest` → 26 passed (Gast → 302 `/login` für alle Routen; fremd → 404; Kind-Ressource einer fremden API unter eigener API → 404)
- Befund: Laravels Middleware-Priorität führt `throttle` vor `can` aus → ohne definierten Limiter `uploads` antwortet `versions.store` mit 500. Der Limiter `uploads` (10/min je Nutzer) ist deshalb schon hier im `AppServiceProvider` eingetragen (vorgezogen aus S-18).
- Befund: Nach AB-5 erzeugt Wayfinder keine `verification`-Routen mehr; `npm run build` scheiterte an Imports in `pages/settings/profile.tsx` und `pages/auth/verify-email.tsx`. Verifizierungs-Hinweis aus `profile.tsx` entfernt, `auth/verify-email.tsx` gelöscht (Teil von AB-5).
- Befund: `npm run check` (Kit, `vp check`) formatierte auch YAML-Fixtures und scheiterte an absichtlich ungültigen Dateien → `vite.config.ts` `fmt.ignorePatterns` um `tests/Fixtures/**`, `database/seeders/demo/**`, `docs/BUILD_PLAYBOOK.md` ergänzt (AB-7); `PROGRESS.md` und `docker-compose.yml` vom Formatter umformatiert (`docker compose config --quiet` → ok)
- `npm run build` → Exit 0; `npm run types:check` → Exit 0; `npm run check` → pass
- `composer test` → Pint OK, PHPStan 0 Fehler, 231 Tests (222 passed, 9 skipped)

### S-17 – 2026-10-21 10:33

- `StoreApiRequest`, `ApiController@create/@store` (Flash `toast` per `Inertia::flash`, 303 → `apis.show`), `DashboardController@index` (eager `latestVersion`/`latestComparison` mit `latestOfMany('id')`), Route `dashboard` auf den Controller umgestellt, `lang/de/contractlens.php`
- `php artisan test --filter="CreateApiTest|DashboardTest"` → 8 passed (CreateApiTest 4, Apis\DashboardTest 2, Kit-DashboardTest 2 – Kit-Test bleibt unverändert grün)
- `composer test` → 237 Tests (228 passed, 9 skipped)

### S-18 – 2026-10-21 10:39

- `SpecLog` (Positivliste 6.4.4), `SpecAnalysisService` (`validateOnly`, `analyze`, `messages()` für „Zeile N: …“/„<pfad>: …“), `AnalysisResult`, `UploadedSpec`, `SpecUploadService`, `StoreVersionRequest` (Regeln 9.2 + `after()`), `VersionController@store`, `AnalyzeVersionJob` (`#[Tries(1)]`, `#[Timeout(120)]`, `fail()` bei `SpecException`, `failed()`-Hook überschreibt eine fachliche Meldung nicht), leerer `CompareVersionsJob`
- [V] `Illuminate\Queue\Attributes\Tries`/`Timeout` existieren in Laravel 13.38 (`vendor/…/Queue/Attributes`)
- Rate Limiter `uploads` stand bereits seit S-16 im `AppServiceProvider`
- `php artisan test --filter="UploadVersionTest|AnalyzeVersionJobTest"` → 18 passed (13 Upload-Fälle laut 12.4 ohne `test_create_page_props` (S-28); 4 Job-Fälle + `test_unexpected_error_sets_general_message`)
- `test_invalid_spec_marks_failed_and_lands_in_failed_jobs`: Queue `database`, `queue:work --once --stop-when-empty` → Status `failed`, 1 Zeile in `failed_jobs`, `exception` enthält `SpecValidationException`
- Ungültige Uploads: keine Zeile in `api_versions`, `Storage::disk('local')->allFiles('specs')` leer (in jedem Fehlertest geprüft)
- Manuelle Probe (Entwicklungs-DB): Upload der Demo-v1 über `SpecUploadService` → `pending`; `php artisan queue:work --once --tries=1 --timeout=120` → `AnalyzeVersionJob … DONE`; `tinker … ->status->value` → `parsed`
- `composer test` → Pint OK, PHPStan 0 Fehler, 255 Tests (246 passed, 9 skipped)
- Festlegungen: JSON-Syntaxfehler zeigen „Zeile unbekannt: JSON-Syntaxfehler (…)“ (E-13). Kollidiert der Unique-Index trotz Vorprüfung, wird die Datei gelöscht und je nach Ursache `spec.upload.duplicate` bzw. der Label-Fehler gemeldet.

### S-19 – 2026-10-21 10:43

- `ComparisonService::run` (Domain-Change → Model-Change in einer Transaktion), `ComparisonVerdictService` (`refresh`, `refreshApi` für E-34, `evaluate` ohne Speichern, `impactFor`), `CompareVersionsJob` (`#[Tries(1)]`, `#[Timeout(120)]`, `failed()`), Props für `apis/show`, `comparisons/show`, `comparisons/impact`; `config('contractlens.features.*')` (alle false); Text `contractlens.comparison.unexpected`
- Test-Helfer `tests/Feature/Concerns/CreatesDemoData.php` (Demo-API, Upload über `SpecUploadService`, Demo-Consumer)
- `php artisan test --filter="CompareVersionsJobTest|ComparisonPageTest|ApiShowTest"` → 10 passed: Demo ergibt 6 Changes (R03, R08, R07, R11, R12, R05), `verdict=block`, `breaking_count=3`, `potential_count=2`; Matrix Mobile-App → R03, R08, Web-Shop → R11, R05; Banner `{breaking: 2, consumers: 1, potential: 2}`; `pendingSince` nach `travel(31)` gesetzt; kein `fingerprints` im Seiten-JSON
- Manuelle Probe mit Worker (Probe-API, ohne Consumer): v2 hochgeladen, `php artisan queue:work --stop-when-empty` → `AnalyzeVersionJob … DONE`, `CompareVersionsJob … DONE`; `tinker` → `done/block changes=6`
- `composer test` → Pint OK, PHPStan 0 Fehler, 265 Tests (256 passed, 9 skipped)
- Festlegungen: `banner` ist `null`, solange der Vergleich nicht `done` ist; `matrix` wird als JSON-Objekt Consumer-ID → Change-IDs geliefert (auch Consumer ohne Treffer mit `[]`); die Konfigurationsschlüssel heißen `features.accept|changelog|ai_notes|ci`, die Prop `features.aiNotes`.

### S-20 – 2026-10-21 10:46

- `StoreConsumerRequest`/`UpdateConsumerRequest` (Präfixe über `Location::normalizeInput`, Fehler am Feld `prefixes.<i>`, max. 500), `ConsumerUsageService::sync/minimize`, `ConsumerController` (store/edit/update/destroy, jeweils `refreshApi` nach E-34), `ApiTreeService` (`roots`, `children`, `search`, `parentOf` mit virtuellen Gruppen), `ApiTreeController`
- `php artisan test --filter="ConsumerTest|ApiTreeTest"` → 10 passed: CRUD, Minimierung, Demo-Urteil `review` → `block` nach Speichern des Mobile-Präfixes, ungültiger Präfix → Fehler `prefixes.1`, 501 Präfixe → Fehler, Namen eindeutig je API; Baum: Wurzeln = Operationen, virtuelle Gruppen, Suche max. 50 + `truncated`, keine geparste Version → `{"version": null, "nodes": []}`
- `composer test` → Pint OK, PHPStan 0 Fehler, 275 Tests (266 passed, 9 skipped)
- Festlegungen: Auch das Anlegen eines Consumers löst die Neuberechnung aus (die Consumer-Anzahl fließt nach E-30 ins Urteil ein). Parameter-Knoten tragen den Originalnamen als Label. Suchtreffer enthalten keine virtuellen Gruppen. `q` mit weniger als 2 Zeichen → 422.

### S-21 – 2026-10-21 10:49

- `AccountExportService` (Struktur aus S-21, `spec_raw` = Dateiinhalt bzw. `null`), `AccountExportController` (`streamDownload`, `contractlens-export-<YYYY-MM-DD>.json`), Route `settings.export` (`auth`, `throttle:5,1`) in `routes/settings.php`, `AccountDeletionService` (Pfade sammeln → Transaktion → Dateien löschen), Kit-`ProfileController@destroy` ruft den Service auf (Logout/Session wie im Kit)
- `php artisan test --filter="AccountExportTest|AccountDeletionTest|ProfileUpdateTest"` → 10 passed (Export nur eigene Daten, ohne `password`/`token_hash`/2FA/Passkeys/Fingerprints; `spec_raw` vorhanden, fehlende Datei → `null`; Löschen entfernt alle Zeilen der Nutzerin und ihre Dateien, fremde bleiben; scheitert die Transaktion, bleiben Daten und Dateien erhalten; Kit-Tests zum Profil-Löschen grün)
- `composer test` → 280 Tests (271 passed, 9 skipped)
- Festlegung: Der Fehlschlag der Transaktion wird im Test über ein `User::deleting`-Ereignis ausgelöst, das eine Ausnahme wirft (statt eines DB-Mocks, der `RefreshDatabase` stören würde).

### S-22 – 2026-10-21 10:52

- Fixtures `tests/Fixtures/invalid/marker.yaml` (Marker in `info.description`, Pfad, Response-Beschreibung, Feldname) und `marker_broken.yaml` (Syntaxfehler in der Zeile mit Marker)
- `php artisan test --filter="SpecLoggingTest|RateLimitTest|PrivateStorageTest|LoginThrottleTest|CsrfTest"` → 6 passed
    - SpecLoggingTest: Queue `database`, Worker `queue:work --stop-when-empty`; Analyse v1, Vergleich v1→v2 (Änderung an der Marker-Location), kaputte Datei im Job → `failed`; Logs enthalten `version.parsed`, `comparison.done`, `version.failed`, aber nie `CLMARKER-7f3a`; `failed_jobs.exception` ohne Marker
    - RateLimitTest: 10 Uploads → 302, der 11. → 429; Limit gilt je Nutzer
    - LoginThrottleTest: 5 Fehlversuche → Feldfehler, der 6. → **429** (Kit-Verhalten: Fortify-Middleware `throttle:login`, 5/min je E-Mail+IP)
    - CsrfTest: [NV] geklärt – Laravel 13 nutzt `Illuminate\Foundation\Http\Middleware\PreventRequestForgery`, die Prüfung entfällt nur bei `env === testing`. Weg 2 (Umgebung im Test auf `local` setzen) → POST ohne Token → 419
    - PrivateStorageTest: Datei unter `storage/app/private/specs/<uuid>.yaml`, `GET /storage/specs/<name>` → 404
- Befund (Lücke im Scope von 11.10): Das Kit setzt für die Disk `local` `'serve' => true`, wodurch Laravel `GET/PUT /storage/{path}` für private Dateien registriert. In `config/filesystems.php` auf `false` gesetzt (AB-8); `route:list --path=storage` → keine Routen
- `composer test` → 286 Tests (277 passed, 9 skipped); `npm run build` → Exit 0

### S-23 – 2026-10-21 10:56

- `DemoSeeder` (Queue lokal auf `sync`, idempotent über `AccountDeletionService`, Upload über `SpecUploadService`, Consumer über `ConsumerUsageService`), `DatabaseSeeder` ruft nur noch `DemoSeeder` auf, `DemoLoginController` (E-39) und Route `POST /demo-login` (`guest`, `throttle:10,1`)
- Befund: Der Kit-`DatabaseSeeder` nutzte `WithoutModelEvents` (unterdrückt das `creating`-Ereignis für den Slug) und legte `test@example.com` mit dem Passwort `password` an (widerspricht E-39). Ersetzt (AB-9).
- `php artisan test --filter="DemoSeederTest|DemoLoginTest"` → 6 passed (Seeder zweimal, `block`, 6 Changes, Mobile-App → R03/R08, Kopien byte-gleich; Demo-Login ohne Flag 404, mit Flag + `local` → 303 `/dashboard`, mit Flag in `production` → 404, ohne Demo-Nutzer → 404)
- `php artisan migrate:fresh --seed` → DemoSeeder DONE; `php artisan db:seed` erneut → DONE; `tinker` → `block changes=6 users=1 files=2`
- Queue-Probe (DoD-4): kaputte Datei über Factory + `AnalyzeVersionJob::dispatch` → `queue:work --stop-when-empty` → `AnalyzeVersionJob … FAIL`; `php artisan queue:failed` listet `ec9c0748-… database@default App\Jobs\AnalyzeVersionJob`; Version `failed | Zeile 4: YAML-Syntaxfehler.`
- `composer test` → 292 Tests (283 passed, 9 skipped)

## Haltepunkt HP-4 – 2026-10-21 10:56

Erledigte Schritte: S-15 … S-23
Prüfergebnisse:

- `composer test` → Pint OK, PHPStan 0 Fehler, 292 Tests (283 passed, 9 skipped wegen AB-5)
- `php artisan migrate:fresh --seed` → Urteil `block`
- Upload → Analyse → Vergleich per Queue mit Worker: S-18/S-19-Proben (`parsed`, `done/block`), Fehlschlag sichtbar in UI-Daten und `queue:failed`
- Isolation: `ApiIsolationTest` (26 Fälle) grün
  Abweichungen vom Playbook: AB-5 … AB-9 (siehe unten)
  Offene Punkte / Fragen an dich: keine Entscheidung nötig. Hinweis: In der Entwicklungs-DB steht nach der Probe eine Version „kaputt“ an der Demo-API; `php artisan migrate:fresh --seed` stellt die saubere Demo wieder her.
  Was du jetzt prüfen sollst: 1. `composer test` im eigenen Terminal. 2. `php artisan migrate:fresh --seed`. 3. Optional die Queue-Probe mit laufendem `php artisan queue:work`. 4. Bericht und Testliste lesen.

### S-24 – 2026-10-21 11:07

- `npm install -D vitest` scheiterte (ERESOLVE): `vite-plus@0.3.0` (Kit) bringt `@vitest/browser-preview@4.1.11` mit Peer `vitest@4.1.11`; Vitest 5 lässt sich daneben nicht auflösen → `vitest@4.1.11` installiert (AB-10); `vitest.config.ts` mit Alias `@` und `environment: 'node'`; Skript `test:js`
- Rot `location.test.ts` (Implementierung kurz ausgeblendet) → „Cannot find module './location'“; danach grün
- `resources/js/lib/{location,severity,change-filter}.ts` + Tests, `resources/js/i18n/{de,index}.ts` + `i18n.test.ts`, `resources/js/types/contractlens.d.ts`, 13 Komponenten unter `components/contractlens/` (Severity/Verdict-Badge, VerdictBanner, EmptyState, StatusStepper, SkeletonList, CodeBlock, Dropzone, FilterChips, ConfirmDialog, CopyButton, WorkerHint, `breadcrumbsCl`)
- Tokens in `resources/css/app.css` nach 10.2 (Primär Indigo, Ring, Schweregrade hell/dunkel, `@theme inline`, `prefers-reduced-motion`); Kit-Variablen hießen wie erwartet (`--primary`, `--ring`, `--font-sans` in `@theme`)
- Web-Font entfernt: `bunny('Instrument Sans')` aus `vite.config.ts` und `@fonts` aus `app.blade.php` (Bunny Fonts = Fremdhost, UI-5)
- Sidebar: Dashboard, eigene APIs (`sidebarApis`, max. 20, danach „Alle anzeigen“ über `sidebarApisMore`), Einstellungen; Kit-Fußlinks (GitHub, Laravel-Doku) entfernt
- Toast: Kit liefert `sonner` + `use-flash-toast` (liest `flash.toast`) – keine eigene Komponente nötig
- [NV] `@theme inline`: Build enthält `--color-severity-breaking:var(--severity-breaking)` → funktioniert; `--color-indigo-600` wird ausgegeben
- Prüfungen: `npm run build` → 0; `npm run types:check` → 0; `npm run check` → pass (Format + Lint); `npx vitest run` → 4 Dateien, 29 Tests; Font-Prüfung im Build-CSS → keine Treffer für `fonts.`/`bunny`; `composer test` → 293 Tests (284 passed, 9 skipped) inkl. `DashboardTest::test_sidebar_apis_are_shared`
- Festlegung: `breadcrumbsCl()` ist eine Funktion, die die Breadcrumb-Liste für die Kit-Komponente baut (Inertia 3 erlaubt `Page.layout = (props) => ({ breadcrumbs })`).

### S-25 – 2026-10-21 11:17

- `pages/welcome.tsx` ersetzt (h1, Unterzeile, 3 Feature-Cards, „Release-Gate für CI“ mit Zusatz „optional“ solange `features.ci = false`, Bild mit `alt`, Buttons „Registrieren“ und „Demo ansehen“ – letzterer nur mit `demoLoginEnabled`); Route `/` als Closure mit `demoLoginEnabled`, `canRegister`, `features.ci`
- Alle sichtbaren Texte in `pages/auth/*`, `pages/settings/*` sowie den dort gerenderten Kit-Komponenten (Konto löschen, 2FA, Passkeys, Wiederherstellungscodes, Darstellung, Benutzermenü, Settings-Navigation, Passwortfeld) über `t('auth.…')`/`t('settings.…')`; Logik und Feldnamen unverändert. Der Löschdialog enthält bereits den ContractLens-Zusatz (`settings.delete.warning_contractlens`).
- „Angemeldet bleiben“ (`remember`) ist auf der Login-Seite vorhanden
- `public/images/impact-matrix.png` als Platzhalter (1×1, grau)
- Sichtprüfung im eingebauten Browser (`php artisan serve` auf Port 8010): Landingpage, Login-Seite deutsch, Demo-Login → `/dashboard`, Sidebar mit „Order Service“, Einstellungen deutsch. Befund: verwaiste `public/hot` aus dem `composer run dev`-Test (S-03) ließ Laravel den Vite-Devserver ansprechen → gelöscht (gitignored).
- Prüfungen: `npm run build` → 0, `types:check` → 0, `npm run check` → pass, Vitest 29 grün; `php artisan test --filter="Auth|WelcomePageTest|DemoLoginTest"` → 32 (23 passed, 9 skipped); `composer test` → 294 Tests (285 passed, 9 skipped)
- Lokale Einstellung: In der (nicht eingecheckten) `.env` steht jetzt `CONTRACTLENS_DEMO_LOGIN=true` für die Sichtprüfungen; `.env.example` bleibt `false`.
- Hinweis: Englische Kit-Texte bleiben nur in shadcn-Bausteinen unter `components/ui/*` (z. B. Screenreader-Text „Toggle sidebar“), die laut Kit-Konvention nicht angepasst werden.

### S-26 – 2026-10-21 11:22

- `pages/dashboard.tsx`: Kopf mit Summe „Offene Breaking Changes gesamt“, Button „API anlegen“, Empty State, Kartenraster 1/2/3 Spalten; Karte = Link mit API-Name, `VerdictBadge`, Label der letzten Version, Status „wartet/läuft“, „:count offene Breaking Changes“
- `pages/apis/create.tsx` mit `useForm` und `post(store.url())` (Wayfinder), Feldfehler über `InputError`
- Sichtprüfung: Demo-Karte „Order Service“ mit „Blockieren“ (Icon + Text) und „3 offene Breaking Changes“; Name „x“ → „Name muss mindestens 2 Zeichen lang sein.“ am Feld
- Prüfungen: build 0, types 0, `npm run check` pass, Vitest grün. **Befund:** Der Commit 5cf7f5e wurde versehentlich mit einem roten Test erstellt (`DemoLoginTest::test_disabled_by_default_returns_404` las `CONTRACTLENS_DEMO_LOGIN=true` aus der lokalen `.env`). Korrektur im Folge-Commit: `phpunit.xml` setzt `CONTRACTLENS_DEMO_LOGIN=false`; danach `composer test` → 294 Tests (285 passed, 9 skipped).

### S-27 – 2026-10-21 11:27

- `pages/apis/show.tsx`: Kopf mit „Version hochladen“ und „Consumer anlegen“ (Inline-Formular → `apis.consumers.store` → Weiterleitung auf Bearbeiten), Tabs „Versionen | Consumer | Letzter Vergleich“, Zeitleiste als `<ol>` mit Datum (`Intl.DateTimeFormat('de-DE')`), `StatusStepper` (`aria-current="step"`), `VerdictBadge` (verlinkt zum Vergleich), Fehlerbanner mit `error_message`, Consumer-Tabelle in `role="region"`, Karte zum letzten Vergleich, `WorkerHint`; Breadcrumb „API-Name“ über `Page.layout = (props) => …`
- Polling: `usePoll(2000, { only: ['versions', 'latestComparison', 'pendingSince'] }, { autoStart: false })`, Start/Stopp je nach Status ([V] Signatur und `autoStart` in `@inertiajs/core` PollOptions)
- Tabs: Das Kit hat keine Tabs-Komponente → eigene `components/contractlens/tabs.tsx` nach ARIA-Muster ohne neue Abhängigkeit (AB-11)
- Manuelle Probe 17:25: Worker gestoppt, v3 per `SpecUploadService` hochgeladen → Seite zeigt „geparst (in Arbeit)“, nach 35 s erscheint der Worker-Hinweis; `php artisan queue:work --stop-when-empty` → Analyse und Vergleich DONE → Seite springt ohne Reload auf „geparst/verglichen“ mit „Freigeben“; danach keine weiteren Poll-Anfragen (Messung über 7 s: 22 → 22)
- Prüfungen: build 0, types 0, `npm run check` pass, Vitest grün, `composer test` grün (ApiShowTest unverändert grün)

### S-28 – 2026-10-21 11:35

- `VersionController@create` liefert `api`, `limits.maxKb = 2048`, `suggestedLabel = v<Anzahl+1>`; `pages/versions/create.tsx` mit Radiogruppe „Datei | Text einfügen“, `Dropzone` (Drag & Drop + sichtbares Dateifeld), Textarea (Monospace, `spellCheck=false`, 20 Zeilen), Label, Button „Hochladen“/„Wird geprüft …“, Fehlerliste in `aria-live="polite"` und per `aria-describedby` verknüpft; der Modus wird nicht gesendet, das andere Feld wird geleert (`transform`); Clientprüfung > 2 MB
- [NV] `forceFormData`: Option existiert in Inertia 3 (`form.post(url, { forceFormData: true })`); Datei-Upload kommt an (Probe unten)
- Befund: Inertia teilt je Feld nur die erste Meldung; für „ein Text je Issue“ überschreibt `HandleInertiaRequests::resolveValidationErrors` nur den Schlüssel `spec` (alle Meldungen, zeilengetrennt); andere Felder bleiben unverändert. Test `test_all_spec_issues_are_shared_as_list`.
- Manuelle Proben im Browser: `broken.yaml` → „Zeile 4: YAML-Syntaxfehler.“; Swagger 2.0 als Text → V01-Text mit Pfad `swagger`; Datei > 2 MB → nur Client-Meldung „Die Datei ist größer als 2 MB.“; gültige v4 → Weiterleitung auf die API und Toast „Version hochgeladen – Analyse läuft“; Drag & Drop → „Ausgewählt: dropped.yaml“; Dateifeld per Tastatur erreichbar (natives `<input type="file">` mit Label)
- **Befund:** Commit 54398cc enthielt einen PHPStan-Befund (`is_object()` immer wahr); `composer test` meldet in dieser Agent-Umgebung Exit-Code 0 trotz Fehler. Korrektur im Folge-Commit; das Commit-Gate wertet jetzt die Ausgabe aus.
- `composer test` → grün (inkl. `UploadVersionTest::test_create_page_props`), `npm run check` pass

### S-29 – 2026-10-21 11:39

- `pages/comparisons/show.tsx` (volle Breite): `VerdictBanner` (`role="status"`), `FilterChips` je Schweregrad mit Anzahl (`aria-pressed`), Consumer-Auswahl (natives `<select>` mit Label), Akkordeon je Schweregrad (`aria-expanded`), Einträge mit `SeverityBadge`, Regeltitel, `display_location` (Monospace); aufgeklappt Regelsatz, Vorher/Nachher als zwei `CodeBlock`-Spalten (unter 768 px untereinander), betroffene Consumer; Anker `id="change-<id>"` (klappt beim Aufruf mit `#change-<id>` auf); Polling bei `pending`/`running`; Zustände failed/leer/gefiltert leer; Breadcrumb „Order Service › v2 › Vergleich“
- URL-Zustand: [NV] Der Rückfall aus S-29 wird genutzt – `history.replaceState` (kein Server-Request beim Filtern)
- Regeltexte `rules.R01…R12.title/sentence` in `de.ts` (seit S-24)
- Manuelle Proben mit Demo-Daten: Banner genau „Blockieren – 2 Breaking Changes betreffen 1 Consumer“; Filter „Mobile-App“ → 2 Einträge (R03, R08); nur „Kompatibel“ → 1 Eintrag (R05); URL `?severity=breaking&consumer=2#change-2` stellt Filter nach Reload wieder her und klappt den Eintrag auf
- Prüfungen: build 0, types 0, `npm run check` pass, Vitest grün (`change-filter.test.ts`), Gate grün (ComparisonPageTest)

### S-30 – 2026-10-21 11:48

- `resources/js/lib/tree-selection.ts` (`toggle`, `stateOf`, `isLockedByAncestor`) + Test (8 Fälle grün)
- `components/contractlens/usage-tree.tsx`: `UsageTree` nach APG (role `tree` mit `aria-multiselectable` und `aria-label`, `group`, `treeitem` mit `aria-expanded`/`aria-checked` (true/false/mixed)/`aria-level`/`aria-setsize`/`aria-posinset`, `aria-disabled` bei gesperrten Kindern; roving `tabindex`; ↑/↓, →/←, Pos1/Ende, Leertaste, Enter); Kinder per `fetch` auf die Wayfinder-URL von `apis.tree` mit `Accept: application/json`, Cache je Elternknoten, Skeleton beim Laden, Fehler mit „Erneut versuchen“; `UsageSearch` (ab 2 Zeichen, 250 ms, Taste `/` außer in Eingabefeldern, Treffer mit Pfad und Checkbox nach derselben Logik)
- `pages/consumers/edit.tsx`: Name, Kontakt, Nutzung (PUT `apis.consumers.update`), „Consumer löschen“ über `ConfirmDialog`, Empty State ohne Version
- Befund: Treeitems hatten ohne Verknüpfung keinen eindeutigen Namen (verschachtelte Gruppe zählt mit) → `aria-labelledby` auf das Label
- Tastaturprobe (nur Tastatur, Consumer Web-Shop): Fokus in den Baum, ↓↓→ … bis `GET /orders/{orderId} › Responses › 200 › items › [] › price`, Leertaste → `aria-checked=true`, alle Vorfahren `mixed`, Zähler „3 ausgewählt“; Taste `/` fokussiert die Suche; Suche „price“ → Treffer mit Pfad, angehakt; Speichern → Toast „Consumer gespeichert.“, gespeicherte Präfixe enthalten `GET /orders/{} › response.200.items[].price`
- Performance-Probe U-06: synthetische Spec mit 2 000 Operationen (`tests/Fixtures/generated/large-2000.yaml`, 663 KB, gitignored, `.gitignore` ergänzt); Analyse 1,9 s; `GET apis.tree` (erste Ebene, 2 000 Knoten) 596 ms; komplette Seite `consumers/edit` über `php artisan serve`: Antwort nach 1,8 s, DOM fertig nach 2,8 s → **Zielwert < 1 s für die Seite nicht erreicht** (OP-5, Optimierung nur nach Freigabe laut S-20/R-7)
- Danach `php artisan db:seed` (setzt die Demo zurück und entfernt die Probe-API samt Datei)
- Prüfungen: build 0, types 0, `npm run check` pass, Vitest grün, Gate grün (ConsumerTest)

### S-31 – 2026-10-21 11:52

- `components/contractlens/impact-table.tsx`: `<table>` mit `<caption>` „Betroffene Consumer je Änderung (v1 → v2)“, `<th scope="col">` je Consumer, Zeilenkopf `<th scope="row">` mit `SeverityBadge` und `display_location`; betroffene Zelle mit Schweregrad-Token, Icon, Text „betroffen“ und Link `…/comparisons/{id}?consumer=<id>#change-<id>` (Query vor Hash), Tooltip mit Regeltitel; leere Zelle mit `sr-only` „nicht betroffen“; Legende; Tabelle in fokussierbarem `role="region"` (horizontal scrollbar); Liste je Consumer unter 768 px (`md:hidden` bzw. `hidden md:block`)
- `pages/comparisons/impact.tsx`: Umschalter „Nur betroffene Änderungen“ (Standard) / „Alle Änderungen“, Banner, Skeleton + Polling, Empty States (keine Consumer → Link „Consumer anlegen“, keine betroffene Änderung → `pages.impact.empty`), Breadcrumb „Order Service › v2 › Impact“
- Manuelle Probe mit Demo: Mobile-App „betroffen“ bei `…param.header.x-tenant` und `…items[].price`; Web-Shop bei `…response.200[].status` und `…param.query.limit` (entspricht 12.5); bei 375 × 812: Liste „Mobile-App“, „Web-Shop“ sichtbar, Tabelle verborgen, kein horizontales Scrollen
- Prüfungen: build 0, types 0, `npm run check` pass, Gate grün (`ComparisonPageTest::test_impact_props_matrix`)

### S-32 – 2026-10-21 11:55

- `pages/settings/profile.tsx`: Abschnitt „Daten exportieren“ mit normalem Link `<a href={exportMethod.url()} download>` (kein Inertia-Visit; Wayfinder nennt die Route `exportMethod`, weil `export` reserviert ist); Löschdialog mit `settings.delete.warning_contractlens` (seit S-25)
- Probe: Link → 200, `application/json`, `attachment; filename=contractlens-export-2026-10-21.json`, 1 API mit `spec_raw`; Löschdialog zeigt „Alle APIs, Versionen, hochgeladenen Dateien und Consumer werden endgültig gelöscht.“, Escape schließt ihn, Fokus zurück auf dem Auslöser
- Prüfungen: build 0, types 0, `npm run check` pass, Gate grün (AccountExportTest, AccountDeletionTest)

## Haltepunkt HP-5 – 2026-10-21 11:55

Erledigte Schritte: S-24 … S-32
Prüfergebnisse: `npm run build` 0 · `npm run types:check` 0 · `npm run check` pass · `npx vitest run` 5 Dateien/37 Tests · `composer test` 296 Tests (287 passed, 9 skipped)
Checkliste 10.1 (Agent-Sichtprüfung im eingebauten Browser, Demo-Daten):

- UI-1 erfüllt – Sidebar „Dashboard“, „APIs“ (eigene, max. 20 + „Alle anzeigen“), „Einstellungen“; Inhalt `max-w-[1200px]`, `comparisons/show` und `/impact` volle Breite (`app-sidebar.tsx`, Seiten)
- UI-2 erfüllt – Breadcrumb „Order Service › v2 › Vergleich“ bzw. „… › Impact“ über die Kit-Komponente (`breadcrumbs-cl.tsx`)
- UI-3 erfüllt – Indigo für primäre Aktionen (`--primary`), sonst Grautöne
- UI-4 erfüllt – Schweregrad/Urteil immer Icon + Text + Farbe, Icons `aria-hidden` (`severity-badge.tsx`, `verdict-badge.tsx`, `severity.test.ts`)
- UI-5 erfüllt – Systemschrift, Monospace für Locations; Bunny-Font entfernt, keine Font-Imports im Build
- UI-6 erfüllt – primär/sekundär/destruktiv; destruktiv nur über Dialog (Consumer löschen, Konto löschen)
- UI-7 erfüllt – Feldfehler am Feld (`InputError`), Spec-Fehler als Liste unter dem Feld (`versions/create`)
- UI-8 erfüllt für eigene Seiten (Skeleton in `SkeletonList`, Baum, Polling-Zustände); die Kit-Auth-Formulare behalten ihren Spinner im Button (Kit-Logik unverändert, 10.4.2) → **offen zur Entscheidung**
- UI-9 erfüllt – Erfolg als Toast (Kit-`sonner`), Fehler als Inline-Banner (`Alert variant="destructive"`)
- UI-10 erfüllt – Empty States mit nächster Aktion (Dashboard, API, Consumer, Impact)
- UI-11 erfüllt – 150-ms-Transition nur bei Akkordeon/Baum/Chevron; `prefers-reduced-motion` in `app.css` (manuell an HP-7)
- UI-12 erfüllt (Basis) – Appearance-Umschalter des Kits, eigene Farben über Tokens; Kontrastprüfung im Dunkelmodus folgt in O-07
- UI-13 erfüllt – Fokus sichtbar (`focus-visible:ring-2`), Baum/Tabs/Chips per Tastatur geprüft, Labels an allen Feldern (axe folgt in S-33)
- UI-14 offen bis S-33 – E2E sammelt `console.error`; bei den Sichtproben keine Fehler außer der behobenen `public/hot`-Ursache
  Abweichungen vom Playbook: AB-10, AB-11 (neu in Etappe F)
  Offene Punkte / Fragen an dich: F-08 ist bereits beantwortet (alle O-01 … O-07). OP-5 (Baum-Performance bei 2 000 Operationen) wartet auf deine Entscheidung.
  Was du jetzt prüfen sollst: alle Seiten im Browser (`php artisan serve` + `php artisan queue:work`, Demo-Login ist in deiner lokalen `.env` aktiv)

### O-01 – 2026-10-21 12:03

- Migration `create_ci_tokens_table`, Model `CiToken` (`$hidden = ['token_hash']`), `Api::ciTokens()`, `CiTokenPolicy::delete` (Besitz über `api.user_id`, sonst 404), `StoreCiTokenRequest` (`api_id` muss eine eigene API sein), `Settings\CiTokenController` (index/store/destroy; Klartext `clt_` + 40 Zeichen, gespeichert als `sha256`, nur im Flash `newToken`; Widerruf setzt `revoked_at`, Datensatz bleibt), Routen in `routes/settings.php` (`throttle:10,1` beim Erzeugen, `can:delete,ciToken`), Seite `settings/tokens.tsx` (Formular, Tabelle, einmaliges Banner mit `CopyButton` und „Wird nur jetzt angezeigt.“, Widerrufen über Dialog), Eintrag „CI-Tokens“ in der Settings-Navigation
- `php artisan test --filter="CiTokenTest|ApiIsolationTest"` → 32 passed (CiTokenTest 5: Klartext einmal + Hash, fremde `api_id` abgelehnt, Widerruf, fremder Token 404, Liste nur eigene; ApiIsolationTest um die Token-Routen erweitert)
- DB-Prüfung: `SELECT LENGTH(token_hash)` → 64, kein Klartext
- Browser-Probe: Token „Probe-Pipeline“ erzeugt → Banner mit Klartext und Kopieren; nach Reload kein Banner, kein `clt_` mehr auf der Seite
- Gate grün; build/types/`npm run check` grün

### O-02 – 2026-10-21 12:16

- `routes/api.php` über `withRouting(api: …)` registriert (kein `install:api`, kein Sanctum). Route `POST /api/ci/{api:slug}/check` (`ci.check`) mit `['throttle:ci', AuthenticateCiToken::class]`
- `AuthenticateCiToken`: Bearer → sha256 → `ciTokens()` der API ohne `revoked_at`; sonst 401 `invalid_token`. `last_used_at` per `saveQuietly` mit `timestamps = false` (updated_at unverändert)
- Limiter `ci`: 30/min je Token-Hash (ohne Token je IP)
- `CiCheckRequest` (`spec` required/file/max:2048/extensions) → 422 `invalid_spec` mit `issues` über `failedValidation`
- `CiCheckService`: Basis = neueste `parsed`-Version (sonst 409), `analyze` (SpecException → 422 mit `issues[path,line,message]`), DiffEngine → ImpactCalculator → VerdictCalculator, alle Änderungen offen (E-37), nichts gespeichert; `SpecLog::event('ci.check', api_id/duration_ms/change_count/verdict)` – keine Consumer-Namen im Log
- `ComparisonVerdictService::usagesFor()` und `calculator()` herausgezogen, damit CI und Vergleichsseite dieselbe Berechnung nutzen
- Fehlerformat 9.3: `App\Exceptions\CiCheckException`; 404 `not_found` und 429 `rate_limited` über Render-Callbacks für `api/*` in `bootstrap/app.php`
- Schema `docs/schemas/ci-check-result.schema.json` (aus 9.4, JSON geprüft); `features.ci = true` (WelcomePageTest angepasst)
- `php artisan route:list --path=api` → `POST api/ci/{api:slug}/check … ci.check`
- `php artisan test --filter=CiCheckTest` → 13 passed (alle Tests aus der Tabelle, dazu 404-JSON und falsche Endung)
- curl-Demo (Git-Bash gegen `artisan serve` :8010, Hilfs-API „CI Demo“ nur mit v1 und den Demo-Consumern aus 12.5): `HTTP 200`, `verdict=block`, `counts={"breaking":3,"potential":2,"compatible":1,"breaking_affecting":2}`, betroffen Mobile-App (2 breaking), Web-Shop (1 potential). Falscher Token → `HTTP 401 {"error":{"code":"invalid_token",…}}`. Unbekannter Slug → 404 `not_found`. Antwort ohne `Set-Cookie`, Header `X-RateLimit-Limit: 30`. Log-Zeile nur mit api_id/duration_ms/change_count/verdict. Hilfs-API danach gelöscht
- Gate grün (315 Tests, 306 passed, 9 skipped)

### O-03 – 2026-10-21 12:23

- `ChangelogRenderer::render(Comparison, VerdictResult)`: Format aus O-03 (Titel, Urteil mit Bannertext und UTC-Zeit, Abschnitte Breaking/Potenziell breaking/Kompatibel mit offenen Änderungen, „Keine.“ bei leeren Abschnitten, „Akzeptiert“ nur bei > 0). Backticks in `display_location` → `'`; Consumer-Namen und Begründungen mit `\` vor ``\ ` * _ [ ] # < >`` maskiert. Texte serverseitig in `lang/de/changelog.php` (gleiche Regeltitel/-sätze und Bannertexte wie `de.ts`)
- `ChangelogController` (invokable), Route `apis.comparisons.changelog` (`can:view,api`, scoped), `Content-Type: text/markdown; charset=UTF-8`, `Content-Disposition: attachment; filename="changelog-<base>-<target>.md"`
- Diff-Seite: Button „Changelog herunterladen“ (nur bei `features.changelog` und Status `done`); `features.changelog = true` (ComparisonPageTest angepasst); Route im ApiIsolationTest ergänzt
- Snapshot `tests/Fixtures/changelog/demo.md` vom Agenten erzeugt (Demo v1 → v2, Zeit eingefroren auf 2026-10-21 12:34 UTC) – Prüfung durch dich offen (OP-6)
- `php artisan test --filter="ChangelogExportTest|ChangelogRendererTest|ApiIsolationTest|ComparisonPageTest"` → 39 passed
- Browser-Probe auf dem Demo-Vergleich: Button vorhanden, `fetch` liefert `text/markdown; charset=UTF-8`, `attachment; filename="changelog-v1-v2.md"`, Umlaute korrekt, kein BOM
- `npm run build` 0, `types:check` 0, `vp check` grün, Gate grün (324 Tests, 315 passed, 9 skipped)

### O-04 – 2026-10-21 12:29

- `AcceptChangeRequest` (`reason` required|string|min:3|max:500, getrimmt durch TrimStrings; bereits akzeptiert → Fehler `reason` „Diese Änderung ist bereits akzeptiert.“)
- `ChangeAcceptanceController@store/destroy`: 409, wenn der Vergleich nicht `done` ist; `store` setzt `accepted_at`/`accepted_reason`, `destroy` setzt beide auf null (auf offene Änderung: nichts, 303); danach `ComparisonVerdictService::refresh`
- Routen `apis.changes.accept` (POST) und `apis.changes.unaccept` (DELETE) unter `…/comparisons/{comparison}/changes/{change}/accept`, `can:update,api`, scoped (fremde Änderung → 404)
- Diff-Seite: Komponente `accept-change.tsx` mit Dialog (Pflichtfeld „Begründung“), Badge „Akzeptiert“ mit Begründung im Tooltip, Begründung als Text im aufgeklappten Eintrag, Button „Zurücknehmen“; `features.accept = true` (ComparisonPageTest angepasst)
- `php artisan test --filter=AcceptChangeTest` → 9 passed (5 aus der Tabelle, dazu bereits akzeptiert, Zurücknehmen auf offene Änderung, fremder Nutzer 404, Vergleich nicht fertig 409)
- Browser-Probe (Demo v1 → v2): R03 akzeptiert → Banner „Blockieren – 1 Breaking …“; R08 akzeptiert → „Prüfen – 1 Breaking Changes ohne registrierten Betroffenen, 2 potenzielle Änderungen“; Marker `window.__noReload` blieb erhalten (kein vollständiger Reload). Beide zurückgenommen → wieder „Blockieren – 2 Breaking Changes betreffen 1 Consumer“, Demo-Zustand wiederhergestellt
- build 0, `types:check` 0, `vp check` grün, Gate grün

### O-05 – 2026-10-21 12:42

- Migrationen `create_ai_notes_table` (7.2.9, Unique `(comparison_id, consumer_id, input_hash)`) und `add_ai_opt_in_to_apis_table` (boolean, Standard false); Model `AiNote`, `Api::ai_opt_in` (Cast boolean), `Comparison::consumers()` (gleiche `api_id`, für das gescopte Binding `{consumer}` unter `{comparison}`) und `Comparison::aiNotes()`
- Domain `app/Domain/Ai/`: `MigrationNoteGenerator` (Interface), `MigrationNoteInput` (nur `change_id, code, rule, location, before, after`; kanonisches JSON, `hash()`), `MigrationNoteValidator` (Schema 9.5 + IDs aus der Eingabe), `FallbackTemplates` (ein deutscher Satz je R01–R12 mit `:location/:before/:after`, Zusammenfassung „:n Änderungen betreffen diesen Consumer.“), `FakeMigrationNoteGenerator` (`model() = fake`)
- `MigrationNoteService::request`: ohne Opt-in `AuthorizationException` (403); offene, den Consumer treffende Änderungen in Ergebnis-Sortierung, max. 30; Cache über `input_hash`; sonst `GenerateMigrationNoteJob`
- `GenerateMigrationNoteJob` (`#[Tries(1)]`, `#[Timeout(60)]`): generate → validate, ein zweiter Versuch, sonst Standardtexte mit `model = fallback-templates`; `RuntimeException` des Generators zählt wie ungültige Ausgabe; `SpecLog::event('ai.note', comparison_id/consumer_id/outcome)`
- Bindung `MigrationNoteGenerator` nach `contractlens.ai.driver`: `fake`; jeder andere Wert (auch `ollama` vor O-06) → `InvalidArgumentException`
- Routen `apis.migration-notes.store` (`can:update,api`, `throttle:ai-notes` = 20/Tag je Nutzer) und `PATCH apis/{api:slug}/ai-opt-in` (`apis.ai-opt-in`, `can:update,api`, `ai_opt_in` required|boolean)
- UI: Schalter „KI-Hinweise erlauben (Opt-in)“ mit Datenschutztext auf der API-Seite; Button „Migrationshinweis“ je Consumer-Spalte (Tabelle und Mobil-Liste) nur bei Opt-in; Panel mit Schritten, Herkunft (`model`), Hinweis „KI-Hinweis nicht verfügbar – Standardtexte“ beim Fallback; Polling auf `notes`, bis die Note da ist; Prop `notes` = Record<consumerId, Note|null> zur aktuellen Eingabe; `features.aiNotes = true`
- Schema `docs/schemas/migration-note.schema.json` (aus 9.5, JSON geprüft)
- `php artisan migrate` → beide Migrationen DONE
- `php artisan test --filter="MigrationNote|FallbackTemplates"` → 33 passed (alle Tests aus der Tabelle, dazu Fake-Note, akzeptierte Änderungen nicht in der Eingabe, fremder Consumer/Nutzer 404, Impact-Prop, Opt-in-Route, `ollama` vor O-06)
- Browser-Probe (Demo): Opt-in an → Toast „Einstellung gespeichert.“; Impact: „Migrationshinweis“ für Mobile-App → Panel „Wird erzeugt …“; `queue:work --stop-when-empty` → Job DONE in 47 ms, Log `ai.note {"comparison_id":4,"consumer_id":7,"outcome":"generated"}`; Polling zeigt 2 Schritte und „Herkunft: fake“. Opt-in wieder aus → kein Button, kein Panel
- ComparisonPageTest an `aiNotes: true` angepasst; build 0, `types:check` 0, `vp check` grün, Gate grün (366 Tests, 357 passed, 9 skipped)

## Haltepunkt HP-6 – 2026-10-21 12:46

Anlass: vor O-06 (Ollama). Freigabe für O-06 liegt vor (F-08: alle O-01 … O-07).
Befund: Auf diesem Rechner ist kein Ollama installiert (`which ollama` ohne Treffer, `http://localhost:11434/api/tags` nicht erreichbar). F-09 (Modellname) und U-07 (welches Modell die Hardware schafft) sind offen.
Vorgehen: Den Adapter baue ich nach Playbook und teste ihn nur mit `Http::fake`. Ein echter Aufruf findet nicht statt. Der Standard bleibt `CONTRACTLENS_AI_DRIVER=fake`, `OLLAMA_MODEL` ist leer.
Datenschutzcheck (Agent): Die Eingabe enthält je Änderung nur `change_id, code, rule, location, before, after` (Test `test_request_body_contains_schema_and_no_extra_data`). Es gehen keine Consumer-Namen, keine Beschreibungen und keine Spezifikation hinaus. Ziel ist nur die lokale `OLLAMA_BASE_URL`. Prompt und Antwort werden nicht geloggt.
Was du jetzt tun sollst: OP-7.

### O-06 – 2026-10-21 12:46

- `App\Domain\Ai\OllamaMigrationNoteGenerator` (Laravel-HTTP-Client): `POST {OLLAMA_BASE_URL}/api/chat` mit `model`, `stream: false`, `format` = Schema 9.5 (aus `docs/schemas/migration-note.schema.json`), System-Prompt als Konstante `SYSTEM_PROMPT` (Wortlaut aus O-06), User-Nachricht = kanonisches JSON der Eingabe; Timeout aus der Konfiguration (60 s); Antwort `json_decode(message.content, true)`; HTTP-Fehler, Verbindungsfehler oder kein JSON-Objekt → `RuntimeException` (der Job wiederholt einmal und fällt dann auf die Standardtexte zurück); `model()` = `contractlens.ai.ollama.model`
- Bindung bei `CONTRACTLENS_AI_DRIVER=ollama`; fehlt `OLLAMA_MODEL`, bricht der Boot ab mit „CONTRACTLENS_AI_DRIVER=ollama, aber OLLAMA_MODEL ist leer …“ (`AppServiceProvider::ollamaModel()`); unbekannte Treiber → `InvalidArgumentException`
- `.env.example`: `OLLAMA_BASE_URL=http://localhost:11434`, `OLLAMA_MODEL=` (leer)
- `php artisan test --filter="OllamaMigrationNoteGeneratorTest|MigrationNoteTest"` → 22 passed (`Http::preventStrayRequests` + `Http::fake`: gültige Antwort → `model = llama3.2:3b`; kein JSON → 2 Anfragen + Fallback; unbekannte change_id → Fallback; HTTP 500 → 2 Anfragen + Fallback; Request-Body mit `format`, `stream=false`, System-Prompt, nur die Eingabe; leerer Modellname → klare Meldung)
- Manueller Lauf mit lokalem Modell: **offen** (OP-7, kein Ollama installiert). Standard bleibt `fake` (lokale `.env`: `CONTRACTLENS_AI_DRIVER=fake`)
- Gate grün (373 Tests, 364 passed, 9 skipped)

### O-07 – 2026-10-21 12:49

- Kontrastmessung im eingebauten Browser mit `prefers-color-scheme: dark` (Appearance „System“, `<html class="dark">` bestätigt). Eigenes Skript: jedes sichtbare Element mit Text, Vordergrund gegen den effektiven Hintergrund (Ebenen mit Alpha verrechnet), WCAG-Formel; Ziel 4,5:1, große Schrift 3:1. Gegentest mit einem absichtlich schwachen Element → 1,52:1 erkannt
- Dunkel geprüft, alle 0 Verstöße: `/`, Dashboard, API-Detail (alle drei Tabs, Opt-in-Schalter), Version hochladen, API anlegen, Diff-Seite (alle Einträge aufgeklappt, Code-Blöcke vorher/nachher, alle drei Schweregrade = auch Urteilsfarben), Impact-Matrix (Zellen „betroffen/nicht betroffen“, Migrationshinweis-Buttons), Consumer bearbeiten (Baum aufgeklappt), Einstellungen Profil/Tokens/Darstellung, Passwort bestätigen; dazu Probe-Elemente mit den Klassen von Badge „Akzeptiert“, Fallback-Hinweis, Beispielcode und Herkunftszeile
- Hell gegengeprüft (Diff, Impact, Dashboard, API-Detail, `/`): 0 Verstöße
- Ergebnis: Keine Token-Änderung nötig, `resources/css/app.css` bleibt unverändert (Werte nur in `.dark`, nie in Komponenten). Der axe-Lauf in beiden Modi folgt in S-33 (AB-12); die Sichtprüfung im Dark Mode gehört zu HP-7

### S-33 – 2026-10-21 13:04

- `npx create-playwright@1.17.139 --quiet --lang=TypeScript --browser=chromium --no-browsers` → `@playwright/test` ^1.64.1, `playwright.config.ts`, `e2e/example.spec.ts` (gelöscht); `npm install -D @axe-core/playwright` → ^4.14.0; `npx playwright install chromium` (lokal, F-11 = C)
- `playwright.config.ts` nach 12.6 (+ `E2E_PORT`, `workers: 1`, AB-13); `e2e/global-setup.ts` (`migrate:fresh --env=e2e --force`); `.env.e2e.example` nach 12.6 (ohne Geheimnisse); lokale `.env.e2e` aus dem Beispiel, `DB_PASSWORD` aus `.env`, `php artisan key:generate --env=e2e` → eigener `APP_KEY` in `.env.e2e`, `.env` unverändert (Schlüsselvergleich per Skript); `.env.e2e` ist gitignored
- `php artisan about --only=environment` mit `APP_ENV=e2e` → Environment `e2e`, URL `127.0.0.1:8011`; Datenbank `contractlens_e2e` war per Init-Skript vorhanden
- `e2e/main-flow.spec.ts`: ein `test()` mit `test.step()` für Punkt 1–11 aus 12.6; Rollen-/Text-Selektoren mit deutschen Texten, Uploads über `getByLabel('Datei auswählen').setInputFiles(…)`, Baum per Tastatur (→, ↓, Leertaste), Konsole und fremde Hosts gesammelt
- `e2e/a11y.spec.ts`: axe (`wcag2a, wcag2aa, wcag21a, wcag21aa`) auf welcome, dashboard, apis/show, comparisons/show, comparisons/impact, consumers/edit; Filter `serious/critical` = 0; hell und dunkel (`emulateMedia`, geprüft über `<html class="dark">`)
- Korrekturen während der Läufe: doppelter Link „Version hochladen“ (Kopf + Empty State) → `.first()`; Array-Knoten heißt „[] Elemente“; parallele Läufe → `workers: 1`
- `E2E_PORT=8011 npx playwright test --project=chromium` → **3 passed (59,1 s)**; keine `waitForTimeout`, Konsolen- und Fremdhost-Listen leer
- Gate grün; `vp check` und `types:check` grün

### S-34 – 2026-10-21 13:04

- `.github/workflows/ci.yml`: Job `e2e` nach 12.7 (`needs: tests`, `ubuntu-latest`, Service `mariadb:11.8` mit `contractlens_e2e`, `APP_ENV: e2e`, DB-Werte wie im Job `tests`, `CI: true`); Schritte: checkout, setup-php 8.5, setup-node 22.19.0, `composer install`, `npm ci`, `npm run build`, `APP_KEY` per `random_bytes` in `$GITHUB_ENV`, `cp .env.e2e.example .env.e2e`, `php artisan about --only=environment` (Prüfschritt 12.7), `npx playwright install --with-deps chromium`, `npx playwright test --project=chromium`, bei `failure()` `playwright-report/` als Artefakt
- `actions/upload-artifact`: auf github.com geprüft, neueste Version **v7.0.2** (2026-10-21) → `@v7`
- YAML mit `symfony/yaml` geparst: Jobs `tests, e2e`, 12 Schritte, `needs: tests`. (Versehentlich vorher `npx --yes js-yaml` aufgerufen; das hat das Paket nur in den npx-Cache geladen, im Projekt hat sich nichts geändert.)
- Push und CI-Lauf: **offen** (OP-3, F-10: du pushst). Lokal ist der E2E-Lauf grün (S-33). Die Artefakt-Probe mit absichtlichem Fehler ist optional und wurde nicht gemacht

## Manuelle Prüfung (S-35)

Vorbereitung durch den Agenten am 2026-10-21: `php artisan migrate:fresh --seed --force` (Demo „Order Service“, v1 → v2, Urteil `block`). Starte die Demo selbst mit `composer run dev` (Server, Queue-Worker, Vite) und melde dich über „Demo ansehen“ an (`CONTRACTLENS_DEMO_LOGIN=true` in deiner lokalen `.env`). Format je Punkt: `[ ]`/`[x]`, Datum, Befund, Seite. Die Spalte „Vorprüfung Agent“ ersetzt deine Prüfung nicht.

| #   | Prüfung                                                                                             | Seite                            | Status | Datum | Befund | Vorprüfung Agent                                                                                                                                |
| --- | --------------------------------------------------------------------------------------------------- | -------------------------------- | ------ | ----- | ------ | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | Tastatur im Baum: Fokus sichtbar, Pfeiltasten, Leertaste, `/`                                       | consumers/edit                   | [ ]    |       |        | S-30-Probe und E2E Punkt 5 (→, ↓, Leertaste) bestanden; `/` springt in die Suche (S-30)                                                         |
| 2   | Tastatur auf allen Seiten: Tab-Reihenfolge logisch, kein Fokusverlust in Dialogen (Escape schließt) | alle                             | [ ]    |       |        | Löschdialoge (S-32), Akzeptieren-Dialog (O-04): Escape schließt, Fokus zurück auf dem Auslöser                                                  |
| 3   | Dark Mode auf allen Seiten: lesbar, Schweregrade unterscheidbar                                     | alle                             | [ ]    |       |        | O-07: Kontrastmessung 0 Verstöße auf allen Seiten; axe dunkel 0 serious/critical (S-33)                                                         |
| 4   | Matrix bei 375 px: Listenansicht                                                                    | comparisons/impact               | [ ]    |       |        | E2E Punkt 10 grün; Probe S-31                                                                                                                   |
| 5   | `prefers-reduced-motion`: keine Animation beim Aufklappen                                           | comparisons/show, consumers/edit | [ ]    |       |        | CSS-Regel in `app.css` vorhanden (S-25); nicht im Browser emuliert                                                                              |
| 6   | Browser-Konsole auf allen Seiten: keine Fehler                                                      | alle                             | [ ]    |       |        | E2E-Hauptablauf: Liste `console.error` leer                                                                                                     |
| 7   | Lokales Upload-Limit: Datei mit 2,1 MB → verständliche Meldung                                      | versions/create                  | [ ]    |       |        | Client-Prüfung zeigt „Die Datei ist größer als 2 MB.“ (S-17/S-18). Hängt von OP-1 ab (`upload_max_filesize` ≥ 4M), sonst greift PHP vor Laravel |

## Haltepunkt HP-7 – 2026-10-21 13:05

Erledigte Schritte: O-01 … O-07, S-33, S-34, S-35 (Vorbereitung)
Prüfergebnisse: Gate grün (373 Tests, 364 passed, 9 skipped) · `npx playwright test --project=chromium` lokal 3 passed · build/types/`vp check` grün
Abweichungen vom Playbook: AB-12, AB-13 (neu)
Offene Punkte / Fragen an dich: OP-1, OP-3 (Push + CI inkl. Job `e2e`), OP-4, OP-5 (Entscheidung), OP-6, OP-7, dazu die 7 Punkte oben
Was du jetzt prüfen sollst: die Checkliste oben. Befunde ordne ich dem verursachenden Schritt zu und behebe sie im Scope (Commit mit dessen Präfix); danach gilt HP-7 als frei

### S-36 – 2026-10-21 13:23

- `README.md` nach 15.4 (alle 14 Punkte: Titel/Beschreibung/CI-Badge-Platzhalter/Screenshot, Problem, Funktionen mit ehrlich markierten Zusätzen – O-06 nur mit Http::fake getestet, Schnellstart, Regeln, Urteil/Impact, Grenzen inkl. E-22-Liste und U-05, Architektur, Tests mit rotem Commit `570799b`, Sicherheit mit `APP_DEBUG=false`-Hinweis, CI mit `curl`, KI-Hinweis, Entstehung/KI-Unterstützung nach 15.8, Lizenz offen)
- `docs/rules.md`: Tabelle Code/Name/Schweregrad/Definition/Randfälle/Fixture-Ordner aus 8.6 und den `expected.json`-Ergebnissen der Randfall-Fixtures
- `docs/adr/0001-eigene-diff-engine.md` nach Vorlage 15.6 (Datum 2026-10-21, Commits S-06 rot `570799b` → S-13 grün `933dbed`); `docs/adr/**` in die Formatter-Ausnahmen (`vite.config.ts`), weil der Formatter die „+“/„−“-Zeilen sonst zu normalen Listenpunkten macht
- `docs/architecture.md` mit dem Mermaid-Diagramm aus 15.5 und kurzer Schichtenbeschreibung; `docs/video-script.md` nach 15.7
- `e2e/screenshots.spec.ts` (`test.skip(!!process.env.CI)`, 1280 × 800, hell): baut die Demo-Daten aus 12.5 über die UI auf und erzeugt `docs/screenshots/{dashboard,diff,impact-matrix,rule-tests}.png`; `rule-tests.png` zeigt die testdox-Ausgabe von `DiffEngineFixtureTest` (39 Tests OK) ohne lokalen Pfad. `impact-matrix.png` nach `public/images/` kopiert (ersetzt den grauen Platzhalter der Landingpage). Sichtprüfung aller vier Bilder durch den Agenten; Toast und Ladezustand wurden dabei aus den Bildern entfernt
- `E2E_PORT=8011 npx playwright test e2e/screenshots.spec.ts --project=chromium` → 1 passed
- Alle relativen Links in README/Architektur zeigen auf vorhandene Dateien (Skriptprüfung); Sichtprüfung auf GitHub offen (OP-9)
- **Korrektur PROGRESS.md:** Zeiten aus `git log` übernommen (siehe Hinweis unter „Schrittstatus“)
- Gate grün; `vp check` grün

### S-37 – 2026-10-21 13:29

**Frischstart-Probe** (AB-14): `git clone` des lokalen Repos (Stand `6ac4545`) in den Scratchpad-Ordner, `.env` kopiert (nur lokal) → `composer setup` Exit 0 in 215 s (install, key:generate, migrate, npm install, npm run build) → `php artisan migrate --seed --force` ohne Fehler (DemoSeeder DONE) → `php artisan serve --port=8002`: `/up` 200, Landingpage „ContractLens“, „Demo ansehen“ → Dashboard „Deine APIs“, Impact-Matrix mit Banner „Blockieren – 2 Breaking Changes betreffen 1 Consumer“ und den Zeilen aus 12.5. Server danach gestoppt. Der Probeordner liegt noch im Scratchpad. Löschen nur nach Rückfrage

**Gesamtprüfung 15.1**

| Nr.  | Prüfung                                                         | Ergebnis                                                                                                                                                                        |
| ---- | --------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| G-1  | `composer test` (Gate)                                          | grün: Pint passed, PHPStan 0 Fehler, PHPUnit 373 Tests, 364 passed, 9 skipped                                                                                                   |
| G-2  | `php artisan test --filter=DiffEngineFixtureTest`               | 39 passed                                                                                                                                                                       |
| G-3  | `npx vitest run`                                                | 5 Dateien, 37 Tests grün                                                                                                                                                        |
| G-4  | GitHub Actions                                                  | **offen** – noch kein Remote/Push (OP-3); lokal: E2E 3 passed (S-33)                                                                                                            |
| G-5  | Frischstart                                                     | Demo läuft (Probe oben, lokaler Klon, AB-14)                                                                                                                                    |
| G-6  | `git log --all --name-only` nach `.env`/`.env.e2e`              | keine Treffer                                                                                                                                                                   |
| G-7  | Suche nach HAR/Webhook/Teams in `app`, `routes`, `resources/js` | keine Treffer; `swagger` nur als Ablehnung im `SpecValidator`                                                                                                                   |
| G-8  | README-Hinweis `APP_DEBUG=false`                                | vorhanden (Abschnitt „Sicherheit“)                                                                                                                                              |
| G-9  | `SpecLoggingTest`                                               | grün                                                                                                                                                                            |
| G-10 | Traceability 17.4                                               | alle 66 Zeilen verweisen auf vorhandene Tests (Skriptprüfung), die Testsuite ist grün; offen sind nur die manuellen Nachweise an HP-7 (A-013, A-019, A-037, A-038, A-039 u. a.) |

**DoD 15.2**

| DoD   | Nachweis                                                                            | Datum / Befehl                                     | Stand                                |
| ----- | ----------------------------------------------------------------------------------- | -------------------------------------------------- | ------------------------------------ |
| DoD-1 | `ApiIsolationTest`, Kit-Auth-Tests, `LoginThrottleTest`                             | 2026-10-21, `composer test`                        | erfüllt                              |
| DoD-2 | `SpecParserTest`, `SpecValidatorTest`, `UploadVersionTest`; E2E Punkt 4 („Zeile 4“) | 2026-10-21, `composer test`, `npx playwright test` | erfüllt                              |
| DoD-3 | G-2                                                                                 | 2026-10-21                                         | erfüllt                              |
| DoD-4 | `AnalyzeVersionJobTest`, `CompareVersionsJobTest`, HP-4-Probe                       | 2026-10-21                                         | erfüllt                              |
| DoD-5 | E2E Punkt 9, `docs/screenshots/impact-matrix.png`                                   | 2026-10-21                                         | erfüllt                              |
| DoD-6 | `CiCheckTest` (13 passed), `curl`-Protokoll in O-02 (`verdict=block`)               | 2026-10-21                                         | erfüllt                              |
| DoD-7 | lokal `npx playwright test --project=chromium` 3 passed; GitHub Actions             | 2026-10-21                                         | **teilweise** – CI-Lauf offen (OP-3) |
| DoD-8 | G-5                                                                                 | 2026-10-21                                         | erfüllt (lokaler Klon, AB-14)        |
| DoD-9 | README nach 15.4 (S-36); Video                                                      | 2026-10-21                                         | **teilweise** – Video offen (OP-10)  |

## Haltepunkt HP-8 – 2026-10-21 13:29

Erledigte Schritte: S-36, S-37 (bis auf Tag und Push)
Prüfergebnisse: G-1 bis G-10 wie oben; G-4 offen
Abweichungen vom Playbook: AB-14 (neu)
Offene Punkte / Fragen an dich: OP-1, OP-3 (Push + CI, danach G-4/DoD-7), OP-4, OP-5 (Entscheidung), OP-6, OP-7, OP-8 (Lizenz), OP-9, OP-10 (Video), Checkliste S-35/HP-7; Demo mit Stoppuhr proben (3–5 min)
Was du jetzt tun sollst: HP-7 und HP-8 freigeben. Den Tag `v0.1.0` (`git tag -a v0.1.0 -m "ContractLens v0.1.0"`) setze ich erst nach deiner Freigabe; den Push machst du (F-10). Den Probeordner lösche ich nur auf deine Rückfrage

### F-12 – 2026-11-06: große APIs performant (OP-5)

- Messung zuerst: `tests/Support/LargeSpecGenerator.php` (synthetische Spec, 2 000 Operationen, 635 KB, 18 000 Fingerprints; Ablage in `tests/Fixtures/generated/`, gitignored) und `tests/Feature/Consumers/TreePerformanceTest.php` (Gruppe `performance`; Zahlen mit `CONTRACTLENS_PERF_REPORT=1`)
- Befund: Teuer war vor allem das Laden des Fingerprint-JSON (2,7 MB) aus MariaDB und der Neuaufbau des Baums bei jedem Request (in `consumers.edit` doppelt), dazu 2 000 Wurzeln als Prop
- Server: `ApiTreeService` baut je Version einen kompakten Index (Teile `tree` und `search`, Kleinschreib-Suchtexte) und legt ihn im Cache ab (`contractlens.tree.cache_store`, Standard `file`; ein Datenbank-Cache war wegen der Größe langsamer als der Neuaufbau). Schlüssel: `Fingerprints::FORMAT`, `INDEX_REVISION`, Version, `spec_hash`, `updated_at`. `latestParsedHead()` lädt die Version ohne JSON; `AnalyzeVersionJob` wärmt den Index nach dem Parsen vor (`rescue`, Fehler brechen die Analyse nicht ab)
- `GET apis.tree`: `offset`/`limit` (Standard 200, max. 500) für Wurzeln und Kinder; Antwort zusätzlich `next`, `has_more`, `total` (rückwärtskompatibel); `consumers.edit` liefert nur die erste Wurzelseite
- Client: `usage-tree.tsx` mit „Mehr laden“ je Ebene (Button im Baum, per Tab erreichbar, Fokus auf den ersten neuen Eintrag, Live-Region, `aria-setsize` = Gesamtzahl), Logik in `lib/tree-paging.ts` (Vitest); Props von `UsageTree`/`UsageSearch` unverändert, optional `rootsHasMore`
- Messwerte (lokal, Rechner parallel stark ausgelastet, daher Spannen; Median aus 5):

| Messung (2 000 Operationen)    | vorher                | nachher                               |
| ------------------------------ | --------------------- | ------------------------------------- |
| `GET consumers.edit`           | 2,5–5,1 s             | 0,2–0,4 s (ohne Index im Cache 1,8 s) |
| Props `consumers.edit`         | 280 KB, 2 000 Wurzeln | 29 KB, 200 Wurzeln                    |
| `GET apis.tree` Wurzeln        | 2,4 s                 | 0,15 s                                |
| `GET apis.tree` Kinder / Suche | 1,2 s / 1,2 s         | 0,26 s / 0,18 s                       |
| Service `search` / `children`  | 2,8 s / 1,8 s         | 0,15 s / 0,15 s                       |

- Tests: `ApiTreePagingTest` (Grenzen, letzte Seite, leer, ungültige Parameter, Suche, Cache je Version/Format/Neu-Normalisierung, Fremdzugriff 404, Rate-Limit), `tree-paging.test.ts`

## Offene Punkte

- [x] OP-9 (S-36, erledigt): CI-Badge im README: `OWNER/REPO` durch dein GitHub-Repository ersetzen, sobald es existiert (gehört zu OP-3); Links im README auf GitHub ansehen (Sichtprüfung)
- [x] OP-8 (S-36, erledigt: MIT): Lizenz festlegen (README „Lizenz“; `composer.json` enthält den Kit-Standard MIT)
- [ ] OP-10 (S-36/DoD-9): Video nach `docs/video-script.md` aufnehmen (Mensch)
- [ ] OP-7 (HP-6/O-06): Ollama installieren, ein lokales Modell wählen und laden (F-09, U-07), Datenschutzcheck; dann `OLLAMA_MODEL` in `.env` setzen, `CONTRACTLENS_AI_DRIVER=ollama`, `php artisan config:clear`, einen Migrationshinweis anfordern und Ergebnis (gültig oder Fallback) und Laufzeit protokollieren (Mensch)
- [ ] OP-6 (O-03): Snapshot `tests/Fixtures/changelog/demo.md` von Hand prüfen und das heruntergeladene Demo-Changelog in einem Markdown-Viewer ansehen (Mensch, Sichtprüfung)
- [x] OP-5 (S-30, U-06, erledigt mit F-12 am 2026-11-06, siehe unten): Bei 2 000 Operationen lädt `consumers/edit` lokal in 1,8 s (Antwort) bzw. 2,8 s (DOM) statt < 1 s. Vorschlag zur Freigabe: Wurzelknoten nicht als Prop, sondern wie die Kinder per Endpunkt nachladen und die erste Ebene ab z. B. 200 Operationen nur über die Suche anbieten, oder einen Index der Locations je Version cachen.

- [ ] OP-4 (HP-2): alle 39 `expected.json` von Hand prüfen (Mensch, FACT Ü5)
- [x] OP-3 (HP-1, erledigt): GitHub-Repository anlegen, Remote setzen, pushen und CI-Lauf prüfen (Mensch, F-10)
- [ ] OP-1 (S-00): `upload_max_filesize` in der scoop-php.ini auf mindestens `4M` setzen (Mensch, Regel 12)
- [x] OP-2 (S-00): Docker Desktop gestartet (vom Agenten per Start der App am 2026-10-21)

## Abweichungen

- AB-1 (S-01): Projektwurzel liegt in einem OneDrive-Ordner statt in `C:\dev\contractlens` (E-01) – vom Menschen im Auftrag vorgegeben. Empfehlung aus E-01: OneDrive-Synchronisierung für diesen Ordner pausieren.
- AB-2 (S-00): MariaDB-Port 3307 statt 3306 (Port belegt) – freigegeben am 2026-10-21.
- AB-3 (alle HP): Haltepunkte werden laut Anweisung des Menschen nicht als Stopp behandelt, sondern als Bericht protokolliert – freigegeben am 2026-10-21.
- AB-4 (S-04): Das Kit liefert `.github/workflows/tests.yml` (SQLite, `composer setup`). Er würde nach der MariaDB-Umstellung immer scheitern und doppelt laufen. Ersetzt durch `ci.yml` (gleicher Zweck, Regel 1.6).
- AB-5 (S-15): Das Kit aktiviert `Features::emailVerification()` und `User implements MustVerifyEmail`. E-04 legt fest, dass die E-Mail-Verifizierung aus bleibt (kein Mailserver; E2E Registrierung → Dashboard). Umgesetzt durch Auskommentieren in `config/fortify.php` (nicht im Schritt genannt) und Entfernen von `MustVerifyEmail` in `app/Models/User.php`. Folge: 9 Kit-Tests zur Verifizierung werden per `skipUnlessFortifyHas` übersprungen.
- AB-6 (S-15): `consumer_usages.location_prefix` mit Kollation `utf8mb4_bin` statt `utf8mb4_unicode_ci`, weil Locations case-sensitiv sind (`/Orders` ≠ `/orders`, 8.5) und der Unique-Index sonst unterschiedliche Pfade als gleich ansähe.
- AB-7 (S-16): `vite.config.ts` (Kit) geändert: Formatter ignoriert Fixtures, Demo-Specs und die Playbook-Kopie, damit `npm run check` grün ist und die Dateien byte-genau bleiben.
- AB-8 (S-22): `config/filesystems.php` (Kit) geändert: `disks.local.serve = false`. Das Kit lieferte private Dateien über `/storage/{path}` aus (signierte URLs, auch PUT-Upload); 11.10 verlangt „kein Download-Link auf Rohdateien“.
- AB-9 (S-23): Kit-`DatabaseSeeder` ersetzt: ohne `WithoutModelEvents` (sonst fehlt der Slug) und ohne den Kit-Testnutzer `test@example.com`/`password` (E-39: keine Zugangsdaten im Repository).
- AB-10 (S-24): `vitest@4.1.11` statt Vitest 5.x (5.1/5.3), weil `vite-plus@0.3.0` (Kit) `vitest@4.1.11` als Peer festlegt. Außerdem `vite.config.ts` (Font-Plugin entfernt) und `resources/js/components/nav-main.tsx` (Gruppenlabel) geändert.
- AB-11 (S-27): Das Kit liefert keine Tabs-Komponente (10.4.4: „sonst Freigabe“). Statt eine neue shadcn-/Radix-Abhängigkeit zu installieren, gibt es eine eigene kleine ARIA-Tabs-Komponente `components/contractlens/tabs.tsx` (keine neue Abhängigkeit).
- AB-12 (O-07): Aufgabe 1 (zweiter axe-Durchlauf im dunklen Modus in `e2e/a11y.spec.ts`) setzt eine Datei aus S-33 voraus, die es bei O-07 noch nicht gibt. Der Durchlauf wird in S-33 gleich mit angelegt. Für O-07 hat der Agent die Kontraste vorab mit einem eigenen Browser-Skript (WCAG-Formel, Farben per Canvas nach sRGB) auf allen Seiten in beiden Modi gemessen.
- AB-13 (S-33): (a) Port 8001 ist lokal durch den Dev-Server eines anderen Projekts (Workcheck) belegt. `playwright.config.ts` nutzt deshalb `E2E_PORT` mit Standard `8001`; lokal läuft E2E auf 8011 (`.env.e2e` mit `APP_URL` :8011 und `DB_PORT=3307`), CI bleibt bei 8001. Mit 8001 hätte `reuseExistingServer` sonst den fremden Server benutzt. (b) `workers: 1`: `php artisan serve` beantwortet Anfragen nacheinander, parallele Browser liefen in Timeouts. (c) `npm init playwright` wurde mit `--quiet --lang=TypeScript --browser=chromium --no-browsers` ausgeführt, weil die Fragen nicht interaktiv beantwortbar sind; den Ordner `e2e` hat das Tool selbst gewählt (es gibt schon `tests/`), einen GitHub-Workflow legt es im Quiet-Modus nicht an; Chromium danach mit `npx playwright install chromium`. (d) „2 passed“ wird zu „3 passed“, weil a11y hell und dunkel getrennte Tests sind (O-07).
- AB-14 (S-37): Frischstart-Probe mit `git clone` des lokalen Repositorys statt von GitHub (noch kein Remote, OP-3) und im Scratchpad-Ordner des Agenten statt `C:\dev\contractlens-verify`. Die Probe nutzt dieselbe Docker-Datenbank wie die Entwicklung, deshalb meldet `migrate` „Nothing to migrate“; den Frischstart gegen eine leere Datenbank deckt `migrate:fresh` in E2E (S-33) ab.
