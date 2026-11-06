# Feature-Runde November 2026 – Discovery, Dossiers, Gate

Branch `features` (von `stabilisierung`). Quelle der Wahrheit ist der Code; Belege als Pfad:Zeile beziehen sich auf den Stand vor dieser Runde.

## 1. Bestätigter Ist-Zustand (Kurzfassung)

**Produktzweck (durch Code belegt):** API-Teams laden zwei Versionen einer OpenAPI-3.0/3.1-Spezifikation hoch. Eine deterministische Engine (12 Regeln, drei Schweregrade) findet brechende Änderungen; ein Nutzungsregister je Consumer (Baum aus Operationen und Feldern) entscheidet, wen eine Änderung trifft. Ergebnis: Impact-Matrix und Release-Urteil (freigeben/prüfen/blockieren), dazu CI-Endpunkt mit Token, Markdown-Changelog, Akzeptieren mit Begründung, optionaler KI-Migrationshinweis (Fake-Generator ohne Netzwerk, optional lokales Ollama).

**Architektur:** Laravel 13 (Controller → Services → framework-freie Domain `app/Domain/Spec` mit Parser, Normalizer, DiffEngine, Impact, Verdict), Datenbank-Queue (`AnalyzeVersionJob`, `CompareVersionsJob`, `GenerateMigrationNoteJob`), Inertia v3 + React 19 + TypeScript, Tailwind 4, i18n über `resources/js/i18n/de.ts`. MariaDB. Keine externen Dienste außer optional Ollama (lokal).

**Datenmodell:** `apis` (Besitzer `user_id`) → `api_versions`, `comparisons` → `changes`; `consumers` → `consumer_usages`; `ci_tokens` (nur sha256), `ai_notes`. Alle FKs mit Kaskade; Unique-Indizes u. a. auf (api_id,label), (api_id,spec_hash), (base,target), (consumer_id,location_prefix).

**Berechtigungen und Datenschutz:** Ein Rollenmodell gibt es nicht – jede API gehört genau einem Konto. `ApiPolicy` liefert Fremden 404, alle Kind-Routen über `scopeBindings`. Spezifikationen privat unter `storage/app/private`, Logs nur über eine Positivliste (`SpecLog`). Konto-Export und -Löschung vorhanden.

**Stärken, die erhalten bleiben:** Fixture-getestete Engine (39 Fälle), klare Domain-Trennung, Besitzer-Isolation, Polling mit Zeitlimit, Accessibility-Grundlagen (Baum mit Tastatur, Tabellen mit Caption/Scope, Live-Regionen).

**Bestätigte Lücken (Belege aus der Inventur):**

- Ein fehlgeschlagener Vergleich kann nicht erneut gestartet werden; der Unique-Index (base,target) verhindert eine Neuanlage (`AnalyzeVersionJob.php:122-128`, `comparisons/show.tsx:142-148`).
- Bricht der Worker während eines Vergleichs ab, bleibt dieser dauerhaft `running` (`docs/stabilisierung-2026-11.md`).
- Die Diff-Liste lässt sich nur nach Schweregrad und Consumer filtern (`comparisons/show.tsx:169-209`).
- Betroffene Consumer stehen als reiner Text, ohne Weg zur Nutzungspflege (`comparisons/show.tsx:319-321`).
- Ein Consumer ohne erfasste Nutzung verändert das Urteil (gar keine Consumer → blockieren; Consumer ohne Nutzung → prüfen) – ohne jeden Hinweis (`ComparisonVerdictService.php:61`, `apis/show.tsx:332`).
- Gespeicherte Nutzungspräfixe werden nicht gegen die aktuelle Version geprüft und können ins Leere zeigen (`ConsumerUsageService.php:22-36`).
- Nutzung lässt sich nur von Hand pflegen, auch bei sehr ähnlichen Consumern (`consumers/edit.tsx:141-155`).
- Changelog nur als Download (`ChangelogController.php:19-22`); keine Zusammenfassung je Consumer ohne KI-Opt-in.
- CI-Aufruf steht nur im README (`README.md:123-134`).
- Keine Seite erklärt die 12 Regeln, die Urteilslogik und Begriffe wie Consumer oder „potenziell breaking“.
- Leerzustand der Impact-Matrix verlinkt nur auf die API-Seite; das Consumer-Formular öffnet dort nicht (`impact.tsx:123-131`).
- Dashboard zeigt nur die Zahl der Breaking Changes, nicht wen sie treffen (`DashboardController.php:37`).

