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

| Element                      | Trigger                                       | Ablauf                                                                                       | Dauer/Easing                             | Mobil                                                | Reduced Motion        | Zweck                                   |
| ---------------------------- | --------------------------------------------- | -------------------------------------------------------------------------------------------- | ---------------------------------------- | ---------------------------------------------------- | --------------------- | --------------------------------------- |
| Hero-Mockup                  | Load, einmalig                                | v1 → v2 erscheinen; drei Diff-Zeilen gestaffelt; Impact-Zellen markieren; Urteil blendet ein | ~1,8 s gesamt, je 300–400 ms, `ease-out` | identisch, kleineres Mockup                          | statischer Endzustand | zeigt den gesamten Ablauf in 2 Sekunden |
| Workflow-Mockup              | Scroll (IntersectionObserver auf Textschritt) | aktiver Schritt wechselt; Mockup-Ebenen blenden über `opacity`, aktiver Text hervorgehoben   | 300 ms `ease-out`                        | kein Sticky, je Schritt eigenes Mockup im Endzustand | Wechsel ohne Übergang | erklärt, wie aus Spec ein Urteil wird   |
| Schritt-Navigation (Desktop) | Klick/Tastatur auf Schrittnummer              | springt zum Schritt (Anker)                                                                  | nativ                                    | –                                                    | `scroll-behavior` aus | Steuerung ohne Scroll                   |
| Abschnitts-Reveal            | Scroll, einmalig                              | `opacity` 0→1, `translateY` 12px→0                                                           | 500 ms `ease-out`                        | identisch                                            | sofort sichtbar       | ruhige Leseführung                      |
| Buttons/Links                | Hover/Fokus                                   | Farbe, Fokusring                                                                             | 150 ms                                   | –                                                    | ohne Übergang         | Rückmeldung                             |
