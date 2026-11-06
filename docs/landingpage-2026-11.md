# Landingpage und visuelle DNA – November 2026

Branch `landingpage` (von `features`). Quelle der Wahrheit ist der Code; jede Aussage auf der Seite ist unten belegt.

## 1. Ausgangslage (Audit)

- Hero nur Text, kein Produktbild über dem Falz; Screenshot ganz unten, nur hell, auf 375 px unlesbar, ohne Maße (Layout-Shift).
- Drei generische Icon-Karten; Changelog, Akzeptieren, KI-Hinweis und Datenschutz-Eigenschaften fehlen, obwohl im Code vorhanden.
- Kein Footer, kein Abschluss-CTA, Header-`nav` ohne Label, Seitentitel nur „Willkommen“.
- Logo und Favicon sind noch das Laravel-Starter-Kit-Logo.
- Designsystem: Systemschrift (keine Web-Fonts), Indigo als Primärfarbe, Severity-Tokens für hell/dunkel, `tw-animate-css` eingebunden, globale Reduced-Motion-Regel.

## 2. Leitidee

**„Eine Änderung, ein Weg“** – dieselbe Änderung aus der echten Demo (Order Service v1 → v2) wandert sichtbar durch den Kernablauf: Spezifikation → Diff-Zeile mit Regel und Schweregrad → Impact-Zelle beim betroffenen Consumer → Release-Urteil. Wiederkehrende Motive sind nur die echten UI-Bausteine: Diff-Zeile (Monospace-Pfad + `SeverityBadge`), Impact-Zelle, Urteils-Banner.

- **Farbe:** neutrale Flächen, Indigo nur für Aktionen und Fokus; Rot/Amber/Grün ausschließlich mit Bedeutung (Severity-Tokens), immer mit Icon + Text.
- **Oberflächen:** `rounded-xl` Panels mit `border` und sehr leichtem Schatten, Mockup-Fenster mit Titelleiste.
- **Mockups:** aus den echten Komponenten (`SeverityBadge`, `severityMeta`, `verdictMeta`) und echten Demo-Daten gebaut, keine Bilder.
- **Light/Dark:** ausschließlich über Tokens; kein separates Bild je Modus nötig.
- **Mobil:** gleiche Inhalte gestapelt, keine Sticky-Effekte, Mockups vereinfacht.

## 3. Abschnittsentscheidungen

| Abschnitt                         | Entscheidung                | Begründung                                                                                        |
| --------------------------------- | --------------------------- | ------------------------------------------------------------------------------------------------- |
| Header                            | verfeinern                  | `nav` mit Label, Link „Regeln & Begriffe“, Anmelden/Registrieren bzw. Dashboard                   |
| Hero                              | ersetzen                    | belegbare Value Proposition + animiertes Produkt-Mockup statt reinem Text                         |
| „So funktioniert es“ + Screenshot | zusammenführen und ersetzen | vier reale Schritte mit einem Mockup, das sich weiterentwickelt (Desktop sticky, mobil gestapelt) |
| Drei Icon-Karten                  | ersetzen                    | „Was am Ende vorliegt“: echte UI-Ausschnitte (Changelog, Akzeptieren, CI-Aufruf, KI-Hinweis)      |
| – (neu)                           | ergänzen                    | „Vertrauen und Grenzen“: nur im Code belegte Eigenschaften + ehrliche Grenzen                     |
| – (neu)                           | ergänzen                    | ruhiger Abschluss-CTA + Footer                                                                    |

## 4. Belege für jede Aussage