**Baseline vor dieser Runde:** siehe Abschlussbericht im Abschnitt „Tests“.

**Bewusste Projektentscheidungen (Playbook §2.3), die diese Runde nicht aufhebt:** kein Löschen einzelner APIs oder Versionen, kein Bearbeiten der API-Stammdaten, kein Vergleich beliebiger Versionspaare, keine Teams/Rollen, keine Benachrichtigungen, keine GitHub-App, kein Deployment. Hinweis: `docs/stabilisierung-2026-11.md` nannte Löschen/Bearbeiten als Kandidaten – das widerspricht dieser Entscheidung und ist dort korrigiert.

## 2. Kandidatenpool und Gate

Legende: **PASS** · **PASS+A** (mit Auflagen) · **ZURÜCK** (zurückstellen) · **AB** (ablehnen)

| #   | Kandidat                                                                          | Gate               | Begründung / Auflagen                                                                                                                                                   |
| --- | --------------------------------------------------------------------------------- | ------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| F1  | Fehlgeschlagenen Vergleich erneut starten                                         | PASS+A             | nur bei `failed`, `can:update`, atomarer Claim bleibt; Test gegen Doppellauf                                                                                            |
| F2  | Hängende Vergleiche bereinigen (Befehl + Scheduler)                               | PASS+A             | Schwelle deutlich über `retry_after` (15 min); setzt nur `pending`/`running`; danach greift F1                                                                          |
| F3  | Diff-Suche nach Pfad und Filter nach Regel                                        | PASS               | rein clientseitig, URL-teilbar wie der bestehende Filter, Vitest                                                                                                        |
| F4  | Betroffene Consumer als Links zur Nutzungspflege                                  | PASS               | nur Links, keine neue Logik                                                                                                                                             |
| F5  | Warnung „Consumer ohne Nutzung“                                                   | PASS               | Badge in der Tabelle, Hinweis an Urteil/Impact                                                                                                                          |
| F6  | Verwaiste Nutzungen erkennen und entfernen                                        | PASS+A             | Abgleich mit der Version, die der Baum zeigt; Unit-Test; Entfernen erst beim Speichern                                                                                  |
| F7  | Nutzung von anderem Consumer übernehmen                                           | PASS               | nur Formularzustand, gespeichert wird mit dem normalen Speichern (bestehende Validierung)                                                                               |
| F8  | Changelog-Vorschau mit Kopieren                                                   | PASS               | Text aus dem bestehenden, escapenden Renderer; nur wenn `features.changelog`                                                                                            |
| F9  | Kurzinfo je Consumer zum Kopieren (ohne KI)                                       | PASS               | clientseitig aus vorhandenen Props; keine Datenübertragung                                                                                                              |
| F10 | CI-Aufruf-Snippet in der App                                                      | PASS+A             | nur Platzhalter `$CONTRACTLENS_TOKEN`, niemals Klartext-Token in Props/Snippet                                                                                          |
| F11 | Seite „Regeln & Begriffe“                                                         | PASS               | statische Seite aus vorhandenen i18n-Texten, öffentlich lesbar, in Navigation verlinkt                                                                                  |
| F12 | Consumer direkt aus der Impact-Matrix anlegen                                     | PASS               | Query-Parameter öffnet Tab und Formular auf der API-Seite                                                                                                               |
| F13 | Dashboard zeigt betroffene Consumer                                               | PASS+A             | additive, nullable Spalte `affected_consumer_count`; wird bei jeder Urteilsberechnung gesetzt; alte Zeilen zeigen nichts statt falscher Zahl; Rollback = Spalte löschen |
| K14 | Akzeptanz-Zeitpunkt sichtbar, Erklärung bei leerem Diff                           | PASS (Feinschliff) | kleine Textergänzungen, nicht als eigene Funktion gezählt                                                                                                               |
| K15 | Mehrere Änderungen auf einmal akzeptieren                                         | ZURÜCK             | Gefahr, Änderungen ohne Einzelprüfung durchzuwinken; Nutzen bei typischer Diff-Größe gering                                                                             |
| K16 | Akzeptanzen in Folgevergleiche übernehmen                                         | ZURÜCK             | hebt Entscheidungen E-33/E-37 und den CI-Vertrag auf; braucht Produktentscheidung und Schema                                                                            |
| K17 | 13. Regel: Enum-Einengung im Request (U-05)                                       | ZURÜCK             | Engine-Änderung mit neuen Fixtures, eigene Runde                                                                                                                        |
| K18 | API/Version löschen, Stammdaten bearbeiten                                        | ZURÜCK             | Playbook §2.3 schließt es bewusst aus; nur mit deiner Entscheidung                                                                                                      |
| K19 | Beliebige Versionspaare vergleichen                                               | AB                 | Playbook §2.3; CI deckt „neue Datei gegen Basis“ ab                                                                                                                     |
| K20 | Teams, Benachrichtigungen, GitHub-App, HAR-Ableitung, externe `$ref`, Swagger 2.0 | AB                 | Playbook §2.3                                                                                                                                                           |

