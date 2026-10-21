# PROGRESS – ContractLens

Playbook-Stand: 21.10.2026 · Aktueller Schritt: S-03 · Letzter Haltepunkt: –

## Schrittstatus
| Schritt | Status | Beginn | Ende | Commit | Bemerkung |
|---|---|---|---|---|---|
| S-00 | done | 2026-10-21 06:20 | 06:25 | – | Abweichungen gemeldet (Docker aus, Port 3306 belegt, upload_max_filesize 2M) |
| S-01 | done | 2026-10-21 06:28 | 06:45 | 530e525 | |
| S-02 | done | 2026-10-21 06:50 | 07:05 | b6f83ba | Port 3307 (AB-2) |
| S-03 | done | 2026-10-21 07:05 | 07:20 | 93972c9 | |
| S-04 | done | 2026-10-21 07:20 | 07:25 | ff06602 | HP-1-Bericht geschrieben; Push offen (F-10) |
| S-05 | done | 2026-10-21 07:25 | 07:45 | (dieser Commit) | |

Status-Werte: todo · in_progress · done · blocked · skipped(nur mit Freigabe)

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
- `upload_max_filesize post_max_size` → `2M 8M` (**Abweichung**: verlangt ≥ 4M; Änderung durch den Menschen in `C:\Users\roger\scoop\apps\php\current\cli\php.ini`)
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

### S-02 – 2026-10-21 07:05
- `docker compose up -d --wait` → Container `contractlens-mariadb` Healthy (Compose liest `${DB_PASSWORD}` aus `.env`, kein `docker/.env.compose` nötig)
- `docker compose ps` → `Up (healthy)`, `127.0.0.1:3307->3306/tcp`
- `SHOW DATABASES` → contractlens, contractlens_e2e, contractlens_test (Init-Skript-Annahme [NV] bestätigt)
- `php artisan migrate` → 5 Kit-Migrationen DONE; `migrate:status` → 5× Ran
- `php artisan db:show` → MariaDB 11.8.9, Verbindung mariadb, Port 3307 ([NV] Befehl existiert)
- `config/database.php` mariadb: charset utf8mb4, collation utf8mb4_unicode_ci
- `.env.example` enthält keine Passwörter (DB_PASSWORD= / DB_ROOT_PASSWORD= leer)
- `php artisan test` → 40 passed (noch SQLite)

### S-03 – 2026-10-21 07:20
- `composer require symfony/yaml:^8.1` → `composer show symfony/yaml`: versions * v8.1.9
- `php artisan lang:publish` → [NV]-Befehl vorhanden, `lang/en/*` veröffentlicht; `lang/de/{validation,auth,passwords,pagination,spec}.php` angelegt
- `.env`/`.env.example`: `APP_LOCALE=de`, `APP_FALLBACK_LOCALE=en`, `QUEUE_CONNECTION=database` (Kit-Standard), `CONTRACTLENS_DEMO_LOGIN=false`, `CONTRACTLENS_AI_DRIVER=fake`; zusätzlich `APP_NAME=ContractLens` (Anzeigename statt „Laravel“)
- `config/app.php` → `timezone` = `UTC` (6.4.5 erfüllt)
- `phpunit.xml` → `DB_CONNECTION=mariadb`, `DB_DATABASE=contractlens_test` (force), SQLite-Einträge entfernt; `tests/TestCase.php` mit E-52-Sicherung
- `php artisan test --filter=ConfigTest` → 4 passed
- `composer test` → Pint passed, PHPStan 0 Fehler, PHPUnit 44 passed (143 assertions) gegen MariaDB `contractlens_test`
- `composer run dev` (U-09) → Ausgabe zeigt `[server] php artisan serve`, `[queue] php artisan queue:listen --tries=1 --timeout=0`, `[vite] npm run dev`; Server „running on http://127.0.0.1:8000“, Vite+ v0.3.0. Nach 25 s beendet.
  - Vorfall: Beim Aufräumen hat der Agent versehentlich den Prozessbaum eines anderen Projekts (`Desktop\claude\Workcheck`, `composer run dev` seit 16.10.) beendet. Dem Menschen gemeldet.

### S-04 – 2026-10-21 07:25
- `.gitignore` ergänzt: `.env.*` mit Ausnahmen `!.env.example`, `!.env.e2e.example`; `docker/.env.compose`, `/playwright-report`, `/test-results`, `/blob-report`
- `storage/app/private/.gitignore` → `*` und `!.gitignore` (Kit, passt)
- `git check-ignore -v .env` → `.gitignore:15:.env	.env`
- `git check-ignore -v .env.e2e` → `.gitignore:45:.env.*	.env.e2e`
- `git status --short` → keine `.env`-Datei
- `.github/workflows/ci.yml` nach 12.7 angelegt; Kit-Workflow `tests.yml` entfernt (AB-4)

### S-05 – 2026-10-21 07:45
- Rot-Lauf vor der Implementierung: `php artisan test --filter="LocationTest|FingerprintsTest"` → 26 Tests, 25 errors + 1 failure, Meldung „Class "App\Domain\Spec\Model\Location" not found“ u. ä.
- Grün: `php artisan test --filter="LocationTest|FingerprintsTest"` → 26 passed (51 assertions); `LocationTest` 20 Fälle, `FingerprintsTest` 6 Fälle
- `composer test` → Pint OK, PHPStan 0 Fehler, 70 passed
- `grep -rlF 'Illuminate\' app/Domain` → keine Treffer
- Festlegung des Agenten (zur Prüfung an HP-2/HP-3): `Fingerprint::toLine` schreibt bei `type = null` die Art (`operation` bzw. `response` bei Responses ohne Inhalt), passend zum Beispiel `GET /orders/{}: operation` aus 8.4.2; `, required` entfällt nur bei `operation`.
- Festlegung: `Location::normalizeInput` akzeptiert als Abschnitt `param`, `param.<in>`, `param.<in>.<name>`, `request…`, `response`, `response.<status>…` (virtuelle Gruppen aus 10.4.7 eingeschlossen).

## Haltepunkt HP-1 – 2026-10-21 07:25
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

## Offene Punkte
- [ ] OP-3 (HP-1): GitHub-Repository anlegen, Remote setzen, pushen und CI-Lauf prüfen (Mensch, F-10)
- [ ] OP-1 (S-00): `upload_max_filesize` in der scoop-php.ini auf mindestens `4M` setzen (Mensch, Regel 12)
- [x] OP-2 (S-00): Docker Desktop gestartet (vom Agenten per Start der App am 2026-10-21)

## Abweichungen
- AB-1 (S-01): Projektwurzel ist `C:\Users\roger\OneDrive\Desktop\Pratikum\Testprojekt\ContractLens` statt `C:\dev\contractlens` (E-01) – vom Menschen im Auftrag vorgegeben. Empfehlung aus E-01: OneDrive-Synchronisierung für diesen Ordner pausieren.
- AB-2 (S-00): MariaDB-Port 3307 statt 3306 (Port belegt) – freigegeben am 2026-10-21.
- AB-3 (alle HP): Haltepunkte werden laut Anweisung des Menschen nicht als Stopp behandelt, sondern als Bericht protokolliert – freigegeben am 2026-10-21.
- AB-4 (S-04): Das Kit liefert `.github/workflows/tests.yml` (SQLite, `composer setup`). Er würde nach der MariaDB-Umstellung immer scheitern und doppelt laufen. Ersetzt durch `ci.yml` (gleicher Zweck, Regel 1.6).