| Aussage                                   | Beleg                                                                |
| ----------------------------------------- | -------------------------------------------------------------------- |
| OpenAPI 3.0/3.1, JSON/YAML                | `app/Domain/Spec/Validation/SpecValidator.php`, README „Funktionen“  |
| 12 Regeln, drei Schweregrade, Fixtures    | `app/Domain/Spec/Diff/Rules/*`, `tests/Fixtures/specs`               |
| Nutzung je Consumer → Impact              | `ImpactCalculator`, `consumers/edit.tsx`                             |
| Urteil freigeben/prüfen/blockieren        | `VerdictCalculator`                                                  |
| CI-Endpunkt mit Token, JSON-Urteil        | `routes/api.php`, `CiCheckController`                                |
| Markdown-Changelog                        | `ChangelogController` (Schalter `features.changelog`)                |
| Akzeptieren mit Begründung                | `ChangeAcceptanceController`                                         |
| KI-Hinweis Opt-in, Standard ohne Netzwerk | `config/contractlens.php` (`ai.driver=fake`), `MigrationNoteService` |
| Spezifikationen privat gespeichert        | `SpecUploadService` (`storage/app/private`)                          |
| Logs ohne Inhalte aus Spezifikationen     | `SpecLog` (Positivliste)                                             |
| CI-Tokens nur als Hash                    | `CiToken` (sha256)                                                   |
| Fremde Daten nicht sichtbar               | `ApiPolicy` (404)                                                    |
| Konto-Export und -Löschung                | `routes/settings.php`                                                |
| keine Web-Fonts, keine CDNs               | `resources/css/app.css` (`--font-sans` System), `app.blade.php`      |
| Grenzen                                   | README „Grenzen“                                                     |

Nicht verwendet: Kundenlogos, Testimonials, Kennzahlen über Nutzer, Aussagen zu Hosting oder Rechtskonformität.

## 5. Motion-Spezifikation

Technik: keine neue Abhängigkeit. `tw-animate-css` (bereits eingebunden) für Einblendungen, ein `useInView`-Hook (IntersectionObserver, einmalig), CSS-Transitions auf `opacity`/`transform`. Versteckte Startzustände nur unter `motion-safe:` – bei Reduced Motion ist alles sofort im Endzustand. Kein Dauer-Loop, kein `will-change`.

| Element                      | Trigger                                       | Ablauf                                                                                        | Dauer/Easing                             | Mobil                                                | Reduced Motion        | Zweck                                   |
| ---------------------------- | --------------------------------------------- | --------------------------------------------------------------------------------------------- | ---------------------------------------- | ---------------------------------------------------- | --------------------- | --------------------------------------- |
| Hero-Mockup                  | Load, einmalig                                | v1 → v2 erscheinen; drei Diff-Zeilen gestaffelt; Impact-Zellen markieren; Urteil blendet ein  | ~1,8 s gesamt, je 300–400 ms, `ease-out` | identisch, kleineres Mockup                          | statischer Endzustand | zeigt den gesamten Ablauf in 2 Sekunden |
| Workflow-Mockup              | Scroll (IntersectionObserver auf Textschritt) | aktiver Schritt wechselt; Mockup-Ebenen blenden über `opacity`, aktiver Schritt mit Randlinie | 300 ms `ease-out`                        | kein Sticky, je Schritt eigenes Mockup im Endzustand | Wechsel ohne Übergang | erklärt, wie aus Spec ein Urteil wird   |
| Schritt-Navigation (Desktop) | Klick/Tastatur auf Schrittnummer              | springt zum Schritt (Anker)                                                                   | nativ                                    | –                                                    | `scroll-behavior` aus | Steuerung ohne Scroll                   |
| Abschnitts-Reveal            | Scroll, einmalig                              | `opacity` 0→1, `translateY` 12px→0                                                            | 500 ms `ease-out`                        | identisch                                            | sofort sichtbar       | ruhige Leseführung                      |
| Buttons/Links                | Hover/Fokus                                   | Farbe, Fokusring                                                                              | 150 ms                                   | –                                                    | ohne Übergang         | Rückmeldung                             |

## 6. Umsetzung

**Neu:** `resources/js/components/landing/` (`demo.ts` mit den echten Demo-Ergebnissen, `parts.tsx` mit `Enter`, `Reveal`, `MockupWindow`, `DiffRow`, `ImpactCell`, `VerdictLine`, `DoneStep`; `hero-mockup.tsx`, `workflow.tsx`, `outcomes.tsx`, `trust.tsx`), `resources/js/hooks/use-in-view.ts`, eigene Bildmarke (`app-logo-icon.tsx`, `favicon.svg`/`.ico`, `apple-touch-icon.png`).
**Geändert:** `pages/welcome.tsx` (neu aufgebaut), `i18n/de.ts` (Block `pages.welcome`), `routes/web.php` (Landingpage erhält alle vier Modulschalter und zeigt nur aktive Module).