**Ergebnis:** 13 Kandidaten bestehen das Gate (F1–F13) und werden umgesetzt.

## 3. Dossiers der umgesetzten Funktionen

Gemeinsam für alle: Besitzer-Isolation über bestehende Policies, deutsche Texte in `de.ts`, Light/Dark über vorhandene Tokens, keine neue Abhängigkeit, keine externe Datenübertragung. Rücknahme jeweils per Revert des Commits ohne Datenverlust (F13: Migration ist additiv und rückrollbar).

### F1 – Vergleich erneut starten

- **Problem:** Nach einem Worker-Abbruch oder unerwarteten Fehler bleibt nur ein neuer Upload.
- **Umfang:** `POST apis/{api}/comparisons/{comparison}/retry` (`can:update`). Nur bei Status `failed`: Status → `pending`, Fehlermeldung leeren, Job dispatchen. Sonst 409-ähnliche Rückmeldung als Flash. Button im Fehler-Alert von Diff- und Impact-Seite.
- **States:** Button deaktiviert während des Requests; danach übernimmt das bestehende Polling (Laden/Erfolg/Fehler).
- **Tests:** Erfolg, nicht-`failed` wird abgelehnt, Fremde 404.

### F2 – Hängende Vergleiche bereinigen

- **Problem:** `running`/`pending` ohne lebenden Job blockiert das Urteil dauerhaft.
- **Umfang:** `php artisan contractlens:reap-stale {--minutes=15}` setzt ältere `pending`/`running`-Vergleiche auf `failed` mit verständlicher Meldung; stündlich im Scheduler. Ausgabe nur Anzahl, keine Inhalte.
- **Tests:** alt → failed, frisch → unverändert, `done` unverändert.

### F3 – Diff-Suche und Regelfilter

- **Problem:** In langen Listen findet man Pfad oder Regel nicht.
- **Umfang:** Suchfeld (Pfad, Teilstring, Groß/klein egal) und Auswahl der Regel; beides im URL-Query (`q`, `rule`), kombiniert mit Schweregrad- und Consumer-Filter. „Filter zurücksetzen“ im Leerzustand.
- **Tests:** Vitest für Parse/Serialisieren/Filtern.

### F4 – Betroffene Consumer verlinkt

- **Umfang:** Namen der betroffenen Consumer in der Diff-Ansicht verlinken auf `consumers.edit`.

### F5 – Consumer ohne Nutzung

- **Problem:** Ein Consumer ohne Nutzung macht aus „blockieren“ still „prüfen“.
- **Umfang:** Badge in der Consumer-Tabelle; Hinweis-Alert auf Diff- und Impact-Seite mit Link zur Nutzungspflege.
- **Tests:** Feature-Test der Prop `usage_count` bzw. `consumersWithoutUsage`.

### F6 – Verwaiste Nutzungen

- **Problem:** Präfixe zeigen nach einer Änderung ins Leere, ohne dass man es sieht.
- **Umfang:** Controller berechnet Präfixe ohne Treffer in den Fingerprints der Baum-Version; Edit-Seite listet sie mit „Entfernen“ (wirkt auf das Formular, gespeichert wird mit „Speichern“).
- **Tests:** Feature-Test mit entferntem Pfad.

### F7 – Nutzung übernehmen

- **Umfang:** Auswahl „Nutzung übernehmen von …“ (andere Consumer derselben API) ersetzt die Auswahl im Formular; Hinweis „noch nicht gespeichert“.
- **Tests:** Feature-Test der Prop; Speichern über bestehende Validierung.

### F8 – Changelog-Vorschau

- **Umfang:** Auf der Diff-Seite Bereich „Changelog“ (aufklappbar) mit dem Markdown aus `ChangelogRenderer` und Kopieren-Button; Text wird erst beim Aufklappen geladen (Inertia-Teilreload).
- **Tests:** Feature-Test der Prop, abgeschaltet → nicht vorhanden.

### F9 – Kurzinfo je Consumer

- **Umfang:** In der Impact-Matrix je Consumer „Kurzinfo kopieren“ – Markdown-Liste nur seiner offenen Änderungen (Schweregrad, Regel, Ort) mit Urteil, clientseitig.
- **Tests:** Vitest für den Textbaustein.

### F10 – CI-Snippet

- **Umfang:** Auf der API-Seite (wenn `features.ci`) und auf der Token-Seite ein kopierbarer `curl`-Aufruf mit echter URL und Slug, Token als `$CONTRACTLENS_TOKEN`.
- **Tests:** Feature-Test: Prop enthält URL, kein Token.

### F11 – Regeln & Begriffe

- **Umfang:** Seite `/regeln` mit Urteilslogik, Begriffen und den 12 Regeln (Code, Titel, Schweregrad, Satz); verlinkt aus Sidebar, Startseite und Diff-Ansicht (Regelcode → Anker).
- **Tests:** Feature-Test 200 für Gäste und Angemeldete.

### F12 – Consumer aus der Impact-Matrix anlegen

- **Umfang:** Leerzustand verlinkt auf `apis/{api}?consumer=new`; die API-Seite öffnet Consumer-Tab und Formular.

### F13 – Dashboard: betroffene Consumer

- **Umfang:** Spalte `comparisons.affected_consumer_count` (nullable, additiv) wird in `ComparisonVerdictService::refresh` gesetzt; Dashboard-Karte zeigt „trifft N Consumer“.
- **Tests:** Migration up/down, Wert nach Vergleich und nach Consumer-Änderung.

## 4. Organisation

Analyse, Gate und Review liefen über getrennte, nur lesende Agents (Inventur, Produkt/Workflow, unabhängiger Integrationsreview). Implementiert wurde **sequenziell durch einen schreibenden Owner**: Nahezu jede Funktion berührt dieselben zentralen Dateien (`routes/web.php`, `de.ts`, `comparisons/show.tsx`, `apis/show.tsx`), und alle Test-Suiten teilen sich die Datenbank `contractlens_test`. Parallel schreibende Agents hätten hier Konflikte und sich gegenseitig störende Testläufe erzeugt – genau das, was die Arbeitsregeln ausschließen.

## 5. Integrationsreview und Korrekturen

Ein unabhängiger, nur lesender Review-Agent hat den gesamten Diff geprüft (keine kritischen Befunde). Umgesetzt:

- **CI-Aufruf ließ Fehler grün durchlaufen:** Bei 401/404/422/429 fehlt `verdict`; `jq -e '.verdict != "block"'` war dann wahr. Jetzt `curl --fail-with-body` und `jq -e '.verdict == "pass" or .verdict == "review"'` – in der App und im README.
- **Kopierstatus für Screenreader:** Statusansage liegt jetzt außerhalb des Buttons (ein `aria-label` hätte sie überdeckt).
- **Ungültiger Regel-Filter aus der URL** wird verworfen (sonst „alle“ angezeigt, aber gefiltert).
- **Dashboard-Text** präzisiert („betroffen (breaking oder potenziell)“), **Regel-Seite** um den Fall „ohne Consumer, nur potenziell“ ergänzt, Docblock-Position korrigiert, `aria-controls` zeigt nicht mehr ins Leere.
- Aus dem Browser-Test: Nachberechnung der Consumer-Zahl für Alt-Vergleiche (schreibt nur diese Spalte – ein Bestandstest hatte gezeigt, dass ein komplettes Neubewerten das gespeicherte Urteil überschrieben hätte); 1-px-Scrollbalken im Tab-Balken entfernt.

**Bewusst nicht übernommen:** Der Review meldete, dass die API-Seite nicht mehr direkt beim fertigen Ergebnis öffnet. Diese Änderung stammt nicht aus dieser Runde, sondern lag bereits als fremde, nicht committete Änderung im Arbeitsverzeichnis (`resources/js/pages/apis/show.tsx`) und wurde unverändert übernommen. Entscheidung offen (siehe Abschnitt 8).

## 6. Tests

| Prüfung                  | Baseline (vor der Runde)                  | Ergebnis                                                   |
| ------------------------ | ----------------------------------------- | ---------------------------------------------------------- |
| PHPUnit                  | 384 Tests: 375 bestanden, 9 übersprungen¹ | 400 Tests: 391 bestanden, 9 übersprungen, 0 Fehler         |
| Pint, PHPStan            | grün, 0 Fehler                            | grün, 0 Fehler                                             |
| Vitest                   | 37                                        | 43 (+6: Filter, Kurzinfo)                                  |
| `tsc`, `vp check`, Build | grün                                      | grün                                                       |
| Playwright               | nicht auswertbar²                         | alle 4 mind. einmal grün, Einzelausfälle durch Zeitlimits³ |