Bewusst **ohne neue Abhängigkeit**: `tw-animate-css` (bereits eingebunden) für die Intro-Sequenz, IntersectionObserver für Reveals und den aktiven Ablauf-Schritt, CSS-Transitions auf `opacity`/`transform`. Startzustände nur unter `motion-safe:`; bei Reduced Motion ist alles sofort sichtbar. `motion` (≥ 5–43 KB) und GSAP (keine OSI-Lizenz) wurden geprüft und verworfen, weil kein Bedarf an Springs, Layout- oder Exit-Animationen besteht.

## 7. Unabhängiger Review der Landingpage – Befunde und Behebung

| Befund                                                                            | Behebung                                                                |
| --------------------------------------------------------------------------------- | ----------------------------------------------------------------------- |
| Inaktive Ablauf-Schritte mit `opacity` abgeblendet → Kontrast 1,8:1 (axe serious) | kein Abblenden mehr; aktiver Schritt über Randlinie und gefüllte Ziffer |
| „Consumer-Namen werden nie verarbeitet“ zu weit                                   | „gehen nie an ein Sprachmodell“ (`MigrationNoteInput`)                  |
| „gespeichert wird dabei nichts“ (CI) ungenau – `last_used_at` wird geschrieben    | „die Spezifikation wird dabei nicht gespeichert“ (`CiCheckService`)     |
| Demo-Text versprach Sprung zum Vergleich, Ziel ist das Dashboard                  | Text korrigiert                                                         |
| „Kostenlos“ ohne Beleg                                                            | „Konto anlegen“                                                         |
| `favicon.ico`/Touch-Icon noch Laravel-Logo                                        | aus der Bildmarke neu erzeugt                                           |
| Impact-Zellen nannten Schweregrad nicht für Screenreader                          | „Breaking für Mobile-App“                                               |
| horizontal scrollende Code-Blöcke ohne Namen in der Tab-Reihenfolge               | `role="region"` mit Namen                                               |
| doppelte Komponente `StepDone`/`DoneStep`                                         | zusammengeführt                                                         |

Vom Review bestätigt: Demo-Daten = Engine-Fixture, Impact-Zuordnung = `ImpactCalculator`, CI-Felder = JSON-Schema, curl-Aufruf = Route, keine externen Requests, genau ein `h1`, Skip-Link zuerst, `inert` auf verdeckten Ebenen, kein Überlauf bei 320–1440 px, keine Konsolenfehler.

## 8. Übertragung auf die interne Anwendung (Transfermatrix)

Übertragen wird die Designlogik, nicht das Marketing-Layout: Arbeitsoberflächen bleiben dicht.

| Bereich                                  | Zustand vorher                                                            | übertragenes Prinzip                                  | Umfang                                                                                                                             | Risiko  |
| ---------------------------------------- | ------------------------------------------------------------------------- | ----------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------- | ------- |
| Seitencontainer (7 App-Seiten, Settings) | 5× wörtlich kopiert, Diff/Impact ohne Maximalbreite, Settings `px-4 py-6` | gleiche Breite wie Landingpage (`max-w-6xl`)          | Utility `page-container`                                                                                                           | niedrig |
| Seitenköpfe                              | `text-2xl` ohne Tracking, `items-start` vs. `items-center`                | Typografie der Landingpage                            | `page-header`, `page-title`; `Heading` nutzt `page-title`                                                                          | niedrig |
| Panels                                   | `rounded-lg border` mit p-3/p-4, Card `rounded-xl`                        | eine Fläche: `rounded-xl border bg-card`              | Utility `panel` (Diff-Liste, API-Seite, Dashboard, Regeln, CI-Snippet, Impact mobil, Migrationshinweis), EmptyState, VerdictBanner | niedrig |
| Formularfelder                           | 6 Varianten nativer `select`/`textarea`, Fokusring 2 px                   | Optik und Fokus von `ui/input`                        | Utility `native-field`                                                                                                             | niedrig |
| Auth-Seiten                              | Starter-Kit-Logo, ohne Fläche                                             | Bildmarke, Panel, Lichtverlauf des Hero               | `auth-simple-layout.tsx`                                                                                                           | niedrig |
| Bildmarke                                | Laravel-Logo                                                              | eigene Linsen-Marke in Primärfarbe                    | Sidebar, Auth, Favicon                                                                                                             | niedrig |
| Severity/Urteil                          | bereits Icon + Text + Farbe                                               | unverändert, auch auf der Landingpage wiederverwendet | –                                                                                                                                  | –       |

Bewusst **nicht** übertragen: Sticky-Storytelling, Reveals und Intro-Animationen (Arbeitsoberflächen sollen nicht verzögern), große Typo-Skala, Lichtverläufe in der App.

## 9. Offene Entscheidungen und Risiken

- **Gemeinsamer Datenbestand mit parallelen Sitzungen:** Die lokale Entwicklungs-DB enthält unter dem Demo-Konto zusätzlich die Test-API „Review Test API“ (aus einer früheren Prüfung). `php artisan migrate:fresh --seed` setzt alle lokalen Daten zurück.
- **Wackelige Tests (bestehend, nicht durch diese Runde):** `SpecLoggingTest::test_marker_never_in_logs_or_failed_jobs` scheitert gelegentlich im Gesamtlauf (einzeln grün); der Playwright-Hauptablauf ist auf langsamen Maschinen zeitkritisch.
- **SSR:** In `config/inertia.php` aktiv, es wird aber kein SSR-Bundle gebaut. Würde SSR genutzt, wären `Reveal`-Inhalte bis zur Hydration unsichtbar; dann `Reveal` auf eine Klasse umstellen, die erst nach dem Mount gesetzt wird.
- **Demo-Login** bleibt bewusst auf `local`/`e2e` beschränkt; ohne Demo ist „Konto anlegen“ der primäre CTA.

## 10. Testanleitung für andere Personen

1. `docker compose up -d --wait`, dann `php artisan migrate --seed` und `npm run build`.
2. `php artisan serve` und in einem zweiten Terminal `php artisan queue:work --tries=1 --timeout=120` (oder `composer run dev`).
3. Startseite öffnen: Hero-Animation einmalig, Ablauf scrollen (Desktop: rechtes Mockup wechselt mit dem Schritt; Mobil: Mockup je Schritt).
4. Mit `CONTRACTLENS_DEMO_LOGIN=true` „Demo ansehen“ – sonst „Konto anlegen“ und beim Hochladen „Beispiel v1/v2 einfügen“.
5. Prüfen: hell/dunkel (Einstellungen → Darstellung), Betriebssystem auf „Bewegung reduzieren“, Tastatur (Tab beginnt mit „Zum Inhalt springen“).
6. Automatisch: `composer test`, `npx vitest run`, `npx tsc --noEmit`, `npx vp check`, `npx playwright test --project=chromium` (braucht `.env.e2e`).

## 11. Testergebnisse (Abschluss, Branch `landingpage`)

| Prüfung                                                                                                            | Baseline (`features`)                     | Abschluss                                      |
| ------------------------------------------------------------------------------------------------------------------ | ----------------------------------------- | ---------------------------------------------- |
| PHPUnit (`composer test`, inkl. Pint und PHPStan)                                                                  | 390 bestanden, 1 wackelig, 9 übersprungen | 391 bestanden, 0 Fehler, 9 übersprungen        |
| Vitest                                                                                                             | 43                                        | 43                                             |
| `tsc --noEmit`                                                                                                     | grün                                      | grün                                           |
| `vp check` (Format + Lint)                                                                                         | –                                         | grün                                           |
| Build                                                                                                              | grün                                      | grün (Landingpage-Chunk ≈ 37 KB, gzip ≈ 10 KB) |
| Playwright (Hauptablauf, axe hell/dunkel, Screenshots)                                                             | 3 von 4 (Hauptablauf über 30-s-Budget)    | 4 von 4 (Hauptablauf mit 90-s-Budget)          |
| axe Landingpage (hell/dunkel × mit/ohne Reduced Motion)                                                            | –                                         | 0 serious/critical                             |
| axe App-Seiten (Login, Dashboard, API, Upload, Diff, Impact, Consumer, Einstellungen, Tokens, Regeln; hell/dunkel) | –                                         | 0 serious/critical                             |
| Horizontaler Überlauf 320–1920 px                                                                                  | Landingpage ok                            | Landingpage und App ok                         |
| Konsolenfehler                                                                                                     | –                                         | keine                                          |