¹ Ein Lauf meldete 1 Fehlschlag – verursacht durch eine parallel geänderte Fehlermeldung dieser Runde, kein Bestandsfehler.
² Docker Desktop stürzte während des ersten Laufs ab; danach blockierte ein verwaister Testserver aus einer abgebrochenen Sitzung Port 8011.
³ Letzter Gesamtlauf: 3 von 4 grün (Hauptablauf inkl. neuem Schritt „Suche und Regelfilter“, Screenshots, axe hell); axe dunkel scheiterte an derselben Upload-Wartezeit und war im Lauf davor grün.

Neue Tests: `tests/Feature/Features/FeatureRoundTest.php` (16 Fälle: Retry inkl. Fremdzugriff, Reaper inkl. Zeitplan, lazy Changelog, Feature-Schalter, verwaiste Präfixe, CI-URL ohne Token, öffentliche Regel-Seite, Consumer-Zahl inkl. Nachberechnung und Migration up/down), `resources/js/lib/change-filter.test.ts` (+3), `resources/js/lib/consumer-brief.test.ts` (3).

Browser (lokal, hell/dunkel, 375 px und Desktop): Dashboard-Zahl, CI-Snippet, Suche per URL, Changelog-Vorschau, verlinkte Consumer, Regel-Anker, Nutzung übernehmen, Kurzinfo-Buttons, `?consumer=new` mit Fokus im Formular – Konsole ohne Fehler.

## 7. So testen andere Personen ContractLens

1. `docker compose up -d --wait`, dann `php artisan migrate --seed` und `composer run dev` (oder `php artisan serve` + `php artisan queue:work --tries=1 --timeout=120`). Für die Demo `CONTRACTLENS_DEMO_LOGIN=true` in `.env`.
2. Startseite → **Regeln & Begriffe** lesen → **Demo ansehen**.
3. **Dashboard:** Karte „Order Service“ zeigt Urteil, offene Breaking Changes und betroffene Consumer.
4. **API-Seite → Letzter Vergleich → Vergleich öffnen:** Urteil mit Erklärung; Suche „price“ eingeben, Regel „R11“ wählen, Link teilen (Filter steht in der URL); **Changelog-Vorschau** öffnen und kopieren; eine Änderung aufklappen → „Regel … erklärt“ und Consumer-Link.
5. **Impact-Matrix:** „Kurzinfo“ je Consumer kopieren; optional KI-Opt-in auf der API-Seite aktivieren und „Migrationshinweis“ anfordern (Kennzeichnung „regelbasierte Standardtexte“).
6. **Consumer bearbeiten:** „Nutzung übernehmen von …“, im Baum ändern, speichern, „Zur Impact-Matrix“ – das Urteil passt sich an. Einen Consumer ohne Nutzung anlegen → Hinweis auf Diff- und Impact-Seite.
7. **Eigene API:** „API anlegen“ → beim Hochladen „Text einfügen“ → „Beispiel v1 einfügen“, danach v2 – der Vergleich startet automatisch.
8. **CI:** Einstellungen → CI-Tokens → Token erzeugen; der angezeigte Aufruf enthält URL und Slug, das Token nur als `$CONTRACTLENS_TOKEN`.
9. **Fehlerfall:** Queue-Worker stoppen, Version hochladen → Hinweis nach Zeitlimit; `php artisan contractlens:reap-stale --minutes=5` (nach 5 Minuten) setzt den Vergleich auf „fehlgeschlagen“ → **Erneut starten**.

## 8. Offene Produktentscheidungen

- **Start-Tab der API-Seite:** direkt beim fertigen Ergebnis öffnen (Stand nach der Stabilisierung) oder immer bei „Versionen“ (aktuelle, fremde Änderung)?
- **Zurückgestellt:** Mehrfach-Akzeptieren (K15), Akzeptanzen in Folgevergleiche übernehmen (K16, hebt E-33/E-37 auf), 13. Regel für Enum-Einengung (K17), Löschen/Bearbeiten von APIs und Versionen (K18, Playbook §2.3).
- **Scheduler:** Der Reaper läuft nur, wenn `php artisan schedule:work` (lokal) bzw. ein Cron für `schedule:run` aktiv ist; ohne ihn bleibt der manuelle Befehl.
