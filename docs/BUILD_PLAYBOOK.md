# ContractLens – Build-Playbook für agentische Umsetzung

<a id="toc"></a>
## Inhaltsverzeichnis

- [0. Dokumentkopf](#k0)
- [1. Betriebsanleitung für den ausführenden Agenten (zuerst lesen)](#k1)
- [2. Projektüberblick](#k2)
- [3. Anforderungskatalog](#k3)
- [4. Entscheidungsprotokoll](#k4)
- [5. Technische Grundlagen](#k5)
- [6. Architektur](#k6)
- [7. Datenmodell](#k7)
- [8. Fachlogik-Spezifikation](#k8) – [Location-Grammatik](#k8-4-1) · [Regeln R01–R12](#k8-6) · [Urteil](#k8-7) · [Impact](#k8-8)
- [9. Schnittstellen](#k9)
- [10. Oberfläche](#k10)
- [11. Sicherheit](#k11)
- [12. Teststrategie](#k12)
- [13. Schrittplan S-00 bis S-37](#k13)
- [14. Optionale Schritte O-01 bis O-07](#k14)
- [15. Abschluss und Abnahme](#k15)
- [16. Risiken und Gegenmaßnahmen](#k16)
- [17. Anhang (Glossar, Konventionen, Befehle, Traceability, Lernteil)](#k17)

---

<a id="k0"></a>
## 0. Dokumentkopf

| Feld | Inhalt |
|---|---|
| Zweck | Verbindliche, schrittweise Bauanleitung für einen KI-Codierassistenten (und dich), um das MVP von ContractLens plus die freigegebenen Zusatzfunktionen zu bauen. Das Dokument enthält Spezifikationen, Befehle, Testfälle und Abnahmekriterien, **keinen** Anwendungscode (nur kurze Schnipsel, wo ein Detail sonst missverständlich wäre). |
| Stand | 21.10.2026 |
| Projekt | ContractLens – Breaking-Change-Radar für OpenAPI-Schnittstellen mit Consumer-Impact (Bestätigung: Antwort A, siehe [F-01](#k4-2)) |
| Verbindliche Quelle für den Funktionsumfang | `Projektideen/01_ContractLens.md` (im Folgenden „Ideendatei“, Abschnitte §1–§18) |
| Gemeinsame Grundlagen | `Projektideen/00_Uebersicht.md` (im Folgenden „Übersicht“, Kapitel Ü1–Ü5) |
| Gelesene Dateien | `00_Uebersicht.md`, `01_ContractLens.md` (vollständig). `02_…` bis `10_…` sind vorhanden. Per Suche geprüft: Sie enthalten keine Vorgaben für ContractLens; nur `02_AccessGrid.md` erwähnt ContractLens in einem Vergleich. Zur Prüfung der Umgebung zusätzlich gelesen: `jobportal/composer.json`, `jobportal/serve.bat`, `jobportal/queue.bat`. Der Ordner `ContractLens/` ist leer. |
| Externe Quellen | Offizielle Dokumentation, abgerufen am **21.10.2026**. Liste mit Links in [5.7](#k5-7). |
| Lokale Umgebung (gemessen am 21.10.2026) | Windows 10 Home 10.0.19045; PHP 8.5.11 (scoop, `C:\Users\roger\scoop\shims\php.exe`) mit `pdo_mysql`, `mbstring`, `intl`, `fileinfo`, `zip`, `openssl`, `curl`; zusätzlich Herd-PHP 8.4 unter `%USERPROFILE%\.config\herd\bin\php84`; Composer 2.10.3; Node 22.19.0; npm 9.8.1; Docker 29.8.1 (Daemon lief zum Messzeitpunkt **nicht**); Git 2.51.1; Laravel-Installer **nicht** installiert. |

<a id="k0-1"></a>
### 0.1 Kennzeichnungen

| Marke | Bedeutung |
|---|---|
| **FACT** | belegt durch die Ideendatei (mit §-Nummer), die Übersicht (Ü-Nummer) oder eine offizielle Quelle (Link in [5.7](#k5-7), Abruf 21.10.2026) |
| **INFERENCE** | Schlussfolgerung mit Begründung, nicht direkt belegt |
| **ENTSCHEIDUNG E-nn** | im Playbook getroffene Festlegung mit Alternative und Grund ([4.1](#k4-1)) |
| **FRAGE F-nn** | Multiple-Choice-Frage an dich, mit Antwort oder offen ([4.2](#k4-2)) |
| **UNKNOWN U-nn** | nicht bestimmbar, mit Angabe, was fehlt ([4.3](#k4-3)) |
| **OPTIONAL RECOMMENDATION** | Empfehlung außerhalb des Pflichtumfangs, ohne Pflicht zur Umsetzung |
| **[V]** | Befehl/Einstellung gegen offizielle Doku verifiziert (Quelle in [5.7](#k5-7)) |
| **[NV]** | **nicht verifiziert – vor Ausführung prüfen** (Prüfschritt steht dabei) |

<a id="k0-2"></a>
### 0.2 Gültigkeit der Befehle und Aktualität

- Alle Versionsangaben gelten für den 21.10.2026. Bibliotheken ändern sich. Deshalb beginnt jede Etappe mit einem Versionsabgleich ([S-00](#s-00), [S-01](#s-01)).
- Befehle sind für **Windows PowerShell 5.1** geschrieben. Ausnahmen (z. B. GitHub-Actions-YAML, bash in CI) sind markiert. In PowerShell 5.1 gibt es kein `&&`. Mehrere Befehle stehen deshalb in eigenen Zeilen.
- Weicht die aktuelle Dokumentation von diesem Playbook ab, gilt die Regel in [1.6](#k1-6): Der Agent hält an und berichtet. Er „repariert“ das Playbook nicht stillschweigend.
- Das Playbook verspricht **keine** vollautomatische Umsetzung. An den Haltepunkten ([1.3](#k1-3)) entscheidet oder prüft ein Mensch.

---

<a id="k1"></a>
## 1. Betriebsanleitung für den ausführenden Agenten (zuerst lesen)

<a id="k1-1"></a>
### 1.1 Rolle und Auftrag

Du bist der ausführende Codierassistent. Dein Auftrag: ContractLens gemäß diesem Dokument bauen, **nichts darüber hinaus**.
- Du arbeitest die Schritte in [13](#k13) und die freigegebenen Schritte in [14](#k14) ab.
- Du lädst pro Schritt nur diesen Schritt und die darin verlinkten Abschnitte (Glossar [17.1](#k17-1), Konventionen [6.4](#k6-4), Datenmodell [7](#k7), Regelkatalog [8.6](#k8-6) usw.).
- Funktionen aus „Spätere Version“ (Ideendatei §6, Liste in [2.3](#k2-3)) baust du nicht, auch nicht teilweise.

<a id="k1-2"></a>
### 1.2 Arbeitsregeln (verbindlich)

1. **Reihenfolge:** Schritte strikt in der Reihenfolge von [13.0](#k13-0) bearbeiten, einen nach dem anderen. Keine Schritte überspringen und keine zusammenlegen.
2. **Vorbedingungen prüfen:** Vor jedem Schritt die Liste „Voraussetzungen“ prüfen. Ist eine nicht erfüllt, stoppen und berichten.
3. **Test-first**, wo der Schritt es verlangt (vor allem [S-05](#s-05) bis [S-14](#s-14)): erst die Tests schreiben, Rot bestätigen, dann implementieren, Grün bestätigen.
4. **Nur genannte Dateien ändern.** Jeder Schritt listet seine Dateien. Musst du eine weitere Datei ändern, ist das eine Abweichung. Halte an und frage ([1.6](#k1-6)). Ausgenommen sind automatisch erzeugte Dateien (`composer.lock`, `package-lock.json`, Wayfinder-Ausgaben, `bootstrap/cache/*`).
5. **Keine neuen Abhängigkeiten** außer den freigegebenen in [5.3](#k5-3). Jede andere Abhängigkeit braucht eine ausdrückliche Freigabe von mir.
6. **Keine Geheimnisse einchecken.** Verboten in Git: `.env`, `.env.e2e`, `.env.backup`, Schlüssel, Tokens, Passwörter, Datenbank-Dumps, hochgeladene Spezifikationen aus `storage/app/private`. Vor jedem Commit `git status --short` prüfen. Taucht eine dieser Dateien auf, stoppen.
7. **Prüfbefehle ausführen:** Nach jedem Schritt alle Befehle aus „Befehle“ und „Tests“ ausführen und die Ergebnisse in `PROGRESS.md` protokollieren ([1.4](#k1-4)). Ein Abnahmekriterium gilt erst als erfüllt, wenn der Prüfbefehl das **angegebene** Ergebnis liefert.
8. **Fehlschlag:** Ursache analysieren und im Scope des Schritts beheben. Nach **drei** erfolglosen Versuchen für dasselbe Kriterium stoppen und einen Bericht schreiben: Fehlerbild, Versuche, Hypothese, Vorschlag ([1.5](#k1-5)).
9. **Commits:** ein Commit pro abgeschlossenem Schritt, Format nach [6.4.6](#k6-4-6). Nie mit roten Tests committen. Ausnahme ist der bewusst rote Commit in [S-06](#s-06), markiert mit `test(red):`. Zwischen S-06 und S-13 läuft der Fixture-Test im nicht-strikten Modus: Fälle noch nicht implementierter Regeln sind `incomplete`, nicht rot. Erst ab S-13 ist der strikte Modus Pflicht (Details in [S-06](#s-06)).
10. **Keine Funktionen ergänzen,** auch keine „naheliegenden“ (z. B. API löschen, Versionen löschen, Mail-Benachrichtigung, Teams).
11. **Logging:** nie Spezifikationsinhalte, Tokens, Passwörter oder `.env`-Werte ausgeben, weder in Logs noch in Kommentaren oder Testausgaben ([11.9](#k11)).
12. **Eigene Umgebung respektieren:** Keine globalen Systemeinstellungen ändern (z. B. Registry, Defender, globale PHP-Konfiguration). Ausnahme: Die Schritte nennen es ausdrücklich, und ich habe zugestimmt.
13. **Haltepunkte** ([1.3](#k1-3)): Dort anhalten, den Bericht nach Vorlage schreiben und auf meine Freigabe warten.

<a id="k1-3"></a>
### 1.3 Haltepunkte

| HP | nach | Was ich (der Mensch) prüfe oder entscheide | Freigabe-Formulierung |
|---|---|---|---|
| HP-1 | [S-04](#s-04) | Projekt startet, MariaDB läuft, CI-Lauf auf GitHub grün, keine Geheimnisse im Repo. Ich lege das GitHub-Repository an und gebe den Push frei ([F-10](#k4-2)). | „HP-1 frei“ |
| HP-2 | [S-06](#s-06) | **Ich prüfe jede `expected.json` der 36 Regel-Fixtures von Hand** (FACT, Ü5 „Die Fixtures schreibst du selbst … du prüfst jede erwartete Ausgabe“). Testlauf ist rot. | „HP-2 frei“ oder Korrekturliste |
| HP-3 | [S-14](#s-14) | Alle Regel-Tests grün? Wenn nach dem Zeitbudget von Tag 3 weniger als 8 von 12 grün sind: Kürzung auf diese 8 Regeln (FACT, Ü5) – meine Entscheidung. | „HP-3 frei“ / „HP-3 kürzen auf R…“ |
| HP-4 | [S-23](#s-23) | Backend-Feature-Tests grün, Upload → Analyse → Vergleich per Queue funktioniert lokal mit laufendem Worker, Isolation getestet. | „HP-4 frei“ |
| HP-5 | [S-32](#s-32) | Oberfläche manuell angesehen. **Ich entscheide, welche optionalen Schritte O-01 bis O-07 gebaut werden** ([F-08](#k4-2)). | „HP-5 frei, optional: O-…“ |
| HP-6 | vor [O-06](#o-06) | Nur wenn O-06 (Ollama) gewünscht: Freigabe für lokales Modell, Modellname, Datenschutzcheck. | „HP-6 frei, Modell …“ |
| HP-7 | [S-35](#s-35) | Manuelle Prüfungen (Tastatur, Dark Mode, 375 px, Konsole) von mir abgehakt. | „HP-7 frei“ |
| HP-8 | [S-37](#s-37) | Definition of Done vollständig, Demo geprobt, Release-Tag freigegeben. | „HP-8 frei“ |

**Berichtsvorlage am Haltepunkt** (in `PROGRESS.md` und als Antwort an mich):

```
## Haltepunkt HP-n – <Datum, Uhrzeit>
Erledigte Schritte: S-xx … S-yy
Prüfergebnisse: <Befehl> → <Ergebnis> (je Zeile)
Abweichungen vom Playbook: <keine | Liste mit Begründung>
Offene Punkte / Fragen an dich: <Liste, als Multiple Choice wo möglich>
Was du jetzt prüfen sollst: <konkrete Liste>
```

<a id="k1-4"></a>
### 1.4 Fortschrittsprotokoll `PROGRESS.md`

Liegt im Projektwurzelverzeichnis, wird in [S-01](#s-01) angelegt und mit eingecheckt (es enthält keine Geheimnisse).

```markdown
# PROGRESS – ContractLens

Playbook-Stand: 21.10.2026 · Aktueller Schritt: S-07 · Letzter Haltepunkt: HP-2 (frei am 2026-10-23)

## Schrittstatus
| Schritt | Status | Beginn | Ende | Commit | Bemerkung |
|---|---|---|---|---|---|
| S-00 | done | 2026-10-22 09:00 | 09:20 | – | Docker gestartet |
| S-01 | done | … | … | a1b2c3d | |
| S-07 | in_progress | … | | | |

Status-Werte: todo · in_progress · done · blocked · skipped(nur mit Freigabe)

## Prüfprotokoll
### S-07 – 2026-10-23 10:42
- `php artisan test --filter=SpecParserTest` → OK (9 tests, 21 assertions)
- `composer test` → OK

## Offene Punkte
- [ ] OP-1 (S-03): `php artisan dev` startet keinen Queue-Worker – Hinweis an Mensch

## Abweichungen
- AB-1 (S-01): Starter-Kit-Seite heißt `settings/security.tsx` statt … – freigegeben am …
```

<a id="k1-5"></a>
### 1.5 Fehlerbehandlung (allgemein)

1. Fehlermeldung vollständig lesen. Bei Testfehlern den ersten fehlschlagenden Test isoliert ausführen (`php artisan test --filter=<Name>`).
2. Die Ursache einer von vier Kategorien zuordnen:
   - (a) eigener Code
   - (b) Umgebung (Docker aus, PHP-Extension fehlt, Port belegt)
   - (c) Abweichung der Doku oder Version
   - (d) Unklarheit im Playbook
3. Bei (a): beheben. Bei (b): beheben, wenn es ohne Systemeingriff möglich ist, sonst Bericht. Bei (c) und (d): **sofort** anhalten ([1.6](#k1-6)).
4. Die Rückfallmöglichkeit steht je Schritt unter „Fehlerbehandlung“. Allgemein gilt: `git stash` oder `git restore .` auf den letzten grünen Commit, dann neu ansetzen.
5. Nach drei Fehlversuchen: `PROGRESS.md` mit Status `blocked` aktualisieren und einen Bericht nach der Vorlage in [1.3](#k1-3) schreiben.

<a id="k1-6"></a>
### 1.6 Umgang mit Unklarheit und Doku-Abweichungen

- **Unklarheit:** Nicht raten. Eine Frage stellen, möglichst als Multiple Choice mit Empfehlung. Bis zur Antwort am selben Schritt nicht weiterarbeiten. Andere Schritte darfst du nur beginnen, wenn sie laut [13.0](#k13-0) nicht davon abhängen. Im Zweifel nicht.
- **Doku-Abweichung** (Befehl unbekannt, Datei heißt anders, Option entfernt):
  1. Offizielle Doku erneut prüfen (Link aus [5.7](#k5-7)).
  2. Abweichung mit Link und Datum in `PROGRESS.md` unter „Abweichungen“ eintragen.
  3. Gleichwertige Alternative vorschlagen.
  4. Auf Freigabe warten. Ausnahme: Es geht nur um einen umbenannten Dateipfad bei gleichem Zweck (z. B. Starter-Kit-Seite). Dann eintragen und weitermachen.
- **[NV]-Befehle:** Vor der Ausführung den genannten Prüfschritt ausführen (z. B. `--help`). Das Ergebnis protokollieren.

---

<a id="k2"></a>
## 2. Projektüberblick

> **Lernteil:** *Was:* eine Web-App, die zwei OpenAPI-Versionen vergleicht und anzeigt, **wen** eine Änderung trifft. *Warum:* Diff-Listen allein helfen kaum, weil die meisten Änderungen niemanden betreffen (FACT §3). *Alternative:* reines Diff-Werkzeug wie oasdiff (FACT §4). *Interviewfrage:* „Was unterscheidet Ihr Werkzeug von oasdiff?“ Antwort: das Nutzungsregister je Consumer und die daraus berechnete Impact-Matrix mit Release-Urteil.

<a id="k2-1"></a>
### 2.1 Ziel und Nutzer

- **Ziel** (FACT §2, §3): Zwei Versionen einer OpenAPI-Spezifikation vergleichen, brechende Änderungen nach festen Regeln klassifizieren, betroffene Consumer ermitteln und ein Release-Urteil liefern: freigeben/prüfen/blockieren, technisch `pass`/`review`/`block`.
- **Nutzer** (FACT §3): Backend-Teams mit mehreren Clients, API-Owner, QA. Im MVP gibt es nur die Rolle „Besitzer“ (FACT §12).
- **Portfolio-Ziel** (FACT §4, Ü5): belegter TDD-Nachweis durch eine Fixture-Suite, ein deterministischer Kern und eine gut erklärbare Architektur.

<a id="k2-2"></a>
### 2.2 Umfang

**MVP (Pflicht, FACT §6 „Unverzichtbar“):**
1. Upload und Einfügen von OpenAPI 3.0/3.1 (JSON/YAML) mit verständlicher Validierung
2. Normalisierung inklusive interner `$ref` mit Zyklenschutz
3. Diff-Engine mit 12 Regeln und drei Schweregraden
4. Consumer anlegen, Nutzung per Baum wählen
5. Impact-Berechnung und Release-Urteil
6. Diff-Ansicht mit Filter nach Schweregrad und Consumer
7. Login und Besitzer-Isolation

Dazu kommt alles, was für den Betrieb des MVP nötig ist (Seiten §7, Sicherheit §12, Tests §13, Demo-Seeder §14 Tag 9, Doku §14 Tag 10). Konto-Export und -Löschung kommen aus der Seitenliste §7 („Einstellungen“) und Ü2 („Sicherheits-Basis“).

**Optionale Zusätze** (FACT §6 „Sinnvolle Zusatzfunktionen“ und §15 „Streichbar“; Umsetzung erst nach Freigabe an HP-5, siehe [14](#k14)):

| ID | Zusatz | Quelle |
|---|---|---|
| O-01 + O-02 | CI-Tokens und CI-Endpunkt `POST /api/ci/{api}/check` | §6, §9, §12 |
| O-03 | Changelog-Export (Markdown) | §6 |
| O-04 | Änderungen „akzeptieren“ mit Begründung | §6 |
| O-05 + O-06 | KI-Migrationshinweis: Fake als Standard, Ollama optional | §6, §11; deine Antwort F-04 |
| O-07 | Dark-Mode-Feinschliff (Kontrastprüfung beider Modi) | §8, §15 |

<a id="k2-3"></a>
### 2.3 Ausschlüsse (nicht bauen)

FACT §6 „Spätere Version“ und Ü5 „Bewusst weglassen“:
- Nutzungsregister aus HAR-Dateien oder Access-Logs ableiten
- externe `$ref`-Dateien (werden mit einer Fehlermeldung abgelehnt)
- Swagger 2.0 (wird mit einer Fehlermeldung abgelehnt)
- Teams, Workspaces und weitere Rollen
- Benachrichtigung per Mail oder Webhook
- GitHub-App für Pull Requests

Dazu kommen ein Admin-Bereich (FACT §7) und ein Online-Deployment (deine Antwort F-03: nur lokal plus Video).

Ebenfalls nicht im Umfang (ENTSCHEIDUNG, Begründung in [4.1](#k4-1)):
- OpenAPI 3.2 (wird abgelehnt)
- Löschen einzelner APIs oder Versionen
- Bearbeiten von API-Stammdaten
- Vergleich beliebiger Versionspaare: Verglichen wird automatisch mit der Vorversion, über das CI optional mit einer neuen Datei.

<a id="k2-4"></a>
### 2.4 Definition of Done (FACT §16) mit Schritten

| # | Kriterium (Ideendatei §16) | Schritte | Nachweis |
|---|---|---|---|
| DoD-1 | Registrierung und Login funktionieren, fremde APIs sind nicht abrufbar (Test vorhanden) | S-01, S-16, S-22 | `ApiIsolationTest`, `LoginThrottleTest`, Starter-Kit-Auth-Tests grün |
| DoD-2 | OpenAPI 3.0 und 3.1 (JSON und YAML) werden eingelesen; ungültige Dateien zeigen verständliche Fehler | S-07, S-08, S-10, S-18, S-28 | `SpecParserTest`, `SpecValidatorTest`, `UploadVersionTest`, E2E-Schritt „ungültige Datei“ |
| DoD-3 | Alle 12 Regeln haben Fixture-Tests, die grün sind | S-06, S-11–S-13 | `DiffEngineFixtureTest` (36 + 3 Fälle) grün |
| DoD-4 | Vergleich läuft über die Queue; Status ist im UI sichtbar; Fehlschläge landen sichtbar im UI und in `failed_jobs` | S-18, S-19, S-27 | `AnalyzeVersionJobTest`, `CompareVersionsJobTest`, manuelle Prüfung HP-4 |
| DoD-5 | Impact-Matrix zeigt für die Demo-Daten korrekt den betroffenen Consumer | S-14, S-23, S-31, S-33 | `DemoSeederTest`, E2E `main-flow.spec.ts` |
| DoD-6 | CI-Endpunkt liefert JSON-Urteil (falls nicht gestrichen) | O-01, O-02 | `CiCheckTest` |
| DoD-7 | Playwright-Hauptablauf grün; CI (GitHub Actions) grün | S-33, S-34 | Actions-Lauf mit Jobs `tests` und `e2e` grün |
| DoD-8 | `composer setup` + `npm run build` + `php artisan migrate --seed` startet die Demo lokal | S-23, S-37 | Protokoll des Frischstarts in [S-37](#s-37) |
| DoD-9 | README mit Installation, Regeln, Grenzen, Screenshots; Video 3–5 min | S-36, S-37 | README-Checkliste [15.4](#k15-4), Video-Datei vorhanden (Mensch) |

---

<a id="k3"></a>
## 3. Anforderungskatalog

Kategorien: **MVP**, **Zusatz** (optional, [14](#k14)), **Aus** (ausgeschlossen). Die Abnahmekriterien verweisen auf Tests aus [12](#k12). Die Zuordnung zu Schritten steht in der Traceability-Matrix [17.4](#k17-4).

<a id="k3-1"></a>
### 3.1 Funktionale Anforderungen

| ID | Anforderung | Quelle | Kat. | Abnahmekriterium |
|---|---|---|---|---|
| A-001 | Spezifikation als Datei hochladen (Drag & Drop oder Dateiauswahl), `.json/.yaml/.yml` | §5, §6, §7, §12 | MVP | `UploadVersionTest::test_valid_yaml_file_creates_pending_version` und `…json…` grün |
| A-002 | Spezifikation als Text einfügen | §5, §6, §7 | MVP | `UploadVersionTest::test_pasted_text_is_stored_as_yaml_or_json` grün |
| A-003 | OpenAPI 3.0.x und 3.1.x werden akzeptiert, andere Versionen abgelehnt | §6, §16 | MVP | `SpecValidatorTest` V02/V03 grün; Fixture `r05/c` (3.1) läuft |
| A-004 | Verständliche Validierungsfehler mit Pfad (`paths./orders.get.responses`) bzw. Zeilenangabe bei Syntaxfehlern | §6, §7, §8 | MVP | `UploadVersionTest::test_invalid_yaml_shows_line_number` grün; Fehlertexte aus [8.3](#k8-3) |
| A-005 | Interne `$ref` auflösen, Zyklen erkennen, Tiefenlimit | §6, §12 | MVP | `RefResolverTest` (7 Fälle aus [8.4.5](#k8-4-5)) grün |
| A-006 | `allOf` mergen, `oneOf`/`anyOf` als „unbekannt“ | §14 Tag 2 | MVP | `NormalizerTest::test_allof_is_merged`, `…oneof_is_unknown` grün |
| A-007 | Pfade mit normalisierten Platzhaltern vergleichen | §15 | MVP | `PathNormalizerTest` (6 Fälle) und Fixture `r01/c` grün |
| A-008 | Diff-Engine mit 12 Regeln, je Regel eine Klasse mit `apply(Fingerprints $old, Fingerprints $new): Change[]` | §6, §9 | MVP | `DiffEngineFixtureTest` 36 Regel-Fälle grün |
| A-009 | Drei Schweregrade: breaking, potenziell breaking, kompatibel | §6 | MVP | Fixtures `r05/b` (compatible), `r11/a` (potential), `r01/a` (breaking) grün |
| A-010 | Release-Urteil pass/review/block | §2, §5, §9 | MVP | `VerdictCalculatorTest` V-1 bis V-8 grün |
| A-011 | API anlegen (Name, Beschreibung) | §5, §7 | MVP | `CreateApiTest` grün |
| A-012 | Consumer anlegen, bearbeiten, löschen (Name, Kontaktnotiz) | §5, §7, §14 Tag 6 | MVP | `ConsumerTest` grün |
| A-013 | Nutzung per Baum auswählen (Operation → Request/Response-Felder), Suche, Taste `/` | §5, §7, §8 | MVP | `ApiTreeTest` grün; E2E-Schritt „Baum“; HP-7 Tastaturprüfung |
| A-014 | Impact-Berechnung per Präfixabgleich | §6, §13 | MVP | `ImpactCalculatorTest` I-1 bis I-8 grün |
| A-015 | Impact-Matrix Consumer × Änderungen | §7 | MVP | E2E: Matrix zeigt „Mobile-App“ als betroffen |
| A-016 | Diff-Ansicht mit Urteil, gruppierter Liste, Filter nach Schweregrad und Consumer, Vorher/Nachher | §6, §7 | MVP | `ComparisonPageTest` (Props) grün; E2E-Filter |
| A-017 | Registrierung und Login (Session, „angemeldet bleiben“) | §7, §12 | MVP | Starter-Kit-Tests `tests/Feature/Auth/*` grün |
| A-018 | Eigene APIs nur für Besitzer sichtbar | §6, §12 | MVP | `ApiIsolationTest` (alle Routen → 404 für Fremde) grün |
| A-019 | Analyse und Vergleich über die Queue; Status-Polling im UI | §5, §9, §16 | MVP | `AnalyzeVersionJobTest`, `CompareVersionsJobTest` grün; Polling sichtbar (HP-4) |
| A-020 | Fehlschläge sichtbar im UI und in `failed_jobs` | §16 | MVP | `AnalyzeVersionJobTest::test_invalid_spec_marks_failed_and_lands_in_failed_jobs` grün |
| A-021 | Versions-Zeitleiste mit Urteils-Badges, Stepper „hochgeladen → geparst → verglichen“ | §5, §7, §8 | MVP | `ApiShowTest` (Props) grün; HP-5 Sichtprüfung |
| A-022 | Dashboard: Karte je API mit letzter Version, Urteil, offenen Breaking Changes; Empty State | §5, §7 | MVP | `DashboardTest` grün |
| A-023 | Landingpage mit Problem-Satz, 3 Feature-Cards, Screenshot, „Demo ansehen“/Demo-Login | §7 | MVP | `DemoLoginTest` grün; HP-5 Sichtprüfung |
| A-024 | Einstellungen: Konto exportieren (JSON) und löschen | §7, §12, Ü2 | MVP | `AccountExportTest`, `AccountDeletionTest` grün |
| A-025 | Doppelte Uploads verhindern (`(api_id, spec_hash)` eindeutig) | §10 | MVP | `UploadVersionTest::test_duplicate_spec_is_rejected` grün |
| A-026 | Hinweis im UI, wenn ein Job länger als 30 s wartet (Worker läuft nicht?) | §14 Tag 4 | MVP | `ApiShowTest::test_worker_hint_after_30_seconds` grün |
| A-027 | Demo-Seeder mit Beispiel-API (Order Service v1/v2, Web-Shop, Mobile-App) | §5, §14 Tag 9 | MVP | `DemoSeederTest` grün |

<a id="k3-2"></a>
### 3.2 UI/UX-Anforderungen (FACT §8, Ü2 UI-Grundsätze)

| ID | Anforderung | Quelle | Kat. | Abnahmekriterium |
|---|---|---|---|---|
| A-030 | Layout: linke Sidebar (APIs, Einstellungen), Inhalt max. 1200 px, Diff/Matrix volle Breite, Breadcrumb „API › Version › Vergleich“ | §8 | MVP | HP-5 Sichtprüfung nach Checkliste [10.1](#k10-1) |
| A-031 | Neutrales Grau, Akzent Indigo; Schweregrade Rot/Amber/Grün **immer mit Icon und Text** | §8, Ü2 | MVP | Komponente `SeverityBadge` rendert Icon + Text (Vitest/E2E), axe ohne „color-contrast“-Verstoß |
| A-032 | Systemschrift, Monospace für Pfade/Feldnamen, keine Web-Fonts/Fremdanfragen | §8, Ü2 | MVP | E2E: keine Netzwerkanfrage an fremde Hosts ([S-33](#s-33)) |
| A-033 | Buttons primär/sekundär/destruktiv (destruktiv nur mit Dialog) | §8 | MVP | HP-5; Löschdialog in E2E nicht nötig, Sichtprüfung |
| A-034 | Fehler am Feld; Upload-Fehler mit Pfad | §8 | MVP | wie A-004 |
| A-035 | Skeleton-Loader statt Spinner, Toasts für Erfolg, Inline-Banner für Fehler, Empty States mit nächster Aktion | §8, Ü2 | MVP | HP-5 Checkliste [10.1](#k10-1) |
| A-036 | Animationen nur beim Aufklappen (150 ms), `prefers-reduced-motion` | §8, Ü2 | MVP | CSS-Regel vorhanden ([10.2](#k10-2)); HP-7 |
| A-037 | Matrix auf schmalen Bildschirmen als Liste pro Consumer | §8 | MVP | E2E bei 375 px Breite: Liste sichtbar |
| A-038 | Dark Mode (Basis aus Starter-Kit) | §8, Ü2 | MVP | Umschalter funktioniert (HP-7) |
| A-039 | Accessibility: Tree mit `tree/treeitem`, sichtbarer Fokus, Matrix als `<table>` mit Kopfzellen, axe in Playwright | §8, §13, Ü2 | MVP | `a11y.spec.ts` ohne Verstöße der Stufe „serious/critical“ |
| A-040 | Dark-Mode-Feinschliff: Kontraste in beiden Modi | §8, §15 | Zusatz | O-07: axe in beiden Modi grün |

<a id="k3-3"></a>
### 3.3 Sicherheits- und Datenschutzanforderungen (FACT §12, Ü2)

| ID | Anforderung | Quelle | Kat. | Abnahmekriterium |
|---|---|---|---|---|
| A-050 | Uploadgröße max. 2 MB, nur `.json/.yaml/.yml` | §12 | MVP | `UploadVersionTest::test_file_over_2mb_is_rejected`, `…wrong_extension…` grün |
| A-051 | YAML-Parsing ohne Objekt-Instanziierung | §12 | MVP | `SpecParserTest::test_php_object_tag_is_rejected` grün |
| A-052 | Tiefen- und Knotenlimit gegen Anker-Expansion | §12 | MVP | `SpecParserTest::test_billion_laughs_is_rejected`, `SpecLimitsTest` grün |
| A-053 | `$ref`-Tiefenlimit 50 | §12 | MVP | `RefResolverTest::test_chain_deeper_than_50_is_rejected` grün |
| A-054 | Session-Auth, Passwort-Hashing, Login-Rate-Limit 5/min | §12, Ü2 | MVP | `LoginThrottleTest` grün (6. Versuch → 429 bzw. Fehlermeldung) |
| A-055 | `ApiPolicy` (nur Besitzer) und gescopte Route-Model-Bindings | §12 | MVP | `ApiIsolationTest` inklusive Kind-Ressource mit fremder ID → 404 |
| A-056 | CSRF für Web-Routen; CI-Route zustandslos mit Token | §12 | MVP / Zusatz | `CsrfTest` (Web-POST ohne Token → 419, siehe [S-22](#s-22)); `CiCheckTest` ohne Session |
| A-057 | Rate Limiting: Upload 10/min pro Nutzer; CI 30/min pro Token | §12 | MVP / Zusatz | `RateLimitTest` (11. Upload → 429); `CiCheckTest::test_rate_limit` |
| A-058 | Dateien auf privatem Laufwerk, Zufallsnamen, kein öffentlicher Link | §9, §12 | MVP | `PrivateStorageTest` grün |
| A-059 | CI-Tokens: nur Hash speichern, Klartext einmalig zeigen, widerrufbar | §12 | Zusatz | `CiTokenTest` grün |
| A-060 | Logging: Kanal `spec` mit API-ID, Dauer, Anzahl Änderungen – nie Spec-Inhalte, nie Tokens | §9, §12 | MVP | `SpecLoggingTest` grün (Marker-String nicht im Log, nicht in `failed_jobs`) |
| A-061 | Konto löschen entfernt APIs und Dateien (Pfade vorher sammeln, nach Commit löschen) | §12 | MVP | `AccountDeletionTest` grün |
| A-062 | API-Schlüssel nur in `.env`; `.env` nie eingecheckt; `APP_DEBUG=false` bei öffentlicher Demo | §11, Ü2 | MVP | [S-04](#s-04) `git check-ignore .env` → `.env`; Checkliste [S-37](#s-37) |
| A-063 | KI: Opt-in pro API, nur strukturierte Changes, max. 30 je Anfrage, Cache per `input_hash`, Tageslimit, Fake als Standard | §11; F-04 | Zusatz | `MigrationNoteTest` grün |

<a id="k3-4"></a>
### 3.4 Qualitäts-, Test- und Dokumentationsanforderungen (FACT §13, §14, §16, §17, Ü2)

| ID | Anforderung | Quelle | Kat. | Abnahmekriterium |
|---|---|---|---|---|
| A-070 | Unit-Tests test-first: je Regel 2–3 Fixture-Paare mit erwarteten Changes | §13, Ü5 | MVP | 36 Fixtures in `tests/Fixtures/specs/r??_*/*/`; Git-Historie zeigt roten Commit vor Grün |
| A-071 | Normalizer- und ImpactCalculator-Tests | §13 | MVP | `NormalizerTest`, `ImpactCalculatorTest` grün |
| A-072 | Feature-Tests: Upload gültig/ungültig, Vergleich erzeugt Urteil, Policy, CI-Token, Rate Limit | §13 | MVP | siehe [12.4](#k12-4), alle grün |
| A-073 | Fehlerfälle: kaputtes YAML, OpenAPI 2.0, externe `$ref`, leere `paths`, riesige Datei | §13 | MVP | 5 Tests in `UploadVersionTest` grün |
| A-074 | E2E (Playwright): v1 hochladen → Consumer anlegen → v2 hochladen → Matrix zeigt betroffenen Consumer | §13 | MVP | `e2e/main-flow.spec.ts` grün in CI |
| A-075 | Manuell: Tastaturbedienung im Baum, Dark Mode, Matrix auf 375 px | §13 | MVP | HP-7 Checkliste abgehakt |
| A-076 | Keine Konsolenfehler | §13 | MVP | E2E sammelt `console`-Fehler → 0 |
| A-077 | CI mit GitHub Actions grün | §14 Tag 1, §16 | MVP | Badge/Lauf grün |
| A-078 | Pint (Code-Stil), Larastan/PHPStan | Ü2 | MVP | `composer test` (enthält Pint `--test` und PHPStan, FACT Starter-Kit) grün |
| A-079 | README (Installation, Regeln, Grenzen, Screenshots), Architekturdiagramm, ADR „eigene Engine statt Bibliothek“ | §14 Tag 10, §16 | MVP | [15.4](#k15-4)–[15.6](#k15-6) erfüllt |
| A-080 | Video 3–5 min nach Demo-Skript | §16, §17 | MVP | Mensch: Datei vorhanden (HP-8) |
| A-081 | Lokaler Start mit `composer setup`, `npm run build`, `php artisan migrate --seed` | §16 | MVP | [S-37](#s-37) Frischstart-Protokoll |
| A-082 | MariaDB per Docker, Tests in CI gegen MariaDB | §14 Tag 1, Ü2 | MVP | `docker compose ps` healthy; CI-Service `mariadb:11.8` |

<a id="k3-5"></a>
### 3.5 Optionale Zusatzanforderungen (FACT §6) und Ausschlüsse

| ID | Anforderung | Quelle | Kat. | Abnahmekriterium |
|---|---|---|---|---|
| A-090 | CI-Endpunkt `POST /api/ci/{api}/check` mit Token → JSON-Urteil | §6, §9 | Zusatz | `CiCheckTest` (gültig/ungültig/widerrufen/Rate Limit) grün; `curl`-Demo |
| A-091 | CI-Tokens in Einstellungen erzeugen/widerrufen | §7, §12 | Zusatz | `CiTokenTest` grün |
| A-092 | Changelog-Export als Markdown | §6 | Zusatz | `ChangelogExportTest` grün |
| A-093 | Änderung akzeptieren mit Begründung | §6, §9 (Akzeptieren-Logik) | Zusatz | `AcceptChangeTest` grün |
| A-094 | KI-Migrationshinweis je Consumer über `MigrationNoteGenerator` | §6, §9, §11 | Zusatz | `MigrationNoteTest` grün (Fake), Fallback-Test grün |
| A-095 | Ollama-Adapter | §9, §11; F-04 | Zusatz | `OllamaMigrationNoteGeneratorTest` mit `Http::fake` grün |
| A-X01 | HAR-/Log-Ableitung | §6 | Aus | nicht vorhanden |
| A-X02 | externe `$ref`, Swagger 2.0 | §6 | Aus | werden mit Fehlermeldung abgelehnt (A-073) |
| A-X03 | Teams/Workspaces/Rollen | §6, §12 | Aus | nicht vorhanden |
| A-X04 | Benachrichtigung per Mail/Webhook | §6 | Aus | nicht vorhanden |
| A-X05 | GitHub-App | §6 | Aus | nicht vorhanden |
| A-X06 | Admin-Bereich | §7 | Aus | nicht vorhanden |
| A-X07 | Online-Deployment | Ü4; F-03 | Aus | nur lokale Demo und Video |

---

<a id="k4"></a>
## 4. Entscheidungsprotokoll

> **Lernteil:** *Was:* jede Festlegung, die die Ideendatei offenlässt, mit Alternative und Grund. *Warum:* Im Vorstellungsgespräch kannst du jede Entscheidung begründen, und der Agent rät nicht. *Interviewfrage:* „Welche Entscheidung würden Sie heute anders treffen?“ Bereite dafür mindestens eine echte Antwort aus diesem Protokoll vor, z. B. E-26 (Umfang von R05).

<a id="k4-0"></a>
### 4.0 Widersprüche und Abweichungen (Quellen gegeneinander)

| ID | Quelle 1 | Quelle 2 | Gefolgt wird | Begründung |
|---|---|---|---|---|
| W-1 | Übersicht Ü2: „Inertia 2 + React + TypeScript“ | Laravel-13-Doku: Das React-Starter-Kit ist „built with Inertia 3, React 19, Tailwind 4, and shadcn/ui“ ([5.7](#k5-7) Q4) | **Inertia 3** (Doku) | Das offizielle Kit liefert v3. Ein Downgrade wäre Mehraufwand ohne Nutzen. |
| W-2 | Ideendatei §9: „Parsing großer Specs … laufen asynchron“ | §7/§8: Upload-Seite mit „Inline-Fehler mit Zeilenangabe“ | **beides** (E-06) | Syntax- und Minimalprüfung laufen synchron im Form Request, die teure Normalisierung asynchron im Job. |
| W-3 | Übersicht Ü2: KI-Interface `AiClient`, Ollama als Standard | Ideendatei §9/§11: `MigrationNoteGenerator` (Fake/Ollama/Mistral), „lokales Modell (Ollama) als Standard in der Entwicklung“ | **`MigrationNoteGenerator`, Fake als Standard** | Projektspezifische Ideendatei vor Übersicht. Fake als Standard laut deiner Antwort F-04 und Auftrag: kein externer Aufruf ohne Freigabe. |
| W-4 | Ideendatei §8: Dark Mode „Ja“ | §15: Dark Mode „streichbar“ | **Basis-Dark-Mode im MVP** (Kit liefert Umschalter), **Feinschliff optional** (O-07) | Die Basis kostet fast nichts, die Kontrastarbeit ist streichbar. |
| W-5 | Übersicht Ü2: PHP 8.4 | lokal installiert: PHP 8.5.11; `symfony/yaml` 8.1 verlangt PHP ≥ 8.4.1 ([5.7](#k5-7) Q15); Laravel 13 unterstützt 8.3–8.5 (Q1) | **Mindestversion 8.4**, lokal 8.5, CI 8.4 und 8.5 (E-02) | erfüllt alle drei Quellen |
| W-6 | Übersicht Ü2: Tests mit PHPUnit | Laravel-Installer: Pest ist Standard, PHPUnit nur mit `--phpunit` (Q2) | **PHPUnit** (E-03) | wie Jobportal; dir vertraut (JUnit-Erfahrung) |
| W-7 | Übersicht Ü2: „Tests in CI ebenfalls gegen MariaDB“ | Starter-Kit-`phpunit.xml`: SQLite `:memory:` (Q4) | **MariaDB** (E-05) | Die Übersicht begründet das (Umlaut-Verhalten), siehe Jobportal-Roadmap |
| W-8 | Ideendatei §13: „fremde API → 403/404“ | – | **404** (E-08) | verrät nicht, dass die API existiert |
| W-9 | Ideendatei §14 Tag 1: „Starter Kit … unter Windows/Herd“ | deine Antwort F-02: lokales PHP + Docker-MariaDB | **scoop-PHP 8.5** | Herd-PHP hatte im Jobportal `php.ini`-Probleme (FACT `serve.bat`) |
| W-10 | Ideendatei §13 „E2E mit Playwright“ | Playwright-Doku: Windows 11+, Windows Server 2019+ oder WSL; Windows 10 ist **nicht** gelistet (Q20) | **E2E verbindlich in GitHub Actions (Ubuntu)**; lokal auf Windows 10 nur als Versuch (E-10, U-03) | ehrliche Einschränkung; CI ist ohnehin das Abnahmekriterium (§16) |
| W-11 | Ideendatei §16: `composer setup` | Starter-Kit-`composer.json` enthält `setup` (install, `.env`, key, migrate, `npm install`, `npm run build`) (Q4) | **übereinstimmend** | – |
| W-12 | Ideendatei §5: Status „wartend → läuft → fertig/fehlgeschlagen“ | §10: `api_versions.status` nur `pending/parsed/failed` | **Versionen: pending/parsed/failed; Vergleiche: pending/running/done/failed** | Der Stepper kombiniert beide Status ([10.4.4](#k10-4-4)) |
| W-13 | Laravel-Installer `--database=mariadb` | Installer-Quelltext setzt bei Starter-Kits offenbar SQLite und überspringt die Migration (Q2, nur teilweise verifiziert) | **`.env` nach der Installation manuell auf MariaDB umstellen** (S-02) | robust gegen beide Lesarten |

<a id="k4-1"></a>
### 4.1 Entscheidungen (E-01 … E-50)

| ID | Festlegung | Alternative | Grund |
|---|---|---|---|
| E-01 | Projektwurzel `C:\dev\contractlens`, also **außerhalb** von OneDrive | vorhandener leerer Ordner `…\Testprojekt\ContractLens` | OneDrive synchronisiert `vendor/` und `node_modules/` (zehntausende Dateien) und sperrt Dateien während Builds (INFERENCE). Wählst du trotzdem den OneDrive-Ordner, vorher die Synchronisierung für ihn pausieren. |
| E-02 | `composer.json`: `"php": "^8.4"`; lokal 8.5.11; CI-Matrix 8.4 + 8.5 für Unit/Feature, E2E nur 8.5 | nur 8.5 | Mindestversion von `symfony/yaml`; die Matrix fängt Versionsunterschiede früh ab |
| E-03 | PHPUnit statt Pest (`laravel new … --phpunit`) | Pest | W-6 |
| E-04 | Starter-Kit „React“ mit Laravels eingebauter Auth (Fortify), ohne WorkOS, ohne Teams, ohne Boost. 2FA und Passkeys bleiben wie vom Kit geliefert. E-Mail-Verifizierung bleibt aus. | WorkOS; Kit-Features entfernen | kein Fremdkonto; Entfernen wäre Mehrarbeit; ohne Mailserver keine Verifizierung (lokal) |
| E-05 | MariaDB **11.8** (LTS, Community-EOL 04.06.2028) im Docker-Container, Datenbanken `contractlens`, `contractlens_test`, `contractlens_e2e` | 11.4 (EOL 2029), 12.3 LTS, `lts`-Tag | Übersicht nennt „MariaDB 11“. `lts` zeigt inzwischen auf 12.3, darum explizit pinnen (Q23) |
| E-06 | Upload: synchrone Syntax- und Minimalprüfung im Form Request, asynchrone Normalisierung im `AnalyzeVersionJob` | alles asynchron | W-2; sofortige Inline-Fehler |
| E-07 | `apis.slug` **global** eindeutig (`str_slug(name)-<6 Zeichen>`), Routen über `{api:slug}` | ID in der URL; Slug pro Nutzer | Ein Slug pro Nutzer würde fremde Datensätze binden können. Eine global eindeutige ID funktioniert mit einfachem Binding und der Policy und zählt keine IDs hoch. |
| E-08 | Fremde Ressourcen → **404** über `Response::denyAsNotFound()` | 403 | W-8 |
| E-09 | UI-Sprache Deutsch, Texte als Schlüssel in `resources/js/i18n/de.ts` mit eigener `t()`-Funktion, Server-Texte in `lang/de/*.php` | i18n-Bibliothek; Englisch | Die Ideendatei formuliert UI-Texte deutsch; keine neue Abhängigkeit |
| E-10 | E2E: `.env.e2e` mit `QUEUE_CONNECTION=sync` und eigener Datenbank; Playwright verbindlich in CI | E2E mit echtem Worker | deterministisch; W-10 |
| E-11 | Ergänzungen zum Datenmodell: `changes.display_location`, `comparisons.error_message`, Unique-Indizes `(api_id,label)` bei `api_versions` und `(api_id,name)` bei `consumers`. Optional `apis.ai_opt_in` in O-05. | keine Ergänzung | `location` ist kanonisch (`{}`), die Anzeige braucht Originalnamen; fehlgeschlagene Vergleiche brauchen eine Meldung (DoD-4); §11 verlangt Opt-in pro API |
| E-12 – E-35 | Fachlogik-Festlegungen | – | stehen am Ort ihrer Verwendung in [8](#k8) (E-12 Format, E-13 JSON ohne Zeilennummer, E-14 Limits, E-15 Escaping, E-16 Parameter flach, E-17 Medientyp, E-18 `$ref`-Geschwister 3.1, E-19 `allOf`, E-20 `anyOf`, E-21 readOnly/writeOnly, E-22 ignorierte Schlüsselwörter, E-23 Kaskadenfilter, E-24 Herkunft „kompatibel“, E-25 R01/R02-Abgrenzung, E-26 R05-Umfang, E-27 R06-Umfang, E-28 R09-Schweregrad, E-29 R12-Schweregrad, E-30 Urteilsschwellen, E-31 offene Zähler, E-32 Trefferregel, E-33 Akzeptanz pro Vergleich, E-34 Neuberechnung aller Vergleiche, E-35 `PARSE_EXCEPTION_ON_INVALID_TYPE`) |
| E-36 | CI-Tokens in eigener Tabelle `ci_tokens` plus eigene Middleware `AuthenticateCiToken`; **kein** Sanctum, **kein** `php artisan install:api` | Sanctum Personal Access Tokens | Datenmodell §10 sieht `ci_tokens` je API vor; Sanctum bindet Tokens an Nutzer und brächte eine zusätzliche Abhängigkeit |
| E-37 | CI-Check rechnet synchron, ohne zu speichern, gegen die neueste geparste Version und antwortet bei Erfolg mit HTTP 200 und Urteil im Body | als Version speichern und Queue | Pipelines brauchen eine sofortige Antwort; 2 MB sind synchron beherrschbar |
| E-38 | Token-Klartext `clt_` + `Str::random(40)`, gespeichert als `hash('sha256', $plain)` | bcrypt | Token mit hoher Entropie, Suche per Index nötig; bcrypt wäre nicht indexierbar |
| E-39 | Demo-Login nur bei `CONTRACTLENS_DEMO_LOGIN=true` (Standard `false`) **und** `APP_ENV` ∈ {local, e2e} | festes Demo-Passwort | keine Zugangsdaten im Repository oder Dokument |
| E-40 | Consumer-Baum lädt Kinder per JSON-Route nach. Ist ein Vorfahre gewählt, sind die Kinder angehakt und deaktiviert. | ganzer Baum als Prop; frei kombinierbare Auswahl | §14 Tag 6 „nur Ebene 1 initial laden“; einfachere Logik |
| E-41 | Impact-Matrix: Zeilen = Änderungen, Spalten = Consumer. Standardmäßig nur Änderungen mit ≥ 1 Betroffenem, Umschalter „alle“. | Zeilen = Consumer | Es gibt wenige Consumer und viele Änderungen. Die Tabelle bleibt so lesbar. |
| E-42 | „Vorher/Nachher-Ausschnitt“ zeigt die Fingerprint-Felder (`before`/`after` als JSON), keine Rohtextstellen der Datei | Ausschnitt aus der Originaldatei mit Zeilen | Es müssen keine Spec-Ausschnitte gespeichert werden; deterministisch |
| E-43 | Konto-Export: JSON mit Metadaten **und** Rohtext der eigenen Spezifikationen, ohne Token-Hashes | nur Metadaten | Datenportabilität der hochgeladenen Inhalte |
| E-44 | Vitest für reine TS-Logik (`resources/js/lib/location.ts`) | keine JS-Unit-Tests | Übersicht Ü2 sieht Vitest vor |
| E-45 | KI: Tageslimit **20** Hinweise pro Nutzer, max. 30 Changes je Anfrage, Cache über `input_hash` | anderes Limit | §11 nennt „Tageslimit“ ohne Zahl |
| E-46 | `api_versions.error_message` und `comparisons.error_message` speichern den **übersetzten** deutschen Text (max. 2000 Zeichen); `params` dürfen Nutzerpfade enthalten | Schlüssel speichern und erst in der UI übersetzen | einfacher; nur der Besitzer sieht den Text |
| E-47 | Ungültige Spezifikation im Job: Status `failed` **und** `$this->fail($e)`, damit der Job in `failed_jobs` landet | still als `failed` markieren | DoD-4 verlangt `failed_jobs` |
| E-48 | Basis eines Vergleichs ist die neueste vorherige Version derselben API mit Status `parsed` (nach `id`) | frei wählbares Paar | Ideendatei-Ablauf §5 (v1 → v2) |
| E-49 | Commit-Format `S-nn: <type>(<scope>): <Beschreibung>` | freier Text | Nachvollziehbarkeit Schritt ↔ Commit |
| E-50 | Frontend-Routen über **Wayfinder**-Funktionen (Starter-Kit-Konvention), keine hartkodierten URLs | `route()`-Strings | FACT: Das Kit nutzt Wayfinder (Q4) |
| E-51 | Medientyp-Signaturprüfung für Textdateien: gültiges UTF-8, kein NUL-Byte, Parser erfolgreich | `finfo`-MIME-Prüfung | YAML hat keinen verlässlichen MIME-Typ; Ü2 verlangt eine „Signatur“-Prüfung |
| E-52 | Test-Sicherung: `tests/TestCase.php` bricht ab, wenn der Datenbankname nicht auf `_test` endet | keine | `RefreshDatabase` darf nie die Entwicklungsdatenbank leeren |

<a id="k4-2"></a>
### 4.2 Fragen (F-01 … F-11)

| ID | Frage | Optionen | Antwort / Status |
|---|---|---|---|
| F-01 | Um welches Projekt geht es? | A ContractLens · B andere Idee · C anderes | **A** (21.10.2026) |
| F-02 | Entwicklungsumgebung | lokales PHP + Docker-MariaDB · Herd + Docker · alles in Docker | **lokales PHP + Docker-MariaDB** |
| F-03 | Hosting | nur lokal + Video · Render + Aiven · Oracle VM | **nur lokal + Video** |
| F-04 | KI-Funktion | nur Fake, Ollama optional · weglassen · Fake + Mistral mit Erlaubnis | **nur Fake, Ollama optional**. Ein Firmenschlüssel (Mistral) wird **nicht** verwendet. |
| F-05 | Wochenstunden | 30–40 h · 15–20 h · 8–10 h | **30–40 h** (Zehn-Tage-Plan gilt unverändert, siehe [13.0](#k13-0)) |
| F-06 | Ausgabeformat | Markdown + PDF · nur Markdown | **nur Markdown** |
| F-07 | Node-Version | installierte 22.19 · aktuelle LTS | **22.19** (erfüllt Vites Anforderung 22.12+, Q19) |
| F-08 | Welche optionalen Schritte werden gebaut? | O-01 bis O-07 einzeln | **offen**, Entscheidung an HP-5. Empfehlung: O-01–O-04 und O-07; O-05 nur bei Zeit, O-06 nur mit lokalem Modell |
| F-09 | Ollama-Modell und Freigabe | – | **offen**, an HP-6 (nur bei O-06) |
| F-10 | GitHub-Repository öffentlich oder privat? | A öffentlich (Empfehlung: Portfolio, kostenlose Actions-Minuten für öffentliche Repos) · B privat | **offen**, an HP-1; du legst das Repo selbst an |
| F-11 | Lokale E2E-Tests: Windows 10 versuchen, WSL einrichten oder nur CI? | A nur CI (Empfehlung) · B WSL · C Windows 10 versuchen | **offen**, an S-33; Standard ohne Antwort: A |

<a id="k4-3"></a>
### 4.3 Unbekannte (U-01 … U-09)

| ID | Was ist unbekannt | Was fehlt / wie klären |
|---|---|---|
| U-01 | Inhalte zu Free-Tier-Hosting | nicht nötig (F-03). Die Übersicht Ü4 bleibt als Ausblick im README. |
| U-02 | Verhalten von Vite+ (`vp build`) unter Windows 10 | Das Kit nutzt `"build": "vp build"` (Q4). Prüfung in S-01: `npm run build` muss mit Exit-Code 0 enden. |
| U-03 | Ob Playwright 1.64 auf Windows 10 trotzdem läuft | nicht offiziell unterstützt (Q20); Versuch nur nach F-11 = C |
| U-04 | Ob `laravel new --database=mariadb` mit Starter-Kit wirkt | wird umgangen (W-13) |
| U-05 | Ob „Enum neu im Request“ (Einengung) später eine eigene Regel werden soll | Produktentscheidung für spätere Versionen; im README unter „Grenzen“ |
| U-06 | Performance des Baums bei sehr großen Spezifikationen | in S-30 mit Demo-Daten und einer synthetischen Spec (2 000 Operationen) messen |
| U-07 | Welches lokale Modell deine Hardware schafft | an HP-6 |
| U-08 | Welche Starter-Kit-Dateien genau existieren (Pfadnamen ändern sich zwischen Releases) | S-01 listet die tatsächlichen Pfade in `PROGRESS.md`; Abweichungen nach [1.6](#k1-6) |
| U-09 | ~~Verhalten von `php artisan dev`~~ – geklärt: startet Server, `queue:listen` und Vite ([5.6](#k5-6), Q37). Bleibt nur die Laufzeitprüfung unter Windows. | S-03: `composer run dev` starten, die drei Prozesse in der Ausgabe protokollieren |

---

<a id="k5"></a>
## 5. Technische Grundlagen

> **Lernteil:** *Was:* Stack, Versionen, Werkzeuge und ihre Belege. *Warum:* Laravel kennst du aus dem Jobportal, React aus Hobbook (FACT Ü1). Inertia spart eine eigene API für die Oberfläche (FACT §9). *Alternative:* getrenntes React-SPA mit REST-API. Das bringt mehr Aufwand (API-Design, Token-Auth für den Browser) ohne Mehrwert für dieses Produkt. *Interviewfrage:* „Was macht Inertia genau?“ Antwort: Laravel-Controller liefern Seitennamen und Props. Inertia rendert die passende React-Komponente ohne eigene REST-Schicht. Session-Auth und CSRF bleiben wie bei klassischen Laravel-Seiten.

<a id="k5-1"></a>
### 5.1 Stack und Versionen (Stand 21.10.2026)

| Baustein | Version / Wahl | Status | Quelle |
|---|---|---|---|
| PHP | ≥ 8.4.1 (lokal 8.5.11) | [V] Laravel 13: PHP 8.3–8.5; `symfony/yaml` 8.1: `php >=8.4.1` | Q1, Q15 |
| Laravel | 13.x (Release 17.03.2026; neuester Tag v13.38.0 vom 20.10.2026; Bugfixes bis Q3 2027, Security bis 17.03.2028) | [V] | Q1 |
| Laravel-Installer | `laravel/installer` (aktuelle Version), Optionen `--react`, `--phpunit`, `--npm`, `--no-boost` | [V] Quelltext `NewCommand.php` | Q2 |
| React-Starter-Kit | Inertia 3, React 19, TypeScript ^5.7, Tailwind 4, shadcn/ui, Fortify, Wayfinder, Vite 8 (über Vite+ `vp`) | [V] | Q3, Q4 |
| Inertia (Laravel-Adapter) | `inertiajs/inertia-laravel ^3.0`, `@inertiajs/react ^3.0` | [V] | Q4, Q5 |
| Auth | Laravel Fortify (über Kit), Login-Limit 5/min | [V] | Q3, Q4 |
| Datenbank | MariaDB **11.8** (Docker-Image `mariadb:11.8`), Laravel-Treiber `mariadb` (unterstützt ab MariaDB 10.3) | [V] | Q11, Q23 |
| Queue | Treiber `database`, Tabellen `jobs`, `job_batches`, `failed_jobs` aus der Standard-Migration `0001_01_01_000002_create_jobs_table.php` | [V] | Q6 |
| YAML | `symfony/yaml ^8.1` (stabil 8.1.9 vom 12.10.2026) | [V] | Q15–Q17 |
| Tests PHP | PHPUnit 12 (Kit: `phpunit/phpunit ^12.5.23`), Attribute wie `#[DataProvider]` (Annotationen entfernt) | [V] | Q4, Q36 |
| Statische Analyse / Stil | Larastan/PHPStan und Pint (im Kit enthalten; `composer test` ruft Pint `--test` und `phpstan analyse` auf) | [V] | Q4, Q13, Q28 |
| Tests TS | Vitest 5.x (`npm install -D vitest`; verlangt Vite ≥ 6.4 und Node ≥ 22.12) | [V] | Q32 |
| E2E | Playwright 1.64, `@axe-core/playwright` | [V] | Q20, Q21 |
| Node | 22.19.0 (Vite: 20.19+ oder 22.12+; Playwright: 22.x/24.x/26.x) | [V] | Q19, Q20 |
| CI | GitHub Actions: `actions/checkout@v7`, `actions/setup-node@v7`, `actions/cache@v6`, `shivammathur/setup-php@v2` | [V] | Q22 |
| Icons | `lucide-react` (vom Kit geliefert, Version laut Kit); Icons `CircleX`, `TriangleAlert`, `CircleCheck`, `ShieldX`, `ShieldAlert`, `ShieldCheck` existieren | [V] | Q34 |
| KI (optional) | Ollama `POST http://localhost:11434/api/chat` mit `format` = JSON-Schema, `stream: false`, Antwort in `message.content` | [V] | Q27 |

<a id="k5-2"></a>
### 5.2 Entwicklungsumgebung unter Windows (Antwort F-02)

| Werkzeug | Zweck | Erwartung | Prüfbefehl (PowerShell) |
|---|---|---|---|
| PHP 8.5 (scoop) | Laufzeit, Artisan | `PHP 8.5.x (cli)` | `php -v` |
| PHP-Extensions | Laravel, MariaDB, Uploads | `pdo_mysql`, `mbstring`, `intl`, `fileinfo`, `openssl`, `curl`, `zip`, `tokenizer`, `xml`, `ctype` in der Liste | `php -m` |
| PHP-Upload-Limits | 2-MB-Grenze soll Laravel prüfen, nicht PHP | `upload_max_filesize` ≥ `4M`, `post_max_size` ≥ `8M` | `php -r "echo ini_get('upload_max_filesize'), ' ', ini_get('post_max_size');"` |
| Composer 2 | Pakete | `Composer version 2.x` | `composer --version` |
| Laravel-Installer | Projekt anlegen | `Laravel Installer x.y` | `laravel --version` (nach S-01 Aufgabe 1) |
| Node 22.19 / npm | Frontend-Build | `v22.19.0` | `node -v`, `npm -v` |
| Docker Desktop (WSL2-Backend) | MariaDB | `docker info` ohne Fehler | `docker info --format "{{.ServerVersion}}"` |
| Git | Versionierung | `git version 2.x` | `git --version` |
| Port 3306 | MariaDB | frei | `Get-NetTCPConnection -LocalPort 3306 -ErrorAction SilentlyContinue` → keine Ausgabe |
| Port 8000 | `php artisan serve` | frei | `Get-NetTCPConnection -LocalPort 8000 -ErrorAction SilentlyContinue` → keine Ausgabe |

Hinweise:
- Die php.ini der scoop-Installation liegt unter `C:\Users\roger\scoop\apps\php\current\cli\php.ini` (gemessen mit `php --ini`). Sind die Upload-Werte zu klein, ändert **der Mensch** die Datei. Der Agent zeigt nur an, was zu ändern ist (Regel 12 in [1.2](#k1-2)).
- Herd-PHP 8.4 wird nicht verwendet (W-9). Liegt Herd vor scoop im `PATH`, ist `php -v` die maßgebliche Prüfung.

<a id="k5-3"></a>
### 5.3 Freigegebene Abhängigkeiten (abschließende Liste)

Alles, was das Starter-Kit mitbringt, plus:

| Paket | Art | Schritt | Begründung |
|---|---|---|---|
| `symfony/yaml:^8.1` | composer (require) | S-03 | YAML-Parsing (FACT §9) |
| `vitest` | npm (dev) | S-24 | TS-Logik (E-44) |
| `@playwright/test` (über `npm init playwright@latest`) | npm (dev) | S-33 | E2E (FACT §13) |
| `@axe-core/playwright` | npm (dev) | S-33 | Barrierefreiheit (Ü2) |

Jede weitere Abhängigkeit braucht eine Freigabe. Das gilt auch für shadcn-Komponenten, die per CLI nachinstalliert würden: Prüfe zuerst, ob die Komponente schon im Kit unter `resources/js/components/ui/` liegt. Fehlt sie, frage nach.

<a id="k5-4"></a>
### 5.4 Verifizierte Detailfakten für die Fachlogik

| Thema | Fakt | Quelle |
|---|---|---|
| `Yaml::parse` | Signatur `parse(string $input, int $flags = 0, int $maxNestingLevel = Parser::DEFAULT_MAX_NESTING_LEVEL, int $maxAliasesForCollections = Parser::DEFAULT_MAX_ALIASES_FOR_COLLECTIONS): mixed`. Standardwerte 128/128. | Q16 (Yaml.php, 8.1) |
| Flags | `PARSE_OBJECT` (deserialisiert `!php/object`; Doku: nie bei nicht vertrauenswürdigen Inhalten), `PARSE_OBJECT_FOR_MAP`, `PARSE_CONSTANT` (`!php/const`, `!php/enum`), `PARSE_CUSTOM_TAGS`, `PARSE_DATETIME`, `PARSE_EXCEPTION_ON_INVALID_TYPE`, `PARSE_EXCEPTION_ON_ALIAS` | Q16 |
| ohne Flags | `!php/object`, `!php/const` und `!php/enum` liefern **still `null`**. Mit `PARSE_EXCEPTION_ON_INVALID_TYPE` folgt `ParseException`. Unbekannte eigene Tags werfen ohne `PARSE_CUSTOM_TAGS` eine Exception. | Q16 (Inline.php, Parser.php) |
| Aliase | Anker, Aliase und Merge-Keys werden voll unterstützt. Limits für Collection-Aliase (Standard 128) und Verschachtelung (128) eingeführt mit CVE-2026-45304 („Billion Laughs“). Betroffen sind u. a. `>=8 <8.0.12`. Kein Gesamtgrößenlimit. | Q16, Q17 |
| `ParseException` | `getParsedLine(): int`, `getSnippet(): ?string`. Die Meldung kann einen Ausschnitt enthalten, deshalb wird sie nie geloggt. | Q16 |
| `json_decode` | `json_decode(string $json, ?bool $associative = null, int $depth = 512, int $flags = 0)`; `JSON_THROW_ON_ERROR` → `JsonException`; `JSON_BIGINT_AS_STRING` | Q18 |
| OpenAPI-Versionen | 3.0.0–3.0.4, 3.1.0–3.1.2, **3.2.0 (19.09.2025)** und 3.2.1 existieren. Swagger 2.0: `swagger: "2.0"`. | Q25 |
| `paths` | 3.0: Pflicht. 3.1: mindestens eines von `paths`, `components`, `webhooks`. ContractLens verlangt `paths` (V04). | Q25 |
| Parameter | `in` ∈ query, header, path, cookie. Pfadparameter müssen `required: true` haben. Eindeutigkeit über Name + Ort. | Q25 |
| Header-Ausnahmen | Header-Parameter `Accept`, `Content-Type`, `Authorization` werden laut Spezifikation ignoriert | **[NV]** Prüfschritt: Abschnitt „Parameter Object → in“ in 3.0.3/3.1.1 lesen (Q25). Bestätigt sich das nicht, entfällt die Ausnahme in [8.4.3](#k8-4-3) und wird in `PROGRESS.md` vermerkt. |
| `nullable` | 3.0: `nullable` statt Typ `null`. 3.1: JSON Schema 2020-12, `null` ist ein Typ, `nullable` ist nicht dokumentiert. | Q25 |
| `$ref`-Geschwister | 3.0: zusätzliche Eigenschaften werden ignoriert. 3.1: Reference Object erlaubt `summary`/`description`; Schema-Objekte mit `$ref` dürfen Geschwister haben. | Q25 |
| Pfad-Templates | Templates mit gleicher Hierarchie, aber anderen Platzhalternamen dürfen nicht nebeneinander existieren, weil sie identisch sind | Q25 |
| Responses | `default`; Bereiche `1XX`–`5XX` (Großbuchstabe X) | Q25 |
| Methoden | get, put, post, delete, options, head, patch, trace (3.2 ergänzt `query`; nicht im Umfang) | Q25 |
| readOnly/writeOnly | readOnly: nur in Responses; writeOnly: nur in Requests | Q25 |
| oasdiff | Go-Werkzeug „OpenAPI Diff and Breaking Changes“, Apache-2.0. Prüfungen u. a. `response-property-became-optional`, `new-required-request-property`, `response-property-enum-value-added`. Die Schweregrade wurden nur in einem Durchgang gelesen, darum vor einem Zitat erneut prüfen. | Q26 |

<a id="k5-5"></a>
### 5.5 Voraussetzungen vor Beginn (vom Menschen)

1. Docker Desktop ist gestartet. Am 21.10.2026 lief der Daemon nicht, `docker info` meldete „failed to connect to the docker API“.
2. Es gibt ein GitHub-Konto. Das Repository legst du an HP-1 selbst an ([F-10](#k4-2)).
3. Ungefähr 3 GB freier Speicherplatz für `vendor`, `node_modules`, Docker-Image und Playwright-Browser (INFERENCE).
4. Optional für O-06: Ollama ist installiert und ein Modell lokal geladen (an HP-6).

<a id="k5-6"></a>
### 5.6 Wichtiges Werkzeugverhalten

| Befehl | Verhalten | Status / Quelle |
|---|---|---|
| `composer run dev` | führt `php artisan dev` aus und startet `serve`, `queue:listen --tries=1 --timeout=0` und das npm-Skript `dev`. Unter Windows läuft das über `concurrently`; `pail` (Logs) startet unter Windows nicht. | [V] Q4, Q37 |
| `composer setup` | `composer install`, `.env` aus `.env.example` kopieren, `key:generate`, `migrate --force`, `npm install`, `npm run build` | [V] Q4 |
| `composer test` | `config:clear`, `pint --parallel --test`, `phpstan analyse`, `php artisan test` | [V] Q4 |
| `npm run build` | im Kit `vp build` (Vite+) | [V] Q4; Windows-Verhalten U-02 |
| `php artisan serve` | reicht `APP_ENV` an den Kindprozess durch. Laravel lädt `.env.{APP_ENV}`, wenn die Datei existiert. Artisan-Befehle akzeptieren `--env=`. | [V] Q30 |
| `php artisan queue:work` | Standard-Timeout 60 s; Optionen `--tries`, `--timeout` | [V] Q6 |
| Job-Attribute | `#[Tries(1)]`, `#[Timeout(120)]` aus `Illuminate\Queue\Attributes\…`; `public function failed(?Throwable $exception): void`; `$this->fail($e)` | [V] Q6 |
| Testlauf | `php artisan test`, Umgebung `testing` über `phpunit.xml`; CSRF ist in Tests automatisch deaktiviert | [V] Q12 |
| Inertia-Tests | `assertInertia(fn (Assert $page) => $page->component('…'))`. Die Konfiguration `testing.ensure_pages_exist` steht standardmäßig auf `true`, deshalb muss die Seitendatei existieren. | [V] Q5 |

<a id="k5-7"></a>
### 5.7 Quellenverzeichnis (alle abgerufen am 21.10.2026)

| Nr. | Quelle |
|---|---|
| Q1 | https://laravel.com/docs/13.x/releases ; Tags: https://github.com/laravel/framework/releases |
| Q2 | https://laravel.com/docs/13.x/installation ; https://raw.githubusercontent.com/laravel/installer/master/src/NewCommand.php |
| Q3 | https://laravel.com/docs/13.x/starter-kits |
| Q4 | https://github.com/laravel/react-starter-kit (`package.json`, `composer.json`, `phpunit.xml`, `routes/settings.php`, FortifyServiceProvider) |
| Q5 | https://inertiajs.com/docs (v3: Polling, Partial Reloads, Shared Data, Flash Data, Testing); `config/inertia.php` in inertia-laravel 3.x |
| Q6 | https://laravel.com/docs/13.x/queues |
| Q7 | https://laravel.com/docs/13.x/routing (Scoped Bindings, Rate Limiting) |
| Q8 | https://laravel.com/docs/13.x/middleware (CSRF in Gruppe `web`) |
| Q9 | https://laravel.com/docs/13.x/filesystem (`local` → `storage/app/private`) |
| Q10 | https://laravel.com/docs/13.x/logging |
| Q11 | https://laravel.com/docs/13.x/database |
| Q12 | https://laravel.com/docs/13.x/testing ; https://laravel.com/docs/13.x/database-testing |
| Q13 | https://laravel.com/docs/13.x/pint |
| Q14 | https://laravel.com/docs/13.x/validation (`extensions`, `File`-Regel, Form-Request-`after()`, `required_without`) |
| Q15 | https://packagist.org/packages/symfony/yaml |
| Q16 | https://symfony.com/doc/current/components/yaml.html ; https://github.com/symfony/yaml/tree/8.1 (`Yaml.php`, `Parser.php`, `Inline.php`, `Exception/ParseException.php`) |
| Q17 | https://symfony.com/cve-2026-45304 |
| Q18 | https://www.php.net/manual/en/function.json-decode.php ; https://www.php.net/manual/en/json.constants.php |
| Q19 | https://vite.dev/guide/ |
| Q20 | https://playwright.dev/docs/intro ; /docs/test-webserver ; /docs/test-configuration ; /docs/browsers ; /docs/release-notes |
| Q21 | https://playwright.dev/docs/accessibility-testing ; https://github.com/dequelabs/axe-core-npm/blob/develop/packages/playwright/README.md |
| Q22 | https://github.com/actions/checkout ; https://github.com/actions/setup-node ; https://github.com/actions/cache ; https://github.com/shivammathur/setup-php ; https://docs.github.com/en/actions/tutorials/use-containerized-services/use-docker-service-containers |
| Q23 | https://hub.docker.com/_/mariadb ; https://mariadb.com/docs/server/server-management/automated-mariadb-deployment-and-administration/docker-and-mariadb/using-healthcheck-sh ; https://mariadb.org/about/ (Maintenance Policy) |
| Q24 | https://docs.docker.com/reference/cli/docker/compose/up/ |
| Q25 | https://spec.openapis.org/oas/ (v3.0.3, v3.1.1, v2.0, v3.2.0) |
| Q26 | https://github.com/oasdiff/oasdiff ; https://www.oasdiff.com/docs/breaking-changes |
| Q27 | https://docs.ollama.com/api/chat ; https://docs.ollama.com/capabilities/structured-outputs |
| Q28 | https://github.com/larastan/larastan |
| Q29 | https://laravel.com/docs/13.x/authorization (`denyAsNotFound`, `->can()`) |
| Q30 | https://laravel.com/docs/13.x/configuration ; `ServeCommand.php` und `LoadEnvironmentVariables.php` in laravel/framework 13.x |
| Q31 | https://github.com/laravel/wayfinder |
| Q32 | https://vitest.dev/guide/ |
| Q33 | https://tailwindcss.com/docs/theme ; https://tailwindcss.com/docs/dark-mode |
| Q34 | https://lucide.dev/icons/ |
| Q35 | https://www.w3.org/WAI/ARIA/apg/patterns/treeview/ |
| Q36 | https://docs.phpunit.de/en/12.0/writing-tests-for-phpunit.html ; https://phpunit.de/announcements/phpunit-12.html |
| Q37 | https://github.com/laravel/framework/tree/13.x/src/Illuminate/Foundation (`Console/DevCommand.php`, `DevCommands.php`) |

**Nicht verifiziert [NV], mit Prüfschritt an der Verwendungsstelle:**
- Initialisierungsskripte unter `/docker-entrypoint-initdb.d/*.sql` im MariaDB-Image (S-02)
- Header-Ausnahmen bei Parametern (5.4)
- genaue Dateipfade im Starter-Kit nach der Installation (U-08)
- Label `ubuntu-latest` und dort vorinstallierte Werkzeuge in GitHub Actions (S-04)
- `Illuminate\Http\Request::bearerToken()` (O-02, Laravel-Request-Doku)
- `Http::fake` für O-06 (Laravel-HTTP-Client-Doku)

---

<a id="k6"></a>
## 6. Architektur

> **Lernteil:** *Was:* Schichten nach Ideendatei §9: Controller + Form Requests + Policies, eine framework-freie Domain-Schicht `app/Domain/Spec`, Services als Bindeglied, Jobs für asynchrone Arbeit. *Warum:* Die Domain ist ohne Datenbank und HTTP unit-testbar (FACT §9 „reine PHP-Klassen“). *Alternative:* Logik direkt in Controllern oder Models („Fat Models“). Dann ließe sich die Fixture-Suite nicht ohne Framework ausführen. *Interviewfrage:* „Wie stellen Sie sicher, dass die Domain nicht vom Framework abhängt?“ Antwort: keine `Illuminate\*`-Imports in `app/Domain/Spec`. Eine PHPStan-Regel ist möglich; im MVP prüft ein `grep` in [S-13](#s-13) die Imports.

<a id="k6-1"></a>
### 6.1 Verzeichnisstruktur (verbindlich; `(Kit)` = vom Starter-Kit, `(O-nn)` = nur mit optionalem Schritt)

```
C:\dev\contractlens\
├─ .github/workflows/ci.yml                      # S-04, erweitert S-34
├─ app/
│  ├─ Domain/
│  │  ├─ Spec/
│  │  │  ├─ SpecException.php                     # abstrakte Basis (S-05)
│  │  │  ├─ Limits.php                            # readonly VO der Grenzwerte (S-05)
│  │  │  ├─ Parsing/      SpecParser.php SpecFormat.php SpecLimits.php SpecSyntaxException.php SpecLimitException.php   # S-07
│  │  │  ├─ Validation/   SpecValidator.php ValidatedSpec.php ValidationIssue.php SpecValidationException.php        # S-08
│  │  │  ├─ Normalization/ RefResolver.php ResolutionContext.php CycleMarker.php PathNormalizer.php                  # S-09
│  │  │  │                 SchemaFlattener.php FingerprintsBuilder.php Normalizer.php Side.php                       # S-10
│  │  │  ├─ Model/        Fingerprint.php Fingerprints.php Location.php InvalidLocationException.php                 # S-05
│  │  │  ├─ Diff/         Rule.php Change.php Severity.php DiffEngine.php                                            # S-05/S-06
│  │  │  │                TypeCoverage.php CascadeFilter.php RuleHelpers.php                                         # S-11–S-13
│  │  │  │  └─ Rules/     R01OperationRemoved.php … R12ResponseStatusRemoved.php                                     # S-11–S-13
│  │  │  ├─ Impact/       ImpactCalculator.php ImpactMatrix.php                                                      # S-14
│  │  │  └─ Verdict/      Verdict.php VerdictCalculator.php VerdictResult.php ChangeState.php                        # S-14
│  │  └─ Ai/ (O-05/O-06) MigrationNoteGenerator.php MigrationNoteInput.php MigrationNote.php MigrationNoteValidator.php
│  │                     FallbackTemplates.php FakeMigrationNoteGenerator.php OllamaMigrationNoteGenerator.php
│  ├─ Enums/              VersionStatus.php ComparisonStatus.php                                                     # S-15
│  ├─ Http/
│  │  ├─ Controllers/     DashboardController.php ApiController.php VersionController.php ComparisonController.php
│  │  │                   ImpactController.php ConsumerController.php ApiTreeController.php DemoLoginController.php
│  │  │                   ChangelogController.php (O-03) ChangeAcceptanceController.php (O-04) MigrationNoteController.php (O-05)
│  │  │  ├─ Settings/     ProfileController.php (Kit, geändert S-21) AccountExportController.php (S-21) CiTokenController.php (O-01)
│  │  │  └─ Api/          CiCheckController.php (O-02)
│  │  ├─ Middleware/      HandleInertiaRequests.php (Kit, geändert S-24) AuthenticateCiToken.php (O-02)
│  │  └─ Requests/        StoreApiRequest.php StoreVersionRequest.php StoreConsumerRequest.php UpdateConsumerRequest.php
│  │                      StoreCiTokenRequest.php (O-01) CiCheckRequest.php (O-02) AcceptChangeRequest.php (O-04)
│  ├─ Jobs/               AnalyzeVersionJob.php CompareVersionsJob.php GenerateMigrationNoteJob.php (O-05)
│  ├─ Models/             User.php (Kit) Api.php ApiVersion.php Comparison.php Change.php Consumer.php ConsumerUsage.php
│  │                      CiToken.php (O-01) AiNote.php (O-05)
│  ├─ Policies/           ApiPolicy.php CiTokenPolicy.php (O-01)
│  ├─ Providers/          AppServiceProvider.php (Kit, geändert S-03/S-18/S-22)
│  └─ Services/           SpecAnalysisService.php SpecUploadService.php ComparisonService.php ComparisonVerdictService.php
│                         ConsumerUsageService.php ApiTreeService.php AccountExportService.php AccountDeletionService.php
│                         SpecLog.php ChangelogRenderer.php (O-03) CiCheckService.php (O-02) MigrationNoteService.php (O-05)
├─ bootstrap/app.php                              # (Kit) geändert in O-02 (api-Routen)
├─ config/contractlens.php                        # S-03
├─ config/logging.php                             # (Kit) Kanal `spec` (S-03)
├─ database/
│  ├─ factories/          ApiFactory.php ApiVersionFactory.php ComparisonFactory.php ChangeFactory.php ConsumerFactory.php ConsumerUsageFactory.php
│  ├─ migrations/         2026_10_22_000100_create_apis_table.php … (Liste in 7.2)
│  └─ seeders/            DatabaseSeeder.php (Kit, geändert) DemoSeeder.php  demo/order-service-v1.yaml demo/order-service-v2.yaml
├─ docker-compose.yml                             # S-02
├─ docker/mariadb/init/01-databases.sql           # S-02
├─ docs/
│  ├─ BUILD_PLAYBOOK.md                           # dieses Dokument (Kopie, S-01)
│  ├─ architecture.md   rules.md   video-script.md   adr/0001-eigene-diff-engine.md   screenshots/   # S-36
├─ e2e/                 main-flow.spec.ts  a11y.spec.ts  global-setup.ts                                             # S-33
├─ lang/de/             spec.php validation.php auth.php passwords.php pagination.php                                # S-03, S-08, S-25
├─ resources/
│  ├─ css/app.css                                 # (Kit) Design-Tokens (S-24)
│  └─ js/
│     ├─ i18n/          index.ts de.ts                                                                                # S-24
│     ├─ lib/           location.ts location.test.ts                                                                 # S-24
│     ├─ types/         contractlens.d.ts                                                                            # S-24
│     ├─ components/contractlens/  severity-badge.tsx verdict-badge.tsx verdict-banner.tsx empty-state.tsx
│     │                 status-stepper.tsx skeleton-list.tsx code-block.tsx dropzone.tsx filter-chips.tsx
│     │                 usage-tree.tsx impact-table.tsx confirm-dialog.tsx copy-button.tsx worker-hint.tsx breadcrumbs-cl.tsx
│     ├─ layouts/       (Kit) app-layout.tsx … (Sidebar-Navigation geändert S-24)
│     └─ pages/         welcome.tsx (Kit, ersetzt S-25) dashboard.tsx (Kit, ersetzt S-26)
│                       apis/create.tsx apis/show.tsx versions/create.tsx comparisons/show.tsx comparisons/impact.tsx
│                       consumers/edit.tsx settings/tokens.tsx (O-01)  auth/* settings/* (Kit)
├─ routes/              web.php (Kit, erweitert) settings.php (Kit, erweitert S-21/O-01) api.php (O-02)
├─ tests/
│  ├─ TestCase.php                                # (Kit) DB-Sicherung E-52 (S-03)
│  ├─ Unit/Domain/Spec/ Model/ Parsing/ Validation/ Normalization/ Diff/ Impact/ Verdict/   (Ai/ O-05)
│  ├─ Feature/          Apis/ Versions/ Comparisons/ Consumers/ Account/ Security/ Demo/ (Ci/ O-01/O-02, Ai/ O-05)
│  └─ Fixtures/         specs/ normalizer/ invalid/
├─ .env.example  .env.e2e.example                 # S-02, S-33
├─ playwright.config.ts  vitest.config.ts         # S-33, S-24
├─ PROGRESS.md  README.md                         # S-01, S-36
```

<a id="k6-2"></a>
### 6.2 Schichten und Verantwortungen

| Schicht | Darf | Darf nicht |
|---|---|---|
| `app/Domain/Spec` | reines PHP 8.4, `symfony/yaml`, eigene Klassen | `Illuminate\*`, `config()`, `Log`, Datenbank, Dateisystem, `now()`. Grenzwerte kommen als `Limits`-Objekt per Konstruktor. |
| `app/Services` | Domain aufrufen, Eloquent, Storage, `SpecLog`, Transaktionen | HTTP-Request-Objekte; Inertia |
| `app/Jobs` | Services aufrufen, Status setzen, `fail()` | Fachlogik selbst implementieren |
| `app/Http/Controllers` | autorisieren (über Routen-`can`), Form Request lesen, Service aufrufen, `Inertia::render` / Redirect / JSON | Fachlogik; ungescopte Abfragen (`Model::find($id)` ohne Elternbezug) |
| `app/Http/Requests` | Validierung, `after()`-Prüfung der Spezifikation (E-06) | Speichern |
| `app/Policies` | Besitzprüfung | – |
| `resources/js` | Darstellung, Filtern im Client, Wayfinder-Routen | Berechnung von Urteil oder Impact (nur Anzeige der Server-Ergebnisse) |

**Container-Bindungen** (AppServiceProvider, S-03/S-11):
- `Limits` wird aus `config('contractlens.limits')` gebaut.
- `DiffEngine` erhält die 12 Regelklassen in der Reihenfolge R01 … R12.
- `MigrationNoteGenerator` → `FakeMigrationNoteGenerator` (O-05) bzw. per `config('contractlens.ai.driver')`.

<a id="k6-3"></a>
### 6.3 Sequenzabläufe

**6.3.1 Upload (synchron, E-06)**

```
Browser            VersionController      StoreVersionRequest       SpecUploadService      Storage(local)   DB        Queue
  │ POST /apis/{slug}/versions (Datei|Text, label, CSRF)
  │──────────────────►│ (throttle:uploads, can:update,api)
  │                   │──── validate() ─────►│ Regeln (Größe, Endung, label)
  │                   │                      │ after(): SpecParser.parse → SpecLimits → SpecValidator
  │                   │                      │          Fehler → errors['spec'] (Pfad/Zeile) → 302 back (Inertia zeigt Inline-Fehler)
  │                   │                      │ after(): Hash-Duplikat? → errors['spec']
  │                   │──── store(api, raw, format, label) ─────────────►│
  │                   │                                                  │ put specs/{uuid}.{yaml|json} ──►│
  │                   │                                                  │ INSERT api_versions(status=pending) ───►│
  │                   │                                                  │ dispatch AnalyzeVersionJob ─────────────────────►│
  │◄── 303 redirect /apis/{slug} + Toast „Version hochgeladen – Analyse läuft“
```

**6.3.2 Analyse (asynchron)**

```
Worker ─► AnalyzeVersionJob(version)
  1 status ≠ pending → return (idempotent)
  2 raw = Storage::disk('local')->get(path)
  3 SpecAnalysisService.analyze(raw, format) = Parser → Limits → Validator → Normalizer
  4a Erfolg: UPDATE status=parsed, openapi_version, fingerprints, operation_count; SpecLog('version.parsed', …)
       base = neueste Version derselben API mit status=parsed und id < version.id
       base vorhanden → Comparison::firstOrCreate(base,target,status=pending) → dispatch CompareVersionsJob
  4b SpecException: UPDATE status=failed, error_message=__(key, params); SpecLog('version.failed', error_key); $this->fail($e)
  4c sonstige Exception → failed(): status=failed, error_message=__('spec.analysis.unexpected')
```

**6.3.3 Vergleich (asynchron)**

```
Worker ─► CompareVersionsJob(comparison)
  1 status ≠ pending → return; UPDATE status=running
  2 old = Fingerprints::fromArray(base.fingerprints); new = …target
  3 changes = DiffEngine.compare(old, new)
  4 TRANSACTION: DELETE changes WHERE comparison_id; INSERT changes (rule, severity, location, display_location, before, after)
  5 ComparisonVerdictService.refresh(comparison)   (→ 6.3.4)
  6 UPDATE status=done; SpecLog('comparison.done', counts, duration_ms)
  Fehler → failed(): status=failed, error_message=__('comparison.unexpected')
```

**6.3.4 Impact und Urteil**

```
ComparisonVerdictService.refresh(c)
  changes   = c.changes (Eloquent) → Domain-Change + accepted-Flag
  usages    = c.api.consumers.with(usages) → [consumerId => [prefix…]]
  matrix    = ImpactCalculator.calculate(changes, usages)
  result    = VerdictCalculator.calculate(states, matrix, consumerCount)
  UPDATE comparisons SET verdict, breaking_count, potential_count
Aufrufer: CompareVersionsJob · Consumer speichern/löschen (alle done-Vergleiche der API) · Akzeptieren (O-04)
```

**6.3.5 CI-Aufruf (optional O-02)**

```
Pipeline ── POST /api/ci/{slug}/check  Authorization: Bearer clt_…  multipart spec=@openapi.yaml
  AuthenticateCiToken: hash=sha256(token) → ci_tokens WHERE api_id=api.id AND token_hash=hash AND revoked_at IS NULL
                       fehlt → 401 JSON; ok → last_used_at=now
  throttle:ci (30/min je Token-Hash)
  CiCheckRequest: Datei ≤ 2 MB, Endung
  CiCheckService: base = neueste parsed-Version (fehlt → 409)
                  analyze(raw) (Fehler → 422 mit issues) → DiffEngine(base, neu) → Impact → Verdict (nichts gespeichert)
  ◄── 200 JSON (Schema 9.4)
```

<a id="k6-4"></a>
### 6.4 Konventionen

<a id="k6-4-1"></a>
#### 6.4.1 Namen

| Element | Konvention | Beispiel |
|---|---|---|
| Tabellen | snake_case Plural (FACT §10) | `api_versions`, `consumer_usages` |
| Models | Singular PascalCase | `ApiVersion`, `ConsumerUsage` |
| Relationen | `Api::versions()`, `consumers()`, `comparisons()`, `ciTokens()`; `ApiVersion::api()`; `Comparison::changes()`, `base()`, `target()`; `Consumer::usages()` | – |
| Domain-Klasse vs. Model | Domain `App\Domain\Spec\Diff\Change` und Eloquent `App\Models\Change` heißen gleich (FACT §9 bzw. §10). Wo beide nötig sind: `use App\Domain\Spec\Diff\Change as DetectedChange;` | `ComparisonService` |
| Regelklassen | `R<nn><PascalCase>`, `id()` = snake_case-Name, `code()` = `R<nn>` | `R07ResponseFieldRemoved` / `response_field_removed` / `R07` |
| Routen-Namen | `apis.show`, `apis.versions.create`, `apis.versions.store`, `apis.comparisons.show`, `apis.comparisons.impact`, `apis.consumers.store`, `apis.consumers.edit`, `apis.consumers.update`, `apis.consumers.destroy`, `apis.tree` | – |
| Inertia-Seiten | kebab/klein wie im Kit, Pfad = Komponentenname | `apis/show` ↔ `resources/js/pages/apis/show.tsx` |
| TS-Dateien | kebab-case; Komponenten als benannte Exporte in PascalCase | `severity-badge.tsx` → `export function SeverityBadge` |
| Übersetzungsschlüssel | Punktnotation, englische Schlüssel, deutsche Werte | `pages.dashboard.empty.title` |
| Config | `config('contractlens.<bereich>.<schlüssel>')` | `contractlens.limits.max_nodes` |
| `.env` | Präfix `CONTRACTLENS_` für eigene Werte | `CONTRACTLENS_DEMO_LOGIN`, `CONTRACTLENS_AI_DRIVER` |

<a id="k6-4-2"></a>
#### 6.4.2 Typen und Code-Stil

- `declare(strict_types=1);` in allen Dateien unter `app/Domain`, `app/Services` und `app/Jobs`.
- Value Objects sind `final readonly class`; Enums sind string-backed.
- Rückgabetypen sind überall angegeben, Listen mit PHPDoc `@return list<Change>`.
- PHPStan auf dem Level des Kits (siehe `phpstan.neon` nach S-01). Das Level wird nicht gesenkt.
- TypeScript mit `strict` (Kit-Einstellung beibehalten), kein `any` in eigenen Dateien.
- Pint ist der Stil. Vor jedem Commit `composer lint` ausführen (Kit-Skript), danach muss `composer test` grün sein.

<a id="k6-4-3"></a>
#### 6.4.3 Fehlerbehandlung

| Ort | Fehler | Reaktion |
|---|---|---|
| Form Request | Validierung, Spec-Prüfung | 302 zurück mit `errors`; Inertia zeigt Feldfehler. Der Fehler der Spezifikation steht unter dem Schlüssel `spec` (Liste von Texten, „Zeile 12: …“ oder „paths./orders.get: …“). |
| Controller | Policy verweigert | 404 (E-08) |
| Job | `SpecException` | `failed` + `error_message` + `fail()` (E-47) |
| Job | sonstiges | `failed()`-Hook, allgemeine Meldung, Exception landet in `failed_jobs` |
| CI-API | Auth / Validierung / keine Basis / Limit | 401 / 422 / 409 / 429, JSON nach [9.3](#k9-3) |
| Frontend | Fehlerstatus vom Server | Inline-Banner mit `t('errors.generic')`, kein Stacktrace |

<a id="k6-4-4"></a>
#### 6.4.4 Logging

- Kanal `spec` (`daily`, `storage/logs/spec.log`, 14 Tage). Nur über `App\Services\SpecLog` beschreiben.
- `SpecLog::event(string $event, array $context)` lässt **nur** die Schlüssel `api_id`, `version_id`, `comparison_id`, `consumer_id`, `duration_ms`, `operation_count`, `fingerprint_count`, `change_count`, `breaking_count`, `potential_count`, `verdict`, `error_key`, `outcome` durch. Alle anderen Schlüssel werden verworfen.
- Ereignisse: `version.parsed`, `version.failed`, `comparison.done`, `comparison.failed`, `ci.check` (O-02), `ai.note` (O-05).
- Verboten: Spec-Inhalte, Dateinamen der Nutzerin, `params` von Fehlern, Tokens, E-Mail-Adressen.

<a id="k6-4-5"></a>
#### 6.4.5 Zeit und IDs

- Alle Zeitstempel in UTC (`APP_TIMEZONE=UTC`). Die UI formatiert sie mit `Intl.DateTimeFormat('de-DE')`.
- Dateinamen: `specs/` + `Str::uuid()` + `.yaml` oder `.json`.

<a id="k6-4-6"></a>
#### 6.4.6 Commits und Branches

- Arbeit auf `main`; gepusht wird erst nach HP-1 und danach nach jedem Schritt.
- Nachricht: `S-nn: <type>(<scope>): <kurz, Präsens, deutsch>`. `type` ∈ `feat`, `fix`, `test`, `test(red)`, `chore`, `docs`, `refactor`, `ci`. Beispiel: `S-07: feat(spec): SpecParser mit Tiefen- und Knotenlimit`.
- Keine Commits mit roten Tests außer `test(red)` in S-06.
- Tags: `v0.1.0` in S-37 nach HP-8.

---

<a id="k7"></a>
## 7. Datenmodell

> **Lernteil:** *Was:* sechs eigene MVP-Tabellen und zwei optionale (FACT §10), dazu die Tabellen von Kit und Framework (`users`, `sessions`, `jobs`, `failed_jobs` …). *Warum:* Die Fingerprints liegen als JSON an der Version. Dann muss ein Vergleich die Datei nicht erneut parsen, und der Diff ist reproduzierbar. *Alternative:* Fingerprints als eigene Tabelle mit einer Zeile je Eintrag. Das ist abfragbar, aber bei 20 000 Einträgen je Version unnötig schwer. *Interviewfrage:* „Warum ein Unique-Index auf `(api_id, spec_hash)`?“ Antwort: Er verhindert doppelte Uploads auch bei gleichzeitigen Requests, weil die Datenbank die Regel durchsetzt und nicht nur die Anwendung (FACT §10).

<a id="k7-1"></a>
### 7.1 Überblick und Beziehungen

```
users 1───* apis 1───* api_versions
                 │ 1───* comparisons *───1 api_versions (base_version_id)
                 │            │      *───1 api_versions (target_version_id)
                 │            └ 1───* changes
                 │ 1───* consumers 1───* consumer_usages
                 │ 1───* ci_tokens            (O-01)
comparisons 1───* ai_notes *───1 consumers    (O-05)
```

Löschverhalten: Alle Fremdschlüssel sind `ON DELETE CASCADE`. Die Dateien im Speicher entfernt `AccountDeletionService` ([S-21](#s-21)) nach dem Commit. Einzelne Löschungen von APIs oder Versionen gibt es im MVP nicht ([2.3](#k2-3)). Consumer können gelöscht werden; ihre Usages (und `ai_notes`) kaskadieren mit.

Zeichensatz: `utf8mb4`, Kollation `utf8mb4_unicode_ci` (Laravel-Standard für `mariadb`; in S-02 prüfen). JSON-Spalten über `$table->json()`; MariaDB speichert JSON als `LONGTEXT` mit Gültigkeitsprüfung (INFERENCE, in S-15 mit `SHOW CREATE TABLE` protokollieren).

<a id="k7-2"></a>
### 7.2 Tabellen

Migrationsdateien werden mit `php artisan make:migration <name>` in dieser Reihenfolge erzeugt (der Zeitstempel kommt automatisch): `create_apis_table`, `create_api_versions_table`, `create_comparisons_table`, `create_changes_table`, `create_consumers_table`, `create_consumer_usages_table`; optional `create_ci_tokens_table` (O-01), `create_ai_notes_table` und `add_ai_opt_in_to_apis_table` (O-05).

#### 7.2.1 `users` (Kit, unverändert)

Spalten wie vom Kit geliefert (u. a. `id`, `name`, `email` unique, `password`, `remember_token`, Zeitstempel sowie die 2FA- und Passkey-Spalten des Kits). **Keine Änderung.** Beziehung: `User::apis(): HasMany` wird in S-15 ergänzt.

#### 7.2.2 `apis`

| Spalte | Typ | Null | Standard | Index / FK | Bemerkung |
|---|---|---|---|---|---|
| id | bigint unsigned AI | nein | – | PK | |
| user_id | bigint unsigned | nein | – | FK `users.id` cascade, Index | Besitzer |
| name | varchar(100) | nein | – | – | Pflicht, 2–100 Zeichen |
| slug | varchar(120) | nein | – | **unique** | `Str::slug(name)` (max. 100) + `-` + 6 Zeichen `[a-z0-9]` (E-07) |
| description | text | ja | null | – | max. 1000 Zeichen |
| ai_opt_in | boolean | nein | false | – | **nur O-05** (E-11) |
| created_at, updated_at | timestamp | ja | – | – | |

#### 7.2.3 `api_versions`

| Spalte | Typ | Null | Standard | Index / FK | Bemerkung |
|---|---|---|---|---|---|
| id | bigint unsigned AI | nein | – | PK | |
| api_id | bigint unsigned | nein | – | FK `apis.id` cascade | |
| label | varchar(50) | nein | – | unique `(api_id, label)` (E-11) | z. B. `v1`, `2026-10-22` |
| spec_hash | char(64) | nein | – | **unique `(api_id, spec_hash)`** (FACT §10) | `hash('sha256', $raw)` über die Rohbytes |
| storage_path | varchar(255) | nein | – | – | `specs/{uuid}.yaml\|json` auf Disk `local` |
| openapi_version | varchar(20) | ja | null | – | nach dem Parsen, z. B. `3.0.3` |
| status | varchar(20) | nein | `pending` | Index `(api_id, status)` | Enum `VersionStatus`: `pending`, `parsed`, `failed` |
| error_message | text | ja | null | – | übersetzter Text (E-46), max. 2000 Zeichen |
| fingerprints | json | ja | null | – | Format [8.4.2](#k8-4-2) |
| operation_count | int unsigned | nein | 0 | – | Anzahl `operation`-Fingerprints |
| created_at, updated_at | timestamp | ja | – | – | |

Model `ApiVersion`: Casts `status => VersionStatus::class`, `fingerprints => 'array'`. Accessor `fingerprintsObject(): Fingerprints`. `$hidden = ['fingerprints']`. Grund: Das große JSON soll nicht versehentlich in Inertia-Props landen.

#### 7.2.4 `comparisons`

| Spalte | Typ | Null | Standard | Index / FK | Bemerkung |
|---|---|---|---|---|---|
| id | bigint unsigned AI | nein | – | PK | |
| api_id | bigint unsigned | nein | – | FK `apis.id` cascade; Index `(api_id, created_at)` | Redundanz für gescopte Bindings |
| base_version_id | bigint unsigned | nein | – | FK `api_versions.id` cascade | alte Version |
| target_version_id | bigint unsigned | nein | – | FK `api_versions.id` cascade; **unique `(base_version_id, target_version_id)`** | neue Version |
| status | varchar(20) | nein | `pending` | – | Enum `ComparisonStatus`: `pending`, `running`, `done`, `failed` |
| verdict | varchar(10) | ja | null | – | Enum `Verdict`: `pass`, `review`, `block`; gesetzt bei `done` |
| breaking_count | int unsigned | nein | 0 | – | offene breaking-Änderungen (E-31) |
| potential_count | int unsigned | nein | 0 | – | offene potenzielle Änderungen |
| error_message | text | ja | null | – | E-11 |
| created_at, updated_at | timestamp | ja | – | – | |

#### 7.2.5 `changes`

| Spalte | Typ | Null | Standard | Index / FK | Bemerkung |
|---|---|---|---|---|---|
| id | bigint unsigned AI | nein | – | PK | |
| comparison_id | bigint unsigned | nein | – | FK `comparisons.id` cascade; **Index `(comparison_id, severity)`** (FACT §10) | |
| rule | varchar(50) | nein | – | – | Regel-`id()`, z. B. `response_field_removed` |
| code | varchar(3) | nein | – | – | `R01`…`R12` (Ergänzung, erleichtert Sortierung und Anzeige) |
| severity | varchar(20) | nein | – | (im Index) | `breaking`, `potential`, `compatible` |
| location | varchar(1024) | nein | – | – | kanonisch ([8.4.1](#k8-4-1)) |
| display_location | varchar(1024) | nein | – | – | Originalnamen (E-11) |
| before | json | ja | null | – | |
| after | json | ja | null | – | |
| accepted_at | timestamp | ja | null | – | O-04 |
| accepted_reason | varchar(500) | ja | null | – | O-04 |
| created_at, updated_at | timestamp | ja | – | – | |

Ein Hinweis zur Ergänzung `code`: Die Ideendatei nennt nur `rule`. `code` ist ein abgeleiteter, redundanter Wert. Wegen der Kennzeichnungspflicht wird er als Teil von E-11 geführt.

#### 7.2.6 `consumers`

| Spalte | Typ | Null | Standard | Index / FK | Bemerkung |
|---|---|---|---|---|---|
| id | bigint unsigned AI | nein | – | PK | |
| api_id | bigint unsigned | nein | – | FK `apis.id` cascade; unique `(api_id, name)` | |
| name | varchar(100) | nein | – | (im Unique) | |
| contact_note | varchar(500) | ja | null | – | FACT §10 |
| created_at, updated_at | timestamp | ja | – | – | |

#### 7.2.7 `consumer_usages`

| Spalte | Typ | Null | Standard | Index / FK | Bemerkung |
|---|---|---|---|---|---|
| id | bigint unsigned AI | nein | – | PK | |
| consumer_id | bigint unsigned | nein | – | FK `consumers.id` cascade; unique `(consumer_id, location_prefix)` | |
| location_prefix | varchar(512) | nein | – | (im Unique; 512 × 4 Byte = 2048 Byte < InnoDB-Grenze 3072, INFERENCE) | Location oder Präfix ([8.4.1](#k8-4-1)); auch virtuelle Gruppen `… › param`, `… › response` ([10.4.7](#k10-4-7)) |
| created_at, updated_at | timestamp | ja | – | – | |

Grenzen: höchstens 500 Präfixe je Consumer (Validierung in `UpdateConsumerRequest`).

#### 7.2.8 `ci_tokens` (O-01)

| Spalte | Typ | Null | Standard | Index / FK | Bemerkung |
|---|---|---|---|---|---|
| id | bigint unsigned AI | nein | – | PK | |
| api_id | bigint unsigned | nein | – | FK `apis.id` cascade | |
| name | varchar(100) | nein | – | – | z. B. „GitHub Actions“ |
| token_hash | char(64) | nein | – | **unique** | `sha256` des Klartexts (E-38) |
| last_used_at | timestamp | ja | null | – | |
| revoked_at | timestamp | ja | null | – | gesetzt beim Widerruf, Datensatz bleibt |
| created_at, updated_at | timestamp | ja | – | – | |

#### 7.2.9 `ai_notes` (O-05)

| Spalte | Typ | Null | Standard | Index / FK | Bemerkung |
|---|---|---|---|---|---|
| id | bigint unsigned AI | nein | – | PK | |
| comparison_id | bigint unsigned | nein | – | FK cascade | |
| consumer_id | bigint unsigned | nein | – | FK cascade; unique `(comparison_id, consumer_id, input_hash)` | |
| input_hash | char(64) | nein | – | (im Unique) | `sha256` der kanonischen JSON-Eingabe (Cache, FACT §11) |
| content | json | nein | – | – | Schema [9.5](#k9-5) |
| model | varchar(100) | nein | – | – | `fake`, `fallback-templates` oder Ollama-Modellname |
| created_at, updated_at | timestamp | ja | – | – | |

<a id="k7-3"></a>
### 7.3 Statuswerte und Übergänge

```
VersionStatus:    pending ──(Job ok)──► parsed
                     └────(Fehler)────► failed
ComparisonStatus: pending ──► running ──► done
                                 └──────► failed
Verdict (nur bei done): pass | review | block   (wird bei refresh neu berechnet)
```

Es gibt keine weiteren Übergänge. Ein erneutes Analysieren oder ein Retry ist im MVP nicht vorgesehen. Die Jobs haben `#[Tries(1)]`, und bei einem Fehler wird die Version neu hochgeladen.

<a id="k7-4"></a>
### 7.4 Beispieldatensätze (Demo, [12.5](#k12-5))

```
apis:            (1, user 1, 'Order Service', 'order-service-k3m9qa', 'Bestellungen und Positionen')
api_versions:    (1, api 1, 'v1', '<sha256 v1>', 'specs/<uuid>.yaml', '3.0.3', 'parsed', null, {…}, 3)
                 (2, api 1, 'v2', '<sha256 v2>', 'specs/<uuid>.yaml', '3.0.3', 'parsed', null, {…}, 3)
comparisons:     (1, api 1, base 1, target 2, 'done', 'block', breaking_count 3, potential_count 1)
changes:         (…, 1, 'response_field_type_changed', 'R08', 'breaking',
                  'GET /orders/{} › response.200.items[].price',
                  'GET /orders/{orderId} › response.200.items[].price',
                  {"type":"number"}, {"type":"string"}, null, null)
consumers:       (1, api 1, 'Web-Shop', 'Team Frontend'), (2, api 1, 'Mobile-App', 'Team Mobile')
consumer_usages: (1, consumer 1, 'GET /orders'), (2, consumer 2, 'GET /orders/{} › response.200.items[].price'), …
```

Die vollständigen Demo-Daten und die erwarteten Änderungen stehen in [12.5](#k12-5).

---

<a id="k8"></a>
## 8. Fachlogik-Spezifikation

> **Lernteil – was, warum, Alternative, Interviewfrage**
> *Was:* Die Kette `SpecParser → SpecValidator → Normalizer (Fingerprints) → DiffEngine (Regeln) → ImpactCalculator → VerdictCalculator` als reine PHP-Klassen ohne Laravel-Abhängigkeit (FACT, Ideendatei §9).
> *Warum:* Deterministisch, schnell testbar, Kern des Portfolios (FACT, §4 „Eigene, testbare Diff-Engine“).
> *Alternative:* Fertige Bibliothek oder `oasdiff` als Binary aufrufen. Damit wäre die Eigenleistung kleiner und eine Laufzeitabhängigkeit dazu gekommen. Der Kern des Projekts wäre zugekauft (siehe ADR in [15.6](#k15-6)).
> *Mögliche Interviewfrage:* „Warum vergleichen Sie Fingerprints statt der Rohdokumente?“ Antwort: Erst die Normalisierung macht semantisch gleiche Dokumente gleich (`$ref`, `allOf`, Platzhalternamen). Danach ist der Vergleich ein einfacher Mengenvergleich über Schlüssel.

<a id="k8-1"></a>
### 8.1 Pipeline und Klassen (verbindlich)

| Klasse (Namespace `App\Domain\Spec\…`) | Methode (Signatur) | Verantwortung | Wirft |
|---|---|---|---|
| `Parsing\SpecParser` | `parse(string $raw, SpecFormat $format): array` | JSON/YAML → PHP-Array. Formatlimits | `SpecSyntaxException`, `SpecLimitException` |
| `Parsing\SpecFormat` (enum) | `Json`, `Yaml`; `static fromFilename(string): self`, `static detect(string $raw): self` | Formatwahl | – |
| `Parsing\SpecLimits` | `assertWithinLimits(array $doc): void` | Knoten- und Tiefenlimit (iterativ) | `SpecLimitException` |
| `Validation\SpecValidator` | `validate(array $doc): ValidatedSpec` | Minimalvalidierung V01–V11 ([8.3](#k8-3)) | `SpecValidationException` (Liste von `ValidationIssue`) |
| `Validation\ValidatedSpec` | `readonly array $doc; readonly string $openapiVersion; readonly bool $is31` | Ergebnis der Validierung | – |
| `Normalization\RefResolver` | `resolve(string $ref, ResolutionContext $ctx): array\|CycleMarker` | interne `$ref`, Zyklen, Tiefe | `SpecLimitException`, `SpecValidationException` |
| `Normalization\PathNormalizer` | `normalize(string $path): string` | Platzhalter → `{}` ([8.5](#k8-5)) | – |
| `Normalization\SchemaFlattener` | `flatten(array $schema, string $location, Side $side, bool $required, ResolutionContext $ctx, FingerprintsBuilder $out): void` | Schema-Baum → Feld-Fingerprints, `allOf`, `oneOf` | `SpecLimitException` |
| `Normalization\Normalizer` | `normalize(ValidatedSpec $spec): Fingerprints` | Operationen, Parameter, Bodies, Responses | wie oben |
| `Model\Fingerprint` | readonly VO ([8.4.2](#k8-4-2)) | ein Eintrag | – |
| `Model\Fingerprints` | `get(string $loc): ?Fingerprint`, `has()`, `all(): array<string,Fingerprint>`, `operations(): list<string>`, `toArray(): array`, `static fromArray(array): self`, `count(): int` | geordnete Map Location → Fingerprint | – |
| `Model\Location` | `static segments(string $loc): list<string>`, `static opKey(string $loc): string`, `static parent(string $loc): ?string`, `static isPrefix(string $a, string $b): bool`, `static escape(string $name): string`, `static normalizeInput(string $raw): string` | Location-Grammatik ([8.4.1](#k8-4-1)) | `InvalidLocationException` |
| `Diff\Rule` (interface) | `id(): string`, `code(): string`, `apply(Fingerprints $old, Fingerprints $new): array` (Rückgabe `list<Change>`) | eine Regel | – |
| `Diff\Rules\R01OperationRemoved` … `R12ResponseStatusRemoved` | implementieren `Rule` | [8.6](#k8-6) | – |
| `Diff\Change` | readonly VO: `string $rule`, `string $code`, `Severity $severity`, `string $location`, `string $displayLocation`, `?array $before`, `?array $after` | eine erkannte Änderung | – |
| `Diff\Severity` (enum, string-backed) | `Breaking='breaking'`, `Potential='potential'`, `Compatible='compatible'`; `rank(): int` (0,1,2) | Schweregrad | – |
| `Diff\DiffEngine` | `__construct(iterable $rules)`, `compare(Fingerprints $old, Fingerprints $new): list<Change>` | alle Regeln, Kaskadenfilter, Sortierung | – |
| `Diff\CascadeFilter` | `filter(list<Change>): list<Change>` | Folgeänderungen unterdrücken ([8.6.0](#k8-6-0)) | – |
| `Impact\ImpactCalculator` | `calculate(list<Change> $changes, array<int,list<string>> $usagesByConsumer): ImpactMatrix` | Präfixabgleich ([8.8](#k8-8)) | – |
| `Impact\ImpactMatrix` | `affectedConsumers(int $changeIndex): list<int>`, `changesFor(int $consumerId): list<int>`, `toArray()` | Ergebnis | – |
| `Verdict\VerdictCalculator` | `calculate(list<ChangeState> $changes, ImpactMatrix $m, int $consumerCount): VerdictResult` | pass/review/block ([8.7](#k8-7)) | – |
| `Verdict\Verdict` (enum) | `Pass='pass'`, `Review='review'`, `Block='block'` | Urteil | – |

Alle Ausnahmen erben von `App\Domain\Spec\SpecException` (abstract, `extends \RuntimeException`). Fehlermeldungen in Ausnahmen sind **Übersetzungsschlüssel mit Parametern** (`getMessageKey(): string`, `getParams(): array`), **nie** Ausschnitte aus der Spezifikation (siehe [11.9](#k11)). Grund: Ausnahmetexte landen in `failed_jobs` und im Log.

**Datenfluss (verbindlich):**

```
raw string ──SpecParser──► array ──SpecLimits──► array ──SpecValidator──► ValidatedSpec
ValidatedSpec ──Normalizer(RefResolver, PathNormalizer, SchemaFlattener)──► Fingerprints
(Fingerprints alt, Fingerprints neu) ──DiffEngine(12 Rules, CascadeFilter)──► list<Change>
(list<Change>, Usages) ──ImpactCalculator──► ImpactMatrix ──VerdictCalculator──► VerdictResult
```

<a id="k8-2"></a>
### 8.2 Parsing und Limits

**Formatwahl** (ENTSCHEIDUNG E-12): Bei Datei-Uploads entscheidet die Endung (`.json` → JSON, `.yaml`/`.yml` → YAML). Bei eingefügtem Text gilt: Ist das erste Nicht-Leerzeichen `{`, wird JSON angenommen, sonst YAML. JSON ist eine Teilmenge von YAML 1.2, aber die JSON-Fehlermeldungen sind präziser. Darum wird JSON zuerst erkannt.

**JSON** (FACT, Signatur siehe [5.4](#k5-4)): `json_decode($raw, true, $maxDepth, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING)` mit `$maxDepth = $this->limits->maxDepth` (64). `Limits` kommt per Konstruktor, die Domain ruft nie `config()` auf ([6.2](#k6-2)). Ein `JsonException` wird zu `SpecSyntaxException('spec.syntax.json', ['detail' => $e->getMessage()])`. Die Meldung von `json_last_error_msg()` enthält keine Dokumentinhalte (INFERENCE: PHP meldet nur den Fehlertyp, z. B. „Syntax error“). Eine Zeilennummer gibt es bei JSON nicht. Die UI zeigt dann „Zeile unbekannt“ (ENTSCHEIDUNG E-13).

**YAML** (Signatur und Flags: FACT, [5.4](#k5-4)):

```php
Yaml::parse(
    $raw,
    Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE,          // !php/object, !php/const, !php/enum → Exception statt still null
    $this->limits->maxDepth,          // $maxNestingLevel = 64 (Bibliotheks-Standard 128)
    $this->limits->yamlMaxAliases,    // $maxAliasesForCollections = 128 (Bibliotheks-Standard)
);
```

- Verboten sind `PARSE_OBJECT`, `PARSE_OBJECT_FOR_MAP`, `PARSE_CONSTANT` und `PARSE_CUSTOM_TAGS` (FACT, Ideendatei §12; die Symfony-Doku warnt ausdrücklich vor `PARSE_OBJECT` bei nicht vertrauenswürdigen Eingaben).
- `PARSE_EXCEPTION_ON_INVALID_TYPE` ist eine ENTSCHEIDUNG (E-35). Ohne dieses Flag würden `!php/…`-Tags still zu `null`, und die Nutzerin bekäme keine Rückmeldung.
- Ein `ParseException` wird zu `SpecSyntaxException('spec.syntax.yaml', ['line' => $e->getParsedLine()])`.
- Den Originaltext der Exception übernehmen wir **nicht**, auch nicht als `$previous`, weil er einen Ausschnitt (Snippet) des Dokuments enthält (FACT: `ParseException` speichert `snippet`, [5.4](#k5-4)).
- Mindestversion `symfony/yaml` ist `^8.1`. Grund: Erst die Versionen nach CVE-2026-45304 („Billion Laughs“) enthalten die Alias- und Tiefenlimits (FACT, [5.4](#k5-4)).

**Wurzel:** Das Ergebnis muss ein assoziatives Array sein (ein YAML-Mapping bzw. ein JSON-Objekt). Sonst gilt `SpecValidationException` mit Issue `('', 'spec.validation.root_not_object')`.

**Limits** (`SpecLimits::assertWithinLimits`), iterativ mit eigenem Stack, ohne Rekursion:

| Limit | Konfig-Schlüssel (`config/contractlens.php`) | Wert | Meldungsschlüssel |
|---|---|---|---|
| Rohgröße | `limits.max_bytes` | 2 097 152 (2 MB, FACT §12) | `spec.limit.size` |
| Verschachtelungstiefe | `limits.max_depth` | 64 | `spec.limit.depth` |
| Knotenzahl (Skalare + Arrays, nach Alias-Expansion gezählt) | `limits.max_nodes` | 200 000 | `spec.limit.nodes` |
| `$ref`-Kettentiefe | `limits.max_ref_depth` | 50 (FACT §12 „z. B. 50“) | `spec.limit.ref_depth` |
| Fingerprints je Version | `limits.max_fingerprints` | 20 000 | `spec.limit.fingerprints` |
| Feldtiefe im Schema (Segmente) | `limits.max_schema_depth` | 32 | – (Abschneiden, Flag `truncated`) |

ENTSCHEIDUNG E-14: Die Werte 64, 200 000, 20 000 und 32 sind eigene Festlegungen (die Ideendatei nennt nur „Tiefen- und Knotenlimit“). Begründung: Reale große Spezifikationen haben meist deutlich unter 100 000 Knoten (INFERENCE, nicht gemessen). Die Werte stehen in der Konfiguration und lassen sich ändern.

**Schutz gegen „Billion Laughs“ in drei Schichten:**
1. Der Form Request verwirft Dateien über 2 MB, bevor geparst wird.
2. `symfony/yaml` ab 8.0.12 begrenzt Collection-Aliase (128) und die Verschachtelung (FACT, [5.4](#k5-4)). Skalar-Aliase sind laut Advisory unbegrenzt, weil sie kein exponentielles Wachstum erzeugen.
3. `SpecLimits` zählt *logische* Knoten (Alias-Kopien mitgezählt) und bricht beim 200 001. Knoten ab. Hintergrund (INFERENCE): PHP kopiert Arrays erst beim Schreiben (Copy-on-Write). Der Speicher bleibt also klein, aber jede Traversierung läuft über alle logischen Knoten. Das Limit begrenzt deshalb die Laufzeit aller späteren Schritte. Geprüft wird das in [S-07](#s-07) mit `tests/Fixtures/invalid/billion_laughs.yaml`.

| Konfig-Schlüssel | Wert |
|---|---|
| `limits.yaml_max_aliases` | 128 |

<a id="k8-3"></a>
### 8.3 Minimalvalidierung (`SpecValidator`)

Die Prüfung sammelt höchstens 20 Issues und bricht dann ab. `ValidationIssue` hat die Felder `string $path` (Punktnotation wie `paths./orders.get.responses`, FACT §8), `string $messageKey`, `array $params` und `?int $line` (nur bei Syntaxfehlern belegt).

| ID | Bedingung | Pfad | Schlüssel (`lang/de/spec.php`) | deutscher Text (Vorschlag) |
|---|---|---|---|---|
| V01 | Schlüssel `swagger` vorhanden | `swagger` | `validation.swagger2` | „Swagger/OpenAPI 2.0 wird nicht unterstützt. Bitte nach OpenAPI 3.0 oder 3.1 konvertieren.“ |
| V02 | `openapi` fehlt oder ist kein String | `openapi` | `validation.openapi_missing` | „Pflichtfeld `openapi` fehlt.“ |
| V03 | `openapi` passt nicht auf `/^3\.[01]\.\d+$/` | `openapi` | `validation.openapi_unsupported` | „OpenAPI-Version :version wird nicht unterstützt (nur 3.0.x und 3.1.x).“ |
| V04 | `paths` fehlt | `paths` | `validation.paths_missing` | „ContractLens benötigt das Feld `paths`.“ |
| V05 | `paths` ist kein Mapping oder leer | `paths` | `validation.paths_empty` | „`paths` enthält keine Pfade.“ |
| V06 | Pfadschlüssel beginnt nicht mit `/` | `paths.<key>` | `validation.path_slash` | „Pfad muss mit `/` beginnen.“ |
| V07 | Pfadeintrag ist kein Mapping | `paths.<key>` | `validation.path_item` | „Pfadeintrag muss ein Objekt sein.“ |
| V08 | ein `$ref`-Wert beginnt nicht mit `#` | Pfad des `$ref` | `validation.ref_external` | „Externe Referenz wird nicht unterstützt (nur `#/…`).“ |
| V09 | interne `$ref` zeigt ins Leere | Pfad des `$ref` | `validation.ref_unresolvable` | „Referenz :ref existiert nicht.“ |
| V10 | `responses` vorhanden, aber kein Mapping | `paths.<p>.<m>.responses` | `validation.responses` | „`responses` muss ein Objekt sein.“ |
| V11 | zwei Pfade werden nach [8.5](#k8-5) gleich | `paths.<key2>` | `validation.path_duplicate` | „Pfad ist gleichwertig zu :other (nur Platzhalternamen unterscheiden sich).“ |

Hinweise:
- In V09 ist `:ref` ein Pfad, den die Nutzerin selbst geschrieben hat. Er darf in der UI erscheinen, aber nicht ins Log (das gilt für alle `params`, siehe [11.9](#k11)).
- V03: OpenAPI 3.2 wird abgelehnt. Ob 3.2 existiert, steht in [5.4](#k5-4). Die Unterstützung von 3.2 ist **nicht** Teil des Umfangs (die Ideendatei nennt nur 3.0/3.1).
- V08 deckt den Fehlerfall „externe `$ref`“ aus §13 ab.

<a id="k8-4"></a>
### 8.4 Normalisierung und Fingerprints

<a id="k8-4-1"></a>
#### 8.4.1 Location-Grammatik (zentral, wird überall referenziert)

Eine **Location** ist der stabile Schlüssel eines Fingerprints und einer Änderung. Sie ist zugleich der Wert von `consumer_usages.location_prefix`. Das Format folgt dem Beispiel der Ideendatei (`GET /orders/{id} › response.200.items[].price`, §10).

```
location   = opKey [ SEP section ]
SEP        = " › "                         ; Leerzeichen, U+203A, Leerzeichen
opKey      = METHOD " " normPath           ; METHOD in GROSSBUCHSTABEN, normPath siehe 8.5
section    = "param." in "." pname         ; in ∈ query|header|path|cookie
           | "request" fieldpath?          ; Request-Body (Wurzel)
           | "response." status fieldpath? ; status = "200", "4XX", "default" …
fieldpath  = 1*( "." name | "[]" )
pname      = name | "#" 1*DIGIT            ; Pfadparameter positionsbasiert: "#1", "#2"
name       = escaped property/parameter name
```

**Escaping in `name`** (ENTSCHEIDUNG E-15): `~` → `~0`, `.` → `~1`, `[` → `~2`, `]` → `~3`, `›` → `~4`. Header-Namen werden kleingeschrieben (HTTP-Header sind case-insensitiv).

**Segmentierung** (`Location::segments`): Das erste Segment ist der `opKey`. Danach wird der Abschnitt an `.` getrennt, und jedes `[]` wird ein eigenes Segment.

| Location | Segmente |
|---|---|
| `GET /orders/{}` | `["GET /orders/{}"]` |
| `GET /orders/{} › response.200.items[].price` | `["GET /orders/{}", "response", "200", "items", "[]", "price"]` |
| `GET /orders/{} › response.200[]` | `["GET /orders/{}", "response", "200", "[]"]` |
| `POST /orders › param.header.x-request-id` | `["POST /orders", "param", "header", "x-request-id"]` |

`Location::isPrefix(a, b)` ist genau dann wahr, wenn `segments(a)` ein Anfangsstück von `segments(b)` ist (gleich lang zählt mit). Ein reiner Zeichenketten-Präfix genügt **nicht**: `…items` ist kein Präfix von `…itemsCount`.

`Location::normalizeInput(raw)`: wird für von Menschen eingegebene Präfixe (Ersatzlösung, CI) verwendet. Die Funktion trimmt, ersetzt ` > ` durch ` › `, schreibt die Methode groß und wendet [8.5](#k8-5) auf den Pfad an. Ein ungültiges Format führt zu `InvalidLocationException`.

<a id="k8-4-2"></a>
#### 8.4.2 Fingerprint-Format

`Fingerprint` (readonly) hat diese Felder:

| Feld | Typ | Bedeutung |
|---|---|---|
| `kind` | `'operation'\|'parameter'\|'request_body'\|'response'\|'field'` | Art |
| `side` | `'request'\|'response'\|null` | `null` nur bei `operation` |
| `display` | string | Anzeigeform mit Originalnamen, z. B. `GET /orders/{orderId}` oder `orderId` |
| `type` | string\|null | kanonischer Typ ([8.4.4](#k8-4-4)); bei `operation` null |
| `required` | bool | `parameter`: `required`; `request_body`: `requestBody.required`; `field`: im `required`-Array des Elternobjekts; `[]`-Einträge immer true; `response`: true |
| `enum` | list\<scalar\>\|null | sortierte Enum-Werte (Sortierung nach `json_encode`), `const v` wird zu `[v]` |
| `flags` | list\<string\> | Teilmenge von `cycle`, `composite`, `truncated`, `non_json` |

**Textform** (`Fingerprint::toLine(string $location)`), für README, Debugging und Snapshot-Tests:
`<location>: <type>[, required][, enum=<a|b>][ (flags)]`

**Beispiele** (Eingabe `GET /orders/{id}` mit Antwort `200`, Objekt `{ items: [ { price: number } ], status: enum }`, `items` und `price` sind Pflicht):

```
GET /orders/{}: operation
GET /orders/{} › param.path.#1: string, required
GET /orders/{} › param.query.expand: boolean
GET /orders/{} › response.200: object, required
GET /orders/{} › response.200.items: array, required
GET /orders/{} › response.200.items[]: object, required
GET /orders/{} › response.200.items[].price: number, required
GET /orders/{} › response.200.status: string, enum="open"|"paid"
```

**Speicherformat** (`api_versions.fingerprints`, JSON; `Fingerprints::toArray()`):

```json
{
  "format": 1,
  "openapi": "3.0.3",
  "entries": {
    "GET /orders/{}": {"kind":"operation","side":null,"display":"GET /orders/{id}","type":null,"required":true,"enum":null,"flags":[]},
    "GET /orders/{} › response.200.items[].price": {"kind":"field","side":"response","display":"price","type":"number","required":true,"enum":null,"flags":[]}
  }
}
```

Die Schlüssel in `entries` sind in der Erzeugungsreihenfolge sortiert: Pfade alphabetisch, Methoden in der Reihenfolge `get, put, post, delete, options, head, patch, trace`, danach Parameter, Request, Responses (Statuscodes alphabetisch) und Felder in der Reihenfolge der Schema-Properties (alphabetisch). `Fingerprints::fromArray` lehnt ein `format` ≠ 1 ab.

<a id="k8-4-3"></a>
#### 8.4.3 Ablauf `Normalizer::normalize`

1. Für jeden Pfadschlüssel `P` (alphabetisch sortiert) wird der Pfadeintrag dereferenziert (`$ref` im Path Item ist erlaubt, wenn intern).
2. Für jede Methode `m` aus `[get, put, post, delete, options, head, patch, trace]`, die als Schlüssel vorhanden ist:
   1. `opKey = strtoupper(m) . ' ' . PathNormalizer::normalize(P)`. Es entsteht ein Fingerprint `operation` mit `display = strtoupper(m) . ' ' . P`.
   2. **Parameter:** `parameters` des Path Items und der Operation werden zusammengeführt. Gleiches (`in`, `name`) auf Operationsebene überschreibt die Pfadebene. Jeden Parameter dereferenzieren.
      - `in` muss einer der Werte `query|header|path|cookie` sein, sonst wird der Parameter ignoriert.
      - Header `Accept`, `Content-Type` und `Authorization` werden ignoriert (FACT/INFERENCE gemäß OpenAPI-Parameter-Objekt, siehe [5.4](#k5-4)).
      - Pfadparameter erhalten den Namen `#n`. `n` ist die 1-basierte Position des Platzhalters `{…}` mit diesem Namen in `P`. Gibt es keinen solchen Platzhalter, wird der Parameter ignoriert.
      - `required`: Pfad → immer true, sonst `(bool)($param['required'] ?? false)`.
      - Schema: `$param['schema']`, sonst das Schema des ersten Eintrags in `$param['content']`. Typ und Enum kommen aus dem dereferenzierten Schema ([8.4.4](#k8-4-4)). Felder unterhalb eines Parameter-Schemas werden **nicht** erzeugt (ENTSCHEIDUNG E-16: Objekt-Parameter sind selten, der MVP vergleicht Parameter nur auf oberster Ebene).
   3. **Request-Body:** `requestBody` dereferenzieren. Medientyp wählen (ENTSCHEIDUNG E-17): zuerst `application/json`, sonst der erste Schlüssel, der auf `/^[^\/]+\/([^;]+\+)?json(;.*)?$/i` passt. Fehlt ein solcher Medientyp, entsteht nur ein Fingerprint `request` mit `type='unknown'` und Flag `non_json`. Sonst entsteht `request_body` an `opKey › request` mit `required = (bool)($rb['required'] ?? false)`, dann `SchemaFlattener::flatten(schema, 'opKey › request', Side::Request, …)`.
   4. **Responses:** Für jeden Statusschlüssel `S` (Zahlenbereiche wie `2xx` werden zu `2XX` großgeschrieben) gilt: dereferenzieren, Fingerprint `response` an `opKey › response.S` mit `required=true`. Medienwahl wie in 3. Mit Schema folgt `flatten(schema, 'opKey › response.S', Side::Response, …)`. Ohne Inhalt (z. B. `204`) gilt `type=null`.
3. Nach jedem Hinzufügen prüft der Normalizer `count > limits.max_fingerprints` und wirft dann `SpecLimitException('spec.limit.fingerprints')`.

**`SchemaFlattener::flatten`** (rekursiv bis `max_schema_depth`, Kontext trägt den `$ref`-Stack):
1. **Deref:** Solange `$ref` vorhanden ist, wird über `RefResolver` aufgelöst.
   - Zyklus: Die Ref steht bereits im Stack. Dann wird ein Fingerprint mit `type='object'` und Flag `cycle` erzeugt, und es geht **nicht** tiefer.
   - OpenAPI 3.0: Geschwister von `$ref` werden ignoriert. OpenAPI 3.1: Geschwister in Schema-Objekten werden wie `allOf: [ref, geschwister]` behandelt (FACT/INFERENCE, siehe [5.4](#k5-4); ENTSCHEIDUNG E-18).
2. **`allOf`:** Alle Teilschemata werden (rekursiv dereferenziert und selbst gemergt) zusammen mit den eigenen Schlüsseln des Schemas zusammengeführt (ENTSCHEIDUNG E-19):
   - `properties`: Vereinigung; bei gleichem Namen gewinnt der spätere Teil.
   - `required`: Vereinigung.
   - `type`: Ist er in allen Teilen, die ihn angeben, gleich, wird er übernommen. Bei Konflikt gilt `unknown` mit Flag `composite`.
   - `enum`: Der zuletzt angegebene Wert gilt.
   - `items`: Der zuletzt angegebene Wert gilt.
   - `nullable` (3.0): true nur, wenn **alle** Teile, die es angeben, true sind.
3. **`oneOf`/`anyOf`** vorhanden (nach dem Merge): `type='unknown'`, Flag `composite`, keine Kinder (FACT, Ideendatei §14 Tag 2: „`oneOf` als ‚unbekannt‘ markieren“; `anyOf` gleich behandelt, ENTSCHEIDUNG E-20).
4. Den Fingerprint an `location` schreiben (außer an der Body-/Response-Wurzel; dort trägt der bereits erzeugte `request_body`/`response`-Eintrag den Typ).
5. **Objekt** (Typmenge enthält `object` oder es gibt `properties`): Für jede Property `name` (alphabetisch) gilt:
   - Auf der Request-Seite werden Properties mit `readOnly: true` übersprungen, auf der Response-Seite Properties mit `writeOnly: true` (ENTSCHEIDUNG E-21, OpenAPI-Semantik).
   - Kind-Location `location . '.' . Location::escape(name)` (an der Wurzel `request.name` bzw. `response.200.name`), `required = in_array(name, required)`.
   - Rekursion.
6. **Array** (Typmenge enthält `array`): `items` → Kind-Location `location . '[]'`, `required=true`, Rekursion.
7. `additionalProperties`, `not`, `discriminator`, `format`, `pattern`, `minimum` usw. werden ignoriert (ENTSCHEIDUNG E-22, im README unter „Grenzen“).
8. Ist die Segmenttiefe größer als `max_schema_depth`, gibt es keine Rekursion mehr und der Fingerprint erhält das Flag `truncated`.

<a id="k8-4-4"></a>
#### 8.4.4 Kanonische Typen

1. `type` ist ein String → `{t}`. `type` ist ein Array (nur 3.1) → Menge der Elemente.
2. Nur bei 3.0.x: `nullable: true` → `null` wird ergänzt. Bei 3.1 wird `nullable` ignoriert (FACT/INFERENCE, siehe [5.4](#k5-4)).
3. Ohne `type`: Mit `properties` gilt `object`, mit `items` gilt `array`, sonst `any`.
4. Die Ausgabe ist sortiert nach der festen Reihenfolge `object, array, string, number, integer, boolean, null` und mit `|` verbunden, z. B. `string|null`.
5. Sonderwerte sind `any` (nicht eingeschränkt) und `unknown` (`oneOf`/`anyOf`/Konflikt/Nicht-JSON). **Regeln, die Typen vergleichen, ignorieren Paare, in denen `any` oder `unknown` vorkommt.** So gibt es keine Fehlalarme, bezahlt mit möglichen Fehlschlüssen in die andere Richtung. Das wird im README unter „Grenzen“ dokumentiert.

**Typ-Abdeckung** (für R05/R08): `covers(A, B)` ist wahr, wenn jedes `t ∈ B` in `A` enthalten ist **oder** `t = integer` ist und `number ∈ A`.
- *Erweiterung* (Request kompatibel): `covers(new, old)`.
- *Einengung* (Response kompatibel): `covers(old, new)`.

<a id="k8-4-5"></a>
#### 8.4.5 `$ref`-Auflösung (`RefResolver`)

- Es werden nur Werte akzeptiert, die mit `#/` beginnen. `#` allein bezeichnet die Wurzel und ist unzulässig (V08/V09).
- Pointer-Dekodierung (RFC 6901 im URI-Fragment): zuerst `rawurldecode`, dann Split an `/`, dann je Token `~1` → `/` und `~0` → `~`.
- Das Ziel muss ein Array sein, sonst gilt V09.
- `ResolutionContext` hat `list<string> $stack` und `int $depth`. Pro Auflösung wird `depth+1` gesetzt. Bei `> max_ref_depth` folgt `SpecLimitException('spec.limit.ref_depth')`. Steht die Ref bereits im Stack, wird `CycleMarker($ref)` zurückgegeben.
- Ein Ergebnis-Cache pro `normalize`-Aufruf (Ref → aufgelöstes Array) ist erlaubt. Die Zykluserkennung läuft trotzdem über den Stack.

**Beispiele (Unit-Tests in [S-09](#s-09))**

| Fall | Eingabe (Ausschnitt) | Erwartung |
|---|---|---|
| einfache Ref | `schema: {$ref: '#/components/schemas/Order'}` | Felder von `Order` erscheinen unter `response.200.*` |
| Kette | `A → B → C` | Felder von `C` erscheinen |
| Zyklus | `Node: {properties: {child: {$ref: '#/components/schemas/Node'}}}` | `response.200.child: object (cycle)`, keine weiteren Kinder, kein Fehler |
| escaped Pointer | `$ref: '#/components/schemas/a~1b'` | löst Schlüssel `a/b` auf |
| fehlend | `$ref: '#/components/schemas/Nope'` | `SpecValidationException` mit V09 |
| extern | `$ref: 'common.yaml#/X'` | V08 |
| zu tief | Kette mit 51 Gliedern | `SpecLimitException('spec.limit.ref_depth')` |

<a id="k8-5"></a>
### 8.5 Pfad-Normalisierung (`PathNormalizer`)

1. `trim`. Fehlt das führende `/`, wird es ergänzt (der Validator hat das bereits als V06 gemeldet; die Funktion selbst ist robust).
2. Mehrfache `/` werden zu einem zusammengefasst.
3. Ein abschließendes `/` wird entfernt, sofern der Pfad nicht nur `/` ist.
4. Jedes `\{[^}/]+\}` wird zu `{}`.
5. Groß- und Kleinschreibung bleibt erhalten (Pfade sind case-sensitiv).

| Eingabe | Ausgabe |
|---|---|
| `/orders/{id}` | `/orders/{}` |
| `/orders/{orderId}/` | `/orders/{}` |
| `/orders/{orderId}/items/{itemId}` | `/orders/{}/items/{}` |
| `/files/{name}.json` | `/files/{}.json` |
| `//orders` | `/orders` |
| `/` | `/` |

FACT (Ideendatei §15): `/{id}` und `/{orderId}` sind dieselbe Route, deshalb wird mit normalisierten Platzhaltern verglichen. Die Anzeige verwendet immer den Originalpfad der **neuen** Version (bei entfernten Elementen den der alten).

<a id="k8-6"></a>
### 8.6 Die 12 Regeln

<a id="k8-6-0"></a>
#### 8.6.0 Gemeinsame Festlegungen

- `O` = alte Fingerprints, `N` = neue Fingerprints, `L` = Location.
- *Request-Seite* sind die Arten `parameter`, `request_body` und `field` mit `side=request`. *Response-Seite* sind `response` und `field` mit `side=response`.
- Eine Regel gibt `list<Change>` zurück. `displayLocation` ist die Location mit Originalnamen: Die Anzeige von `opKey` wird ersetzt und Pfadparameter `#n` durch ihren Namen. Grundlage ist `N[L]` oder, falls nicht vorhanden, `O[L]`.
- `before`/`after` sind kompakte Arrays mit den für die Regel relevanten Feldern (`type`, `required`, `enum`, `removed`, `added`, `method`, `path`, `status`), sonst `null`.
- **Kaskadenfilter** (`CascadeFilter`, ENTSCHEIDUNG E-23): Eine Änderung C wird entfernt, wenn es eine andere Änderung C′ gibt, deren Location ein *echter* Segment-Präfix von C.location ist **und** deren Regel in {R01, R02, R07, R08, R12, R05, R06} liegt. Damit wird nur die oberste Ursache gemeldet (Beispiel: Entfernt man ein Objekt, erscheinen nicht zusätzlich alle seine Felder).
- **Sortierung** des Ergebnisses: `severity.rank` (breaking, potential, compatible), dann `location` (byteweise), dann `code`.
- Hinzufügungen (neue Operation, neues optionales Feld, neuer Statuscode) erzeugen **keine** Änderung. Die Ideendatei definiert dafür keine Regel. Das wird im README unter „Grenzen“ vermerkt.
- **Woher „kompatibel“ kommt** (ENTSCHEIDUNG E-24): Die Ideendatei nennt drei Schweregrade, aber 11 der 12 Regeln sind ihrem Namen nach brechend. Der Schweregrad „kompatibel“ entsteht deshalb nur in definierten Unterfällen von R05 (Typ-Erweiterung im Request) und R08 (Typ-Einengung in der Response). „Potenziell“ entsteht bei R11 (FACT) und bei R12 für Nicht-Erfolgscodes (ENTSCHEIDUNG).

**Fixture-Grundgerüst** (gilt für jede Fixture-Datei in [12.3](#k12-3); nur `paths`/`components` werden je Fall angegeben):

```yaml
openapi: 3.0.3          # in 3.1-Fällen: 3.1.0
info: { title: Fixture, version: "1" }
paths: { … }            # je Fall
components: { … }       # nur wenn angegeben
```

`expected.json` ist eine Liste in der Ergebnis-Sortierung mit den Feldern `code`, `rule`, `severity` und `location`. Der Test vergleicht **alle** Änderungen der gesamten Engine, nicht nur die der Zielregel. Dadurch erkennt er auch Fehlalarme anderer Regeln. Abkürzung in den Tabellen: `R200(x)` = `responses: {"200": {description: ok, content: {application/json: {schema: x}}}}`.

---

<a id="r01"></a>
#### R01 `operation_removed` – Operation entfernt · **breaking**

- **Definition:** Eine Operation `K` existiert in `O`, aber nicht in `N`, **und** zum normalisierten Pfad von `K` gibt es in `N` gar keine Operation mehr (der ganze Pfad ist weg).
- **Eingabe:** Fingerprints vom Typ `operation`. **Ausgabe:** je entfernter Operation eine Änderung an `L = K`, `before = {method, path}`, `after = null`.
- **Abgrenzung zu R02** (ENTSCHEIDUNG E-25): Die Ideendatei listet „Operation entfernt“ und „Methode entfernt“ getrennt, ohne sie gegeneinander abzugrenzen. Festlegung: R01 gilt, wenn der Pfad vollständig verschwunden ist. R02 gilt, wenn der Pfad bleibt und eine Methode fehlt.
- **Randfälle:** Wird nur der Platzhalter umbenannt, gibt es keine Änderung (Normalisierung). Ändert sich die Groß- und Kleinschreibung des Pfads, gilt das als Entfernung (case-sensitiv).

| Fall | `paths` alt | `paths` neu | erwartet |
|---|---|---|---|
| `r01_operation_removed/a_single` | `/orders/{id}: {get: {responses: {"200": {description: ok}}}}`, `/health: {get: {responses: {"200": {description: ok}}}}` | nur `/health` | `[{R01, operation_removed, breaking, "GET /orders/{}"}]` |
| `…/b_two_methods` | `/orders/{id}` mit `get` und `delete` (je `"200"`), plus `/health` | nur `/health` | 2 Einträge, sortiert: `DELETE /orders/{}`, `GET /orders/{}` |
| `…/c_placeholder_renamed` | `/orders/{id}: get` | `/orders/{orderId}: get` (Parameter `orderId`, `in: path`, string) – alt entsprechend `id` | `[]` |

<a id="r02"></a>
#### R02 `method_removed` – Methode entfernt · **breaking**

- **Definition:** `K ∈ O`, `K ∉ N`, und zum normalisierten Pfad von `K` existiert in `N` mindestens eine andere Operation.
- **Ausgabe:** `L = K`, `before = {method, path}`.
- **Randfälle:** Wird `PUT` durch `PATCH` ersetzt, entsteht R02 für `PUT`. Das neue `PATCH` wird nicht gemeldet.

| Fall | alt | neu | erwartet |
|---|---|---|---|
| `r02_method_removed/a_post_removed` | `/orders: {get: R200…, post: R200…}` | `/orders: {get: …}` | `[{R02, method_removed, breaking, "POST /orders"}]` |
| `…/b_put_to_patch` | `/orders/{id}: {get, put}` | `/orders/{id}: {get, patch}` | `[{R02, …, "PUT /orders/{}"}]` |
| `…/c_method_added` | `/orders: {get}` | `/orders: {get, post}` | `[]` |

<a id="r03"></a>
#### R03 `required_parameter_added` – Pflicht-Parameter neu · **breaking**

- **Definition:** `K ∈ O ∩ N`, Parameter-Location `L = K › param.<in>.<name>` mit `L ∈ N`, `L ∉ O` und `N[L].required = true`. `in ∈ {query, header, cookie}`. Pfadparameter können nicht neu sein, ohne dass sich `K` ändert.
- **Ausgabe:** `after = {in, name, type, required: true}`.
- **Randfälle:** Neue optionale Parameter erzeugen keine Änderung. Header-Namen werden kleingeschrieben verglichen. Ein umbenannter Parameter ergibt „neu“ (R03, falls Pflicht) und „alt entfernt“ (keine Regel).

| Fall | alt (`GET /orders` Parameter) | neu | erwartet |
|---|---|---|---|
| `r03_required_parameter_added/a_query` | keine | `{name: tenant, in: query, required: true, schema: {type: string}}` | `[{R03, …, "GET /orders › param.query.tenant"}]` |
| `…/b_optional_query` | keine | `{name: limit, in: query, schema: {type: integer}}` | `[]` |
| `…/c_header_case` | keine | `{name: X-Request-Id, in: header, required: true, schema: {type: string}}` | `[{R03, …, "GET /orders › param.header.x-request-id"}]` |

<a id="r04"></a>
#### R04 `parameter_became_required` – Parameter wird Pflicht · **breaking**

- **Definition:** `L ∈ O ∩ N`, Art `parameter`, `O[L].required = false`, `N[L].required = true`.
- **Ausgabe:** `before = {required: false}`, `after = {required: true}`.

| Fall | alt | neu | erwartet |
|---|---|---|---|
| `r04_parameter_became_required/a_explicit` | `status` query `required: false` | `required: true` | `[{R04, …, "GET /orders › param.query.status"}]` |
| `…/b_relaxed` | `required: true` | `required: false` | `[]` |
| `…/c_default_false` | `status` ohne `required` | `required: true` | 1 Eintrag wie a |

<a id="r05"></a>
#### R05 `parameter_type_changed` – Parametertyp geändert · **breaking** oder **kompatibel**

- **Definition:** `L ∈ O ∩ N`, Request-Seite (Parameter, `request_body`-Wurzel oder Request-Feld), beide Typen bekannt (nicht `any`/`unknown`), `O[L].type ≠ N[L].type`.
- **Schweregrad:** `compatible`, wenn `covers(new, old)` (Erweiterung), sonst `breaking`.
- **Umfang** (ENTSCHEIDUNG E-26): Die Ideendatei sagt „Parametertyp“. Die Regel deckt zusätzlich Request-Body-Felder ab, weil die Wirkung auf Clients dieselbe ist und sonst eine Typänderung im Body unerkannt bliebe. Es ist keine neue Regel, nur ein erweiterter Eingabebereich.

| Fall | alt | neu | erwartet |
|---|---|---|---|
| `r05_parameter_type_changed/a_int_to_string` | query `limit` `integer` | `string` | `[{R05, …, breaking, "GET /orders › param.query.limit"}]` |
| `…/b_int_to_number` | query `limit` `integer` | `number` | `[{R05, …, compatible, …}]` |
| `…/c_body_nullable_31` (openapi 3.1.0) | `POST /orders` Body `{type: object, properties: {note: {type: string}}}` | `note: {type: [string, "null"]}` | `[{R05, …, compatible, "POST /orders › request.note"}]` |

<a id="r06"></a>
#### R06 `required_request_field_added` – Request-Body-Pflichtfeld neu · **breaking**

- **Definition:** `L ∈ N`, Art `field` (ohne `[]`-Einträge) oder `request_body`, `side=request`, `N[L].required = true`, und (`L ∉ O` **oder** `O[L].required = false`), und `parent(L) ∈ O` (bei `request_body` muss `K ∈ O` gelten).
- **Umfang** (ENTSCHEIDUNG E-27): Die Regel erfasst „neu und Pflicht“ sowie „bisher optional, jetzt Pflicht“, ebenso `requestBody.required` false → true. Für Clients bricht beides gleich.
- **Randfälle:** Ein neues optionales Objekt mit Pflicht-Kind erzeugt keine Änderung (Elternteil neu ⇒ `parent ∉ O`).

| Fall | alt (`POST /orders` Body-Properties, required) | neu | erwartet |
|---|---|---|---|
| `r06_required_request_field_added/a_new_required` | `{sku: string}`, required `[sku]` | `+ customerId: string`, required `[sku, customerId]` | `[{R06, …, "POST /orders › request.customerId"}]` |
| `…/b_new_optional_object` | `{sku}` | `+ shipping: {type: object, required: [street], properties: {street: {type: string}}}` (shipping selbst optional) | `[]` |
| `…/c_became_required` | `{sku, email}`, required `[sku]` | required `[sku, email]` | `[{R06, …, "POST /orders › request.email"}]` |

<a id="r07"></a>
#### R07 `response_field_removed` – Response-Feld entfernt · **breaking**

- **Definition:** `L ∈ O`, `L ∉ N`, Art `field`, `side=response`, kein `[]`-Eintrag, `parent(L) ∈ N`.
- **Randfälle:** Ein neues `writeOnly: true` lässt das Feld aus der Response verschwinden, das gilt als Entfernung. Wird ein ganzes Objekt entfernt, meldet die Regel nur das Objekt (Kaskade). Ein Umbau in `allOf` + `$ref` mit gleicher Wirkung ergibt keine Änderung.

| Fall | alt (`GET /orders/{id}` `R200(Order)`) | neu | erwartet |
|---|---|---|---|
| `r07_response_field_removed/a_nested_price` | `Order: {properties: {items: {type: array, items: {type: object, properties: {price: {type: number}, sku: {type: string}}}}}}` | ohne `price` | `[{R07, …, "GET /orders/{} › response.200.items[].price"}]` |
| `…/b_object_removed` | `Order` mit `customer: {type: object, properties: {name, email}}` | ohne `customer` | 1 Eintrag `…response.200.customer` |
| `…/c_allof_refactor` | `Order: {type: object, properties: {id: string, total: number}}` | `Order: {allOf: [{$ref: '#/components/schemas/Base'}, {type: object, properties: {total: {type: number}}}]}`, `Base: {type: object, properties: {id: {type: string}}}` | `[]` |

<a id="r08"></a>
#### R08 `response_field_type_changed` – Response-Feldtyp geändert · **breaking** oder **kompatibel**

- **Definition:** `L ∈ O ∩ N`, Response-Seite (`response`-Wurzel oder Feld inklusive `[]`), beide Typen bekannt, verschieden.
- **Schweregrad:** `compatible`, wenn `covers(old, new)` (Einengung), sonst `breaking`.

| Fall | alt | neu | erwartet |
|---|---|---|---|
| `r08_response_field_type_changed/a_number_to_string` | `price: number` | `price: string` | `[{R08, …, breaking, "GET /orders/{} › response.200.price"}]` |
| `…/b_number_to_integer` | `price: number` | `price: integer` | `[{R08, …, compatible, …}]` |
| `…/c_nullable_added_30` | `note: {type: string}` | `note: {type: string, nullable: true}` | `[{R08, …, breaking, "…response.200.note"}]` |

<a id="r09"></a>
#### R09 `response_field_no_longer_required` – Response-Feld nicht mehr garantiert · **breaking**

- **Definition:** `L ∈ O ∩ N`, Art `field`, `side=response`, `O[L].required = true`, `N[L].required = false`.
- **Begründung des Schweregrads** (ENTSCHEIDUNG E-28): Clients, die das Feld voraussetzen, brechen. Das entspricht der Einordnung bei oasdiff (siehe [5.4](#k5-4)).

| Fall | alt | neu | erwartet |
|---|---|---|---|
| `r09_response_field_no_longer_required/a_price` | required `[id, price]` | required `[id]` | `[{R09, …, "…response.200.price"}]` |
| `…/b_became_required` | required `[id]` | required `[id, price]` | `[]` |
| `…/c_required_list_removed` | required `[id, price]` | kein `required` | 2 Einträge: `…response.200.id`, `…response.200.price` |

<a id="r10"></a>
#### R10 `request_enum_value_removed` – Enum-Wert entfernt (Request) · **breaking**

- **Definition:** `L ∈ O ∩ N`, Request-Seite (Parameter oder Feld), `O[L].enum` und `N[L].enum` nicht leer, `O.enum \ N.enum ≠ ∅`.
- **Ausgabe:** `before = {enum: O}`, `after = {enum: N, removed: [...]}`.
- **Randfälle:** Fällt `enum` ganz weg, ist das eine Erweiterung (keine Änderung). Kommt `enum` neu hinzu (alt unbeschränkt), ist das eine Einengung. Die Ideendatei hat dafür keine Regel, deshalb gibt es keine Änderung. Das ist als Grenze dokumentiert (UNKNOWN U-05: ob das später als eigene Regel gewünscht ist).

| Fall | alt | neu | erwartet |
|---|---|---|---|
| `r10_request_enum_value_removed/a_query` | query `status` enum `[open, paid, shipped]` | `[open, paid]` | `[{R10, …, "GET /orders › param.query.status"}]` mit `after.removed=["shipped"]` |
| `…/b_value_added` | Body-Feld `channel` enum `[web]` | `[web, app]` | `[]` |
| `…/c_enum_dropped` | query `status` enum `[open, paid]` | ohne enum | `[]` |

<a id="r11"></a>
#### R11 `response_enum_value_added` – Enum-Wert neu (Response) · **potenziell breaking**

- **Definition:** `L ∈ O ∩ N`, Response-Seite, `O.enum` und `N.enum` nicht leer, `N.enum \ O.enum ≠ ∅`.
- **Begründung** (FACT, Ideendatei §9 „potenziell“; Erklärung §17): Clients mit erschöpfendem `switch` können am unbekannten Wert scheitern. Tolerante Clients scheitern nicht.

| Fall | alt | neu | erwartet |
|---|---|---|---|
| `r11_response_enum_value_added/a_refunded` | response `status` enum `[open, paid]` | `[open, paid, refunded]` | `[{R11, …, potential, "…response.200.status"}]` |
| `…/b_value_removed` | `[open, paid]` | `[open]` | `[]` |
| `…/c_request_only` | query `status` enum `[open]` | `[open, paid]` | `[]` |

<a id="r12"></a>
#### R12 `response_status_removed` – Statuscode entfernt · **breaking** oder **potenziell**

- **Definition:** `K ∈ O ∩ N`, `L = K › response.S ∈ O`, `L ∉ N`.
- **Schweregrad** (ENTSCHEIDUNG E-29): `S` beginnt mit `2` oder `3` (inklusive `2XX`/`3XX`) → `breaking`, sonst (`1xx`, `4xx`, `5xx`, `default`) → `potential`.
- **Randfälle:** Felder unter dem entfernten Status werden vom Kaskadenfilter unterdrückt.

| Fall | alt | neu | erwartet |
|---|---|---|---|
| `r12_response_status_removed/a_200_to_201` | `GET /orders/{id}` `R200({type: object, properties: {id: {type: string}}})` | nur `"201"` mit gleichem Schema | `[{R12, …, breaking, "GET /orders/{} › response.200"}]` (kein R07) |
| `…/b_404_removed` | `"200"` und `"404"` | nur `"200"` | `[{R12, …, potential, "…response.404"}]` |
| `…/c_status_added` | `"200"` | `"200"`, `"404"` | `[]` |

**Zusätzliche Engine-Fixtures** (Ordner `tests/Fixtures/specs/_engine/`, gleiches Format):

| Fall | Zweck | erwartet |
|---|---|---|
| `_engine/identical` | identische Dateien | `[]` |
| `_engine/json_vs_yaml` | dieselbe Spezifikation alt als JSON, neu als YAML (`old.json`, `new.yaml`) | `[]` |
| `_engine/demo_order_service` | Demo-Daten v1 → v2 ([12.5](#k12-5)) | genau die Liste aus [12.5](#k12-5) |

<a id="k8-7"></a>
### 8.7 Urteilslogik (`VerdictCalculator`)

**Eingabe:** alle Änderungen eines Vergleichs mit Akzeptanzstatus (`ChangeState{change, accepted: bool}`), die `ImpactMatrix` und die Anzahl Consumer der API. **Offen** sind nicht akzeptierte Änderungen. Wie viele Consumer eine Änderung trifft, ergibt sich aus `ImpactMatrix`.

| Urteil | Bedingung (der Reihe nach geprüft) |
|---|---|
| `block` | Anzahl offener breaking-Änderungen mit ≥ 1 betroffenem Consumer ≥ `verdict.block_min_affecting` (Standard 1) **oder** (`consumerCount = 0` und ≥ 1 offene breaking-Änderung) |
| `review` | ≥ 1 offene breaking-Änderung ohne betroffenen Consumer **oder** ≥ `verdict.review_min_potential` (Standard 1) offene potenzielle Änderungen mit ≥ 1 betroffenem Consumer **oder** (`consumerCount = 0` und ≥ 1 offene potenzielle Änderung) |
| `pass` | sonst (auch wenn nur kompatible oder akzeptierte Änderungen vorliegen) |

ENTSCHEIDUNG E-30: Die Ideendatei nennt pass/review/block und das Beispiel „Blockieren – 2 Breaking Changes betreffen 1 Consumer“, aber keine Schwellen. Begründung der Festlegung: Ein Bruch ohne registrierten Betroffenen wird nicht freigegeben, sondern auf „prüfen“ gesetzt, weil unbekannte Consumer existieren können. Ohne Consumer gibt es keine Entlastung, also wird konservativ blockiert.

**`VerdictResult`:** `verdict`, `breakingOpen` (alle offenen breaking-Änderungen), `potentialOpen`, `compatibleOpen`, `breakingAffecting` (offene breaking-Änderungen mit Betroffenen), `breakingConsumerIds` (eindeutige Consumer-IDs, die von offenen breaking-Änderungen betroffen sind), `affectedConsumerIds` (eindeutige IDs über offene breaking- **und** potenzielle Änderungen). `comparisons.breaking_count = breakingOpen` und `potential_count = potentialOpen` (ENTSCHEIDUNG E-31: offene Zahlen, damit der Dashboard-Zähler „offene Breaking Changes“ aus §5 direkt stimmt).

**Bannertext** (Schlüssel `verdict.banner.<verdict>`, Parameter `breaking`, `consumers`): z. B. `block` → „Blockieren – :breaking Breaking Changes betreffen :consumers Consumer“. Dabei ist `:breaking` = `breakingAffecting` (bei `consumerCount = 0` gleich `breakingOpen`) und `:consumers` = `count(breakingConsumerIds)`. Für `review` lautet der Text „Prüfen – :breaking Breaking Changes ohne registrierten Betroffenen, :potential potenzielle Änderungen“ (`:breaking` = `breakingOpen − breakingAffecting`, `:potential` = `potentialOpen`). Für `pass` lautet er „Freigeben – keine offenen brechenden Änderungen für registrierte Consumer“.

| Test | Offene Änderungen (Schweregrad: betroffene Consumer) | Consumer | erwartet |
|---|---|---|---|
| V-1 | B:{1}, B:{1} | 2 | block, breakingAffecting 2, breakingConsumerIds [1] |
| V-1b | Demo ([12.5](#k12-5)): B:{2}, B:{}, B:{2}, P:{1}, P:{}, C:{1} | 2 | block, breakingOpen 3, breakingAffecting 2, breakingConsumerIds [2], potentialOpen 2, affectedConsumerIds [1, 2] |
| V-2 | B:{} | 2 | review |
| V-3 | P:{2} | 2 | review |
| V-4 | P:{} | 2 | pass |
| V-5 | C:{1} | 2 | pass |
| V-6 | B:{} | 0 | block |
| V-7 | B:{1} akzeptiert | 2 | pass |
| V-8 | keine | 0 | pass |

<a id="k8-8"></a>
### 8.8 Impact-Berechnung (`ImpactCalculator`)

**Eingabe:** `list<Change>` und `array<consumerId, list<location_prefix>>`.

**Trefferregel** (ENTSCHEIDUNG E-32, präzisiert den „Präfixabgleich“ aus §13):

1. Ist die Änderung *operationsbezogen* (R01, R02) oder *requestseitig* (R03, R04, R05, R06, R10), trifft sie einen Consumer, wenn **irgendein** Präfix des Consumers denselben `opKey` hat. Wer eine Operation aufruft, ist von jeder neuen Eingabe-Anforderung betroffen, egal welche Response-Felder er liest.
2. Ist die Änderung *responseseitig* (R07, R08, R09, R11, R12), trifft sie einen Consumer, wenn für ein Präfix `U` gilt: `isPrefix(U, C.location)` (der Consumer nutzt einen Oberbegriff, z. B. die ganze Operation) **oder** `isPrefix(C.location, U)` (die Änderung betrifft einen Oberbegriff dessen, was er nutzt, z. B. Status entfernt).

| Test | Präfix des Consumers | Änderung | trifft? |
|---|---|---|---|
| I-1 | `GET /orders/{} › response.200.items[].price` | R08 an `GET /orders/{} › response.200.items[].price` | ja |
| I-2 | `GET /orders/{}` | R07 an `GET /orders/{} › response.200.items[].price` | ja |
| I-3 | `GET /orders/{} › response.200.items[].price` | R12 an `GET /orders/{} › response.200` | ja |
| I-4 | `GET /orders/{} › response.200.items[].price` | R07 an `GET /orders/{} › response.200.items[].priceNet` | nein (Segmentgrenze) |
| I-5 | `GET /orders/{} › response.200.items[].price` | R03 an `GET /orders/{} › param.query.tenant` | ja (Regel 1) |
| I-6 | `GET /orders` | R03 an `GET /orders/{} › param.query.tenant` | nein (anderer opKey) |
| I-7 | (keine Präfixe) | beliebig | nein |
| I-8 | `GET /orders/{}` | R02 an `GET /orders/{}` | ja |

**Speichern der Nutzung:** Die Baum-Auswahl wird beim Speichern minimiert. Ein Präfix, das bereits von einem anderen gewählten Präfix abgedeckt ist (`isPrefix`), wird verworfen (`ConsumerUsageService::minimize`). Präfixe bleiben erhalten, auch wenn sie in neueren Versionen nicht mehr existieren. Genau dann wird eine Entfernung sichtbar.

<a id="k8-9"></a>
### 8.9 Akzeptieren-Logik (optional, [O-04](#o-04))

- `accept(Change $c, string $reason)`: Nur möglich, wenn `comparison.status = done`. `reason` wird getrimmt, 3–500 Zeichen. Gesetzt werden `accepted_at = now()` und `accepted_reason = reason`. Danach folgt `ComparisonVerdictService::refresh($comparison)`.
- `unaccept(Change $c)`: setzt beide Felder auf `null` und ruft ebenfalls `refresh` auf.
- Akzeptierte Änderungen zählen weder für das Urteil noch für die Zähler. Sie bleiben in Liste und Changelog sichtbar, mit Badge „Akzeptiert“ und Begründung.
- Akzeptanz gilt pro Vergleich und wird nicht auf andere Vergleiche übertragen (ENTSCHEIDUNG E-33).

<a id="k8-10"></a>
### 8.10 Neuberechnung des Urteils (`App\Services\ComparisonVerdictService`)

`refresh(Comparison $c): void` lädt die Änderungen und die Consumer mit ihren Usages, ruft `ImpactCalculator` und `VerdictCalculator` auf und speichert `verdict`, `breaking_count` und `potential_count`. Aufrufer:
1. `CompareVersionsJob` nach dem Speichern der Änderungen.
2. Akzeptieren/Zurücknehmen ([O-04](#o-04)).
3. Speichern oder Löschen eines Consumers bzw. seiner Nutzung. Dann gilt die Neuberechnung für **alle** Vergleiche der API mit Status `done` (ENTSCHEIDUNG E-34: bei wenigen Vergleichen billig; Alternative wäre „nur der neueste“, dann würden ältere Urteile veralten).

<a id="k9"></a>
## 9. Schnittstellen

> **Lernteil:** *Was:* Inertia-Web-Routen für die Oberfläche (Session + CSRF), dazu eine einzige REST-Route für das CI (Token, zustandslos; FACT §9 „REST nur für CI“). *Warum:* Eine Pipeline hat keine Session und kann keinen CSRF-Token holen. *Alternative:* Sanctum oder OAuth. Das wäre schwerer, und Tokens lassen sich damit schlechter pro API binden (E-36). *Interviewfrage:* „Warum speichern Sie nur den Hash des Tokens?“ Antwort: Bei einem Datenbank-Leak lässt sich ein Hash nicht als Zugang nutzen. Der Token hat genug Entropie, deshalb reicht sha256 ohne Salt, und die Suche läuft über den Index.

<a id="k9-1"></a>
### 9.1 Web-Routen (`routes/web.php`, Middleware-Gruppe `web` mit Session + CSRF)

Alle Routen unter `/apis/{api:slug}` laufen in `Route::middleware('auth')->scopeBindings()->group(…)` ([V] Q7). `can:` verweist auf `ApiPolicy` mit `denyAsNotFound` ([V] Q29).

| Methode | Pfad | Name | Controller@Methode | Middleware / Autorisierung | Eingabe (Form Request) | Antwort |
|---|---|---|---|---|---|---|
| GET | `/` | `home` (Kit) | Closure → Inertia `welcome` | `guest` optional | – | Seite `welcome` mit Prop `demoLoginEnabled: bool` |
| POST | `/demo-login` | `demo.login` | `DemoLoginController` (invokable) | `guest`, `throttle:10,1`; 404 wenn E-39 nicht erfüllt | – | Login als Demo-Nutzer → 303 `/dashboard` |
| GET | `/dashboard` | `dashboard` (Kit) | `DashboardController@index` | `auth` | – | Seite `dashboard` |
| GET | `/apis/create` | `apis.create` | `ApiController@create` | `auth` | – | Seite `apis/create` |
| POST | `/apis` | `apis.store` | `ApiController@store` | `auth` | `StoreApiRequest`: `name` required\|string\|min:2\|max:100; `description` nullable\|string\|max:1000 | 303 → `apis.show` + Toast |
| GET | `/apis/{api:slug}` | `apis.show` | `ApiController@show` | `can:view,api` | – | Seite `apis/show` |
| GET | `/apis/{api:slug}/versions/create` | `apis.versions.create` | `VersionController@create` | `can:update,api` | – | Seite `versions/create` |
| POST | `/apis/{api:slug}/versions` | `apis.versions.store` | `VersionController@store` | `can:update,api`, `throttle:uploads` | `StoreVersionRequest` ([9.2](#k9-2)) | 303 → `apis.show` + Toast; Fehler → 302 back mit `errors` |
| GET | `/apis/{api:slug}/comparisons/{comparison}` | `apis.comparisons.show` | `ComparisonController@show` | `can:view,api`, scoped | – | Seite `comparisons/show` |
| GET | `/apis/{api:slug}/comparisons/{comparison}/impact` | `apis.comparisons.impact` | `ImpactController@show` | `can:view,api`, scoped | – | Seite `comparisons/impact` |
| POST | `/apis/{api:slug}/consumers` | `apis.consumers.store` | `ConsumerController@store` | `can:update,api` | `StoreConsumerRequest`: `name` required\|string\|max:100\|unique pro API; `contact_note` nullable\|string\|max:500 | 303 → `apis.consumers.edit` |
| GET | `/apis/{api:slug}/consumers/{consumer}/edit` | `apis.consumers.edit` | `ConsumerController@edit` | `can:update,api`, scoped | – | Seite `consumers/edit` |
| PUT | `/apis/{api:slug}/consumers/{consumer}` | `apis.consumers.update` | `ConsumerController@update` | `can:update,api`, scoped | `UpdateConsumerRequest`: `name`, `contact_note` wie oben; `prefixes` present\|array\|max:500; `prefixes.*` string\|max:512, gültig nach `Location::normalizeInput` | 303 back + Toast; danach `refresh` aller done-Vergleiche (E-34) |
| DELETE | `/apis/{api:slug}/consumers/{consumer}` | `apis.consumers.destroy` | `ConsumerController@destroy` | `can:update,api`, scoped | – | 303 → `apis.show` + Toast; `refresh` |
| GET | `/apis/{api:slug}/tree` | `apis.tree` | `ApiTreeController` (invokable) | `can:view,api`, `throttle:120,1` | Query: `parent` nullable\|string\|max:512 **oder** `q` nullable\|string\|min:2\|max:100 | JSON [9.6](#k9-6) |
| GET | `/settings/export` | `settings.export` | `Settings\AccountExportController` (invokable) | `auth`, `throttle:5,1` | – | Download `contractlens-export-<YYYY-MM-DD>.json` (E-43) |
| DELETE | `/settings/profile` | `profile.destroy` (Kit) | `Settings\ProfileController@destroy` (Kit, erweitert) | `auth`; Passwortbestätigung wie im Kit | wie Kit | wie Kit (Logout, Redirect `/`) |

**Optional:**

| Methode | Pfad | Name | Controller | Middleware | Eingabe | Antwort |
|---|---|---|---|---|---|---|
| GET | `/settings/tokens` | `settings.tokens` | `Settings\CiTokenController@index` | `auth` | – | Seite `settings/tokens` (O-01) |
| POST | `/settings/tokens` | `settings.tokens.store` | `…@store` | `auth`, `throttle:10,1` | `StoreCiTokenRequest`: `api_id` required\|exists und gehört dem Nutzer; `name` required\|string\|max:100 | 303 back; Flash `newToken` (Klartext, einmalig) |
| DELETE | `/settings/tokens/{ciToken}` | `settings.tokens.destroy` | `…@destroy` | `auth`, `can:delete,ciToken` | – | 303 back; setzt `revoked_at` |
| GET | `/apis/{api:slug}/comparisons/{comparison}/changelog` | `apis.comparisons.changelog` | `ChangelogController` | `can:view,api`, scoped | – | `text/markdown; charset=UTF-8`, Download `changelog-<base>-<target>.md` (O-03) |
| POST | `/apis/{api:slug}/comparisons/{comparison}/changes/{change}/accept` | `apis.changes.accept` | `ChangeAcceptanceController@store` | `can:update,api`, scoped | `AcceptChangeRequest`: `reason` required\|string\|min:3\|max:500 | 303 back (O-04) |
| DELETE | `…/changes/{change}/accept` | `apis.changes.unaccept` | `…@destroy` | `can:update,api`, scoped | – | 303 back (O-04) |
| POST | `/apis/{api:slug}/comparisons/{comparison}/consumers/{consumer}/migration-note` | `apis.migration-notes.store` | `MigrationNoteController` | `can:update,api`, scoped, `throttle:ai-notes` | – | 303 back; Note per Job (O-05) |

**Scoping:** `{comparison}` wird über `Api::comparisons()` gebunden, `{consumer}` über `Api::consumers()` und `{change}` über `Comparison::changes()` (Laravel errät die Relation aus dem Plural des Parameternamens, [V] Q7). Eine fremde oder unpassende ID führt zu 404.

**Rate Limiter** (`AppServiceProvider::boot`, [V] Q7):

| Name | Regel |
|---|---|
| `uploads` | `Limit::perMinute(10)->by('uploads:'.$request->user()->id)` (FACT §12) |
| `ci` | `Limit::perMinute(30)->by('ci:'.hash('sha256', (string) $request->bearerToken()))`; ohne Token: `->by('ci-ip:'.$request->ip())` (FACT §12) |
| `ai-notes` | `Limit::perDay(20)->by('ai:'.$request->user()->id)` (E-45) |
| Login | Kit/Fortify: `Limit::perMinute(5)` (FACT §12, [V] Q4) |

**Gemeinsame Inertia-Props** (`HandleInertiaRequests::share`, [V] Q5): `auth.user` (Kit), `flash.toast` (`{type: 'success'|'error', message: string}`), `flash.newToken` (O-01). Die Flash-Daten werden über `Inertia::flash(...)` gesetzt.

<a id="k9-2"></a>
### 9.2 `StoreVersionRequest` (Upload, E-06)

| Feld | Regeln ([V] Q14) | Fehlertext-Schlüssel |
|---|---|---|
| `label` | `required`, `string`, `max:50`, `regex:/^[\w.\-]+$/u`, `Rule::unique('api_versions','label')->where('api_id', $api->id)` | `validation.custom.label.*` |
| `spec_file` | `nullable`, `required_without:spec_text`, `file`, `max:2048`, `extensions:json,yaml,yml` | `spec.upload.file_*` |
| `spec_text` | `nullable`, `required_without:spec_file`, `string`, `max:2097152` | `spec.upload.text_*` |

Hinweis zur Laravel-Doku: Sie empfiehlt `extensions` zusammen mit `mimes`. YAML hat keinen verlässlichen MIME-Typ, deshalb ersetzt die Signaturprüfung in `after()` (E-51) die MIME-Prüfung. Das ist eine bewusste Abweichung.

**`after()`** (eine Closure, [V] Q14):
1. `raw` lesen (Dateiinhalt oder Text).
2. Prüfen: gültiges UTF-8 (`mb_check_encoding`) und kein `\0`. Sonst gilt `spec.upload.binary`.
3. `SpecFormat` bestimmen ([8.2](#k8-2)).
4. `SpecAnalysisService::validateOnly(raw, format)` ausführen (Parser → Limits → Validator, **ohne** Normalizer).
5. Bei einer `SpecException` je Issue einen Fehler unter `spec` eintragen. Format: „Zeile :line: :text“, „:path: :text“ oder nur „:text“.
6. `hash('sha256', raw)` gibt es bereits für diese API: Fehler `spec.upload.duplicate` mit `:label` der vorhandenen Version.

Das Ergebnis (`raw`, `format`, `hash`) speichert die Request-Instanz für den Controller (`validatedSpec(): UploadedSpec`), damit nicht doppelt gelesen wird.

<a id="k9-3"></a>
### 9.3 CI-API (optional O-02, `routes/api.php`)

| Methode | Pfad | Name | Middleware | Eingabe | Antworten |
|---|---|---|---|---|---|
| POST | `/api/ci/{api:slug}/check` | `ci.check` | `api` (ohne Session/CSRF, [V] Q8), `AuthenticateCiToken`, `throttle:ci` | Header `Authorization: Bearer clt_…`; `multipart/form-data` mit Feld `spec` (Datei ≤ 2 MB, `json/yaml/yml`) | 200 Urteil ([9.4](#k9-4)) · 401 · 409 · 422 · 429 |

**Registrierung ohne Sanctum** (E-36): `bootstrap/app.php` → `withRouting(..., api: __DIR__.'/../routes/api.php', ...)`. Das Präfix `/api` gilt automatisch ([V] Q2/Q7). `php artisan install:api` wird **nicht** ausgeführt, weil der Befehl Sanctum installiert ([V]).

**Fehlerformat (JSON, alle Fehlerfälle):**

```json
{ "error": { "code": "invalid_token", "message": "Token ungültig oder widerrufen." } }
```

| HTTP | `code` | Wann |
|---|---|---|
| 401 | `invalid_token` | Header fehlt, Token unbekannt, widerrufen oder einer anderen API zugeordnet |
| 404 | `not_found` | Slug unbekannt (Standard-404, als JSON gerendert) |
| 409 | `no_base_version` | Die API hat keine Version mit Status `parsed` |
| 422 | `invalid_spec` | Validierung oder Spec-Fehler. Zusätzlich `"issues": [{"path": "...", "line": 12, "message": "..."}]` |
| 429 | `rate_limited` | mehr als 30 Anfragen/min je Token |

**Beispielaufruf** (Demo, bash in CI bzw. Git-Bash; der Token ist ein Platzhalter):

```bash
curl -sS -X POST "http://127.0.0.1:8000/api/ci/order-service-k3m9qa/check" \
  -H "Authorization: Bearer $CONTRACTLENS_TOKEN" -H "Accept: application/json" \
  -F "spec=@openapi.yaml" | tee result.json
jq -e '.verdict != "block"' result.json   # Exit-Code 1 bei block → Pipeline schlägt fehl
```

<a id="k9-4"></a>
### 9.4 JSON-Schema der CI-Antwort (200)

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "title": "ContractLensCiCheckResult",
  "type": "object",
  "required": ["verdict", "api", "base_version", "counts", "changes", "affected_consumers"],
  "properties": {
    "verdict": { "enum": ["pass", "review", "block"] },
    "api": { "type": "object", "required": ["slug", "name"],
             "properties": { "slug": {"type": "string"}, "name": {"type": "string"} } },
    "base_version": { "type": "object", "required": ["label"],
                      "properties": { "label": {"type": "string"}, "openapi_version": {"type": "string"} } },
    "counts": { "type": "object", "required": ["breaking", "potential", "compatible", "breaking_affecting"],
                "properties": { "breaking": {"type": "integer"}, "potential": {"type": "integer"},
                                "compatible": {"type": "integer"}, "breaking_affecting": {"type": "integer"} } },
    "changes": { "type": "array", "items": {
        "type": "object", "required": ["code", "rule", "severity", "location", "display_location", "affected_consumers"],
        "properties": {
          "code": {"type": "string", "pattern": "^R(0[1-9]|1[0-2])$"},
          "rule": {"type": "string"},
          "severity": {"enum": ["breaking", "potential", "compatible"]},
          "location": {"type": "string"},
          "display_location": {"type": "string"},
          "before": {"type": ["object", "null"]},
          "after": {"type": ["object", "null"]},
          "affected_consumers": {"type": "array", "items": {"type": "string"}} } } },
    "affected_consumers": { "type": "array", "items": {
        "type": "object", "required": ["name", "breaking", "potential"],
        "properties": { "name": {"type": "string"}, "breaking": {"type": "integer"}, "potential": {"type": "integer"} } } }
  }
}
```

Das Schema liegt zusätzlich als `docs/schemas/ci-check-result.schema.json` im Repo (O-02). Der Test prüft die Pflichtfelder und Typen mit eigenen Assertions; ein Schema-Validator-Paket ist **nicht** freigegeben. Accepted-Status spielt im CI keine Rolle: Es wird gegen die neueste Version verglichen, ohne dass etwas gespeichert wird (E-37).

<a id="k9-5"></a>
### 9.5 JSON-Schema des KI-Migrationshinweises (O-05; FACT §11)

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "title": "ContractLensMigrationNote",
  "type": "object",
  "required": ["summary", "steps"],
  "additionalProperties": false,
  "properties": {
    "summary": { "type": "string", "minLength": 1, "maxLength": 1000 },
    "steps": { "type": "array", "maxItems": 30, "items": {
      "type": "object", "required": ["change_id", "action", "example"], "additionalProperties": false,
      "properties": {
        "change_id": { "type": "integer" },
        "action": { "type": "string", "minLength": 1, "maxLength": 500 },
        "example": { "type": ["string", "null"], "maxLength": 1000 } } } }
  }
}
```

Zusatzregel (FACT §11): Jede `change_id` muss in der Eingabe vorkommen. `MigrationNoteValidator::validate(array $note, list<int> $allowedIds): bool` prüft Schema und IDs. Das Schema liegt als `docs/schemas/migration-note.schema.json` im Repo und wird für Ollama als `format` übergeben ([V] Q27).

<a id="k9-6"></a>
### 9.6 JSON der Baum-Route `GET /apis/{slug}/tree`

```json
{
  "version": { "id": 2, "label": "v2" },
  "nodes": [
    { "location": "GET /orders/{} › response", "label": "Responses", "kind": "group",
      "type": null, "required": null, "has_children": true, "path": ["GET /orders/{id}"] }
  ],
  "truncated": false
}
```

- **Quelle** ist die neueste Version mit Status `parsed`. Gibt es keine, kommt `{"version": null, "nodes": []}`.
- **`parent` leer:** Es kommen alle Operationen (Art `operation`, Label = Anzeige `GET /orders/{id}`).
- **`parent` gesetzt:** Es kommen die direkten Kinder nach `ApiTreeService::parentOf` ([10.4.7](#k10-4-7)).
- **`q` gesetzt:** bis zu 50 Treffer (Teilstring in Location oder Anzeige, ohne Groß- und Kleinschreibung). `path` enthält die Anzeigenamen der Vorfahren, und `truncated` wird true, wenn es mehr Treffer gibt.
- Die Knoten erscheinen in der Reihenfolge der Fingerprints.

---

<a id="k10"></a>
## 10. Oberfläche

> **Lernteil:** *Was:* neun Seiten aus §7 plus „API anlegen“, umgesetzt mit den shadcn/ui-Komponenten des Kits. *Warum:* Wiederverwendete Kit-Komponenten sind konsistent und barrierearm (FACT Ü2). *Alternative:* eigene Komponentenbibliothek. Das kostet mehr Zeit bei gleichem Ergebnis. *Interviewfrage:* „Wie stellen Sie Barrierefreiheit sicher?“ Antwort: Schweregrade nie nur über Farbe, echte `<table>` mit `<th scope>`, Tree-View nach APG-Muster, axe-Prüfung in Playwright und manuelle Tastaturprüfung.

<a id="k10-1"></a>
### 10.1 Globale Regeln und Sichtprüfungs-Checkliste (FACT §8, Ü2)

| Nr. | Regel | Prüfung |
|---|---|---|
| UI-1 | Layout: linke Sidebar des Kits mit Einträgen „Dashboard“, Liste der eigenen APIs (max. 20, dann „Alle anzeigen“ → Dashboard), „Einstellungen“. Inhalt max. 1200 px (`max-w-[1200px] mx-auto`); `comparisons/show` und `comparisons/impact` volle Breite | HP-5 |
| UI-2 | Breadcrumb über die Breadcrumb-Komponente des Kits: „API-Name › Version (Ziel) › Vergleich“ bzw. „… › Impact“ | HP-5, E2E-Text |
| UI-3 | Akzent Indigo für primäre Aktionen, sonst neutrale Grautöne | HP-5 |
| UI-4 | Schweregrad und Urteil **immer** als Icon + Text (+ Farbe). Icons: breaking `CircleX`, potenziell `TriangleAlert`, kompatibel `CircleCheck`; Urteil block `ShieldX`, review `ShieldAlert`, pass `ShieldCheck` ([V] Q34). Icons haben `aria-hidden="true"`, der Text ist sichtbar. | Vitest `severity-badge`, axe |
| UI-5 | Systemschrift: `font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif`. Monospace (`ui-monospace, SFMono-Regular, Consolas, monospace`) für Locations, Pfade und Felder. Externe Font-Imports des Kits (falls vorhanden) entfernen. | E2E: keine Anfrage an fremde Hosts |
| UI-6 | Buttons: primär (gefüllt, Indigo), sekundär (Rahmen), destruktiv (rot, **nur** über `ConfirmDialog`) | HP-5 |
| UI-7 | Formularfehler direkt am Feld (Kit-Komponente `InputError`); Spec-Fehler als Liste unter dem Eingabefeld | E2E ungültige Datei |
| UI-8 | Laden: Skeleton (`components/ui/skeleton` des Kits), **kein** Spinner | HP-5 |
| UI-9 | Erfolg → Toast (Kit-Toaster, falls vorhanden; sonst Freigabe nötig, siehe [5.3](#k5-3)); Fehler → Inline-Banner (`Alert` mit `variant="destructive"`) | HP-5 |
| UI-10 | Empty States mit nächster Aktion (Texte in [10.3](#k10-3)) | HP-5 |
| UI-11 | Animation nur beim Auf- und Zuklappen (Akkordeon, Baum): 150 ms. Bei `prefers-reduced-motion: reduce` keine Transition. | CSS [10.2](#k10-2) |
| UI-12 | Dark Mode über den Appearance-Umschalter des Kits; alle eigenen Farben über Tokens | HP-7 |
| UI-13 | Fokus sichtbar (`focus-visible:ring-2 ring-[--ring]`), alle Aktionen per Tastatur erreichbar, Labels an allen Feldern | HP-7, axe |
| UI-14 | Keine Fehler in der Browser-Konsole | E2E sammelt `console.error` |

<a id="k10-2"></a>
### 10.2 Design-Tokens (`resources/css/app.css`, Tailwind 4, [V] Q33)

Das Kit definiert die shadcn-Variablen (`--primary`, `--ring` …) in `:root` und `.dark`. Die tatsächlichen Namen prüft der Agent in S-24; nur die folgenden Werte werden ersetzt bzw. ergänzt:

```css
:root {
  --primary: var(--color-indigo-600);
  --primary-foreground: var(--color-white);
  --ring: var(--color-indigo-500);
  --severity-breaking: var(--color-red-700);       --severity-breaking-bg: var(--color-red-50);
  --severity-potential: var(--color-amber-800);    --severity-potential-bg: var(--color-amber-50);
  --severity-compatible: var(--color-green-700);   --severity-compatible-bg: var(--color-green-50);
  --font-sans: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
  --font-mono: ui-monospace, SFMono-Regular, Consolas, "Liberation Mono", monospace;
}
.dark {
  --primary: var(--color-indigo-400);
  --primary-foreground: var(--color-gray-950);
  --ring: var(--color-indigo-400);
  --severity-breaking: var(--color-red-300);       --severity-breaking-bg: color-mix(in oklch, var(--color-red-900) 40%, transparent);
  --severity-potential: var(--color-amber-300);    --severity-potential-bg: color-mix(in oklch, var(--color-amber-900) 40%, transparent);
  --severity-compatible: var(--color-green-300);   --severity-compatible-bg: color-mix(in oklch, var(--color-green-900) 40%, transparent);
}
@theme inline {
  --color-severity-breaking: var(--severity-breaking);     --color-severity-breaking-bg: var(--severity-breaking-bg);
  --color-severity-potential: var(--severity-potential);   --color-severity-potential-bg: var(--severity-potential-bg);
  --color-severity-compatible: var(--severity-compatible); --color-severity-compatible-bg: var(--severity-compatible-bg);
}
@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after { transition-duration: 0ms !important; animation-duration: 0ms !important; }
}
```

- Die Farbstufen (700/800 im hellen, 300 im dunklen Modus) sind eine ENTSCHEIDUNG mit dem Ziel WCAG-AA-Kontrast für Text. Ob der Kontrast reicht, prüft axe ([S-33](#s-33), O-07). Fällt axe durch, wird eine Stufe dunkler bzw. heller gewählt.
- `--font-sans`/`--font-mono` sind die Tailwind-4-Theme-Variablen (INFERENCE). Ist der Name im Kit anders, wird er angepasst.
- `@theme inline` und `--color-*` sind [V] Q33. `inline` wird gebraucht, damit die Variablen auf andere Variablen verweisen dürfen (**[NV]**, Prüfschritt: Tailwind-Doku „theme“, Abschnitt „Referencing other variables“).

<a id="k10-3"></a>
### 10.3 Texte und Übersetzung (E-09)

- `resources/js/i18n/de.ts` exportiert ein verschachteltes `const de = {...} as const`. `resources/js/i18n/index.ts` exportiert `t(key: string, params?: Record<string, string | number>): string`. Die Funktion ersetzt `:name`-Platzhalter und gibt bei fehlendem Schlüssel den Schlüssel selbst zurück. Im Entwicklungsmodus schreibt sie zusätzlich `console.warn` (in E2E läuft der Build, dort wird nicht gewarnt).
- Pflichtschlüssel (Auszug; die vollständige Liste entsteht in den UI-Schritten, und jeder sichtbare Text muss über `t()` laufen):

| Schlüssel | Deutscher Text |
|---|---|
| `severity.breaking` / `.potential` / `.compatible` | „Breaking“ / „Potenziell breaking“ / „Kompatibel“ |
| `verdict.block` / `.review` / `.pass` | „Blockieren“ / „Prüfen“ / „Freigeben“ |
| `verdict.banner.block` | „Blockieren – :breaking Breaking Changes betreffen :consumers Consumer“ |
| `verdict.banner.review` | „Prüfen – :breaking Breaking Changes ohne registrierten Betroffenen, :potential potenzielle Änderungen“ |
| `verdict.banner.pass` | „Freigeben – keine offenen brechenden Änderungen für registrierte Consumer“ |
| `rules.R01.title` … `rules.R12.title` | Regelnamen aus [8.6](#k8-6) („Operation entfernt“ …) |
| `rules.R01.sentence` … | ein Satz je Regel (identisch mit `docs/rules.md`) |
| `status.version.pending/parsed/failed` | „wartet“ / „geparst“ / „fehlgeschlagen“ |
| `status.comparison.pending/running/done/failed` | „wartend“ / „läuft“ / „fertig“ / „fehlgeschlagen“ |
| `stepper.uploaded/parsed/compared` | „hochgeladen“ / „geparst“ / „verglichen“ |
| `pages.dashboard.empty.title` / `.action` | „Noch keine API angelegt“ / „Erste API anlegen“ |
| `pages.api.empty.versions` | „Noch keine Version – lade v1 hoch.“ |
| `pages.api.empty.second_version` | „Noch keine zweite Version – lade v2 hoch, um zu vergleichen“ (FACT §8) |
| `pages.api.empty.consumers` | „Noch keine Consumer – lege fest, wer diese API nutzt.“ |
| `pages.api.worker_hint` | „Die Analyse wartet seit über 30 Sekunden. Läuft der Queue-Worker? (`php artisan queue:work`)“ |
| `pages.consumer.empty.no_version` | „Lade zuerst eine Version hoch, um die Nutzung auszuwählen.“ |
| `pages.impact.empty` | „Keine Änderung betrifft einen registrierten Consumer.“ |
| `errors.generic` | „Etwas ist schiefgelaufen. Bitte lade die Seite neu.“ |

Server-Texte stehen in `lang/de/spec.php` (Spec-Fehler, [8.3](#k8-3)), `lang/de/validation.php` (nur die genutzten Regeln: required, required_without, string, max, min, file, extensions, unique, regex, array, present, exists, email, confirmed, current_password, password), `lang/de/auth.php` und `lang/de/passwords.php`. In `.env` gilt `APP_LOCALE=de` und `APP_FALLBACK_LOCALE=en`.

<a id="k10-4"></a>
### 10.4 Seiten

Gemeinsame TypeScript-Typen stehen in `resources/js/types/contractlens.d.ts`: `Severity`, `Verdict`, `VersionStatus`, `ComparisonStatus`, `ApiSummary`, `VersionItem`, `ComparisonSummary`, `ChangeItem`, `ConsumerItem`, `TreeNode`. Die Felder entsprechen den Props unten.

<a id="k10-4-1"></a>
#### 10.4.1 Landingpage (`welcome`)

- **Zweck:** den Nutzen in 10 Sekunden erklären (FACT §7).
- **Props:** `demoLoginEnabled: boolean`, `canRegister: boolean` (Kit).
- **Komponenten:**
  - Hero mit Problem-Satz („Ein Feld ändert sich – wer bricht?“) und Unterzeile aus §2
  - 3 Feature-Cards: „Regelbasierte Diff-Engine“, „Consumer-Impact“, „Release-Gate für CI“
  - Screenshot `public/images/impact-matrix.png` (entsteht in S-36; bis dahin Platzhalter mit `alt`-Text)
  - Buttons „Registrieren“ (primär) und „Demo ansehen“ (sekundär, POST `demo.login`, nur bei `demoLoginEnabled`)
- **Zustände:** nur statisch.
- **A11y:** genau eine `h1`; der Screenshot hat einen beschreibenden `alt`-Text.
- **Responsive:** Cards einspaltig unter 768 px.

<a id="k10-4-2"></a>
#### 10.4.2 Anmeldung/Registrierung (Kit)

Kit-Formulare bleiben; Texte werden über `t()` ins Deutsche übersetzt (`auth.*`). Das Feld „angemeldet bleiben“ (`remember`) ist im Kit vorhanden. Das wird in S-25 geprüft, und fehlt es, wird angehalten. Funktionen werden nicht geändert.

<a id="k10-4-3"></a>
#### 10.4.3 Dashboard (`dashboard`) und „API anlegen“ (`apis/create`)

- **Props `dashboard`:** `apis: Array<{name, slug, description, latestVersion: {label, status, created_at} | null, latestComparison: {id, verdict, status, breaking_count} | null}>`, sortiert nach `updated_at` absteigend. Ein Zähler „offene Breaking Changes gesamt“ ergibt sich aus der Summe von `breaking_count` der neuesten Vergleiche (FACT §5).
- **Komponenten:** Card je API (flach, 1 px Rahmen, kein Schatten; FACT §8) mit `VerdictBadge` und Zähler. Button „API anlegen“.
- **Zustände:** leer → `EmptyState` (`pages.dashboard.empty`); Version läuft → Badge „wartet“ oder „läuft“ mit Status-Icon; Erfolg → Liste.
- **Aktionen:** Karte öffnen (`apis.show`), „API anlegen“.
- **`apis/create`:** Formular mit `name`, `description` und den Buttons „Anlegen“ (primär) und „Abbrechen“. Fehler stehen am Feld.
- **A11y:** Jede Karte ist ein Link mit dem API-Namen als zugänglichem Namen, das Badge-Text gehört dazu.
- **Responsive:** Grid 1/2/3 Spalten (`sm`/`lg`).

<a id="k10-4-4"></a>
#### 10.4.4 API-Detail (`apis/show`)

- **Props:**
  - `api {name, slug, description}`
  - `versions: VersionItem[]` (neueste zuerst): `{id, label, status, openapi_version, operation_count, error_message, created_at, comparison: {id, status, verdict, breaking_count, potential_count} | null}`, wobei `comparison` der Vergleich mit dieser Version als Ziel ist
  - `consumers: ConsumerItem[]` mit `{id, name, contact_note, usage_count}`
  - `latestComparison` (wie `comparison`, plus `base_label`, `target_label`) oder `null`
  - `pendingSince: string | null` (ältester `created_at` einer Version oder eines Vergleichs in `pending`/`running`)
- **Komponenten:**
  - Kopf mit Name und Beschreibung, Buttons „Version hochladen“ und „Consumer anlegen“ (öffnet ein Inline-Formular mit Name und Kontaktnotiz, POST `apis.consumers.store`)
  - Tabs „Versionen“ | „Consumer“ | „Letzter Vergleich“ (Tabs-Komponente des Kits, falls vorhanden, sonst Freigabe)
  - **Zeitleiste:** vertikale Liste mit Label, Datum, `StatusStepper` und `VerdictBadge`. Ein fehlgeschlagener Eintrag zeigt ein Inline-Banner mit `error_message`.
  - Consumer-Tabelle (Name, Kontakt, Anzahl Nutzungen, Link „bearbeiten“)
  - Karte zum letzten Vergleich mit Links „Vergleich öffnen“ und „Impact-Matrix“
- **`StatusStepper`** (FACT §8) mit drei Stufen:
  1. „hochgeladen“: immer erledigt.
  2. „geparst“: erledigt bei `parsed`, aktiv bei `pending`, Fehler bei `failed`.
  3. „verglichen“: erledigt bei Vergleich `done`, aktiv bei `pending`/`running`, Fehler bei `failed`, „nicht nötig (erste Version)“ ohne Vorversion.
- **Polling** ([V] Q5): Solange eine Version oder ein Vergleich `pending`/`running` ist, läuft `usePoll(2000, { only: ['versions', 'latestComparison', 'pendingSince'] })`; danach `stop()`.
- **Worker-Hinweis** (A-026): Liegt `pendingSince` mehr als 30 s zurück, erscheint ein Banner mit `pages.api.worker_hint`.
- **Zustände:**
  - keine Version → Empty State mit Upload-Button
  - genau eine Version → `pages.api.empty.second_version`
  - keine Consumer → `pages.api.empty.consumers`
  - Laden → Skeleton
- **A11y:** Zeitleiste als `<ol>`; der Stepper nutzt `aria-current="step"` für die aktive Stufe.
- **Responsive:** Die Tabs bleiben, Tabellen scrollen horizontal in einem Container mit `role="region"` und `aria-label`.

<a id="k10-4-5"></a>
#### 10.4.5 Version hochladen (`versions/create`)

- **Props:** `api {name, slug}`, `limits {maxKb: 2048}`, `suggestedLabel` (`v` + (Anzahl Versionen + 1)).
- **Komponenten:**
  - `Dropzone`: Drag & Drop **und** ein `<input type="file" accept=".json,.yaml,.yml">` mit sichtbarem Label (tastaturbedienbar)
  - **oder** eine Code-Textarea (Monospace, `spellcheck=false`, 20 Zeilen)
  - Umschalter „Datei“ / „Text einfügen“ als Radiogruppe
  - Feld `label`
  - Button „Hochladen“
- **Formular:** `useForm` von Inertia mit `forceFormData` beim Datei-Upload (**[NV]**, Prüfschritt: Inertia-v3-Doku „File uploads“).
- **Zustände:**
  - Senden → Button deaktiviert mit Text „Wird geprüft …“ (kein Spinner)
  - Fehler → Liste `errors.spec` unter dem Feld; jede Zeile zeigt „Zeile 12: …“ bzw. den Pfad in Monospace
  - Erfolg → Redirect plus Toast
- **Clientprüfung** (nur Komfort): Dateien über 2 MB werden vor dem Senden mit Feldfehler `spec.upload.too_large` abgelehnt. Die Serverprüfung bleibt maßgeblich.
- **A11y:** Die Fehlerliste steht in `aria-live="polite"`, und das Feld verweist per `aria-describedby` auf sie.

<a id="k10-4-6"></a>
#### 10.4.6 Vergleich / Diff (`comparisons/show`)

- **Props:**
  - `api {name, slug}`
  - `comparison {id, status, verdict, breaking_count, potential_count, error_message, base: {id, label}, target: {id, label}, created_at}`
  - `changes: ChangeItem[]` mit `{id, code, rule, severity, location, display_location, before, after, accepted_at, accepted_reason, affected_consumer_ids}`, sortiert wie [8.6.0](#k8-6-0)
  - `consumers: {id, name}[]`
  - `banner {breaking, consumers, potential}`
  - `features {accept: bool, changelog: bool, aiNotes: bool}` (true nur, wenn der optionale Schritt gebaut ist)
- **Komponenten:**
  - `VerdictBanner` oben (Icon + Text + Farbe, `role="status"`)
  - `FilterChips` für die Schweregrade (Mehrfachauswahl, `aria-pressed`)
  - Select „Consumer“ (alle | einzelne)
  - Akkordeon je Schweregrad mit Anzahl. Ein Eintrag zeigt `SeverityBadge`, Regeltitel und `display_location` (Monospace); aufgeklappt den Regelsatz und Vorher/Nachher als zwei `CodeBlock`-Spalten (JSON, E-42) sowie die betroffenen Consumer.
  - Optional: Button „Akzeptieren“ (O-04), Button „Changelog exportieren“ (O-03)
- **Filterlogik (Client):** Eine Änderung ist sichtbar, wenn ihr Schweregrad ∈ gewählte Chips **und** (Consumer = alle **oder** Consumer-ID ∈ `affected_consumer_ids`). Der Zustand steht in der URL (`?severity=breaking,potential&consumer=2`), damit Links teilbar sind.
- **Zustände:**
  - `pending`/`running` → Skeleton plus Polling (`only: ['comparison', 'changes', 'banner']`)
  - `failed` → Banner mit `error_message`
  - `done` ohne Änderungen → Empty State „Keine Änderungen gefunden“
  - gefiltert leer → „Keine Änderungen für diesen Filter“
- **A11y:** Die Akkordeon-Buttons tragen `aria-expanded`. Jeder Eintrag hat `id="change-<id>"`, damit die Matrix verlinken kann.
- **Responsive:** Vorher/Nachher stehen unter 768 px untereinander.

<a id="k10-4-7"></a>
#### 10.4.7 Consumer bearbeiten (`consumers/edit`)

- **Props:** `api {name, slug}`, `consumer {id, name, contact_note}`, `prefixes: string[]`, `version {id, label} | null`, `roots: TreeNode[]` (Operationen der neuesten geparsten Version).
- **Baumstruktur** (`ApiTreeService::parentOf`, E-40):

| Knoten | Location | Elternknoten |
|---|---|---|
| Operation | `GET /orders/{}` | – |
| Gruppe „Parameter“ (virtuell) | `GET /orders/{} › param` | Operation |
| Parameter | `GET /orders/{} › param.query.limit` | `… › param` |
| Request-Body | `GET /orders/{} › request` | Operation |
| Gruppe „Responses“ (virtuell) | `GET /orders/{} › response` | Operation |
| Status | `GET /orders/{} › response.200` | `… › response` |
| Feld / `[]` | `… › response.200.items`, `… .items[]`, `… .items[].price` | jeweils ohne letztes Segment |

  Virtuelle Gruppen werden nur angezeigt, wenn sie Kinder haben.
- **Komponente `UsageTree`** (APG Tree View, [V] Q35):
  - `role="tree"` mit `aria-multiselectable="true"` und `aria-label`; Kinder in `role="group"`; Knoten `role="treeitem"` mit `aria-expanded` (nur Elternknoten), `aria-checked` (`true`/`false`/`mixed`) und `aria-level`/`aria-setsize`/`aria-posinset`.
  - **Tastatur:** ↑/↓ bewegen den Fokus, → öffnet bzw. springt zum ersten Kind, ← schließt bzw. springt zum Elternknoten, Pos1/Ende, Leertaste schaltet die Auswahl um. `/` fokussiert die Suche, außer der Fokus liegt in einem Eingabefeld (FACT §8).
  - Roving `tabindex`: nur der fokussierte Knoten hat `tabindex=0`.
  - Kinder werden beim Aufklappen über `GET apis.tree?parent=…` geladen (Skeleton-Zeilen während des Ladens) und im Client zwischengespeichert.
- **Auswahllogik** (`resources/js/lib/location.ts`, Vitest):
  - `segments()` und `isPrefix()` sind identisch zu [8.4.1](#k8-4-1).
  - `checked` gilt, wenn ein Präfix ein Präfix des Knotens ist. `mixed` gilt, wenn der Knoten ein echtes Präfix eines Präfixes ist.
  - Anhaken fügt die Location hinzu und entfernt alle Präfixe, die sie überdeckt. Abhaken entfernt sie.
  - Kinder eines gewählten Knotens sind angehakt und deaktiviert (`aria-disabled="true"`).
- **Suche:** Eingaben ab 2 Zeichen lösen nach 250 ms `GET apis.tree?q=…` aus. Die Treffer erscheinen als Liste mit Pfad und Checkbox; diese folgen derselben Auswahllogik.
- **Formular:** `name`, `contact_note`, `prefixes[]` → PUT `apis.consumers.update`. Daneben „Consumer löschen“ (destruktiv, `ConfirmDialog`).
- **Zustände:**
  - `version = null` → Empty State `pages.consumer.empty.no_version`, aber Name und Kontakt bleiben editierbar
  - Laden → Skeleton
  - Fehler beim Nachladen → Inline-Banner mit „Erneut versuchen“
- **Ersatzlösung** (FACT §15, nur nach Freigabe an HP-5, wenn der Baum nicht fertig wird): Textarea „Präfixe, eine pro Zeile“ (`GET /orders/{id} > response.200.items[].price`). Der Server normalisiert über `Location::normalizeInput`.
- **Responsive:** Der Baum nutzt die volle Breite; lange Locations umbrechen mit `break-all` in Monospace.

<a id="k10-4-8"></a>
#### 10.4.8 Impact-Matrix (`comparisons/impact`)

- **Props:** wie `comparisons/show`, plus `matrix: Record<consumerId, changeId[]>`.
- **Komponente `ImpactTable`** (E-41):
  - echte `<table>` mit `<caption>` und `<th scope="col">` je Consumer; Zeilenkopf `<th scope="row">` mit `SeverityBadge` und `display_location`
  - Eine Zelle ist leer („nicht betroffen“, nur für Screenreader per `sr-only`) oder betroffen: Hintergrund im Schweregrad-Token, Icon und Text „betroffen“.
  - Klick auf eine betroffene Zelle bzw. Enter auf der fokussierten Zelle (die Zelle enthält einen Link) öffnet `comparisons/show#change-<id>` mit gesetztem Consumer-Filter. Ein Tooltip zeigt den Regeltitel.
  - Die Legende unter der Tabelle erklärt die drei Schweregrade (Icon + Text).
- **Umschalter:** „Nur betroffene Änderungen“ (Standard an) bzw. „Alle Änderungen“.
- **Optional O-05:** je Consumer-Spalte ein Button „Migrationshinweis“.
- **Responsive (FACT §8):** Unter 768 px (`md:`) wird statt der Tabelle eine Liste je Consumer gezeigt: Überschrift = Consumer, darunter die betroffenen Änderungen. Beide Darstellungen sind im DOM; die nicht passende ist per CSS `hidden` ausgeblendet und damit auch für Screenreader verborgen.
- **Zustände:** Vergleich nicht fertig → Skeleton plus Polling; keine Consumer → Empty State mit Link „Consumer anlegen“; keine betroffene Änderung → `pages.impact.empty`.

<a id="k10-4-9"></a>
#### 10.4.9 Einstellungen (Kit-Seiten + Ergänzungen)

- **Kit-Seiten:** `settings/profile`, `settings/security`, `settings/appearance`. Auf `settings/profile` neben „Konto löschen“ den Button „Daten exportieren (JSON)“ ergänzen (Link `settings.export`, Download).
- **Löschdialog** (Kit): Der Text wird ergänzt um „Alle APIs, Versionen, hochgeladenen Dateien und Consumer werden endgültig gelöscht.“
- **O-01 `settings/tokens`:**
  - Tabelle (Name, API, erstellt, zuletzt benutzt, Status) und Formular (API-Auswahl, Name)
  - Nach dem Erzeugen erscheint ein einmaliges Banner mit dem Klartext in Monospace, `CopyButton` und dem Hinweis „Wird nur jetzt angezeigt“.
  - „Widerrufen“ ist destruktiv und läuft über einen Dialog.
- **Navigation:** Ein Eintrag „CI-Tokens“ kommt in die Settings-Navigation des Kits (nur mit O-01).

---

<a id="k11"></a>
## 11. Sicherheit

> **Lernteil:** *Was:* jede Sicherheitsvorgabe aus §12 und Ü2 als Maßnahme mit Schritt und Test. *Warum:* Broken Access Control steht auf Platz 1 der OWASP Top 10:2025 (FACT Ü2, Quelle owasp.org). Gescopte Bindings verhindern, dass jemand eine fremde ID in die URL schreibt und so an Daten kommt (IDOR). *Alternative:* nur Policies ohne Scoping. Dann reicht schon eine vergessene Prüfung bei einer Kind-Ressource. *Interviewfrage:* „Wie verhindern Sie, dass jemand `/apis/meine-api/comparisons/<fremde-id>` aufruft?“ Antwort: `scopeBindings()` löst `{comparison}` nur über `$api->comparisons()` auf. Die fremde ID wird dort nicht gefunden, die Antwort ist 404. Ein Test belegt das.

| Nr. | Bereich | Maßnahme (verbindlich) | Schritt | Test / Prüfschritt | Erwartung |
|---|---|---|---|---|---|
| 11.1 | Upload-Größe/Typ | `max:2048`, `extensions:json,yaml,yml`, Text `max:2097152`; Signaturprüfung UTF-8/NUL (E-51) | S-18 | `UploadVersionTest::test_file_over_2mb_is_rejected`, `…_wrong_extension_…`, `…_binary_content_…` | 302 mit Fehler am Feld, keine Zeile in `api_versions`, keine Datei |
| 11.2 | YAML-Objekte | Flags nach [8.2](#k8-2), nie `PARSE_OBJECT*`/`PARSE_CONSTANT`/`PARSE_CUSTOM_TAGS` | S-07 | `SpecParserTest::test_php_object_tag_is_rejected`, `…_php_const_tag_is_rejected` | `SpecSyntaxException` |
| 11.3 | Anker-Expansion / Tiefe | `symfony/yaml ^8.1` (CVE-Fix), `maxNestingLevel 64`, `SpecLimits` (200 000 Knoten, Tiefe 64), JSON-Tiefe 64 | S-03, S-07 | `SpecParserTest::test_billion_laughs_is_rejected`, `SpecLimitsTest::test_depth_65_is_rejected`, `…_json_depth…` | `SpecLimitException` innerhalb von 2 s (Test misst `hrtime`) |
| 11.4 | `$ref` | nur intern, Tiefe ≤ 50, Zyklen markiert | S-09 | `RefResolverTest` (7 Fälle) | wie [8.4.5](#k8-4-5) |
| 11.5 | Authentifizierung | Kit/Fortify: Session, Passwort-Hashing, Login 5/min | S-01, S-22 | `LoginThrottleTest::test_sixth_attempt_is_throttled` | 6. Fehlversuch → Fehlermeldung „Zu viele Anmeldeversuche“ bzw. Status 429 (das Kit-Verhalten wird in S-22 protokolliert) |
| 11.6 | Autorisierung | `ApiPolicy` (`view`, `update`) mit `denyAsNotFound`; alle Routen `can:`; `scopeBindings()` | S-16 | `ApiIsolationTest` (Datenprovider über **alle** `{api}`-Routen + Kind-Ressource einer fremden API unter eigener API) | 404 |
| 11.7 | CSRF | Gruppe `web` (Standard); CI-Route in Gruppe `api` | S-22, O-02 | `CsrfTest::test_post_without_token_is_rejected`, der in diesem Test die CSRF-Middleware ausdrücklich aktiviert (sie ist in Tests sonst automatisch aus, [V] Q12) | 419 |
| 11.8 | Rate Limits | `uploads` 10/min, `ci` 30/min, `ai-notes` 20/Tag, Tree 120/min, Export 5/min, Demo-Login 10/min | S-18, S-22, O-02, O-05 | `RateLimitTest::test_eleventh_upload_in_a_minute_is_429`, `CiCheckTest::test_31st_request_is_429` | 429 |
| 11.9 | Logging ohne Inhalte | `SpecLog` mit Positivliste ([6.4.4](#k6-4-4)); Exceptions ohne Snippet und ohne `$previous` ([8.1](#k8-1)); keine Nutzer-`params` im Log | S-18, S-22 | `SpecLoggingTest`: Fixture mit Marker `CLMARKER-7f3a` in `description`, Pfad und Fehler → Analyse, Vergleich, fehlgeschlagener Upload | Marker kommt weder in `storage/logs/*.log` noch in `failed_jobs.exception` vor |
| 11.10 | Dateien | Disk `local` (Root `storage/app/private`, [V] Q9), Zufallsnamen `specs/{uuid}.ext`, nie `public`-Disk, kein Download-Link auf Rohdateien | S-18, S-22 | `PrivateStorageTest`: Datei existiert unter `storage/app/private/specs/`, Name passt auf UUID-Muster, `GET /storage/specs/<name>` → 404 | wie beschrieben |
| 11.11 | CI-Tokens | nur `sha256` speichern, Klartext nur im Flash der Erzeugungs-Antwort, `revoked_at` | O-01, O-02 | `CiTokenTest::test_plaintext_is_shown_once_and_hash_stored`, `CiCheckTest::test_revoked_token_is_401` | Klartext nicht in DB; 2. Seitenaufruf ohne Klartext; 401 |
| 11.12 | Kontolöschung | `AccountDeletionService`: Pfade sammeln → Transaktion (User löschen, Kaskade) → nach Commit Dateien löschen | S-21 | `AccountDeletionTest::test_deletes_rows_and_files` | 0 Zeilen der Nutzerin in allen Tabellen, Dateien fehlen |
| 11.13 | Export | nur eigene Daten, keine Token-Hashes, keine Passwörter | S-21 | `AccountExportTest::test_export_contains_only_own_data` | fremde API nicht enthalten, kein `token_hash`/`password` im JSON |
| 11.14 | Geheimnisse | `.env*` (außer `*.example`) in `.gitignore`; Platzhalter in `.env.example`; keine Schlüssel im Code | S-04 | `git check-ignore -v .env .env.e2e` | beide Dateien werden als ignoriert gemeldet |
| 11.15 | Debug | `APP_DEBUG=true` nur lokal; Hinweis im README „bei jeder öffentlichen Demo `APP_DEBUG=false`“ (FACT Ü2) | S-36, S-37 | Checkliste | – |
| 11.16 | Demo-Login | nur bei `CONTRACTLENS_DEMO_LOGIN=true` **und** `APP_ENV ∈ {local,e2e}` (E-39) | S-23 | `DemoLoginTest::test_disabled_by_default_returns_404`, `…_enabled_logs_in_demo_user` | 404 / 303 |
| 11.17 | Fremdanfragen | keine Web-Fonts/CDNs | S-24 | E2E: `page.on('request')` → alle Hosts = `127.0.0.1` | 0 fremde Hosts |
| 11.18 | KI-Datensparsamkeit | nur `code`, `rule`, `location`, `before`, `after` je Change; keine Beschreibungen, keine Spec; Opt-in pro API; Fake als Standard | O-05 | `MigrationNoteTest::test_input_contains_only_structured_changes`, `…_requires_opt_in` | Eingabe-JSON hat nur diese Schlüssel; ohne Opt-in 403/Fehler |

---

<a id="k12"></a>
## 12. Teststrategie

> **Lernteil:** *Was:* eine Testpyramide mit vielen schnellen Unit-Tests auf dem Domain-Kern (Fixtures, test-first), Feature-Tests für HTTP, Policies, Queue und Sicherheit, einem E2E-Hauptablauf und einer axe-Prüfung (FACT §13, Ü3). *Warum:* Der Kern ist deterministisch, deshalb sind Fixtures die präziseste Spezifikation. *Alternative:* nur E2E-Tests. Die sind langsam und brüchig und zeigen keine Regel-Semantik. *Interviewfrage:* „Wie belegen Sie, dass Sie test-first gearbeitet haben?“ Antwort: Der Commit `S-06: test(red): …` enthält 36 rote Fixture-Tests vor jeder Regelimplementierung. Die folgenden Commits machen sie Schritt für Schritt grün (Git-Historie).

<a id="k12-1"></a>
### 12.1 Struktur, Werkzeuge, Mindestkriterien

| Ebene | Ort | Werkzeug | Läuft in |
|---|---|---|---|
| Unit (Domain) | `tests/Unit/Domain/Spec/**` | PHPUnit 12, **ohne** Laravel-App (`PHPUnit\Framework\TestCase`) | `php artisan test`, CI-Job `tests` |
| Feature | `tests/Feature/**` | PHPUnit 12 + Laravel (`Tests\TestCase`, `RefreshDatabase`), MariaDB `contractlens_test` | wie oben |
| TS-Unit | `resources/js/**/*.test.ts` | Vitest 5 | `npx vitest run`, CI-Job `tests` |
| E2E | `e2e/*.spec.ts` | Playwright 1.64 (Chromium), `@axe-core/playwright`, `.env.e2e` (Queue `sync`) | CI-Job `e2e` (verbindlich), lokal optional (F-11) |

**Mindestkriterien vor der Präsentation** (FACT §13):
- alle 12 Regeln grün (36 Fälle)
- Feature-Tests grün in CI
- E2E-Hauptablauf grün
- keine Konsolenfehler

Zusätzlich:
- `composer test` grün, also Pint und PHPStan ohne Befund
- `npx vitest run` grün
- `a11y.spec.ts` ohne Verstöße mit Impact `serious` oder `critical`

**Test-Datenbank-Sicherung (E-52):**
- In `tests/TestCase.php`, `setUp()`: Endet `config('database.connections.mariadb.database')` nicht auf `_test`, folgt `$this->fail('Tests dürfen nur gegen *_test laufen')`.
- `phpunit.xml`: `<env name="DB_CONNECTION" value="mariadb" force="true"/>` und `<env name="DB_DATABASE" value="contractlens_test" force="true"/>`; die Kit-Einträge für SQLite werden entfernt (W-7).

<a id="k12-2"></a>
### 12.2 Unit-Tests (Domain)

| Testklasse | Schritt | Methoden / Fälle (Auszug, vollständig je Schritt) | Erwartung |
|---|---|---|---|
| `Model/LocationTest` | S-05 | `segments` (4 Fälle aus [8.4.1](#k8-4-1)), `isPrefix` (Gleichheit, echter Präfix, `items` vs `itemsCount`, verschiedene opKeys), `escape` (`a.b` → `a~1b`, `~` → `~0`), `normalizeInput` (` > ` → ` › `, `get` → `GET`, `{orderId}` → `{}`), ungültig → `InvalidLocationException` | grün |
| `Model/FingerprintsTest` | S-05 | `toArray`/`fromArray` Rundreise, `format` ≠ 1 → Exception, `toLine` Format | grün |
| `Diff/DiffEngineFixtureTest` | S-06 (rot) → S-13 (grün) | `#[DataProvider('fixtures')]` über alle Ordner `tests/Fixtures/specs/*/*/` mit `old.*`, `new.*`, `expected.json`; Testname = Ordnerpfad | 36 + 3 Fälle |
| `Parsing/SpecParserTest` | S-07 | gültig YAML/JSON; Formaterkennung; `broken.yaml` → Zeile 4; `php_object.yaml`, `php_const.yaml` → Syntax-Exception; `billion_laughs.yaml` → `SpecLimitException`; JSON-Tiefe 65 → `SpecLimitException`; Wurzel ist Liste → Validation-Issue `root_not_object`; Meldung der Exception enthält **keinen** Text aus der Eingabe | grün |
| `Parsing/SpecLimitsTest` | S-07 | 200 000 Knoten ok, 200 001 → Exception; Tiefe 64 ok, 65 → Exception | grün |
| `Validation/SpecValidatorTest` | S-08 | V01–V11 je ein Fall; maximal 20 Issues; Pfadformat `paths./orders.get.responses` | grün |
| `Normalization/PathNormalizerTest` | S-09 | 6 Fälle aus [8.5](#k8-5) | grün |
| `Normalization/RefResolverTest` | S-09 | 7 Fälle aus [8.4.5](#k8-4-5) | grün |
| `Normalization/NormalizerTest` | S-10 | Fixtures `tests/Fixtures/normalizer/nXX_*.yaml` + `nXX_*.expected.txt` (Zeilen von `Fingerprint::toLine`), siehe [12.3.2](#k12-3-2) | grün |
| `Diff/TypeCoverageTest` | S-12 | `covers(number, integer)`=true, `covers(integer, number)`=false, `covers(string\|null, string)`=true, `any`/`unknown` → „nicht vergleichbar“ | grün |
| `Diff/CascadeFilterTest` | S-13 | Objekt entfernt + Kinder entfernt → nur Objekt; R12 + R07 darunter → nur R12; R09 unter R08 bleibt nur, wenn kein Präfix-Konflikt | grün |
| `Impact/ImpactCalculatorTest` | S-14 | I-1 bis I-8 aus [8.8](#k8-8) | grün |
| `Verdict/VerdictCalculatorTest` | S-14 | V-1, V-1b bis V-8 aus [8.7](#k8-7) | grün |

<a id="k12-3"></a>
### 12.3 Fixtures

<a id="k12-3-1"></a>
#### 12.3.1 Verzeichnis

```
tests/Fixtures/
├─ specs/                                   # DiffEngineFixtureTest
│  ├─ r01_operation_removed/{a_single,b_two_methods,c_placeholder_renamed}/{old.yaml,new.yaml,expected.json}
│  ├─ r02_method_removed/{a_post_removed,b_put_to_patch,c_method_added}/…
│  ├─ r03_required_parameter_added/{a_query,b_optional_query,c_header_case}/…
│  ├─ r04_parameter_became_required/{a_explicit,b_relaxed,c_default_false}/…
│  ├─ r05_parameter_type_changed/{a_int_to_string,b_int_to_number,c_body_nullable_31}/…
│  ├─ r06_required_request_field_added/{a_new_required,b_new_optional_object,c_became_required}/…
│  ├─ r07_response_field_removed/{a_nested_price,b_object_removed,c_allof_refactor}/…
│  ├─ r08_response_field_type_changed/{a_number_to_string,b_number_to_integer,c_nullable_added_30}/…
│  ├─ r09_response_field_no_longer_required/{a_price,b_became_required,c_required_list_removed}/…
│  ├─ r10_request_enum_value_removed/{a_query,b_value_added,c_enum_dropped}/…
│  ├─ r11_response_enum_value_added/{a_refunded,b_value_removed,c_request_only}/…
│  ├─ r12_response_status_removed/{a_200_to_201,b_404_removed,c_status_added}/…
│  └─ _engine/{identical,json_vs_yaml,demo_order_service}/…
├─ normalizer/                              # NormalizerTest
│  └─ n01_basic.yaml n01_basic.expected.txt … n12_escaping.yaml n12_escaping.expected.txt
└─ invalid/                                 # SpecParserTest, SpecValidatorTest, UploadVersionTest
   ├─ broken.yaml  swagger2.yaml  openapi32.yaml  external_ref.yaml  empty_paths.yaml
   ├─ missing_ref.yaml  php_object.yaml  php_const.yaml  billion_laughs.yaml  root_list.yaml
```

- Die Inhalte der Regel-Fixtures stehen in [8.6](#k8-6) (Grundgerüst plus `paths`/`components` je Fall). Jede `expected.json` enthält eine Liste von Objekten `{"code","rule","severity","location"}` in Ergebnis-Sortierung. Für `r10/a` gilt zusätzlich `"after": {"removed": ["shipped"]}`. Der Test vergleicht `after.removed` nur, wenn der Schlüssel in `expected.json` vorkommt.
- `_engine/demo_order_service/old.yaml` und `new.yaml` sind **Kopien** von `database/seeders/demo/order-service-v1.yaml` und `…-v2.yaml`. `DemoSeederTest` prüft, dass die Kopien byte-gleich sind, damit Demo und Test nicht auseinanderlaufen.
- **Menschliche Prüfung (HP-2):** Der Agent entwirft die Fixtures aus [8.6](#k8-6). Du prüfst jede `expected.json` gegen die Regeldefinition und korrigierst sie bei Bedarf selbst. Erst danach gilt die Suite als Spezifikation (FACT Ü5).

<a id="k12-3-2"></a>
#### 12.3.2 Normalizer-Fixtures (Erwartung als `toLine`-Zeilen, vollständige Datei = alle Zeilen in Fingerprint-Reihenfolge)

`n01_basic.yaml` (3.0.3):

```yaml
paths:
  /orders/{orderId}:
    get:
      parameters:
        - { name: orderId, in: path, required: true, schema: { type: string } }
        - { name: expand, in: query, schema: { type: boolean } }
      responses:
        "200":
          description: ok
          content:
            application/json:
              schema:
                type: object
                required: [items]
                properties:
                  items: { type: array, items: { type: object, required: [price], properties: { price: { type: number } } } }
                  status: { type: string, enum: [paid, open] }
```

`n01_basic.expected.txt`:

```
GET /orders/{}: operation
GET /orders/{} › param.path.#1: string, required
GET /orders/{} › param.query.expand: boolean
GET /orders/{} › response.200: object, required
GET /orders/{} › response.200.items: array, required
GET /orders/{} › response.200.items[]: object, required
GET /orders/{} › response.200.items[].price: number, required
GET /orders/{} › response.200.status: string, enum="open"|"paid"
```

Reihenfolge der Abschnitte innerhalb einer Operation: Parameter (sortiert nach `in` in der Reihenfolge path, query, header, cookie, dann Name), `request`, Responses. Felder erscheinen in Tiefensuche, Properties alphabetisch.

| Datei | Inhalt (Kurzbeschreibung) | Erwartete Kernzeilen |
|---|---|---|
| `n02_ref_chain` | Schema `A` → `$ref B` → `$ref C` (C hat `id: string`) als Response 200 | `GET /a › response.200.id: string` |
| `n03_cycle` | `Node: {type: object, properties: {name: {type: string}, child: {$ref: '#/components/schemas/Node'}}}` | `GET /tree › response.200.child: object (cycle)` und `…response.200.name: string`; keine Zeile `…child.name` |
| `n04_allof` | `allOf: [{$ref: Base}, {type: object, required: [total], properties: {total: {type: number}}}]`, `Base: {type: object, required: [id], properties: {id: {type: string}}}` | `…response.200.id: string, required`, `…response.200.total: number, required` |
| `n05_oneof` | `pet: {oneOf: [{$ref: Cat}, {$ref: Dog}]}` | `…response.200.pet: unknown (composite)`; keine Kinder |
| `n06_nullable_30` | 3.0.3, `note: {type: string, nullable: true}` | `…note: string\|null` |
| `n07_type_array_31` | 3.1.0, `note: {type: [string, "null"]}`; zusätzlich `nullable: true` an einem anderen Feld `x: {type: string, nullable: true}` | `…note: string\|null`, `…x: string` (nullable in 3.1 ignoriert) |
| `n08_readonly_writeonly` | POST mit Schema `{id: {type: string, readOnly: true}, password: {type: string, writeOnly: true}, name: string}` als Request **und** Response 201 | Request: `…request.name`, `…request.password` (kein `id`); Response: `…response.201.id`, `…response.201.name` (kein `password`) |
| `n09_param_override` | Pfadebene `limit: integer`, Operationsebene `limit: string` | `…param.query.limit: string` |
| `n10_non_json_media` | Request nur `application/xml` | `POST /x › request: unknown, required (non_json)` (bzw. ohne `required`, je nach `requestBody.required`) |
| `n11_array_root` | Response 200 `type: array, items: {type: object, properties: {id: {type: string}}}` | `…response.200: array, required`, `…response.200[]: object, required`, `…response.200[].id: string` |
| `n12_escaping` | Property `a.b` und `c[d]` | `…response.200.a~1b: string`, `…response.200.c~2d~3: string` |

<a id="k12-3-3"></a>
#### 12.3.3 Ungültige Dateien (erwartete Meldung)

| Datei | Inhalt | Erwartung |
|---|---|---|
| `broken.yaml` | Zeile 1–3 gültig, Zeile 4 `  bad: [unclosed` | `SpecSyntaxException`, `line = 4`, UI-Text „Zeile 4: YAML-Syntaxfehler“ |
| `swagger2.yaml` | `swagger: "2.0"` + `paths: {/x: {get: {responses: {"200": {description: ok}}}}}` | V01 |
| `openapi32.yaml` | `openapi: 3.2.0` | V03 mit `:version = 3.2.0` |
| `external_ref.yaml` | `$ref: 'common.yaml#/components/schemas/X'` | V08 mit Pfad `paths./x.get.responses.200.content.application/json.schema` |
| `empty_paths.yaml` | `paths: {}` | V05 |
| `missing_ref.yaml` | `$ref: '#/components/schemas/Nope'` | V09 |
| `php_object.yaml` | `x-evil: !php/object 'O:8:"stdClass":0:{}'` | `SpecSyntaxException` (kein Objekt erzeugt) |
| `php_const.yaml` | `x-evil: !php/const PHP_VERSION` | `SpecSyntaxException` |
| `billion_laughs.yaml` | 9 Ebenen `x-a` … `x-i`, jede eine Liste mit 10 Aliasen der vorherigen (80 Alias-Verwendungen, also unter Symfonys Grenze von 128) | `SpecLimitException` (Schlüssel `spec.limit.nodes` erwartet; `spec.limit.yaml_aliases` ist ebenfalls zulässig, wird aber protokolliert) |
| `root_list.yaml` | `- a\n- b` | Issue `root_not_object` |

Mapping der Symfony-Limits: Eine `ParseException`, deren Meldung auf `/Maximum (number of collection aliases|nesting depth)/` passt, wird zu `SpecLimitException('spec.limit.yaml_aliases')` bzw. `('spec.limit.depth')`. Alle anderen werden zu `SpecSyntaxException`. Grund: Sonst erhielte die Nutzerin bei einem Limitverstoß die irreführende Meldung „Syntaxfehler“. Die Meldungstexte stammen aus `ParserState.php` ([V] Q16). Ändern sie sich, schlägt `SpecParserTest` an.

<a id="k12-4"></a>
### 12.4 Feature-Tests

| Testklasse | Schritt | Testmethoden (Pflicht) | Erwartung |
|---|---|---|---|
| `Setup/ConfigTest` | S-03 | 4 Methoden aus [S-03](#s-03) | grün |
| `Models/ModelRelationsTest` | S-15 | `test_slug_is_generated_and_unique`, `test_unique_spec_hash_per_api`, `test_cascade_on_user_delete`, `test_fingerprints_hidden_in_array` | grün |
| `WelcomePageTest` | S-25 | `test_demo_login_flag_is_passed` | Prop `demoLoginEnabled` |
| `Apis/ApiIsolationTest` | S-16 | `test_guest_is_redirected_to_login` (alle Routen); `test_foreign_api_routes_return_404` (Datenprovider: show, versions.create, versions.store, comparisons.show, comparisons.impact, consumers.store, consumers.edit, consumers.update, consumers.destroy, tree); `test_child_of_foreign_api_under_own_api_returns_404` (eigene API + fremder Vergleich/Consumer) | 302 `/login`; 404; 404 |
| `Apis/CreateApiTest` | S-17 | `test_creates_api_with_unique_slug`, `test_validation_errors`, `test_two_users_same_name_get_different_slugs` | 303, Slug-Muster `^[a-z0-9-]+-[a-z0-9]{6}$` |
| `Apis/DashboardTest` | S-17, S-24 | `test_lists_only_own_apis_with_latest_verdict`, `test_empty_state_props`, `test_sidebar_apis_are_shared` (S-24) | Inertia `dashboard`, Props wie [10.4.3](#k10-4-3) |
| `Apis/ApiShowTest` | S-19 | `test_props_contain_versions_with_comparison`, `test_worker_hint_after_30_seconds` (`travel(31)->seconds()`), `test_fingerprints_are_not_in_props` | Props wie [10.4.4](#k10-4-4); `pendingSince` gesetzt; kein Schlüssel `fingerprints` im Seiten-JSON |
| `Versions/UploadVersionTest` | S-18 | `test_valid_yaml_file_creates_pending_version`, `test_valid_json_file_creates_pending_version`, `test_pasted_text_is_stored_as_yaml_or_json`, `test_invalid_yaml_shows_line_number`, `test_swagger2_is_rejected`, `test_external_ref_is_rejected`, `test_empty_paths_is_rejected`, `test_file_over_2mb_is_rejected`, `test_wrong_extension_is_rejected`, `test_binary_content_is_rejected`, `test_duplicate_spec_is_rejected`, `test_duplicate_label_is_rejected`, `test_job_is_dispatched` (`Queue::fake()`, [V] Q6), `test_create_page_props` (S-28) | wie Name; ungültig → keine DB-Zeile, keine Datei |
| `Versions/AnalyzeVersionJobTest` | S-18 | `test_parses_and_stores_fingerprints`, `test_second_version_dispatches_comparison`, `test_invalid_spec_marks_failed_and_lands_in_failed_jobs` (Queue `database` im Test, Worker per `Artisan::call('queue:work', ['--once' => true, '--stop-when-empty' => true])`), `test_is_idempotent_when_not_pending` | Status `parsed`/`failed`; 1 Zeile in `failed_jobs` |
| `Comparisons/CompareVersionsJobTest` | S-19 | `test_demo_versions_produce_expected_changes_and_block_verdict`, `test_unexpected_error_marks_failed`, `test_rerun_replaces_changes` | 6 Changes wie [12.5](#k12-5), `verdict=block`, `breaking_count=3`, `potential_count=2` |
| `Comparisons/ComparisonPageTest` | S-19 | `test_show_props`, `test_impact_props_matrix`, `test_pending_comparison_props` | Props wie [10.4.6](#k10-4-6)/[10.4.8](#k10-4-8); Matrix Mobile-App → R03, R08 |
| `Consumers/ConsumerTest` | S-20 | `test_create_update_delete`, `test_prefixes_are_minimized`, `test_saving_usage_refreshes_verdicts`, `test_invalid_prefix_is_rejected`, `test_max_500_prefixes` | wie Name; Urteil wechselt in der Demo von `review` (ohne Mobile-Usage) auf `block` |
| `Consumers/ApiTreeTest` | S-20 | `test_roots_are_operations`, `test_children_of_operation_include_virtual_groups`, `test_search_returns_max_50`, `test_no_parsed_version_returns_empty` | JSON wie [9.6](#k9-6) |
| `Account/AccountExportTest` | S-21 | `test_export_contains_only_own_data`, `test_export_contains_spec_raw_text` | wie Name |
| `Account/AccountDeletionTest` | S-21 | `test_deletes_rows_and_files`, `test_files_survive_if_transaction_fails` (Transaktion per Mock zum Scheitern bringen) | wie Name |
| `Security/SpecLoggingTest` | S-22 | `test_marker_never_in_logs_or_failed_jobs` | 11.9 |
| `Security/RateLimitTest` | S-22 | `test_eleventh_upload_in_a_minute_is_429` | 429 |
| `Security/PrivateStorageTest` | S-22 | `test_spec_file_is_private_with_random_name` | 11.10 |
| `Security/LoginThrottleTest` | S-22 | `test_sixth_attempt_is_throttled` | 11.5 |
| `Security/CsrfTest` | S-22 | `test_post_without_token_is_rejected` | 419 |
| `Demo/DemoSeederTest` | S-23 | `test_seeder_creates_demo_with_block_verdict` (Queue `sync`), `test_fixture_copies_are_identical` | wie Name |
| `Demo/DemoLoginTest` | S-23 | `test_disabled_by_default_returns_404`, `test_enabled_logs_in_demo_user` | 404 / 303 |

Optionale Tests stehen in den Schritten O-01 bis O-07.

<a id="k12-5"></a>
### 12.5 Demo-Daten (Seeder, Fixture `_engine/demo_order_service`, E2E)

**`database/seeders/demo/order-service-v1.yaml`**

```yaml
openapi: 3.0.3
info: { title: Order Service, version: "1.0.0" }
paths:
  /orders:
    get:
      parameters:
        - { name: limit, in: query, schema: { type: integer } }
      responses:
        "200":
          description: Liste
          content:
            application/json:
              schema: { type: array, items: { $ref: '#/components/schemas/OrderSummary' } }
    post:
      requestBody:
        required: true
        content:
          application/json:
            schema: { $ref: '#/components/schemas/NewOrder' }
      responses:
        "201": { description: Angelegt }
  /orders/{orderId}:
    get:
      parameters:
        - { name: orderId, in: path, required: true, schema: { type: string } }
      responses:
        "200":
          description: Bestellung
          content:
            application/json:
              schema: { $ref: '#/components/schemas/Order' }
        "404": { description: Nicht gefunden }
components:
  schemas:
    OrderSummary:
      type: object
      required: [id, status]
      properties:
        id: { type: string }
        status: { type: string, enum: [open, paid] }
    NewOrder:
      type: object
      required: [sku]
      properties:
        sku: { type: string }
        quantity: { type: integer }
    Order:
      type: object
      required: [id, items]
      properties:
        id: { type: string }
        items:
          type: array
          items:
            type: object
            required: [sku, price]
            properties:
              sku: { type: string }
              price: { type: number }
        note: { type: string }
```

**`…/order-service-v2.yaml`**: wie v1, mit genau diesen Änderungen:
1. `limit` erhält `schema: { type: number }`.
2. `OrderSummary.status.enum` wird zu `[open, paid, refunded]`.
3. `NewOrder` bekommt die zusätzliche optionale Property `channel: { type: string }`.
4. Der Pfad `/orders/{orderId}` heißt jetzt `/orders/{id}`, der Pfadparameter heißt `id`, und es gibt den neuen Parameter `{ name: X-Tenant, in: header, required: true, schema: { type: string } }`.
5. Die Response `"404"` entfällt.
6. `Order.items.items.properties.price` wird zu `{ type: string }`.
7. `Order.properties.note` entfällt.

**Consumer (Seeder):**
- `Web-Shop` (Kontakt „Team Frontend“) mit Präfixen `GET /orders` und `POST /orders`
- `Mobile-App` (Kontakt „Team Mobile“) mit Präfixen `GET /orders/{} › response.200.id` und `GET /orders/{} › response.200.items[].price`

Demo-Nutzer: E-Mail `demo@contractlens.test`, Name „Demo“. Das Passwort ist `Str::random(32)` und wird nirgends ausgegeben; die Anmeldung läuft nur über den Demo-Login (E-39).

**Erwartete Änderungen v1 → v2** (`_engine/demo_order_service/expected.json`, Sortierung [8.6.0](#k8-6-0)):

| # | code | rule | severity | location | display_location | betroffen |
|---|---|---|---|---|---|---|
| 1 | R03 | required_parameter_added | breaking | `GET /orders/{} › param.header.x-tenant` | `GET /orders/{id} › param.header.x-tenant` | Mobile-App |
| 2 | R08 | response_field_type_changed | breaking | `GET /orders/{} › response.200.items[].price` | `GET /orders/{id} › response.200.items[].price` | Mobile-App |
| 3 | R07 | response_field_removed | breaking | `GET /orders/{} › response.200.note` | `GET /orders/{id} › response.200.note` | – |
| 4 | R11 | response_enum_value_added | potential | `GET /orders › response.200[].status` | gleich | Web-Shop |
| 5 | R12 | response_status_removed | potential | `GET /orders/{} › response.404` | `GET /orders/{id} › response.404` | – |
| 6 | R05 | parameter_type_changed | compatible | `GET /orders › param.query.limit` | gleich | Web-Shop |

**Urteil:** `block`. Banner „Blockieren – 2 Breaking Changes betreffen 1 Consumer“ (deckt sich mit dem Beispiel in §5). `breaking_count = 3`, `potential_count = 2`. Ohne die Mobile-App-Präfixe wäre das Urteil `review`: Die drei Breaking Changes hätten keine Betroffenen, R11 träfe Web-Shop. Damit ist die Wirkung des Nutzungsregisters in der Demo sichtbar.

<a id="k12-6"></a>
### 12.6 E2E (Playwright)

**`e2e/main-flow.spec.ts`** (FACT §13):
1. `/register` öffnen, Nutzerin `e2e+<timestamp>@contractlens.test` mit einem zufälligen Passwort aus `crypto.randomUUID()` registrieren. Das Passwort existiert nur im Testlauf. Danach ist die Nutzerin auf `/dashboard`.
2. Empty State sichtbar, dann „API anlegen“ → Name „Order Service“ → Seite der API.
3. „Version hochladen“: Datei `database/seeders/demo/order-service-v1.yaml`, Label `v1` → Zeitleiste zeigt v1 mit „geparst“ (Queue `sync`).
4. Fehlerfall: Upload von `tests/Fixtures/invalid/broken.yaml` → Fehlerliste enthält „Zeile 4“.
5. „Consumer anlegen“ mit dem Namen „Mobile-App“ → Baum öffnen: `GET /orders/{orderId}` → „Responses“ → `200` → `items` → `[]` → `price` anhaken. Den Fokus per Tastatur bewegen: ↓, →, Leertaste mindestens einmal. Speichern → Toast.
6. Upload v2 (`order-service-v2.yaml`, Label `v2`) → Stepper „verglichen“ erledigt.
7. „Vergleich öffnen“ → Banner enthält „Blockieren“ und „2 Breaking Changes betreffen 1 Consumer“.
8. Filter-Chip „Potenziell breaking“ abwählen → R11/R12 verschwinden.
9. „Impact-Matrix“ → Zeile `…items[].price` hat in der Spalte „Mobile-App“ den Text „betroffen“.
10. Viewport auf 375 × 812 setzen → Listenansicht „Mobile-App“ sichtbar, Tabelle verborgen.
11. Während des ganzen Tests: `console.error`-Meldungen und fremde Hosts sammeln; beide Listen sind am Ende leer.

**`e2e/a11y.spec.ts`:** Für `welcome`, `dashboard`, `apis/show`, `comparisons/show`, `comparisons/impact` und `consumers/edit` wird jeweils `new AxeBuilder({ page }).withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa']).analyze()` ausgeführt ([V] Q21). Der Test filtert `violations` auf `impact ∈ {serious, critical}` und erwartet 0. Er läuft im hellen und (für O-07) im dunklen Modus.

**`e2e/global-setup.ts`:** führt `php artisan migrate:fresh --env=e2e --force` per `execSync` aus.

**`playwright.config.ts`** (Felder [V] Q20, `env` **[NV]**):

```ts
import { defineConfig, devices } from '@playwright/test';
export default defineConfig({
  testDir: './e2e',
  globalSetup: './e2e/global-setup.ts',
  retries: process.env.CI ? 1 : 0,
  use: { baseURL: 'http://127.0.0.1:8001', trace: 'retain-on-failure' },
  projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
  webServer: {
    command: 'php artisan serve --host=127.0.0.1 --port=8001',
    url: 'http://127.0.0.1:8001/up',
    reuseExistingServer: !process.env.CI,
    timeout: 60_000,
    env: { APP_ENV: 'e2e' },   // [NV] Prüfschritt: playwright.dev/docs/test-webserver → Feld "env"
  },
});
```

**`.env.e2e.example`** (eingecheckt, ohne Geheimnisse): `APP_ENV=e2e`, `APP_DEBUG=false`, `APP_URL=http://127.0.0.1:8001`, `DB_CONNECTION=mariadb`, `DB_DATABASE=contractlens_e2e`, `DB_USERNAME=contractlens`, `DB_PASSWORD=` (leer, lokal aus `.env` übernehmen), `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=database`, `CONTRACTLENS_DEMO_LOGIN=false`, `CONTRACTLENS_AI_DRIVER=fake`. Den `APP_KEY` erzeugt der Agent lokal in `.env.e2e`; in CI kommt er per Umgebungsvariable.

<a id="k12-7"></a>
### 12.7 CI-Konfiguration (`.github/workflows/ci.yml`)

Aktionen und Versionen sind [V] (Q22). Die Health-Check-Syntax für MariaDB ist **[NV]**: Sie kombiniert die GitHub-Syntax mit dem MariaDB-Skript. Prüfschritt: Der erste CI-Lauf zeigt den Service als „healthy“. Die Passwörter in der Datei sind wegwerfbare Testwerte eines kurzlebigen CI-Containers und **keine** Geheimnisse; sie heißen deshalb `ci-not-secret`.

```yaml
name: CI
on:
  push: { branches: [main] }
  pull_request:

jobs:
  tests:
    runs-on: ubuntu-latest
    strategy:
      fail-fast: false
      matrix:
        php: ['8.4', '8.5']
    services:
      mariadb:
        image: mariadb:11.8
        env:
          MARIADB_ROOT_PASSWORD: ci-root-not-secret
          MARIADB_DATABASE: contractlens_test
          MARIADB_USER: contractlens
          MARIADB_PASSWORD: ci-not-secret
        ports: ['3306:3306']
        options: >-
          --health-cmd="healthcheck.sh --connect --innodb_initialized"
          --health-interval=10s --health-timeout=5s --health-retries=10
    env:
      DB_CONNECTION: mariadb
      DB_HOST: 127.0.0.1
      DB_PORT: 3306
      DB_DATABASE: contractlens_test
      DB_USERNAME: contractlens
      DB_PASSWORD: ci-not-secret
    steps:
      - uses: actions/checkout@v7
      - uses: shivammathur/setup-php@v2
        with:
          php-version: ${{ matrix.php }}
          extensions: mbstring, intl, pdo_mysql, fileinfo, zip
          coverage: none
      - uses: actions/setup-node@v7
        with:
          node-version: '22.19.0'
          cache: npm
      - run: composer install --no-interaction --prefer-dist --no-progress
      - run: npm ci
      - run: npm run build
      - run: cp .env.example .env
      - run: php artisan key:generate
      - run: composer test
      - run: npx vitest run
```

In [S-34](#s-34) kommt der Job `e2e` hinzu (`needs: tests`, Service-Datenbank `contractlens_e2e`, PHP 8.5). Seine Schritte:
- `APP_KEY` per `php -r "echo 'base64:'.base64_encode(random_bytes(32));"` erzeugen und in `$GITHUB_ENV` schreiben
- `cp .env.e2e.example .env.e2e`
- `npx playwright install --with-deps chromium` ([V] Q20)
- `npx playwright test --project=chromium`
- bei einem Fehlschlag `playwright-report/` als Artefakt hochladen (die Version von `actions/upload-artifact` ist **[NV]**; die aktuelle Major-Version auf github.com/actions/upload-artifact prüfen)

Annahme (INFERENCE): Echte Umgebungsvariablen haben Vorrang vor Werten aus `.env`-Dateien, weil Laravels dotenv vorhandene Variablen nicht überschreibt. Prüfschritt: Im ersten CI-Lauf `php artisan about --only=environment` ausgeben. Falls nötig, wird das Ergebnis protokolliert und die Datei mit `sed` befüllt.

<a id="k12-8"></a>
### 12.8 Standard-Prüfbefehle

| Zweck | Befehl | Erwartete Ausgabe |
|---|---|---|
| alle PHP-Tests + Stil + Analyse | `composer test` | Exit-Code 0; Zeile `Tests:  N passed`; Pint ohne „FAIL“; PHPStan „[OK] No errors“ |
| ein Test | `php artisan test --filter=<Klasse oder Methode>` | `PASS` beim Test |
| Stil reparieren | `composer lint` | Exit-Code 0 |
| TS-Unit | `npx vitest run` | `Test Files  N passed` |
| Build | `npm run build` | Exit-Code 0, Ordner `public/build` existiert |
| E2E lokal (nur F-11 B/C) | `npx playwright test --project=chromium` | `N passed` |
| Git-Hygiene | `git status --short` und `git check-ignore -v .env` | keine `.env*`-Dateien außer `*.example` in der Liste; `.gitignore:…:.env  .env` |

---

<a id="k13"></a>
## 13. Schrittplan

> **Lernteil:** *Was:* 38 atomare Schritte (S-00 bis S-37) in neun Etappen (A–I, davon G optional) mit acht Haltepunkten, dazu sieben optionale Schritte in [14](#k14). *Warum:* Kleine, prüfbare Schritte halten den Kontext des Agenten klein und machen Fehler früh sichtbar. *Alternative:* Feature-Branches mit großen Paketen. Die sind schwer zu prüfen, und der Agent verliert leicht den Faden. *Interviewfrage:* „Wie haben Sie mit dem KI-Assistenten gearbeitet?“ Antwort: Ein Playbook gab Schritte mit Abnahmekriterien vor. Ich habe an Haltepunkten geprüft und die erwarteten Testergebnisse der Fixtures selbst festgelegt.

<a id="k13-0"></a>
### 13.0 Reihenfolge, Abhängigkeiten, Zeitplan

ENTSCHEIDUNG E-53: Die Reihenfolge baut erst das Backend der Tage 4–6 und danach die Oberfläche. Die Ideendatei schneidet ihre Tage dagegen vertikal (z. B. Tag 5: Vergleich **und** Diff-Seite). Grund: Platzhalterseiten machen die Backend-Feature-Tests unabhängig von der UI, und der Agent wechselt seltener den Kontext. Die Inhalte jedes Tages bleiben gleich; der Gesamtumfang passt in 10 Arbeitstage mit 30–40 h pro Woche (F-05).

| Schritt | Titel | Etappe | Tag (§14) | hängt ab von | HP danach |
|---|---|---|---|---|---|
| S-00 | Umgebung prüfen | A Fundament | 1 | – | |
| S-01 | Laravel-Projekt mit React-Starter-Kit | A | 1 | S-00 | |
| S-02 | MariaDB per Docker Compose | A | 1 | S-01 | |
| S-03 | Grundkonfiguration | A | 1 | S-02 | |
| S-04 | Git-Hygiene und CI-Workflow | A | 1 | S-03 | **HP-1** |
| S-05 | Domain-Grundtypen (test-first) | B Testdaten | 1 | S-04 | |
| S-06 | 36 Regel-Fixtures + roter Fixture-Test | B | 1 | S-05 | **HP-2** |
| S-07 | SpecParser + SpecLimits | C Parser/Normalizer | 2 | S-06 | |
| S-08 | SpecValidator | C | 2 | S-07 | |
| S-09 | PathNormalizer + RefResolver | C | 2 | S-08 | |
| S-10 | SchemaFlattener + Normalizer | C | 2 | S-09 | |
| S-11 | DiffEngine + R01–R04 | D Diff-Engine | 3 | S-10 | |
| S-12 | R05–R08 + TypeCoverage | D | 3 | S-11 | |
| S-13 | R09–R12 + CascadeFilter | D | 3 | S-12 | |
| S-14 | ImpactCalculator + VerdictCalculator | D | 3 | S-13 | **HP-3** |
| S-15 | Migrationen, Enums, Models, Factories | E Backend | 4 | S-14 | |
| S-16 | Policy, Routen-Gerüst, Platzhalterseiten, Isolation | E | 4 | S-15 | |
| S-17 | API anlegen + Dashboard-Daten | E | 4 | S-16 | |
| S-18 | Upload + AnalyzeVersionJob | E | 4 | S-17 | |
| S-19 | CompareVersionsJob + Urteil + Seiten-Props | E | 5 | S-18 | |
| S-20 | Consumer, Nutzung, Baum-Endpunkt | E | 6 | S-19 | |
| S-21 | Konto-Export und -Löschung | E | 5 | S-18 | |
| S-22 | Sicherheits-Querschnittstests | E | 8 | S-20, S-21 | |
| S-23 | Demo-Seeder + Demo-Login | E | 9 | S-22 | **HP-4** |
| S-24 | UI-Fundament (Tokens, i18n, Layout, Komponenten) | F Oberfläche | 5 | S-23 | |
| S-25 | Landingpage + deutsche Auth-Texte | F | 9 | S-24 | |
| S-26 | Dashboard + API anlegen (UI) | F | 4 | S-25 | |
| S-27 | API-Detail (Zeitleiste, Stepper, Polling) | F | 4 | S-26 | |
| S-28 | Upload-Seite | F | 4 | S-27 | |
| S-29 | Diff-Ansicht | F | 5 | S-28 | |
| S-30 | Consumer-Baum | F | 6 | S-29 | |
| S-31 | Impact-Matrix | F | 6 | S-30 | |
| S-32 | Einstellungen (Export, Löschdialog) | F | 9 | S-31 | **HP-5** |
| O-01 … O-07 | optionale Schritte ([14](#k14)), nur freigegebene, in Reihenfolge O-01 → O-07 | G Zusätze | 7–8 | S-32 | HP-6 vor O-06 |
| S-33 | Playwright + E2E + axe | H Qualität | 8 | S-32 (+ freigegebene O-xx) | |
| S-34 | CI-Job `e2e` | H | 8 | S-33 | |
| S-35 | Manuelle Prüfungen | H | 9 | S-34 | **HP-7** |
| S-36 | README, ADR, Architektur, Screenshots, Video-Skript | I Abschluss | 10 | S-35 | |
| S-37 | Gesamtabnahme und Release | I | 10 | S-36 | **HP-8** |

Es gibt keine Zirkelbezüge: Jeder Schritt hängt nur von früheren Schritten ab. S-21 hängt nur von S-18 ab, folgt aber der Nummernfolge.

**Zeitregel aus Ü5:** Sind am Ende des Zeitbudgets für Tag 3 weniger als 8 von 12 Regeln grün, entscheidest du an HP-3 über die Kürzung. Gekürzte Regeln werden aus der Bindung der `DiffEngine` entfernt, ihre Fixtures nach `tests/Fixtures/specs/_deferred/` verschoben und im README unter „Grenzen“ genannt.

---

### Etappe A – Fundament (Tag 1)

<a id="s-00"></a>
#### S-00 – Umgebung prüfen

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| A Fundament | MVP | 1 | nein |

**Ziel:** Feststellen, dass alle Werkzeuge in den geforderten Versionen vorhanden sind und die Ports frei sind. Dieser Schritt ändert nichts.

**Voraussetzungen:** Docker Desktop ist gestartet (Mensch, [5.5](#k5-5)).

**Eingaben und Referenzen:** [5.2](#k5-2), [5.5](#k5-5); A-082.

**Aufgaben:**
1. Alle Prüfbefehle aus [5.2](#k5-2) ausführen.
2. Die Ergebnisse in eine vorläufige Notiz übernehmen. `PROGRESS.md` gibt es erst ab S-01; die Notiz wird dort übertragen.
3. Bei Abweichungen (PHP < 8.4, Node < 22.12, Docker nicht erreichbar, Port belegt, Upload-Limit < 4M) anhalten und berichten.

**Dateien:** keine.

**Spezifikation:** keine.

**Befehle** (alle [V] als Standardbefehle der Werkzeuge):

```powershell
php -v
php -m
php -r "echo ini_get('upload_max_filesize'), ' ', ini_get('post_max_size'), PHP_EOL;"
composer --version
node -v
npm -v
git --version
docker info --format "{{.ServerVersion}}"
Get-NetTCPConnection -LocalPort 3306,8000,8001 -ErrorAction SilentlyContinue
```

Erwartet:
- `PHP 8.5.x` (mindestens 8.4.1)
- die Extensions aus [5.2](#k5-2)
- `4M 8M` oder größer
- `Composer version 2.`…
- `v22.19.0`
- eine Docker-Versionsnummer ohne Fehlermeldung
- keine Ausgabe beim Port-Check

**Tests:** keine.

**Abnahmekriterien:**
- [ ] Alle Befehle liefern das erwartete Ergebnis, oder die Abweichung ist an mich gemeldet.

**Verständnis-Notiz:** Viele Projektprobleme unter Windows sind Umgebungsprobleme (FACT Ideendatei §14 Tag 1: php.ini-Probleme im Jobportal). Sie früh festzustellen spart später Fehlersuche. *Interviewfrage:* „Wie stellen Sie reproduzierbare Umgebungen sicher?“ Antwort: Ich prüfe die Versionen, die Datenbank läuft per Docker mit festem Image-Tag, und das CI läuft auf einer sauberen Ubuntu-Umgebung.

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| Docker nicht erreichbar | Mensch startet Docker Desktop |
| Upload-Limit zu klein | Mensch ändert `php.ini` ([5.2](#k5-2)) |
| Port 3306 belegt | Mensch beendet den lokalen MySQL-Dienst, oder der Agent schlägt Port `3307` vor (dann `DB_PORT=3307` in S-02, nach Freigabe) |

**Commit / Protokoll:** kein Commit. Protokolleintrag `S-00 done` mit den Versionen (wird in S-01 nach `PROGRESS.md` übertragen).

---

<a id="s-01"></a>
#### S-01 – Laravel-Projekt mit React-Starter-Kit anlegen

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| A Fundament | MVP | 1 | nein |

**Ziel:** Ein lauffähiges Laravel-13-Projekt mit React-Starter-Kit liegt unter `C:\dev\contractlens` und ist als Git-Repository initialisiert.

**Voraussetzungen:** S-00 erfolgreich; `C:\dev\contractlens` existiert noch nicht.

**Eingaben und Referenzen:** [5.1](#k5-1), E-01, E-03, E-04, W-6, W-13, U-08; A-017.

**Aufgaben:**
1. Laravel-Installer installieren und den Composer-Bin-Pfad für die Sitzung in den `PATH` nehmen.
2. `laravel new --help` ausführen und prüfen, ob es die Optionen `--react`, `--phpunit`, `--npm` und `--no-boost` gibt (das ist der [NV]-Prüfschritt). Fehlt eine Option, anhalten.
3. Projekt anlegen. Interaktive Fragen so beantworten: Authentifizierung → „Laravel's built-in authentication“; Datenbank → **SQLite** (Standard; die Umstellung folgt in S-02, W-13); npm install/build → ja.
4. `composer.json`: `"php": "^8.3"` auf `"php": "^8.4"` ändern (E-02), danach `composer update --lock` ausführen.
5. Die tatsächliche Kit-Struktur protokollieren: `resources/js/pages/**`, `resources/js/layouts/**`, `resources/js/components/ui/*` (Liste der shadcn-Komponenten), `routes/*.php`, `app/Http/Controllers/Settings/*`, `phpstan.neon`, `phpunit.xml`.
6. `git init -b main`, `docs/BUILD_PLAYBOOK.md` (Kopie dieses Dokuments) und `PROGRESS.md` nach [1.4](#k1-4) anlegen; Notiz aus S-00 übernehmen.
7. Erster Commit.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `C:\dev\contractlens\**` | vom Installer erzeugt |
| `composer.json`, `composer.lock` | PHP-Constraint |
| `docs/BUILD_PLAYBOOK.md` | Playbook im Repo |
| `PROGRESS.md` | Fortschrittsprotokoll |

**Spezifikation:** Starter-Kit **React**; keine Teams (`--teams` nicht verwenden), kein WorkOS, keine Boost-Installation.

**Befehle:**

```powershell
composer global require laravel/installer            # [V] Q2
$bin = composer global config bin-dir --absolute     # [NV] Prüfschritt: gibt einen Pfad aus
$env:Path += ";$bin"
laravel --version
laravel new --help                                   # Optionen prüfen
New-Item -ItemType Directory -Force C:\dev | Out-Null
Set-Location C:\dev
laravel new contractlens --react --phpunit --npm --no-boost   # [V] Optionen laut NewCommand.php (Q2)
Set-Location C:\dev\contractlens
php artisan --version
npm run build
composer update --lock
git init -b main
git add -A
git commit -m "S-01: chore(setup): Laravel 13 mit React-Starter-Kit"
```

Erwartet:
- `laravel --version` → `Laravel Installer …`
- `php artisan --version` → `Laravel Framework 13.`…
- `npm run build` → Exit-Code 0 (U-02)
- `git commit` → ein Commit

**Tests:**

```powershell
php artisan test
```

Erwartet: Die Kit-Tests (`tests/Feature/Auth/*`, `Settings/*`, `DashboardTest`) laufen mit `PASS`, aktuell noch gegen SQLite.

**Abnahmekriterien:**
- [ ] `php artisan --version` beginnt mit `Laravel Framework 13.`
- [ ] `php artisan test` grün
- [ ] `npm run build` Exit-Code 0
- [ ] `composer.json` enthält `"php": "^8.4"`
- [ ] `PROGRESS.md` und `docs/BUILD_PLAYBOOK.md` sind im Commit
- [ ] die Kit-Struktur ist in `PROGRESS.md` protokolliert

**Verständnis-Notiz:** Das Starter-Kit liefert Auth (Fortify), Settings-Seiten, Layouts und shadcn-Komponenten. Das spart etwa einen Tag (FACT Ü1 A1: Inertia/React ist für dich neu). *Alternative:* Laravel ohne Kit plus eigenes Inertia-Setup. *Interviewfrage:* „Was liefert Fortify?“ Antwort: Backend-Logik für Login, Registrierung, Passwort-Reset und 2FA, ohne eigene Oberfläche. Die Oberfläche kommt hier aus dem React-Kit.

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| `laravel` wird nicht gefunden | Bin-Pfad prüfen (`composer global config bin-dir --absolute`) |
| `npm run build` scheitert an `vp` | Ausgabe protokollieren, U-02 melden, anhalten |
| Installer fragt nach Pest | `--phpunit` fehlte; Ordner löschen (nur das neu angelegte `C:\dev\contractlens`) und neu anlegen |

Rückfall: Ordner `C:\dev\contractlens` entfernen und den Schritt wiederholen. Vorher fragen, falls darin schon eigene Dateien liegen.

**Commit / Protokoll:**
- Commit `S-01: chore(setup): Laravel 13 mit React-Starter-Kit`
- Protokoll: Versionen von Laravel, Inertia (`composer show inertiajs/inertia-laravel`), React (`npm ls react`), Kit-Struktur

---

<a id="s-02"></a>
#### S-02 – MariaDB per Docker Compose

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| A Fundament | MVP | 1 | nein |

**Ziel:** MariaDB 11.8 läuft im Container mit den Datenbanken `contractlens`, `contractlens_test` und `contractlens_e2e`, und Laravel migriert gegen MariaDB.

**Voraussetzungen:** S-01.

**Eingaben und Referenzen:** E-05, W-13, [5.1](#k5-1), Q23, Q24; A-082.

**Aufgaben:**
1. `docker-compose.yml` und `docker/mariadb/init/01-databases.sql` nach Spezifikation anlegen.
2. Ein lokales Zufallspasswort erzeugen und **nur** in `.env` eintragen (`DB_PASSWORD`, `DB_ROOT_PASSWORD`). Das Passwort nicht ausgeben.
3. In `.env` und `.env.example` die DB-Werte setzen. In `.env.example` bleiben die Passwörter leer.
4. Container starten, auf „healthy“ warten.
5. `php artisan migrate` ausführen.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `docker-compose.yml` | Dienst `mariadb` |
| `docker/mariadb/init/01-databases.sql` | Test- und E2E-Datenbank |
| `.env` | lokale Werte (nicht eingecheckt) |
| `.env.example` | Platzhalter |

**Spezifikation `docker-compose.yml`:**

```yaml
services:
  mariadb:
    image: mariadb:11.8                    # E-05, Tag explizit (Q23)
    container_name: contractlens-mariadb
    restart: unless-stopped
    environment:
      MARIADB_ROOT_PASSWORD: ${DB_ROOT_PASSWORD}
      MARIADB_DATABASE: contractlens
      MARIADB_USER: ${DB_USERNAME}
      MARIADB_PASSWORD: ${DB_PASSWORD}
    ports:
      - "127.0.0.1:${DB_PORT:-3306}:3306"  # nur lokal erreichbar
    volumes:
      - mariadb-data:/var/lib/mysql
      - ./docker/mariadb/init:/docker-entrypoint-initdb.d:ro   # [NV] Init-Skripte, Prüfung siehe unten
    healthcheck:                            # [V] Q23
      test: ["CMD", "healthcheck.sh", "--connect", "--innodb_initialized"]
      start_period: 10s
      interval: 10s
      timeout: 5s
      retries: 3
volumes:
  mariadb-data:
```

**`01-databases.sql`:**

```sql
CREATE DATABASE IF NOT EXISTS contractlens_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS contractlens_e2e  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON contractlens_test.* TO 'contractlens'@'%';
GRANT ALL PRIVILEGES ON contractlens_e2e.*  TO 'contractlens'@'%';
FLUSH PRIVILEGES;
```

**`.env`-Werte:**

```
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=contractlens
DB_USERNAME=contractlens
DB_PASSWORD=<lokal erzeugt>
DB_ROOT_PASSWORD=<lokal erzeugt>
```

Der Benutzername ist fest `contractlens`, weil das Init-Skript ihn so verwendet. `DB_ROOT_PASSWORD` ist ein zusätzlicher Schlüssel nur für Compose.

**Befehle:**

```powershell
# Passwörter erzeugen und in derselben Sitzung direkt in .env schreiben, ohne sie auszugeben:
$gen = { -join ((48..57)+(65..90)+(97..122) | Get-Random -Count 24 | ForEach-Object {[char]$_}) }
$envText = Get-Content .env -Raw
$envText = $envText -replace '(?m)^DB_PASSWORD=.*$', ("DB_PASSWORD=" + (& $gen))
if ($envText -notmatch '(?m)^DB_ROOT_PASSWORD=') { $envText += "`nDB_ROOT_PASSWORD=" + (& $gen) + "`n" }
[IO.File]::WriteAllText((Resolve-Path .env), $envText, (New-Object Text.UTF8Encoding $false))   # UTF-8 OHNE BOM (PowerShell 5.1 schreibt sonst ein BOM, das dotenv stört)
docker compose up -d --wait                  # [V] Q24
docker compose ps
docker exec contractlens-mariadb sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" -e "SHOW DATABASES;"'   # nutzt die Container-Variablen, kein Passwort in der Befehlszeile
php artisan migrate
php artisan db:show                          # [NV] Befehl in Laravel 13 prüfen: php artisan list | Select-String db:show
```

Erwartet:
- `docker compose ps` → Status `healthy`
- `SHOW DATABASES` listet `contractlens`, `contractlens_test`, `contractlens_e2e` (damit ist auch die Init-Skript-Annahme geprüft)
- `migrate` → `DONE` für die Kit-Migrationen
- `db:show` zeigt `MariaDB` mit Version `11.8.x`

**Tests:**

```powershell
php artisan test
```

Erwartet grün. Die Tests laufen weiter gegen SQLite, die Umstellung folgt in S-03.

**Abnahmekriterien:**
- [ ] Container ist `healthy`
- [ ] drei Datenbanken vorhanden
- [ ] `php artisan migrate:status` zeigt alle Kit-Migrationen als `Ran`
- [ ] `.env.example` enthält **keine** Passwörter

**Verständnis-Notiz:** Docker liefert eine feste Datenbankversion ohne lokale Installation. Tests laufen gegen dieselbe Engine wie die App, denn SQLite und MySQL/MariaDB verhalten sich unterschiedlich (FACT Ü2). *Alternative:* MariaDB nativ installieren oder SQLite. *Interviewfrage:* „Warum testen Sie nicht mit SQLite in-memory?“ Antwort: Kollation, Umlaute und JSON-Verhalten unterscheiden sich. Ein grüner SQLite-Test garantiert keinen grünen MariaDB-Betrieb.

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| Compose liest `${DB_PASSWORD}` nicht aus `.env` ([NV]) | Datei `docker/.env.compose` mit den drei Werten anlegen (in `.gitignore`), Start mit `docker compose --env-file docker/.env.compose up -d --wait`, Abweichung protokollieren |
| Init-Skript lief nicht, weil das Volume schon existierte | `docker compose down -v` (löscht nur das Volume dieses Projekts) und neu starten. Vorher fragen, falls darin Daten liegen. |

**Commit / Protokoll:**
- Commit `S-02: chore(db): MariaDB 11.8 per Docker Compose`
- Protokoll: `db:show`-Ausgabe ohne Passwort

---

<a id="s-03"></a>
#### S-03 – Grundkonfiguration

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| A Fundament | MVP | 1 | nein |

**Ziel:** Konfiguration, Abhängigkeit `symfony/yaml`, Logkanal, deutsche Locale, Testdatenbank und die Testsicherung sind eingerichtet.

**Voraussetzungen:** S-02.

**Eingaben und Referenzen:** [8.2](#k8-2) (Limits), [6.4.4](#k6-4-4), E-09, E-52, W-7, U-09; A-060, A-078.

**Aufgaben:**
1. `composer require symfony/yaml:^8.1` ([V] Q15).
2. `config/contractlens.php` nach Spezifikation anlegen.
3. In `config/logging.php` den Kanal `spec` ergänzen.
4. `.env`/`.env.example`: `APP_LOCALE=de`, `APP_FALLBACK_LOCALE=en`, `QUEUE_CONNECTION=database` (prüfen, ob das schon der Standard ist), `CONTRACTLENS_DEMO_LOGIN=false`, `CONTRACTLENS_AI_DRIVER=fake`.
5. `php artisan lang:publish` (**[NV]**, Prüfschritt `php artisan list | Select-String lang`), danach `lang/de/validation.php`, `auth.php`, `passwords.php`, `pagination.php` als Übersetzungen der genutzten Schlüssel anlegen ([10.3](#k10-3)) sowie ein leeres `lang/de/spec.php` (`return [];`, wird in S-07/S-08 befüllt).
6. `phpunit.xml` auf MariaDB umstellen ([12.1](#k12-1)) und `tests/TestCase.php` um die Sicherung aus E-52 ergänzen.
7. `tests/Feature/Setup/ConfigTest.php` schreiben.
8. `composer run dev` kurz starten (U-09): Die Ausgabe muss die Prozesse für Server, Queue und Vite zeigen. Danach mit Strg+C beenden; der Mensch beendet es, falls der Agent keine interaktiven Prozesse steuern kann.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `composer.json`, `composer.lock` | `symfony/yaml` |
| `config/contractlens.php` | eigene Konfiguration |
| `config/logging.php` | Kanal `spec` |
| `.env`, `.env.example` | Locale, eigene Schlüssel |
| `lang/de/*.php` | Übersetzungen |
| `lang/en/*` | durch `lang:publish` |
| `phpunit.xml` | MariaDB-Testdatenbank |
| `tests/TestCase.php` | DB-Sicherung |
| `tests/Feature/Setup/ConfigTest.php` | Test |

**Spezifikation `config/contractlens.php`:**

```php
return [
    'limits' => [
        'max_bytes'         => 2 * 1024 * 1024,
        'max_depth'         => 64,
        'max_nodes'         => 200_000,
        'max_ref_depth'     => 50,
        'max_fingerprints'  => 20_000,
        'max_schema_depth'  => 32,
        'yaml_max_aliases'  => 128,
        'max_issues'        => 20,
    ],
    'verdict' => ['block_min_affecting' => 1, 'review_min_potential' => 1],
    'consumer' => ['max_prefixes' => 500],
    'tree' => ['search_limit' => 50],
    'worker_hint_seconds' => 30,
    'demo' => ['login_enabled' => env('CONTRACTLENS_DEMO_LOGIN', false), 'email' => 'demo@contractlens.test'],
    'ai' => [
        'driver' => env('CONTRACTLENS_AI_DRIVER', 'fake'),     // fake | ollama (O-06)
        'max_changes' => 30, 'daily_limit' => 20,
        'ollama' => ['base_url' => env('OLLAMA_BASE_URL', 'http://localhost:11434'), 'model' => env('OLLAMA_MODEL'), 'timeout' => 60],
    ],
];
```

**Logkanal:**

```php
'spec' => ['driver' => 'daily', 'path' => storage_path('logs/spec.log'), 'level' => env('LOG_LEVEL', 'debug'), 'days' => 14],
```

[V] Q10 (Treiber `daily`).

**`TestCase::setUp`:**
1. `parent::setUp()` aufrufen.
2. `$db = config('database.connections.'.config('database.default').'.database');`
3. Endet `$db` nicht auf `_test`, folgt `$this->fail(...)`.

**`ConfigTest`:**
- `test_limits_are_configured`: `max_bytes === 2097152`, `max_ref_depth === 50`
- `test_spec_log_channel_exists`: `config('logging.channels.spec.driver') === 'daily'`
- `test_queue_default_is_database_outside_tests`: liest `.env.example` und prüft `QUEUE_CONNECTION=database`. In der Testumgebung steht die Queue laut Kit auf `sync` (Q6), deshalb wird die Datei geprüft und nicht die Konfiguration.
- `test_tests_run_against_test_database`: Der DB-Name endet auf `_test`.

**Befehle:**

```powershell
composer require symfony/yaml:^8.1
composer show symfony/yaml          # Version ≥ 8.1.0
php artisan config:clear
php artisan test
composer test
```

**Tests:** `php artisan test --filter=ConfigTest` → 4 Tests `PASS`. Danach gesamt `composer test` → grün; die Kit-Tests laufen jetzt gegen `contractlens_test`.

**Abnahmekriterien:**
- [ ] `composer show symfony/yaml` zeigt `versions : * v8.1.x` oder neuer
- [ ] `ConfigTest` ist grün
- [ ] Die Kit-Tests laufen gegen MariaDB grün
- [ ] `composer run dev` zeigt Server, Queue und Vite (protokolliert)
- [ ] `APP_LOCALE=de` ist gesetzt

**Verständnis-Notiz:** Zentrale Konfiguration macht Grenzwerte sichtbar und änderbar. Die Testsicherung verhindert, dass `RefreshDatabase` die Entwicklungsdatenbank leert. *Interviewfrage:* „Wie verhindern Sie, dass Tests Produktionsdaten zerstören?“ Antwort: eine eigene Testdatenbank mit Namenskonvention und einen harten Abbruch in `TestCase`.

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| Kit-Tests scheitern auf MariaDB (z. B. Kollation) | Fehler protokollieren und nach [1.5](#k1-5) vorgehen; kein Rückfall auf SQLite ohne Freigabe |
| `composer require` kollidiert mit einer anderen Symfony-Version | `composer why-not symfony/yaml 8.1` ausführen, Ergebnis melden |

**Commit / Protokoll:**
- Commit `S-03: chore(config): contractlens-Konfiguration, Logkanal, Locale, Testdatenbank`
- Protokoll: Testzahlen, Ausgabe von `composer run dev`

---

<a id="s-04"></a>
#### S-04 – Git-Hygiene und CI-Workflow

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| A Fundament | MVP | 1 | **ja, HP-1** |

**Ziel:** Keine Geheimnisse sind versionierbar, und ein CI-Workflow führt Tests gegen MariaDB auf GitHub aus.

**Voraussetzungen:** S-03.

**Eingaben und Referenzen:** [12.7](#k12-7), 11.14, F-10; A-062, A-077.

**Aufgaben:**
1. `.gitignore` prüfen und ergänzen: `.env`, `.env.*` mit Ausnahme `!.env.example` und `!.env.e2e.example`; außerdem `docker/.env.compose`, `/playwright-report`, `/test-results`, `/blob-report`.
2. Prüfen, dass `storage/app/private/.gitignore` alles außer sich selbst ignoriert (`*` und `!.gitignore`).
3. `.github/workflows/ci.yml` nach [12.7](#k12-7) anlegen.
4. Commit.
5. **HP-1:** Du legst das GitHub-Repository an (F-10) und nennst mir die URL. Der Agent führt `git remote add` aus. Den ersten `git push` führst du aus, oder du gibst ihn frei (Anmeldedaten sind deine). Danach prüfst du den Actions-Lauf.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `.gitignore` | Geheimnisse und Artefakte ausschließen |
| `.github/workflows/ci.yml` | CI |

**Spezifikation:** [12.7](#k12-7), Job `tests`.

**Befehle:**

```powershell
git check-ignore -v .env
New-Item -ItemType File -Force .env.e2e | Out-Null; git check-ignore -v .env.e2e; Remove-Item .env.e2e
git status --short
git add -A
git commit -m "S-04: ci(github): Tests gegen MariaDB in GitHub Actions"
# nach HP-1-Freigabe:
git remote add origin <URL vom Menschen>
git push -u origin main
```

Erwartet:
- beide `check-ignore`-Aufrufe geben eine `.gitignore`-Zeile aus
- `git status` zeigt keine `.env`-Datei

**Tests:** Der Actions-Lauf auf GitHub muss für beide PHP-Versionen grün sein (prüft der Mensch auf der Actions-Seite oder per `gh run list`, falls `gh` installiert und angemeldet ist).

**Abnahmekriterien:**
- [ ] `.env` und `.env.e2e` sind ignoriert
- [ ] Der CI-Lauf ist grün (8.4 und 8.5), der MariaDB-Service ist „healthy“ (prüft den [NV]-Health-Check)
- [ ] HP-1-Bericht ist geschrieben

**Verständnis-Notiz:** CI zeigt ab Tag 1, dass das Projekt auf einer fremden Maschine baut. Die Matrix über PHP 8.4 und 8.5 deckt die Versionsfrage W-5 ab. *Interviewfrage:* „Warum zwei PHP-Versionen?“ Antwort: Die Mindestversion kommt aus `symfony/yaml`, entwickelt wird mit 8.5. Beide müssen funktionieren.

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| Service wird nicht `healthy` | `options` auf `--health-cmd "mariadb-admin ping -h 127.0.0.1 -uroot -pci-root-not-secret"` umstellen (**[NV]**), Abweichung protokollieren |
| `composer test` scheitert in CI wegen fehlender Vite-Assets | prüfen, ob `npm run build` vor den Tests lief |

**Commit / Protokoll:**
- Commit `S-04: ci(github): Tests gegen MariaDB in GitHub Actions`
- HP-1-Bericht

---

### Etappe B – Testdaten (Tag 1)

<a id="s-05"></a>
#### S-05 – Domain-Grundtypen (test-first)

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| B Testdaten | MVP | 1 | nein |

**Ziel:** Die Value Objects `Location`, `Fingerprint`, `Fingerprints`, `Change`, `Severity` und `Limits` sowie die Ausnahme-Basis existieren und sind getestet.

**Voraussetzungen:** S-04, HP-1 frei.

**Eingaben und Referenzen:** [8.1](#k8-1), [8.4.1](#k8-4-1), [8.4.2](#k8-4-2), [6.2](#k6-2), [6.4.2](#k6-4-2); A-008, A-070.

**Aufgaben:**
1. `tests/Unit/Domain/Spec/Model/LocationTest.php` und `FingerprintsTest.php` mit den Fällen aus [12.2](#k12-2) schreiben.
2. Tests ausführen: Sie sind **rot**, weil die Klassen fehlen.
3. Klassen implementieren.
4. Tests ausführen: **grün**.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `app/Domain/Spec/SpecException.php` | `abstract class SpecException extends \RuntimeException` mit `__construct(string $messageKey, array $params = [])`, `getMessageKey(): string`, `getParams(): array`. `getMessage()` liefert nur den Schlüssel. |
| `app/Domain/Spec/Limits.php` | `final readonly class Limits` mit int-Feldern `maxBytes`, `maxDepth`, `maxNodes`, `maxRefDepth`, `maxFingerprints`, `maxSchemaDepth`, `yamlMaxAliases`, `maxIssues`; `static fromArray(array $config): self` (Schlüssel aus [S-03](#s-03)); `static defaults(): self` mit denselben Werten für Unit-Tests |
| `app/Domain/Spec/Model/Location.php` | statische Methoden aus [8.1](#k8-1); Konstante `SEP = ' › '` |
| `app/Domain/Spec/Model/InvalidLocationException.php` | `extends SpecException` |
| `app/Domain/Spec/Model/Fingerprint.php` | VO aus [8.4.2](#k8-4-2) mit `toLine(string $location): string`, `toArray(): array`, `static fromArray(array): self` |
| `app/Domain/Spec/Model/Fingerprints.php` | geordnete Map |
| `app/Domain/Spec/Diff/Severity.php` | Enum mit `rank()` |
| `app/Domain/Spec/Diff/Change.php` | VO aus [8.1](#k8-1) mit `toArray(): array` (Schlüssel `code`, `rule`, `severity`, `location`, `display_location`, `before`, `after`) |
| `tests/Unit/Domain/Spec/Model/LocationTest.php`, `FingerprintsTest.php` | Tests |

**Spezifikation:**
- `Location::segments`: siehe Tabelle in [8.4.1](#k8-4-1). Ein leerer String oder ein String ohne Methode und Pfad führt zu `InvalidLocationException('spec.location.invalid')`.
- `Location::parent(string $loc): ?string`:
  - opKey → `null`
  - `op › request` → opKey
  - `op › param.query.limit` → `op › param.query`
  - `op › response.200.items[]` → `op › response.200.items`
  - Der Rückgabewert wird aus den Segmenten wieder zusammengesetzt (`[]` ohne Punkt davor). Die Baum-Elternlogik mit virtuellen Gruppen ist eine andere Funktion (`ApiTreeService`, S-20).
- `Location::isPrefix(a, b)`: Segmentvergleich, gleich lang zählt mit.
- `Location::normalizeInput`:
  - erlaubt ` > ` und ` › ` als Trenner
  - Methode in Großbuchstaben, nur die 8 Methoden aus [5.4](#k5-4)
  - Pfad über `PathNormalizer`-Regeln. Da `PathNormalizer` erst in S-09 entsteht, implementiert `Location` die Regel aus [8.5](#k8-5) vorerst privat; S-09 stellt auf `PathNormalizer` um.
- `Fingerprint::toLine`: Format aus [8.4.2](#k8-4-2). Ein Enum wird als `enum=` mit `json_encode` je Wert und `|` als Trenner ausgegeben, Flags als ` (cycle)` bzw. ` (composite, truncated)` in alphabetischer Reihenfolge.

**Befehle:**

```powershell
php artisan test --filter=LocationTest       # erst rot (Klasse fehlt), dann grün
php artisan test --filter=FingerprintsTest
composer test
```

**Tests:**
- `LocationTest` mit mindestens 14 Fällen
- `FingerprintsTest` mit mindestens 4 Fällen
- Erwartet: alle `PASS`, `composer test` grün

**Abnahmekriterien:**
- [ ] Der Rot-Lauf vor der Implementierung ist in `PROGRESS.md` protokolliert (Ausgabe „Error: Class … not found“ o. Ä.)
- [ ] Beide Testklassen sind grün
- [ ] Keine `Illuminate\`-Imports unter `app/Domain` (`Select-String -Path app\Domain -Pattern 'Illuminate\\' -Recurse` → keine Treffer; in PowerShell `Get-ChildItem app\Domain -Recurse -Filter *.php | Select-String 'Illuminate\\'`)

**Verständnis-Notiz:** Die Location ist der gemeinsame Schlüssel von Fingerprint, Änderung und Nutzung. Weil die Segmentgrenzen strikt sind, liefert der Präfixabgleich keine falschen Treffer (`items` ≠ `itemsCount`). *Alternative:* JSON-Pointer als Schlüssel. Die sind schlechter lesbar und passen nicht zum Beispiel in der Ideendatei. *Interviewfrage:* „Warum Segment- statt String-Präfix?“

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| Das Zeichen `›` wird in Tests falsch verglichen | Dateien als UTF-8 ohne BOM speichern; `mb_*`-Funktionen sind nicht nötig, weil byteweise verglichen wird |

**Commit / Protokoll:** Commit `S-05: feat(spec): Location, Fingerprints, Change, Severity`.

---

<a id="s-06"></a>
#### S-06 – 36 Regel-Fixtures und roter Fixture-Test

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| B Testdaten | MVP | 1 | **ja, HP-2** |

**Ziel:** Alle 36 Regel-Fixtures und 3 Engine-Fixtures liegen vor. `DiffEngineFixtureTest` läuft über alle Fälle und ist im strikten Modus rot.

**Voraussetzungen:** S-05.

**Eingaben und Referenzen:** [8.6](#k8-6) (alle Fälle), [12.3](#k12-3), [12.5](#k12-5); A-008, A-070.

**Aufgaben:**
1. Für jeden Fall aus [8.6](#k8-6) einen Ordner nach [12.3.1](#k12-3-1) anlegen. `old.yaml` und `new.yaml` entstehen aus dem Grundgerüst plus den angegebenen `paths`/`components`. Jede Operation braucht mindestens eine Response mit `description` (gültiges OpenAPI). `expected.json` kommt aus der Spalte „erwartet“.
2. `_engine/identical` anlegen (Kopie von `r07/a` alt als alt und neu), `_engine/json_vs_yaml` (dieselbe Spec als `old.json` und `new.yaml`) und `_engine/demo_order_service` (Demo-Specs aus [12.5](#k12-5) als `old.yaml`/`new.yaml`, `expected.json` = Tabelle in [12.5](#k12-5)).
3. Die Demo-Specs zusätzlich nach `database/seeders/demo/order-service-v1.yaml` und `order-service-v2.yaml` kopieren (byte-gleich).
4. Stubs mit endgültigen Signaturen anlegen, die `\LogicException('not implemented')` werfen: `SpecParser::parse`, `SpecValidator::validate`, `Normalizer::normalize`. Dazu `Rule` (Interface), `DiffEngine` (mit `compare()`, das vorerst `[]` zurückgibt) und `DefaultRules::all(): list<Rule>` (vorerst `[]`).
5. `tests/Unit/Domain/Spec/Diff/DiffEngineFixtureTest.php` schreiben.
6. In `phpunit.xml` `<env name="CONTRACTLENS_FIXTURES_STRICT" value="false"/>` setzen.
7. Strikt lokal ausführen und rot protokollieren, dann nicht-strikt ausführen und `incomplete` protokollieren.
8. Commit mit `test(red)`.
9. **HP-2:** Du prüfst alle `expected.json`.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `tests/Fixtures/specs/**` (39 Ordner) | Fixtures |
| `database/seeders/demo/order-service-v1.yaml`, `-v2.yaml` | Demo |
| `app/Domain/Spec/Parsing/SpecParser.php`, `SpecFormat.php` | Stub bzw. vollständiges Enum |
| `app/Domain/Spec/Validation/SpecValidator.php`, `ValidatedSpec.php` | Stub, VO |
| `app/Domain/Spec/Normalization/Normalizer.php` | Stub |
| `app/Domain/Spec/Diff/Rule.php`, `DiffEngine.php`, `DefaultRules.php` | Interface, Skelett |
| `tests/Unit/Domain/Spec/Diff/DiffEngineFixtureTest.php` | Test |
| `phpunit.xml` | Env-Schalter |

**Spezifikation `DiffEngineFixtureTest`:**
- `public static function fixtures(): iterable`: `glob(__DIR__.'/../../../../Fixtures/specs/*/*', GLOB_ONLYDIR)`, ohne `_deferred`. Schlüssel = `<regelordner>/<fall>`, Wert = `[pfad]`.
- `#[DataProvider('fixtures')] public function test_fixture(string $dir): void` ([V] Q36):
  1. alt- und neu-Datei suchen (`old.yaml|old.json`, `new.yaml|new.json`)
  2. Pipeline `SpecParser` → `SpecLimits` → `SpecValidator` → `Normalizer`, für beide Dateien. Die Pipeline baut der Test aus `Limits::defaults()` direkt, ohne Laravel.
  3. `$engine = new DiffEngine(DefaultRules::all())`, dann `compare`
  4. Ergebnis auf `code`, `rule`, `severity`, `location` reduzieren (plus `after.removed`, falls in `expected.json` vorhanden) und mit `assertSame` gegen `expected.json` vergleichen
- **Nicht-strikter Modus** (`getenv('CONTRACTLENS_FIXTURES_STRICT') !== 'true'`): Wirft die Pipeline eine `LogicException('not implemented')`, oder enthält `expected.json` bzw. der Ordnername (`rNN_…`) einen Code, der nicht in `DefaultRules::all()` vorkommt, folgt `markTestIncomplete('Rxx noch nicht implementiert')`.
- **Strikter Modus:** keine Ausnahme, alles muss stimmen.

**Befehle:**

```powershell
$env:CONTRACTLENS_FIXTURES_STRICT='true'; php artisan test --filter=DiffEngineFixtureTest; Remove-Item Env:CONTRACTLENS_FIXTURES_STRICT
php artisan test --filter=DiffEngineFixtureTest
composer test
git add -A
git commit -m "S-06: test(red): 36 Regel-Fixtures und DiffEngineFixtureTest"
```

Erwartet:
- strikt: `Tests: 39 failed` (bzw. errors)
- nicht-strikt: `39 incomplete`
- `composer test` grün (incomplete gilt nicht als Fehler)

Der Befehl `php artisan test` wird hier mit einer Umgebungsvariablen aus der Shell gestartet. Ob `phpunit.xml` diesen Wert überschreibt, prüft der Lauf selbst: Er muss *failed* zeigen. Zeigt er *incomplete*, setzt der Agent in `phpunit.xml` `force="false"` (Standard) bzw. nutzt `php artisan test --filter=… -d …`. **[NV]**, das Ergebnis wird protokolliert.

**Tests:** wie oben.

**Abnahmekriterien:**
- [ ] 36 Regelordner mit je 3 Dateien und 3 Engine-Fixtures vorhanden (`(Get-ChildItem tests\Fixtures\specs -Directory -Recurse -Depth 1 | Where-Object { $_.Parent.Name -ne 'specs' }).Count` → 39)
- [ ] Jede Fixture-Datei ist gültiges YAML/JSON. Das prüft ein kurzer PHP-Aufruf mit `Yaml::parseFile` über alle Dateien, alle ohne Exception.
- [ ] Der rote Lauf (strikt) ist protokolliert
- [ ] Der Commit trägt `test(red)`
- [ ] Die Demo-Kopien sind byte-gleich (`Get-FileHash` vergleichen)
- [ ] **HP-2:** Du hast alle `expected.json` freigegeben oder korrigiert

**Verständnis-Notiz:** Das ist der TDD-Nachweis des Projekts (FACT §4, Ü5). Die Fixtures sind ausführbare Spezifikation. Der nicht-strikte Modus hält das CI grün, solange Regeln noch fehlen, ohne die roten Fälle zu verstecken: Sie stehen als `incomplete` im Bericht. *Interviewfrage:* „Was ist der Unterschied zwischen incomplete und skipped?“ Antwort: incomplete heißt „noch nicht fertig implementiert“, skipped heißt „unter diesen Bedingungen nicht ausführbar“.

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| Unklarer Fixture-Fall | anhalten und fragen ([1.6](#k1-6)), nicht raten |
| Korrekturen an HP-2 | Der Agent übernimmt sie im selben Schritt als zweiten Commit `S-06: test(red): Fixture-Korrekturen nach HP-2`. |

**Commit / Protokoll:**
- Commit `S-06: test(red): 36 Regel-Fixtures und DiffEngineFixtureTest`
- Protokoll: Strikt-Ausgabe (Anzahl failed), HP-2-Bericht mit der Liste aller Fixtures

---

### Etappe C – Parser und Normalizer (Tag 2)

<a id="s-07"></a>
#### S-07 – SpecParser und SpecLimits

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| C Parser | MVP | 2 | nein |

**Ziel:** JSON und YAML werden sicher in Arrays überführt; alle Limits greifen.

**Voraussetzungen:** S-06, HP-2 frei.

**Eingaben und Referenzen:** [8.2](#k8-2), [5.4](#k5-4), [12.3.3](#k12-3-3), 11.2, 11.3; A-001, A-002, A-051, A-052.

**Aufgaben:**
1. `SpecParserTest` und `SpecLimitsTest` schreiben (Fälle aus [12.2](#k12-2) und [12.3.3](#k12-3-3)).
2. Die ungültigen Fixture-Dateien `broken.yaml`, `php_object.yaml`, `php_const.yaml`, `billion_laughs.yaml` und `root_list.yaml` anlegen.
3. Rot bestätigen.
4. Implementieren.
5. Die Übersetzungsschlüssel `spec.syntax.*` und `spec.limit.*` in `lang/de/spec.php` anlegen.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `app/Domain/Spec/Parsing/SpecParser.php` | Implementierung |
| `SpecLimits.php`, `SpecSyntaxException.php`, `SpecLimitException.php` | Limits, Ausnahmen |
| `tests/Fixtures/invalid/*.yaml` (5) | ungültige Eingaben |
| `tests/Unit/Domain/Spec/Parsing/SpecParserTest.php`, `SpecLimitsTest.php` | Tests |
| `lang/de/spec.php` | Texte |

**Spezifikation:**
- `SpecParser::__construct(Limits $limits)`.
- `parse(string $raw, SpecFormat $format): array`:
  - Bei `strlen($raw) > maxBytes` folgt `SpecLimitException('spec.limit.size')`.
  - Dann wird nach [8.2](#k8-2) geparst.
  - Danach `SpecLimits::assertWithinLimits`.
  - Ist die Wurzel kein assoziatives Array, folgt `SpecValidationException` mit Issue `root_not_object`. Diese Ausnahme gehört zu S-08, deshalb legt S-07 sie als minimale Klasse an, und S-08 erweitert sie.
- Mapping der Symfony-Meldungen auf Limit-Schlüssel wie in [12.3.3](#k12-3-3).
- `SpecLimits::assertWithinLimits(array $doc)`: iterativ mit `SplStack` aus `[node, depth]`. Jeder Skalar und jedes Array zählt als Knoten. Abbruch sofort beim Überschreiten.
- Texte (`lang/de/spec.php`):
  - `syntax.yaml` = „YAML-Syntaxfehler.“
  - `syntax.json` = „JSON-Syntaxfehler (:detail).“
  - `limit.size` = „Die Datei ist größer als 2 MB.“
  - `limit.depth` = „Die Spezifikation ist zu tief verschachtelt (max. 64 Ebenen).“
  - `limit.nodes` = „Die Spezifikation ist zu groß (max. 200.000 Elemente).“
  - `limit.yaml_aliases` = „Zu viele YAML-Aliase.“
  - `limit.ref_depth` = „`$ref`-Kette zu tief (max. 50).“
  - `limit.fingerprints` = „Die Spezifikation ist zu komplex (max. 20.000 Einträge).“
  - `validation.root_not_object` = „Die Datei muss ein OpenAPI-Objekt enthalten.“
  - Die Zeilenangabe setzt die UI zusammen: „Zeile :line: …“.

**Befehle:**

```powershell
php artisan test --filter=SpecParserTest
php artisan test --filter=SpecLimitsTest
composer test
```

**Tests:**

| Test | Erwartung |
|---|---|
| `test_parses_yaml`, `test_parses_json` | gleiches Array für dieselbe Spec |
| `test_detects_json_by_leading_brace` | Format JSON |
| `test_broken_yaml_reports_line_4` | `getParams()['line'] === 4` |
| `test_php_object_tag_is_rejected`, `test_php_const_tag_is_rejected` | `SpecSyntaxException` |
| `test_billion_laughs_is_rejected` | `SpecLimitException`, Dauer < 2 s |
| `test_json_depth_65_is_rejected` | `SpecLimitException('spec.limit.depth')` |
| `test_size_over_limit_is_rejected` | `SpecLimitException('spec.limit.size')` |
| `test_root_list_is_rejected` | Issue `root_not_object` |
| `test_exception_message_contains_no_input` | Für `broken.yaml`: `getMessage()` und `json_encode(getParams())` enthalten keinen Teilstring aus Zeile 4 (`unclosed`), und `getPrevious()` ist `null` |
| `SpecLimitsTest` | 4 Grenzfälle aus [12.2](#k12-2) |

**Abnahmekriterien:**
- [ ] Alle genannten Tests sind grün
- [ ] Im nicht-strikten Fixture-Test sind die Fälle weiterhin `incomplete`, nicht `failed` (der Normalizer fehlt noch)
- [ ] `composer test` ist grün

**Verständnis-Notiz:** Die drei Schutzschichten gegen „Billion Laughs“ und die bewusste Wahl der YAML-Flags sind sicherheitsrelevant (FACT §12; CVE-2026-45304). *Interviewfrage:* „Warum ist `PARSE_OBJECT` gefährlich?“ Antwort: `!php/object` deserialisiert PHP-Objekte, damit ist Object Injection möglich.

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| `getParsedLine()` liefert bei `broken.yaml` eine andere Zeile | Fixture und Ist-Wert protokollieren, die Erwartung **nur nach Rückfrage** ändern |
| Symfony-Meldungstexte weichen ab | Regex anpassen und Quelle (Q16) erneut prüfen |

**Commit / Protokoll:** Commit `S-07: feat(spec): SpecParser mit YAML-/JSON-Limits`.

---

<a id="s-08"></a>
#### S-08 – SpecValidator

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| C Parser | MVP | 2 | nein |

**Ziel:** Die Minimalvalidierung V01–V11 liefert verständliche Issues mit Pfad.

**Voraussetzungen:** S-07.

**Eingaben und Referenzen:** [8.3](#k8-3), [12.3.3](#k12-3-3); A-003, A-004, A-073.

**Aufgaben:**
1. `SpecValidatorTest` schreiben: je V-Regel ein Fall, dazu „max. 20 Issues“ und das Pfadformat.
2. Die ungültigen Fixtures `swagger2.yaml`, `openapi32.yaml`, `external_ref.yaml`, `empty_paths.yaml` und `missing_ref.yaml` anlegen.
3. Rot bestätigen, implementieren, Texte in `lang/de/spec.php` (`validation.*`) ergänzen.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `app/Domain/Spec/Validation/SpecValidator.php`, `ValidationIssue.php`, `SpecValidationException.php`, `ValidatedSpec.php` | Validierung |
| `tests/Fixtures/invalid/*` (5) | ungültige Eingaben |
| `tests/Unit/Domain/Spec/Validation/SpecValidatorTest.php` | Test |
| `lang/de/spec.php` | Texte |

**Spezifikation:**
- `SpecValidator::__construct(Limits $limits)`.
- `validate(array $doc): ValidatedSpec` prüft in dieser Reihenfolge: V01 → V02 → V03 (bei V01–V03 sofort abbrechen) → V04/V05 → V06/V07/V10 je Pfad → V11 (PathNormalizer-Logik; bis S-09 die private Kopie aus `Location`) → V08/V09 über einen iterativen Lauf über alle `$ref`-Schlüssel (V09 löst über einen einfachen Pointer-Lookup auf, ohne Zyklusbehandlung).
- Pfadnotation: Schlüssel mit `.` verbunden, Original-Schlüssel unverändert (z. B. `paths./orders/{id}.get.responses`).
- `ValidatedSpec`: `openapiVersion` (String), `is31` = `str_starts_with($v, '3.1.')`.

**Befehle:**

```powershell
php artisan test --filter=SpecValidatorTest
composer test
```

**Tests:** 11 V-Fälle, `test_stops_after_20_issues` (Spec mit 25 Pfaden ohne `/`), `test_issue_path_format`. Erwartung: grün.

**Abnahmekriterien:**
- [ ] `SpecValidatorTest` ist grün
- [ ] Jede V-Regel hat einen deutschen Text in `lang/de/spec.php` (Test `test_all_issue_keys_have_translations` lädt die PHP-Datei direkt und prüft, dass jeder benutzte Schlüssel existiert)

**Verständnis-Notiz:** „Eigene Minimalvalidierung“ statt vollständiger Schema-Validierung (FACT §9). Der Validator prüft genau das, was die Engine braucht. Andere Fehler toleriert er bewusst. *Interviewfrage:* „Warum validieren Sie nicht gegen das offizielle OpenAPI-JSON-Schema?“ Antwort: Das wäre eine zusätzliche Abhängigkeit und bringt viele Meldungen, die für den Vergleich irrelevant sind. Die Grenze ist im README dokumentiert.

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| Meinungsverschiedenheit, ob ein Fall gültig ist | [5.4](#k5-4)/Q25 lesen; bei Restzweifel fragen |

**Commit / Protokoll:** Commit `S-08: feat(spec): Minimalvalidierung V01–V11`.

---

<a id="s-09"></a>
#### S-09 – PathNormalizer und RefResolver

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| C Parser | MVP | 2 | nein |

**Ziel:** Pfade werden normalisiert und interne `$ref` sicher aufgelöst.

**Voraussetzungen:** S-08.

**Eingaben und Referenzen:** [8.4.5](#k8-4-5), [8.5](#k8-5); A-005, A-007, A-053.

**Aufgaben:**
1. `PathNormalizerTest` (6 Fälle) und `RefResolverTest` (7 Fälle) schreiben, rot bestätigen.
2. Implementieren.
3. `Location::normalizeInput` und `SpecValidator` (V11) auf `PathNormalizer` umstellen und die private Kopie entfernen.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `app/Domain/Spec/Normalization/PathNormalizer.php`, `RefResolver.php`, `ResolutionContext.php`, `CycleMarker.php` | Implementierung |
| `app/Domain/Spec/Model/Location.php`, `app/Domain/Spec/Validation/SpecValidator.php` | Umstellung |
| `tests/Unit/Domain/Spec/Normalization/PathNormalizerTest.php`, `RefResolverTest.php` | Tests |

**Spezifikation:**
- `RefResolver::__construct(array $doc, Limits $limits)`.
- `resolve(string $ref, ResolutionContext $ctx): array|CycleMarker`.
- `ResolutionContext` ist unveränderlich: `push(string $ref): self` liefert einen neuen Kontext mit `depth+1`, `has(string $ref): bool`.
- Fehler: V08/V09 als `SpecValidationException` mit einem Issue; bei Überschreitung der Tiefe `SpecLimitException('spec.limit.ref_depth')`.

**Befehle:**

```powershell
php artisan test --filter="PathNormalizerTest|RefResolverTest|LocationTest|SpecValidatorTest"
composer test
```

**Tests:** 13 neue Fälle grün; `LocationTest` und `SpecValidatorTest` bleiben grün.

**Abnahmekriterien:**
- [ ] Alle Tests aus [8.4.5](#k8-4-5) und [8.5](#k8-5) sind grün
- [ ] Die Kette aus 51 Gliedern bricht ab
- [ ] Ein Zyklus führt zu `CycleMarker` statt zu einer Endlosschleife (der Test läuft unter 1 s)

**Verständnis-Notiz:** Zyklen sind in Schemata legitim (Baumstrukturen). Darum werden sie markiert statt abgelehnt. Das Tiefenlimit schützt vor künstlich langen Ketten (FACT §12). *Interviewfrage:* „Wie erkennen Sie einen `$ref`-Zyklus?“ Antwort: über einen Stack der gerade aktiven Referenzen pro Auflösungspfad.

**Fehlerbehandlung:** Rückfall `git restore app/Domain/Spec/Model/Location.php`, falls die Umstellung bestehende Tests bricht. Dann die Ursache isoliert untersuchen.

**Commit / Protokoll:** Commit `S-09: feat(spec): Pfad-Normalisierung und RefResolver mit Zyklenschutz`.

---

<a id="s-10"></a>
#### S-10 – SchemaFlattener und Normalizer

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| C Parser | MVP | 2 | nein |

**Ziel:** Aus einer `ValidatedSpec` entstehen Fingerprints genau nach [8.4](#k8-4).

**Voraussetzungen:** S-09.

**Eingaben und Referenzen:** [8.4.2](#k8-4-2)–[8.4.4](#k8-4-4), [12.3.2](#k12-3-2); A-005, A-006, A-007.

**Aufgaben:**
1. Die 12 Normalizer-Fixtures (`n01` … `n12`) mit `.expected.txt` nach [12.3.2](#k12-3-2) anlegen. Für `n02` … `n12` ist die Kernzeile vorgegeben. Die übrigen Zeilen ergänzt der Agent nach den Regeln in [8.4](#k8-4) und markiert sie in `PROGRESS.md` als „vom Agenten ergänzt“. Du prüfst sie an HP-3.
2. `NormalizerTest` schreiben: Datenprovider über `tests/Fixtures/normalizer/*.yaml`, Vergleich der `toLine`-Zeilen. Rot bestätigen.
3. Implementieren.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `app/Domain/Spec/Normalization/SchemaFlattener.php`, `FingerprintsBuilder.php`, `Normalizer.php`, `Side.php` | Implementierung |
| `tests/Fixtures/normalizer/*` (24 Dateien) | Fixtures |
| `tests/Unit/Domain/Spec/Normalization/NormalizerTest.php` | Test |

**Spezifikation:**
- `Normalizer::__construct(Limits $limits)`.
- `normalize(ValidatedSpec $spec): Fingerprints`. Der Normalizer erzeugt intern einen `RefResolver` für das Dokument.
- `FingerprintsBuilder::add(string $location, Fingerprint $fp): void` wirft bei Überschreitung von `maxFingerprints` und bei doppelter Location (Programmierfehler) `\LogicException`.
- `Side` ist ein Enum mit `Request` und `Response`.
- Die Regeln stehen in [8.4.3](#k8-4-3) und [8.4.4](#k8-4-4).

**Befehle:**

```powershell
php artisan test --filter=NormalizerTest
php artisan test --filter=DiffEngineFixtureTest   # jetzt: Engine-Fälle ohne Erwartung grün, Regel-Fälle incomplete
composer test
```

**Tests:**
- 12 Normalizer-Fälle grün
- `_engine/identical` und `_engine/json_vs_yaml` grün, weil `[]` erwartet wird und die Engine noch leer ist
- Die übrigen Fälle bleiben `incomplete`, darunter alle negativen Regel-Fälle: Ihre Regel ist noch nicht in `DefaultRules`.

**Abnahmekriterien:**
- [ ] `NormalizerTest` ist grün
- [ ] Eine Testmessung zeigt, dass die Demo-Spec in < 200 ms normalisiert wird (Zeitmessung im Test, nur als Warnung, kein harter Fehler)
- [ ] `composer test` ist grün

**Verständnis-Notiz:** Hier entstehen die „Fingerprints“ aus §4. Die Entscheidungen E-16 bis E-22 sind die bewussten Vereinfachungen, die den Zeitplan halten (FACT §15: Schema-Sonderfälle als größter Zeitfresser). *Interviewfrage:* „Wie gehen Sie mit `oneOf` um?“ Antwort: Ich markiere es als unbekannt und vergleiche nicht weiter. Das erzeugt keine Fehlalarme, und die Grenze ist dokumentiert.

**Fehlerbehandlung:** Uneindeutige Erwartungen in `n02`–`n12` werden bei Unklarheit nicht geraten, sondern als Frage für HP-3 gesammelt. Ist der Normalizer nach drei Versuchen nicht grün, stoppen.

**Commit / Protokoll:** Commit `S-10: feat(spec): Normalizer mit Fingerprints, allOf, oneOf, nullable`.

---

### Etappe D – Diff-Engine (Tag 3)

<a id="s-11"></a>
#### S-11 – DiffEngine und Regeln R01–R04

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| D Diff-Engine | MVP | 3 | nein |

**Ziel:** Die Engine kombiniert Regeln, sortiert das Ergebnis und erkennt R01–R04. Deren 12 Fixtures sind grün.

**Voraussetzungen:** S-10.

**Eingaben und Referenzen:** [8.6.0](#k8-6-0), [R01](#r01)–[R04](#r04); A-008, A-009.

**Aufgaben:**
1. `RuleHelpers` mit `displayLocation(string $loc, Fingerprints $old, Fingerprints $new): string` und `opKeysOfPath(Fingerprints, string $normPath): list<string>` implementieren.
2. Die Regelklassen R01–R04 implementieren.
3. Sie in `DefaultRules::all()` eintragen.
4. `DiffEngine::compare` implementieren: alle Regeln anwenden, `CascadeFilter` (vorerst als Durchreicher, die Klasse kommt in S-13), sortieren.
5. Im `AppServiceProvider` `Limits` und `DiffEngine` als Singleton binden ([6.2](#k6-2)).

**Dateien:**

| Pfad | Zweck |
|---|---|
| `app/Domain/Spec/Diff/RuleHelpers.php`, `DiffEngine.php`, `DefaultRules.php` | Engine |
| `app/Domain/Spec/Diff/Rules/R01OperationRemoved.php`, `R02MethodRemoved.php`, `R03RequiredParameterAdded.php`, `R04ParameterBecameRequired.php` | Regeln |
| `app/Providers/AppServiceProvider.php` | Bindungen |

**Spezifikation:** [8.6](#k8-6). Jede Regel ist `final class` und zustandslos.

**Befehle:**

```powershell
php artisan test --filter=DiffEngineFixtureTest
composer test
```

**Tests:** Fixtures `r01_*`–`r04_*` (12) sind **grün**, der Rest bleibt `incomplete`.

**Abnahmekriterien:**
- [ ] 12 Regel-Fälle grün, 0 failed
- [ ] Die Sortierung entspricht [8.6.0](#k8-6-0): `r01/b` liefert `DELETE` vor `GET`

**Verständnis-Notiz:** Eine Regel ist eine Klasse (FACT §9). Neue Regeln lassen sich ergänzen, ohne andere Regeln anzufassen (Open-Closed-Prinzip). *Interviewfrage:* „Warum ist die Unterscheidung zwischen R01 und R02 sinnvoll?“

**Fehlerbehandlung:** Ein Fixture-Fall ist rot, und Fixture und Definition widersprechen sich → anhalten und fragen (die Fixtures sind an HP-2 freigegeben).

**Commit / Protokoll:** Commit `S-11: feat(diff): DiffEngine und Regeln R01–R04`.

---

<a id="s-12"></a>
#### S-12 – Regeln R05–R08 und TypeCoverage

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| D Diff-Engine | MVP | 3 | nein |

**Ziel:** Typänderungen mit Erweiterungs- und Einengungslogik, Pflichtfelder im Request und entfernte Response-Felder werden erkannt.

**Voraussetzungen:** S-11.

**Eingaben und Referenzen:** [8.4.4](#k8-4-4), [R05](#r05)–[R08](#r08).

**Aufgaben:**
1. `TypeCoverageTest` schreiben, rot bestätigen.
2. `TypeCoverage` implementieren.
3. R05–R08 implementieren und in `DefaultRules` eintragen.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `app/Domain/Spec/Diff/TypeCoverage.php` | `static covers(string $a, string $b): bool`, `static comparable(string $a, string $b): bool` |
| `app/Domain/Spec/Diff/Rules/R05ParameterTypeChanged.php`, `R06RequiredRequestFieldAdded.php`, `R07ResponseFieldRemoved.php`, `R08ResponseFieldTypeChanged.php` | Regeln |
| `app/Domain/Spec/Diff/DefaultRules.php` | Registrierung |
| `tests/Unit/Domain/Spec/Diff/TypeCoverageTest.php` | Test |

**Spezifikation:**
- `TypeCoverage::comparable(a, b)` ist false, wenn einer der Typen `any` oder `unknown` ist oder `null` (fehlender Typ).
- `covers(A, B)` gilt wie in [8.4.4](#k8-4-4), auf den Mengen der `|`-getrennten Typen.
- R05 nimmt nur `side=request`: Parameter, `request_body`-Wurzel und Felder einschließlich `[]`. R08 nimmt nur `side=response`: `response`-Wurzel und Felder einschließlich `[]`.
- R06/R07 tragen ihre Eltern-Bedingung selbst (`parent(L) ∈ O` bzw. `∈ N`).
- `before`/`after`:
  - R05/R08: `{type}`
  - R06: `after = {required: true, type}`, `before` = `{required: false}` oder `null` bei neuem Feld
  - R07: `before = {type, required}`

**Befehle:**

```powershell
php artisan test --filter="TypeCoverageTest|DiffEngineFixtureTest"
composer test
```

**Tests:** `TypeCoverageTest` grün; Fixtures `r01`–`r08` (24) grün, der Rest `incomplete`. `r07/b` ist schon ohne `CascadeFilter` grün, weil R07 nur meldet, wenn der Elternknoten in `N` existiert. Der Kaskadenfilter wird erst bei R08-Typwechseln mit Kindern gebraucht (`CascadeFilterTest`, S-13).

**Abnahmekriterien:**
- [ ] 24 grüne Regel-Fälle
- [ ] 0 failed

**Verständnis-Notiz:** „Erweiterung im Request, Einengung in der Response ist kompatibel“ ist das Robustheitsprinzip angewendet auf Verträge. *Interviewfrage:* „Warum ist `integer → number` im Request kompatibel, in der Response aber nicht?“ Antwort: Der Server akzeptiert danach mehr. Ein Client, der eine Ganzzahl erwartet, kann dagegen an `1.5` scheitern.

**Fehlerbehandlung:** wie S-11.

**Commit / Protokoll:** Commit `S-12: feat(diff): Regeln R05–R08 mit Typabdeckung`.

---

<a id="s-13"></a>
#### S-13 – Regeln R09–R12 und CascadeFilter

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| D Diff-Engine | MVP | 3 | nein |

**Ziel:** Alle 12 Regeln und der Kaskadenfilter sind fertig. Die Fixture-Suite ist im strikten Modus vollständig grün.

**Voraussetzungen:** S-12.

**Eingaben und Referenzen:** [R09](#r09)–[R12](#r12), [8.6.0](#k8-6-0); A-008, DoD-3.

**Aufgaben:**
1. `CascadeFilterTest` schreiben und rot bestätigen. Danach `CascadeFilter` implementieren und in `DiffEngine` einsetzen.
2. R09–R12 implementieren und registrieren.
3. In `phpunit.xml` `CONTRACTLENS_FIXTURES_STRICT` auf `true` setzen.
4. Prüfen, dass `app/Domain/Spec` keine Laravel-Imports enthält.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `app/Domain/Spec/Diff/CascadeFilter.php`, `DiffEngine.php` | Kaskadenfilter |
| `app/Domain/Spec/Diff/Rules/R09ResponseFieldNoLongerRequired.php`, `R10RequestEnumValueRemoved.php`, `R11ResponseEnumValueAdded.php`, `R12ResponseStatusRemoved.php` | Regeln |
| `app/Domain/Spec/Diff/DefaultRules.php` | Registrierung |
| `tests/Unit/Domain/Spec/Diff/CascadeFilterTest.php`, `DiffEngineFixtureTest.php` | Tests |
| `phpunit.xml` | strikter Modus |

**Spezifikation:**
- `CascadeFilter::filter(list<Change>): list<Change>` entfernt eine Änderung C, wenn eine andere Änderung C′ mit `C′.code ∈ {R01, R02, R05, R06, R07, R08, R12}` eine Location hat, die ein **echter** Segment-Präfix von `C.location` ist ([8.6.0](#k8-6-0)). Laufzeit O(n²) ist bei der erwarteten Größe zulässig.
- `before`/`after`:
  - R09: `{required: true}` → `{required: false}`
  - R10: `before = {enum: [...]}`, `after = {enum: [...], removed: [...]}`
  - R11: `before = {enum: [...]}`, `after = {enum: [...], added: [...]}`
  - R12: `before = {status}`, `after = null`
- Die Listen `removed`/`added` sind sortiert wie die Enum-Werte ([8.4.2](#k8-4-2)).

**Befehle:**

```powershell
php artisan test --filter="CascadeFilterTest|DiffEngineFixtureTest"
Get-ChildItem app\Domain\Spec -Recurse -Filter *.php | Select-String 'Illuminate\\'
composer test
```

Erwartet:
- `DiffEngineFixtureTest`: `Tests: 39 passed`
- `Select-String`: keine Ausgabe
- `composer test`: grün

**Tests:** 39 Fixture-Fälle und `CascadeFilterTest` grün.

**Abnahmekriterien:**
- [ ] 39/39 grün im strikten Modus (DoD-3)
- [ ] `_engine/demo_order_service` liefert exakt die 6 Änderungen aus [12.5](#k12-5)
- [ ] Die Domain ist framework-frei
- [ ] Die Zeit seit S-11 ist in `PROGRESS.md` notiert (Grundlage für die Kürzungsregel an HP-3)

**Verständnis-Notiz:** Der Kaskadenfilter macht aus 40 Folgeänderungen eine verständliche Ursache, das ist der Kern des Arguments „Diff-Listen mit 80 Einträgen helfen kaum“ (FACT §3). *Interviewfrage:* „Warum ist ein neuer Enum-Wert in der Response nur ‚potenziell‘ brechend?“ (FACT §17).

**Fehlerbehandlung:** Sind nach drei Versuchen weniger als 8 Regeln grün, gilt die Kürzungsregel in [13.0](#k13-0) und die Entscheidung fällt an HP-3.

**Commit / Protokoll:** Commit `S-13: feat(diff): Regeln R09–R12 und Kaskadenfilter – Fixture-Suite grün`.

---

<a id="s-14"></a>
#### S-14 – ImpactCalculator und VerdictCalculator

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| D Diff-Engine | MVP | 3 | **ja, HP-3** |

**Ziel:** Betroffene Consumer und das Release-Urteil werden deterministisch berechnet.

**Voraussetzungen:** S-13.

**Eingaben und Referenzen:** [8.7](#k8-7), [8.8](#k8-8); A-010, A-014.

**Aufgaben:**
1. `ImpactCalculatorTest` (I-1 bis I-8) und `VerdictCalculatorTest` (V-1, V-1b bis V-8) schreiben, rot bestätigen.
2. Implementieren.
3. HP-3-Bericht schreiben.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `app/Domain/Spec/Impact/ImpactCalculator.php`, `ImpactMatrix.php` | Impact |
| `app/Domain/Spec/Verdict/Verdict.php`, `VerdictCalculator.php`, `VerdictResult.php`, `ChangeState.php` | Urteil |
| `tests/Unit/Domain/Spec/Impact/ImpactCalculatorTest.php`, `tests/Unit/Domain/Spec/Verdict/VerdictCalculatorTest.php` | Tests |

**Spezifikation:**
- `ImpactCalculator::calculate(list<Change> $changes, array<int, list<string>> $usagesByConsumer): ImpactMatrix`. Die Indizes der Änderungen sind die Listenpositionen.
- `ImpactMatrix::affectedConsumers(int $i): list<int>` gibt aufsteigend sortierte IDs zurück.
- `ChangeState` ist ein VO mit `Change $change` und `bool $accepted`.
- `VerdictCalculator::__construct(int $blockMinAffecting = 1, int $reviewMinPotential = 1)`.
- `VerdictResult` enthält die Felder aus [8.7](#k8-7).
- Die Kategorien „requestseitig“ und „operationsbezogen“ werden über `Change::$code` bestimmt (Liste in [8.8](#k8-8)).

**Befehle:**

```powershell
php artisan test --filter="ImpactCalculatorTest|VerdictCalculatorTest"
composer test
```

**Tests:** 8 + 9 Fälle grün.

**Abnahmekriterien:**
- [ ] Alle Fälle sind grün
- [ ] V-1b (Demo) ergibt `block` mit `breakingAffecting=2` und `breakingConsumerIds=[2]`
- [ ] **HP-3-Bericht:** Liste der grünen Regeln, Laufzeiten, vom Agenten ergänzte Normalizer-Erwartungen (S-10) zur Prüfung

**Verständnis-Notiz:** Hier steckt der „consumer-aware“-Mehrwert (FACT §4). Requestseitige Änderungen treffen jeden Aufrufer der Operation, responseseitige nur, wer das Feld nutzt. *Interviewfrage:* „Warum blockieren Sie, wenn keine Consumer registriert sind?“ Antwort: Fehlendes Wissen ist keine Entwarnung (E-30).

**Fehlerbehandlung:** wie S-11.

**Commit / Protokoll:** Commit `S-14: feat(impact): ImpactCalculator und VerdictCalculator`, danach der HP-3-Bericht.

---

### Etappe E – Datenmodell und Backend (Tag 4–6, 8–9)

<a id="s-15"></a>
#### S-15 – Migrationen, Enums, Models, Factories

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| E Backend | MVP | 4 | nein |

**Ziel:** Die sechs MVP-Tabellen samt Models, Relationen, Casts und Factories existieren.

**Voraussetzungen:** S-14, HP-3 frei.

**Eingaben und Referenzen:** [7](#k7), [6.4.1](#k6-4-1), E-07, E-11; A-025.

**Aufgaben:**
1. Sechs Migrationen mit `php artisan make:migration` in der Reihenfolge aus [7.2](#k7-2) anlegen und nach den Tabellen füllen.
2. Die Enums `App\Enums\VersionStatus` und `ComparisonStatus` anlegen. `Verdict` und `Severity` kommen aus der Domain.
3. Die Models `Api`, `ApiVersion`, `Comparison`, `Change`, `Consumer` und `ConsumerUsage` mit `$fillable`, Casts und Relationen anlegen; `User::apis()` ergänzen.
4. `Api::booted()` erzeugt den Slug beim `creating` (E-07): Basis `Str::slug($name)`, gekürzt auf 100 Zeichen, plus `-` und 6 zufällige Zeichen aus `[a-z0-9]` (`Str::lower(Str::random(6))` liefert auch Großbuchstaben; deshalb eigene Funktion mit `random_int`). Bei einer Kollision bis zu 5 neue Versuche, danach `\RuntimeException`. `getRouteKeyName()` liefert `slug`.
5. Factories für alle sechs Models.
6. Einen Model-Test schreiben.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `database/migrations/*_create_{apis,api_versions,comparisons,changes,consumers,consumer_usages}_table.php` | Schema |
| `app/Enums/VersionStatus.php`, `ComparisonStatus.php` | Statuswerte |
| `app/Models/{Api,ApiVersion,Comparison,Change,Consumer,ConsumerUsage}.php`, `app/Models/User.php` | Models, Relation |
| `database/factories/{Api,ApiVersion,Comparison,Change,Consumer,ConsumerUsage}Factory.php` | Factories |
| `tests/Feature/Models/ModelRelationsTest.php` | Test |

**Spezifikation:**
- Spalten, Indizes und Kaskaden genau nach [7.2](#k7-2).
- `Comparison`: `base(): BelongsTo` (FK `base_version_id`) und `target(): BelongsTo` (FK `target_version_id`), beide auf `ApiVersion`. Cast `verdict => Verdict::class`.
- `Change`: Casts `before`/`after` → `array`, `accepted_at` → `datetime`, `severity` → `Severity::class`.
- `ApiVersionFactory` setzt einen Default-`storage_path` `specs/<uuid>.yaml`. Datei-Fixtures schreibt sie **nicht**; das machen die Tests mit `Storage::fake('local')`.

**Befehle:**

```powershell
php artisan migrate
php artisan migrate:rollback --step=6
php artisan migrate
php artisan test --filter=ModelRelationsTest
docker exec contractlens-mariadb sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" contractlens -e "SHOW CREATE TABLE changes\G"'
composer test
```

**Tests:** `ModelRelationsTest`:

| Test | Erwartung |
|---|---|
| `test_slug_is_generated_and_unique` | Slug passt auf `^[a-z0-9-]+-[a-z0-9]{6}$` |
| `test_unique_spec_hash_per_api` | zweiter Insert → `UniqueConstraintViolationException` |
| `test_cascade_on_user_delete` | User löschen → 0 Zeilen in den sechs Tabellen |
| `test_fingerprints_hidden_in_array` | `toArray()` ohne Schlüssel `fingerprints` |

**Abnahmekriterien:**
- [ ] Migrationen laufen hin und zurück
- [ ] `ModelRelationsTest` ist grün
- [ ] `SHOW CREATE TABLE changes` ist protokolliert (JSON-Spalten, Index `(comparison_id, severity)`)

**Verständnis-Notiz:** Die Kaskade in der Datenbank ist die einzige verlässliche Garantie, dass beim Löschen keine verwaisten Zeilen zurückbleiben. *Interviewfrage:* „Warum ist `api_id` in `comparisons` redundant gespeichert?“ Antwort: Mit `scopeBindings` lässt sich der Vergleich direkt über `$api->comparisons()` binden, ohne Umweg über die Versionen.

**Fehlerbehandlung:** Ein Rollback scheitert (Fremdschlüssel-Reihenfolge) → die `down()`-Methoden in umgekehrter Reihenfolge prüfen.

**Commit / Protokoll:** Commit `S-15: feat(db): Tabellen, Models und Factories`.

---

<a id="s-16"></a>
#### S-16 – Policy, Routen-Gerüst, Platzhalterseiten, Isolation

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| E Backend | MVP | 4 | nein |

**Ziel:** Alle MVP-Web-Routen aus [9.1](#k9-1) existieren mit Autorisierung und gescopten Bindings. Fremde Ressourcen liefern 404.

**Voraussetzungen:** S-15.

**Eingaben und Referenzen:** [9.1](#k9-1), [11](#k11) 11.6, E-08; A-018, A-055, DoD-1.

**Aufgaben:**
1. `ApiPolicy` mit `view(User, Api)` und `update(User, Api)` anlegen. Beide geben `$user->id === $api->user_id ? Response::allow() : Response::denyAsNotFound()` zurück ([V] Q29).
2. Die Routen aus [9.1](#k9-1) (ohne die optionalen) in `routes/web.php` eintragen.
3. Die Controller als Gerüst anlegen: Methoden rendern Platzhalterseiten, `store`/`update`/`destroy` antworten vorerst mit `abort(501)`. `apis.tree` antwortet mit `response()->json(['nodes' => []])`.
4. Platzhalter-TSX für `apis/create`, `apis/show`, `versions/create`, `comparisons/show`, `comparisons/impact` und `consumers/edit` anlegen, je mit `<h1>` und Seitenname. Grund: `testing.ensure_pages_exist = true` ([V] Q5).
5. `ApiIsolationTest` schreiben.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `app/Policies/ApiPolicy.php` | Besitzprüfung |
| `routes/web.php` | Routen |
| `app/Http/Controllers/{ApiController,VersionController,ComparisonController,ImpactController,ConsumerController,ApiTreeController}.php` | Gerüste |
| `resources/js/pages/{apis/create,apis/show,versions/create,comparisons/show,comparisons/impact,consumers/edit}.tsx` | Platzhalter |
| `tests/Feature/Apis/ApiIsolationTest.php` | Test |

**Spezifikation:** Gruppe `Route::middleware('auth')->scopeBindings()->group(function () { … })` ([V] Q7). Die Policy wird automatisch über die Namenskonvention gefunden (`App\Policies\ApiPolicy` für `App\Models\Api`). Ob das in Laravel 13 noch gilt, prüft `php artisan route:list -v` (**[NV]**). Sonst `Gate::policy(Api::class, ApiPolicy::class)` im AppServiceProvider eintragen.

**Befehle:**

```powershell
php artisan route:list --path=apis
npm run build
php artisan test --filter=ApiIsolationTest
composer test
```

**Tests:** `ApiIsolationTest` mit den drei Methoden aus [12.4](#k12-4). Die Routen mit Status 501 gelten für Fremde trotzdem als 404, weil die Policy vor dem Controller greift. Das ist so beabsichtigt.

**Abnahmekriterien:**
- [ ] `route:list` zeigt alle MVP-Routen mit den Namen aus [9.1](#k9-1)
- [ ] `ApiIsolationTest` ist grün (alle Routen; Gast → 302 `/login`, fremd → 404, Kind einer fremden API → 404)

**Verständnis-Notiz:** Isolation wird früh gebaut und getestet. Damit kann keine spätere Route die Prüfung „vergessen“: Der Datenprovider schlägt an, sobald eine neue Route fehlt. *Interviewfrage:* „OWASP A01 – wie testen Sie das?“

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| Fremde Kind-Ressource liefert 200 | `scopeBindings` fehlt in der Gruppe oder der Relationsname passt nicht zum Parameternamen ([V] Q7: Plural des Parameters) |

**Commit / Protokoll:** Commit `S-16: feat(auth): ApiPolicy, gescopte Routen und Isolationstests`.

---

<a id="s-17"></a>
#### S-17 – API anlegen und Dashboard-Daten

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| E Backend | MVP | 4 | nein |

**Ziel:** APIs lassen sich anlegen. Das Dashboard liefert die Props aus [10.4.3](#k10-4-3).

**Voraussetzungen:** S-16.

**Eingaben und Referenzen:** [9.1](#k9-1), [10.4.3](#k10-4-3); A-011, A-022.

**Aufgaben:**
1. `StoreApiRequest` anlegen.
2. `ApiController@create` und `@store` implementieren. Nach dem Speichern: `Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.api.created')])` und Redirect auf `apis.show`.
3. `DashboardController@index` implementieren (die Kit-Route `dashboard` auf diesen Controller umstellen). Das Laden ist eager: `apis` des Nutzers mit `latestVersion` und `latestComparison` als `HasOne` mit `latestOfMany()`.
4. Die Tests `CreateApiTest` und `DashboardTest` schreiben.
5. `lang/de/contractlens.php` mit den Toast-Texten anlegen.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `app/Http/Requests/StoreApiRequest.php` | Validierung |
| `app/Http/Controllers/ApiController.php`, `DashboardController.php` | Controller |
| `app/Models/Api.php` | `latestVersion()`, `latestComparison()` |
| `routes/web.php` | Dashboard-Route |
| `lang/de/contractlens.php` | Texte |
| `tests/Feature/Apis/CreateApiTest.php`, `DashboardTest.php` | Tests |

**Spezifikation:**
- Props genau nach [10.4.3](#k10-4-3). Datumsangaben im ISO-8601-Format.
- Ohne APIs ist `apis = []`.

**Befehle:**

```powershell
php artisan test --filter="CreateApiTest|DashboardTest"
composer test
```

**Tests:**
- `CreateApiTest` (3 Methoden)
- `DashboardTest` (2 Methoden), mit `assertInertia(fn (Assert $p) => $p->component('dashboard')->has('apis', 1)->where('apis.0.latestComparison.verdict', 'block'))` ([V] Q5)

**Abnahmekriterien:**
- [ ] Beide Tests sind grün
- [ ] Die Kit-`DashboardTest` ist entweder angepasst oder ersetzt; Ersetzen ist erlaubt, wenn sie durch die eigene Seite bricht (in `PROGRESS.md` vermerken)

**Verständnis-Notiz:** `latestOfMany` vermeidet N+1-Abfragen auf dem Dashboard. *Interviewfrage:* „Was ist ein N+1-Problem und wie erkennen Sie es?“

**Fehlerbehandlung:** `latestOfMany` liefert den falschen Datensatz → nach `id` statt `created_at` sortieren (`latestOfMany('id')`).

**Commit / Protokoll:** Commit `S-17: feat(apis): API anlegen und Dashboard-Daten`.

---

<a id="s-18"></a>
#### S-18 – Upload und AnalyzeVersionJob

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| E Backend | MVP | 4 | nein |

**Ziel:** Spezifikationen werden synchron geprüft, privat gespeichert und asynchron analysiert.

**Voraussetzungen:** S-17.

**Eingaben und Referenzen:** [6.3.1](#k6-3)/[6.3.2](#k6-3), [9.2](#k9-2), [6.4.4](#k6-4-4), [11](#k11) 11.1/11.8/11.9/11.10, E-06, E-46, E-47, E-48, E-51; A-001, A-002, A-004, A-019, A-020, A-025, A-050, A-057, A-058, A-060.

**Aufgaben:**
1. `SpecLog` anlegen (Positivliste aus [6.4.4](#k6-4-4)).
2. `SpecAnalysisService` mit den Methoden `validateOnly(string $raw, SpecFormat $f): ValidatedSpec` und `analyze(string $raw, SpecFormat $f): AnalysisResult {openapiVersion, fingerprints, operationCount}` anlegen. `AnalysisResult` liegt als VO unter `app/Services/AnalysisResult.php`.
3. `StoreVersionRequest` nach [9.2](#k9-2) mit `after()` und `validatedSpec()` anlegen. `UploadedSpec` ist ein VO (`raw`, `format`, `hash`) unter `app/Services/UploadedSpec.php`.
4. `SpecUploadService::store(Api $api, UploadedSpec $spec, string $label): ApiVersion`:
   1. Pfad `specs/<uuid>.<yaml|json>`, `Storage::disk('local')->put(...)`
   2. Insert mit `status=pending`
   3. bei `UniqueConstraintViolationException` die Datei löschen und `ValidationException::withMessages(['spec' => __('spec.upload.duplicate', …)])` werfen
   4. `AnalyzeVersionJob::dispatch($version)`
5. `VersionController@create`/`@store` implementieren. Nach dem Speichern Toast `contractlens.version.uploaded` setzen.
6. `AnalyzeVersionJob` nach [6.3.2](#k6-3) mit `#[Tries(1)]` und `#[Timeout(120)]` ([V] Q6) implementieren. `failed(?Throwable $e)` setzt den Status `failed` mit einer allgemeinen Meldung. `CompareVersionsJob` gibt es noch nicht: Den Dispatch bereitet eine leere Job-Klasse mit `handle()` = no-op vor; S-19 füllt sie.
7. Den Rate Limiter `uploads` im `AppServiceProvider` eintragen.
8. Die Texte `spec.upload.*` ergänzen. Die ungültigen Fixtures für den Upload-Test kommen aus S-07/S-08.
9. Die Tests `UploadVersionTest` und `AnalyzeVersionJobTest` schreiben.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `app/Services/{SpecLog,SpecAnalysisService,AnalysisResult,UploadedSpec,SpecUploadService}.php` | Services |
| `app/Http/Requests/StoreVersionRequest.php` | Validierung |
| `app/Http/Controllers/VersionController.php` | Controller |
| `app/Jobs/AnalyzeVersionJob.php`, `app/Jobs/CompareVersionsJob.php` (leer) | Jobs |
| `app/Providers/AppServiceProvider.php` | Rate Limiter |
| `lang/de/spec.php`, `lang/de/contractlens.php` | Texte |
| `tests/Feature/Versions/UploadVersionTest.php`, `AnalyzeVersionJobTest.php` | Tests |

**Spezifikation:**
- Texte:
  - `spec.upload.duplicate` = „Diese Spezifikation wurde bereits als Version :label hochgeladen.“
  - `spec.upload.binary` = „Die Datei ist keine Textdatei (UTF-8).“
  - `spec.upload.file_extension` = „Erlaubt sind .json, .yaml und .yml.“
  - `spec.upload.too_large` = „Die Datei ist größer als 2 MB.“
  - `spec.analysis.unexpected` = „Die Analyse ist unerwartet fehlgeschlagen. Bitte lade die Datei erneut hoch.“
- Fehlerliste unter `errors.spec`: ein Text je Issue; Präfix „Zeile N: “ bei Syntaxfehlern, „<pfad>: “ bei Validierungsfehlern.
- `SpecLog::event('version.parsed', ['api_id', 'version_id', 'duration_ms', 'operation_count', 'fingerprint_count', 'outcome' => 'ok'])`.
- Basis-Ermittlung nach E-48.

**Befehle:**

```powershell
php artisan test --filter="UploadVersionTest|AnalyzeVersionJobTest"
composer test
# manuell (Mensch oder Agent): Worker in zweitem Terminal
php artisan queue:work --tries=1 --timeout=120
```

**Tests:** alle Methoden aus [12.4](#k12-4) für beide Klassen.
- Upload-Tests mit `Storage::fake('local')` und `Queue::fake()` ([V] Q6).
- Den Job-Fehlerfall prüft ein Test mit `QUEUE_CONNECTION=database` (per `config(['queue.default' => 'database'])`) und `Artisan::call('queue:work', ['--once' => true, '--stop-when-empty' => true])`. Erwartet wird 1 Zeile in `failed_jobs`, deren `exception` den Text `SpecValidationException` enthält.

**Abnahmekriterien:**
- [ ] Alle Upload- und Job-Tests sind grün
- [ ] Ungültige Uploads erzeugen keine Datei (`Storage::disk('local')->allFiles('specs')` ist leer)
- [ ] Eine manuelle Probe mit laufendem Worker setzt die Demo-v1 auf `parsed` (protokolliert mit `php artisan tinker --execute="echo App\Models\ApiVersion::latest('id')->first()->status->value;"`; Ausgabe `parsed`)

**Verständnis-Notiz:** Zweistufige Prüfung (E-06): Schnelle, verständliche Fehler gibt es sofort; die teure Arbeit läuft im Hintergrund. Der Hash über die Rohbytes macht doppelte Uploads idempotent (FACT §10). *Interviewfrage:* „Was passiert, wenn zwei identische Uploads gleichzeitig kommen?“ Antwort: Der Unique-Index lässt nur einen durch. Der zweite bekommt einen Validierungsfehler, und seine Datei wird wieder gelöscht.

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| `extensions`-Regel erkennt `.yml` nicht | Laravel-Doku Q14 prüfen, Ergebnis protokollieren |
| `after()` wird nicht aufgerufen | Signatur `public function after(): array` prüfen ([V] Q14) |
| Job-Attribute wirken nicht | Namespace `Illuminate\Queue\Attributes\Tries` prüfen ([V] Q6) |

**Commit / Protokoll:** Commit `S-18: feat(versions): Upload mit synchroner Prüfung und AnalyzeVersionJob`.

---

<a id="s-19"></a>
#### S-19 – CompareVersionsJob, Urteil und Seiten-Props

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| E Backend | MVP | 5 | nein |

**Ziel:** Vergleiche laufen über die Queue, speichern Änderungen und Urteil, und die Seiten `apis/show`, `comparisons/show` und `comparisons/impact` bekommen vollständige Props.

**Voraussetzungen:** S-18.

**Eingaben und Referenzen:** [6.3.3](#k6-3), [6.3.4](#k6-3), [8.10](#k8-10), [10.4.4](#k10-4-4), [10.4.6](#k10-4-6), [10.4.8](#k10-4-8); A-010, A-016, A-019, A-021, A-026, DoD-4.

**Aufgaben:**
1. `ComparisonService::run(Comparison $c): void` implementieren: Domain-`Change` → Model-`Change`, Transaktion wie in [6.3.3](#k6-3).
2. `ComparisonVerdictService::refresh(Comparison $c): VerdictResult` implementieren. Dazu kommt die Hilfsmethode `impactFor(Comparison $c): array{matrix: ImpactMatrix, changes: Collection}`, die die Controller wiederverwenden.
3. `CompareVersionsJob` füllen (`#[Tries(1)]`, `#[Timeout(120)]`, `failed()`).
4. `ApiController@show`, `ComparisonController@show` und `ImpactController@show` mit den Props implementieren. Die Prop `affected_consumer_ids` je Änderung und `matrix` kommen aus `impactFor`. `banner` kommt aus `VerdictResult`.
5. `features` ist im MVP immer `{accept: false, changelog: false, aiNotes: false, ci: false}`. Die optionalen Schritte setzen ihren Schalter über `config('contractlens.features.*')`, das in S-19 mit `false` angelegt wird: O-02 → `ci`, O-03 → `changelog`, O-04 → `accept`, O-05 → `aiNotes`.
6. Die Tests `CompareVersionsJobTest`, `ComparisonPageTest` und `ApiShowTest` schreiben.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `app/Services/ComparisonService.php`, `ComparisonVerdictService.php` | Services |
| `app/Jobs/CompareVersionsJob.php` | Job |
| `app/Http/Controllers/{ApiController,ComparisonController,ImpactController}.php` | Props |
| `config/contractlens.php` | `features` |
| `lang/de/contractlens.php` | `comparison.unexpected` |
| `tests/Feature/Comparisons/CompareVersionsJobTest.php`, `ComparisonPageTest.php`, `tests/Feature/Apis/ApiShowTest.php` | Tests |

**Spezifikation:**
- `pendingSince` ist der kleinste `created_at` unter den Versionen mit `pending` und den Vergleichen mit `pending`/`running` der API.
- Die Props enthalten **nie** `fingerprints` (`ApiShowTest::test_fingerprints_are_not_in_props`).
- `SpecLog::event('comparison.done', ['api_id', 'comparison_id', 'duration_ms', 'change_count', 'breaking_count', 'potential_count', 'verdict'])`.

**Befehle:**

```powershell
php artisan test --filter="CompareVersionsJobTest|ComparisonPageTest|ApiShowTest"
composer test
```

**Tests:** Methoden aus [12.4](#k12-4). `test_demo_versions_produce_expected_changes_and_block_verdict` lädt beide Demo-Specs über den Upload-Service mit Queue `sync` und legt die Demo-Consumer an. Erwartet werden die 6 Zeilen in `changes`, `verdict=block`, `breaking_count=3` und `potential_count=2`.

**Abnahmekriterien:**
- [ ] Alle drei Testklassen sind grün
- [ ] Ein manueller Lauf mit Worker setzt den Vergleich der Demo auf `done/block` (Ausgabe per `tinker` protokolliert)

**Verständnis-Notiz:** Das Urteil wird gespeichert, aber bei jeder relevanten Änderung neu berechnet (E-34). So sind Dashboard und Diff-Seite schnell und trotzdem aktuell. *Interviewfrage:* „Warum nicht bei jedem Seitenaufruf neu berechnen?“ Antwort: Das ginge auch. Gespeicherte Zähler machen aber das Dashboard billig und das Urteil historisch nachvollziehbar.

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| Transaktion und Queue im Test kollidieren | Queue `sync` nutzen, dann läuft der Job direkt nach dem Dispatch. Bei Bedarf `afterCommit` am Dispatch setzen und das Verhalten protokollieren. |

**Commit / Protokoll:** Commit `S-19: feat(comparisons): CompareVersionsJob, Urteil und Seiten-Props`.

---

<a id="s-20"></a>
#### S-20 – Consumer, Nutzung und Baum-Endpunkt

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| E Backend | MVP | 6 | nein |

**Ziel:** Consumer lassen sich anlegen, bearbeiten und löschen. Ihre Nutzung wird minimiert gespeichert und löst eine Neuberechnung aus. Der Baum-Endpunkt liefert Knoten und Suchtreffer.

**Voraussetzungen:** S-19.

**Eingaben und Referenzen:** [8.8](#k8-8), [9.1](#k9-1), [9.6](#k9-6), [10.4.7](#k10-4-7), E-34, E-40; A-012, A-013.

**Aufgaben:**
1. `StoreConsumerRequest` und `UpdateConsumerRequest` anlegen. Die Präfixe werden mit `Location::normalizeInput` validiert; ein Fehler steht am Feld `prefixes.<i>`.
2. `ConsumerUsageService::sync(Consumer $c, list<string> $prefixes): void` implementieren: normalisieren, `minimize`, Diff gegen den Bestand, Transaktion, danach `refresh` aller `done`-Vergleiche der API.
3. `ConsumerController` (`store`, `edit` mit Props aus [10.4.7](#k10-4-7), `update`, `destroy`) implementieren.
4. `ApiTreeService` implementieren:
   - `roots(ApiVersion $v): list<TreeNode>`
   - `children(ApiVersion $v, string $parent): list<TreeNode>`
   - `search(ApiVersion $v, string $q, int $limit): array{nodes, truncated}`
   - `parentOf(string $loc): ?string` nach der Tabelle in [10.4.7](#k10-4-7)
   - `TreeNode` ist ein Array nach [9.6](#k9-6).
5. `ApiTreeController` implementieren.
6. Die Tests `ConsumerTest` und `ApiTreeTest` schreiben.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `app/Http/Requests/{StoreConsumerRequest,UpdateConsumerRequest}.php` | Validierung |
| `app/Services/{ConsumerUsageService,ApiTreeService}.php` | Services |
| `app/Http/Controllers/{ConsumerController,ApiTreeController}.php` | Controller |
| `lang/de/contractlens.php` | Texte |
| `tests/Feature/Consumers/{ConsumerTest,ApiTreeTest}.php` | Tests |

**Spezifikation:**
- Die Baumknoten werden aus den Fingerprint-Schlüsseln der neuesten `parsed`-Version erzeugt.
- Virtuelle Gruppen (`… › param`, `… › response`) entstehen nur, wenn es passende Einträge gibt.
- `has_children` ist true, wenn mindestens ein Eintrag `parentOf(x) === node` hat.
- Labels:
  - Operation → `display` des Fingerprints
  - `param` → „Parameter“, `response` → „Responses“, `request` → „Request-Body“
  - Status → Code
  - Feld → `display`
  - `[]` → „[] Elemente“

**Befehle:**

```powershell
php artisan test --filter="ConsumerTest|ApiTreeTest"
composer test
```

**Tests:** Methoden aus [12.4](#k12-4). `test_saving_usage_refreshes_verdicts` nutzt die Demo-Specs:
- Mobile-App ohne Präfixe → `review`
- Präfix `GET /orders/{} › response.200.items[].price` speichern → `block`

**Abnahmekriterien:**
- [ ] Beide Testklassen sind grün
- [ ] Das Minimieren entfernt überdeckte Präfixe (Test)
- [ ] Die Suche begrenzt auf 50 Treffer und setzt `truncated`

**Verständnis-Notiz:** Weil der Baum nachlädt, bleibt die erste Seite klein, auch bei großen Spezifikationen (FACT §14 Tag 6). *Interviewfrage:* „Warum speichern Sie Präfixe statt einzelner Felder?“ Antwort: Ein gewählter Elternknoten deckt alle aktuellen und künftigen Kinder ab, und die Liste bleibt kurz.

**Fehlerbehandlung:** Bei Performanceproblemen mit großen Specs (U-06) wird `search` mit einem Vorab-Index (Liste der Schlüssel im Speicher) gemessen; erst nach Freigabe optimieren.

**Commit / Protokoll:** Commit `S-20: feat(consumers): Consumer, Nutzungsregister und Baum-Endpunkt`.

---

<a id="s-21"></a>
#### S-21 – Konto-Export und Kontolöschung

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| E Backend | MVP | 5 | nein |

**Ziel:** Konto-Export als JSON. Beim Löschen des Kontos werden auch alle Spezifikationsdateien entfernt.

**Voraussetzungen:** S-18 (und laut Reihenfolge S-20).

**Eingaben und Referenzen:** [11](#k11) 11.12/11.13, E-43; A-024, A-061.

**Aufgaben:**
1. `AccountExportService::export(User $u): array` nach E-43 implementieren, mit Struktur:

   ```
   { exported_at,
     user: {name, email, created_at},
     apis: [ {name, slug, description, created_at,
              versions: [{label, status, openapi_version, spec_hash, created_at, spec_raw}],
              consumers: [{name, contact_note, usages: [..]}],
              comparisons: [{base_label, target_label, status, verdict, breaking_count, potential_count,
                             changes: [{code, rule, severity, location, display_location, before, after, accepted_at, accepted_reason}]}] } ] }
   ```

2. `AccountExportController` implementieren: `response()->streamDownload(fn () => print(json_encode($data, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)), $name, ['Content-Type' => 'application/json'])`.
3. Die Route `settings.export` in `routes/settings.php` (Kit) ergänzen.
4. `AccountDeletionService::delete(User $u): void`:
   1. `$paths = ApiVersion::whereIn('api_id', $u->apis()->pluck('id'))->pluck('storage_path')`
   2. `DB::transaction(fn () => $u->delete())`
   3. **danach** `Storage::disk('local')->delete($paths->all())`
   4. `SpecLog`-Ereignis gibt es hier nicht; die Nutzer-ID gehört nicht ins Log.
5. `Settings\ProfileController@destroy` (Kit) so anpassen, dass anstelle von `$user->delete()` der Service aufgerufen wird. Die restliche Kit-Logik (Logout, Session invalidieren) bleibt.
6. Die Tests `AccountExportTest` und `AccountDeletionTest` schreiben.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `app/Services/{AccountExportService,AccountDeletionService}.php` | Services |
| `app/Http/Controllers/Settings/{AccountExportController,ProfileController}.php` | Controller |
| `routes/settings.php` | Route |
| `tests/Feature/Account/{AccountExportTest,AccountDeletionTest}.php` | Tests |

**Spezifikation:**
- Struktur und Ablauf wie in den Aufgaben 1 und 4.
- Dateiname `contractlens-export-<YYYY-MM-DD>.json`, UTF-8 ohne BOM.
- `spec_raw` ist der Dateiinhalt als String. Fehlt eine Datei, steht dort `null` (kein Abbruch).
- Ausgeschlossen sind `password`, `remember_token`, 2FA-/Passkey-Spalten, `token_hash` und `ai_notes.input_hash`.

**Befehle:**

```powershell
php artisan test --filter="AccountExportTest|AccountDeletionTest|ProfileUpdateTest"
composer test
```

`ProfileUpdateTest` ist der Name der Kit-Testklasse. Er wird in S-01 aus der Kit-Struktur protokolliert und gegebenenfalls angepasst.

**Tests:** Methoden aus [12.4](#k12-4); die Kit-Tests zum Löschen des Profils bleiben grün.

**Abnahmekriterien:**
- [ ] Der Export enthält nur eigene Daten und keine Hashes oder Passwörter
- [ ] Nach dem Löschen fehlen die Dateien
- [ ] Scheitert die Transaktion, bleiben die Dateien erhalten (Test)

**Verständnis-Notiz:** „Pfade vorher sammeln, nach dem Commit löschen“ (FACT §12, Muster aus dem Jobportal). So gibt es weder verwaiste Dateien noch Datensätze ohne Datei. *Interviewfrage:* „Warum nicht die Dateien in der Transaktion löschen?“ Antwort: Dateisysteme sind nicht transaktional. Ein Rollback brächte die Dateien nicht zurück.

**Fehlerbehandlung:** Ändert die Kit-Struktur des `ProfileController` den Ablauf, anhalten und die Anpassung abstimmen.

**Commit / Protokoll:** Commit `S-21: feat(account): Konto-Export und Löschung mit Dateibereinigung`.

---

<a id="s-22"></a>
#### S-22 – Sicherheits-Querschnittstests

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| E Backend | MVP | 8 | nein |

**Ziel:** Logging ohne Inhalte, Rate Limits, privater Speicher, Login-Drosselung und CSRF sind durch Tests belegt.

**Voraussetzungen:** S-20, S-21.

**Eingaben und Referenzen:** [11](#k11) 11.5, 11.7–11.10; A-054, A-056, A-057, A-058, A-060.

**Aufgaben:**
1. Die fünf Testklassen aus [12.4](#k12-4) (Abschnitt Security) schreiben.
2. Die Fixture `tests/Fixtures/invalid/marker.yaml` anlegen: gültige Spec mit `info.description: CLMARKER-7f3a` und einem Pfad `/CLMARKER-7f3a`, außerdem eine Variante `marker_broken.yaml` mit Syntaxfehler in einer Zeile, die den Marker enthält.
3. Findet ein Test eine Lücke, wird sie im Scope von [11](#k11) geschlossen (z. B. fehlender Throttle). Neue Funktionen kommen nicht dazu.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `tests/Feature/Security/{SpecLoggingTest,RateLimitTest,PrivateStorageTest,LoginThrottleTest,CsrfTest}.php` | Tests |
| `tests/Fixtures/invalid/marker.yaml`, `marker_broken.yaml` | Marker-Fixtures |
| ggf. `app/Services/SpecLog.php` | nur bei gefundener Lücke |

**Spezifikation `SpecLoggingTest`:**
1. Kanal `spec` und Standardkanal auf temporäre Dateien umleiten (`config(['logging.channels.spec.path' => $tmp1, 'logging.channels.single.path' => $tmp2, 'logging.default' => 'single'])`).
2. Upload von `marker.yaml` mit Queue `database`, Worker `--once` ausführen; danach Upload einer zweiten, gültigen Version mit Marker, Vergleich laufen lassen.
3. `marker_broken.yaml` per Job erzwingen: die Datei direkt in den Storage legen, die Version per Factory anlegen und den Job dispatchen, damit der Fehlerpfad im Job läuft.
4. Prüfen: `$tmp1`, `$tmp2` und `failed_jobs.exception` enthalten nicht `CLMARKER-7f3a`.

**CsrfTest:** Die Middleware ist in Tests deaktiviert ([V] Q12). Der Test aktiviert sie bewusst. Weg 1: Ein Test-Unterkurs von `Tests\TestCase` überschreibt die automatische Deaktivierung. Die genaue Methode ist **[NV]**; Prüfschritt: Laravel-13-Doku „CSRF Protection“ und Quelle von `Illuminate\Foundation\Testing\Concerns\MakesHttpRequests`. Weg 2 als Rückfall: `$this->app['env'] = 'local'` plus Aufruf ohne `_token`. Das Ergebnis wird protokolliert. Erwartet: 419.

**Befehle:**

```powershell
php artisan test --filter="SpecLoggingTest|RateLimitTest|PrivateStorageTest|LoginThrottleTest|CsrfTest"
composer test
```

**Tests:** wie oben, alle grün.

**Abnahmekriterien:**
- [ ] Alle fünf Klassen sind grün
- [ ] Der Marker erscheint nirgends
- [ ] 11. Upload → 429
- [ ] 6. Login-Versuch gedrosselt (Kit-Verhalten protokolliert)
- [ ] POST ohne Token → 419

**Verständnis-Notiz:** Sicherheitsanforderungen sind nur so gut wie ihr Test. Der Marker-Test findet versehentliches Logging, das ein Review leicht übersieht. *Interviewfrage:* „Wie stellen Sie sicher, dass keine Kundendaten in Logs landen?“

**Fehlerbehandlung:** Taucht der Marker in `failed_jobs` auf, kommt er aus einer Exception-Meldung oder einer `previous`-Kette. Die betroffene Stelle in [8.1](#k8-1) korrigieren.

**Commit / Protokoll:** Commit `S-22: test(security): Logging, Rate Limits, Speicher, Login, CSRF`.

---

<a id="s-23"></a>
#### S-23 – Demo-Seeder und Demo-Login

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| E Backend | MVP | 9 | **ja, HP-4** |

**Ziel:** `php artisan migrate --seed` erzeugt die Demo aus [12.5](#k12-5). Ein optionaler Demo-Login führt ohne Passwort hinein.

**Voraussetzungen:** S-22.

**Eingaben und Referenzen:** [12.5](#k12-5), E-39, 11.16; A-027, DoD-5, DoD-8.

**Aufgaben:**
1. `DemoSeeder` implementieren:
   - Nutzer anlegen (firstOrCreate per E-Mail, zufälliges Passwort)
   - API „Order Service“ anlegen
   - v1 und v2 über `SpecUploadService` mit Queue `sync` einspielen; dafür setzt der Seeder `config(['queue.default' => 'sync'])` lokal
   - Consumer und Präfixe über `ConsumerUsageService` anlegen
   - Der Seeder ist idempotent: Existiert der Demo-Nutzer schon, wird er zuerst über `AccountDeletionService` gelöscht.
2. `DatabaseSeeder` ruft `DemoSeeder` auf.
3. `DemoLoginController` implementieren: `abort_unless(config('contractlens.demo.login_enabled') && app()->environment(['local', 'e2e']), 404)`, danach `Auth::login($demoUser)`, Session regenerieren, Redirect `/dashboard`.
4. Die Tests `DemoSeederTest` und `DemoLoginTest` schreiben.
5. HP-4-Bericht schreiben.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `database/seeders/{DemoSeeder,DatabaseSeeder}.php` | Seeder |
| `app/Http/Controllers/DemoLoginController.php` | Demo-Login |
| `routes/web.php` | Route |
| `tests/Feature/Demo/{DemoSeederTest,DemoLoginTest}.php` | Tests |

**Spezifikation:**
- Daten genau nach [12.5](#k12-5): Nutzer `demo@contractlens.test` / „Demo“, API „Order Service“ mit Beschreibung „Bestellungen und Positionen“, Versionen `v1` und `v2`, Consumer mit Kontaktnotizen und Präfixen.
- Der Demo-Login sucht den Nutzer per `config('contractlens.demo.email')`; fehlt er, folgt 404.
- Route `POST /demo-login` mit Middleware `guest` und `throttle:10,1` ([9.1](#k9-1)).

**Befehle:**

```powershell
php artisan migrate:fresh --seed
php artisan tinker --execute="echo App\Models\Comparison::first()->verdict->value;"
php artisan test --filter="DemoSeederTest|DemoLoginTest"
composer test
```

Erwartet: `tinker` gibt `block` aus.

**Tests:** wie in [12.4](#k12-4).

**Abnahmekriterien:**
- [ ] Der Seeder läuft zweimal hintereinander fehlerfrei
- [ ] Urteil `block`, 6 Änderungen, Matrix Mobile-App → R03, R08
- [ ] Der Demo-Login ist ohne Flag 404
- [ ] **HP-4:** Die Seiten sind noch Platzhalter. Du prüfst deshalb:
  1. `composer test` in deinem eigenen Terminal ist grün.
  2. `php artisan migrate:fresh --seed` endet mit Urteil `block`.
  3. Bei laufendem Worker (`php artisan queue:work`) führt der Agent die Queue-Probe aus S-18 vor. Dazu gehört eine absichtlich kaputte Datei, die über die Factory angelegt und deren Job dispatcht wird. `php artisan queue:failed` muss diesen Job auflisten (DoD-4).
  4. Du liest den Bericht und die Testliste.

**Verständnis-Notiz:** Die Demo ist die Live-Vorführung (FACT §17). Sie muss deterministisch sein, deshalb kommt sie aus denselben Dateien wie der Engine-Test. *Interviewfrage:* „Warum kein festes Demo-Passwort?“ Antwort: Zugangsdaten gehören nicht ins Repository, auch keine für Demos.

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| Der Seeder läuft ohne Queue `sync` asynchron | Konfiguration im Seeder setzen und zurücksetzen |

**Commit / Protokoll:** Commit `S-23: feat(demo): Demo-Seeder und optionaler Demo-Login`, danach der HP-4-Bericht.

---

### Etappe F – Oberfläche (Tag 4–6, 9)

**Gemeinsame Prüfbefehle für alle UI-Schritte** (gilt zusätzlich zu den schrittspezifischen):

```powershell
npm run build                 # Exit-Code 0
npx tsc --noEmit              # [NV] Prüfschritt: Gibt es im Kit ein Skript "types"? (package.json, in S-01 protokolliert) → dann npm run types
npx vitest run                # grün
composer test                 # grün (Inertia-Props-Tests aus S-17–S-20 bleiben gültig)
```

Gibt es im Kit ein `lint`-Skript (ESLint/Prettier), ist auch `npm run lint` Pflicht und muss mit Exit-Code 0 enden. Jeder UI-Schritt endet mit einer kurzen Sichtprüfung durch den Agenten im Browser (`composer run dev`, http://127.0.0.1:8000) bzw. mit einem Screenshot im Protokoll, falls das Werkzeug das kann. Die verbindliche Sichtprüfung macht der Mensch an HP-5.

<a id="s-24"></a>
#### S-24 – UI-Fundament: Tokens, i18n, Layout, Basiskomponenten

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| F Oberfläche | MVP | 5 | nein |

**Ziel:** Design-Tokens, Übersetzungsfunktion, Location-Logik in TypeScript, Sidebar-Navigation und alle Basiskomponenten sind vorhanden. Vitest läuft.

**Voraussetzungen:** S-23, HP-4 frei.

**Eingaben und Referenzen:** [10.1](#k10-1)–[10.3](#k10-3), [8.4.1](#k8-4-1), E-09, E-44, E-50; A-030–A-036, A-038.

**Aufgaben:**
1. `npm install -D vitest` ([V] Q32). `vitest.config.ts` mit `test.include = ['resources/js/**/*.test.ts']` und `environment: 'node'` anlegen. Den Alias `@` übernehmen, wie ihn `vite.config.ts` bzw. `tsconfig.json` des Kits definiert.
2. `resources/js/lib/location.ts` schreiben (`segments`, `isPrefix`, `opKey`, `SEP`, identisch zu [8.4.1](#k8-4-1)) und `location.test.ts` mit denselben Fällen wie `LocationTest` (segments/isPrefix). Erst rot, dann grün.
3. `resources/js/lib/severity.ts` schreiben: Zuordnung Severity/Verdict → `{icon, labelKey, className}`, dazu `severity.test.ts`.
4. `resources/js/lib/change-filter.ts` schreiben: `filterChanges(changes, {severities, consumerId})` nach [10.4.6](#k10-4-6), dazu `change-filter.test.ts`.
5. `resources/js/i18n/de.ts` und `index.ts` anlegen, dazu `i18n.test.ts` (Platzhalter, fehlender Schlüssel).
6. Die Tokens in `resources/css/app.css` nach [10.2](#k10-2) ergänzen und Font-Imports entfernen (die Stelle im Kit-CSS bzw. in `app.blade.php` suchen).
7. `resources/js/types/contractlens.d.ts` anlegen.
8. Die Komponenten unter `resources/js/components/contractlens/` aus [6.1](#k6-1) anlegen: `SeverityBadge`, `VerdictBadge`, `VerdictBanner`, `EmptyState` (Props `title`, `description?`, `action?: {label, href}`), `StatusStepper`, `SkeletonList`, `CodeBlock` (Monospace, `<pre><code>`), `Dropzone`, `FilterChips`, `ConfirmDialog` (auf Kit-`Dialog`), `CopyButton` (`navigator.clipboard`), `WorkerHint` und `BreadcrumbsCl`. `UsageTree` und `ImpactTable` folgen in S-30/S-31.
9. Sidebar-Navigation im Kit-Layout: Einträge „Dashboard“, eigene APIs (Prop `sidebarApis` über `HandleInertiaRequests::share`, max. 20, nur `name` und `slug`) und „Einstellungen“.
10. Den Toast-Mechanismus prüfen: Gibt es im Kit einen Toaster (z. B. `sonner`)? Falls nein, eine eigene kleine Toast-Komponente mit `role="status"` ohne neue Abhängigkeit bauen.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `package.json`, `package-lock.json`, `vitest.config.ts` | Vitest |
| `resources/js/lib/{location,severity,change-filter}.ts` + `.test.ts` | reine TS-Logik |
| `resources/js/i18n/{de,index}.ts`, `i18n.test.ts` | Übersetzung |
| `resources/css/app.css` | Tokens |
| `resources/views/app.blade.php` | nur falls Font-Import dort |
| `resources/js/types/contractlens.d.ts` | Typen |
| `resources/js/components/contractlens/*.tsx` | Komponenten |
| Kit-Layout-/Sidebar-Dateien (Pfad laut S-01-Protokoll) | Navigation |
| `app/Http/Middleware/HandleInertiaRequests.php` | geteilte Props |

**Spezifikation:** [10.1](#k10-1)–[10.3](#k10-3). Ergänzung in `composer.json`/`package.json`: Skript `"test:js": "vitest run"` und der CI-Befehl `npx vitest run` (in [12.7](#k12-7) schon enthalten).

**Befehle:** die gemeinsamen Prüfbefehle, dazu `npx vitest run` → mindestens 4 Testdateien `passed`.

**Tests:**
- Vitest: `location.test.ts` (mindestens 8 Fälle), `severity.test.ts` (Icon **und** Label je Wert, nie nur Farbe), `change-filter.test.ts` (Schweregrad und Consumer kombiniert), `i18n.test.ts`
- PHP: neue Methode `DashboardTest::test_sidebar_apis_are_shared` (Prop `sidebarApis` enthält nur eigene APIs, max. 20)

**Abnahmekriterien:**
- [ ] Alle Vitest-Dateien sind grün
- [ ] `npm run build` ist grün
- [ ] Im Build gibt es keinen `fonts.googleapis`/`bunny.net`-Import (`Select-String -Path public\build\assets\*.css -Pattern 'fonts\.'` → keine Treffer)
- [ ] Die Sidebar zeigt APIs
- [ ] Die Dark-Mode-Umschaltung des Kits funktioniert weiter (Sichtprüfung)

**Verständnis-Notiz:** Die TS-Location-Logik ist bewusst ein Spiegel der PHP-Logik und mit denselben Fällen getestet. So können Client und Server beim Präfixvergleich nicht auseinanderlaufen. *Interviewfrage:* „Warum duplizieren Sie Logik im Frontend?“ Antwort: wegen der sofortigen Rückmeldung im Baum. Die Entscheidung über Impact und Urteil trifft trotzdem nur der Server.

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| Kit-Variablennamen weichen ab | Abweichung protokollieren und Namen anpassen ([1.6](#k1-6), Fall „gleicher Zweck“) |
| Vitest findet den Alias `@` nicht | `resolve.alias` in `vitest.config.ts` wie in `vite.config.ts` setzen |

**Commit / Protokoll:** Commit `S-24: feat(ui): Design-Tokens, i18n, Location-Logik, Basiskomponenten`.

---

<a id="s-25"></a>
#### S-25 – Landingpage und deutsche Auth-Texte

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| F Oberfläche | MVP | 9 | nein |

**Ziel:** Die Landingpage erklärt den Nutzen. Die Auth-Seiten des Kits sind deutsch beschriftet.

**Voraussetzungen:** S-24.

**Eingaben und Referenzen:** [10.4.1](#k10-4-1), 10.4.2; A-017, A-023.

**Aufgaben:**
1. `pages/welcome.tsx` nach [10.4.1](#k10-4-1) ersetzen. Die Closure-Route `/` übergibt `demoLoginEnabled`.
2. In allen Kit-Seiten unter `pages/auth/*` und `pages/settings/*` die sichtbaren Texte durch `t('auth.…')` bzw. `t('settings.…')` ersetzen; die Schlüssel kommen in `de.ts`. Logik und Feldnamen bleiben unverändert.
3. Prüfen, dass „angemeldet bleiben“ (`remember`) auf der Login-Seite vorhanden ist (FACT §7). Fehlt es, anhalten.
4. Einen Platzhalter `public/images/impact-matrix.png` anlegen (1×1-PNG; das echte Bild kommt in S-36).

**Dateien:**

| Pfad | Zweck |
|---|---|
| `resources/js/pages/welcome.tsx` | Landingpage |
| `resources/js/pages/auth/*.tsx`, `pages/settings/*.tsx` | Texte |
| `resources/js/i18n/de.ts` | Schlüssel |
| `routes/web.php` | Prop `demoLoginEnabled` |
| `public/images/impact-matrix.png` | Platzhalter |

**Spezifikation:**
- Seite nach [10.4.1](#k10-4-1) und [10.4.2](#k10-4-2).
- Schlüssel:
  - `pages.welcome.hero.title` = „Ein Feld ändert sich – wer bricht?“
  - `pages.welcome.hero.lead` = „ContractLens vergleicht OpenAPI-Versionen und zeigt, welche Consumer von brechenden Änderungen betroffen sind.“
  - `pages.welcome.cards.engine|impact|ci` mit je `title` und `text`
  - `pages.welcome.cta.register` = „Registrieren“
  - `pages.welcome.cta.demo` = „Demo ansehen“
- Die Card „Release-Gate für CI“ erscheint auch ohne O-02, aber mit dem Zusatz „optional“, solange O-02 nicht gebaut ist (`features.ci`).

**Befehle:** gemeinsame Prüfbefehle; `php artisan test --filter=Auth` (Kit-Auth-Tests bleiben grün).

**Tests:**
- Kit-Auth-Tests sind grün
- `DemoLoginTest` ist grün
- neu `WelcomePageTest::test_demo_login_flag_is_passed` (Inertia-Prop)

**Abnahmekriterien:**
- [ ] Die Landingpage hat eine `h1`, drei Feature-Cards und zwei Buttons
- [ ] Der Button „Demo ansehen“ ist nur mit Flag sichtbar
- [ ] Auf den Auth-Seiten ist kein englischer UI-Text mehr sichtbar (Sichtprüfung; Ausnahmen wie „E-Mail“ sind deutsch)

**Verständnis-Notiz:** Die Landingpage muss den Nutzen in 10 Sekunden erklären (FACT §7). Für die Bewerbung ist sie der erste Eindruck. *Interviewfrage:* „Wie würden Sie das Produkt in einem Satz erklären?“

**Fehlerbehandlung:** Bricht ein Kit-Test, weil er nach englischem Text sucht, wird der Test angepasst (Abweichung protokollieren). Die Logik bleibt unverändert.

**Commit / Protokoll:** Commit `S-25: feat(ui): Landingpage und deutsche Auth-Texte`.

---

<a id="s-26"></a>
#### S-26 – Dashboard und „API anlegen“ (UI)

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| F Oberfläche | MVP | 4 | nein |

**Ziel:** Dashboard und Anlegeformular nach [10.4.3](#k10-4-3).

**Voraussetzungen:** S-25.

**Eingaben und Referenzen:** [10.4.3](#k10-4-3); A-011, A-022, A-035.

**Aufgaben:**
1. `pages/dashboard.tsx` ersetzen.
2. `pages/apis/create.tsx` mit `useForm` von Inertia umsetzen.
3. Empty State und Kartenraster bauen.
4. Wayfinder-Routen nutzen (E-50; Import-Muster aus Q31, die tatsächlich generierten Dateien in `resources/js/routes`/`actions` prüfen).

**Dateien:** `resources/js/pages/dashboard.tsx`, `resources/js/pages/apis/create.tsx`, `resources/js/i18n/de.ts`.

**Spezifikation:**
- Props, Zustände und Komponenten nach [10.4.3](#k10-4-3).
- Der Zähler auf der Karte zeigt `latestComparison.breaking_count`, die Kopfzeile die Summe über alle Karten.
- Formularfelder `name` und `description`; Senden per `post(apis.store)` (Wayfinder).

**Befehle:** gemeinsame Prüfbefehle.

**Tests:** `DashboardTest` und `CreateApiTest` bleiben grün.

**Abnahmekriterien:**
- [ ] Ohne API erscheint der Empty State mit Button
- [ ] Mit der Demo erscheint eine Karte mit Badge „Blockieren“ (Icon + Text) und dem Zähler „3 offene Breaking Changes“
- [ ] Formularfehler stehen am Feld

**Verständnis-Notiz:** Das Dashboard beantwortet die Frage „Wo brennt es?“ (FACT §5 Punkt 6). *Interviewfrage:* „Was zeigt das Badge, und warum Icon plus Text?“

**Fehlerbehandlung:** Fehlt ein Wayfinder-Import, `php artisan wayfinder:generate` ausführen ([V] Q31).

**Commit / Protokoll:** Commit `S-26: feat(ui): Dashboard und API anlegen`.

---

<a id="s-27"></a>
#### S-27 – API-Detail mit Zeitleiste, Stepper und Polling

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| F Oberfläche | MVP | 4 | nein |

**Ziel:** Die Seite `apis/show` nach [10.4.4](#k10-4-4), inklusive Live-Status und Worker-Hinweis.

**Voraussetzungen:** S-26.

**Eingaben und Referenzen:** [10.4.4](#k10-4-4), Q5 (`usePoll`); A-019, A-021, A-026.

**Aufgaben:**
1. Tabs, Zeitleiste, `StatusStepper`, Consumer-Tabelle mit Inline-Formular „Consumer anlegen“, Karte zum letzten Vergleich und `WorkerHint` bauen.
2. Polling mit `usePoll(2000, () => ({ only: ['versions', 'latestComparison', 'pendingSince'] }), { autoStart: false })`, gestartet und gestoppt je nach Status ([V] Q5).
3. Breadcrumb „API-Name“.

**Dateien:** `resources/js/pages/apis/show.tsx`, `resources/js/i18n/de.ts`.

**Spezifikation:**
- Props, Stepper-Logik, Polling, Worker-Hinweis und Zustände nach [10.4.4](#k10-4-4).
- Polling-Intervall 2000 ms. Gestartet wird, wenn `versions.some(v => v.status === 'pending' || v.comparison?.status in ['pending','running'])`, sonst gestoppt.
- Der Worker-Hinweis berechnet `Date.now() - Date.parse(pendingSince) > 30_000` bei jedem Poll neu.
- Das Inline-Formular „Consumer anlegen“ hat die Felder `name` und `contact_note` und leitet nach `apis.consumers.edit` weiter.

**Befehle:** gemeinsame Prüfbefehle. Manuell: Worker **gestoppt** lassen, v2 hochladen (per Tinker/Seeder-Probe), nach 30 s erscheint der Hinweis; Worker starten, der Status springt ohne Reload auf „geparst“/„verglichen“.

**Tests:** `ApiShowTest` bleibt grün. Die manuelle Probe wird mit Uhrzeit protokolliert.

**Abnahmekriterien:**
- [ ] Der Stepper zeigt drei Stufen mit Text
- [ ] Das Polling endet bei Status `done`/`failed` (Netzwerk-Tab: keine weiteren Anfragen)
- [ ] Der Worker-Hinweis erscheint nach 30 s
- [ ] Eine fehlgeschlagene Version zeigt `error_message`

**Verständnis-Notiz:** Polling ist hier einfacher als WebSockets und reicht völlig. Die Analyse dauert Sekunden, nicht Minuten (FACT §5: „live per Polling“). *Interviewfrage:* „Warum kein Laravel Reverb/WebSocket?“

**Fehlerbehandlung:** Weicht die `usePoll`-Signatur ab, die Inertia-v3-Doku „Polling“ erneut prüfen (Q5) und die Abweichung protokollieren.

**Commit / Protokoll:** Commit `S-27: feat(ui): API-Detail mit Zeitleiste, Stepper und Polling`.

---

<a id="s-28"></a>
#### S-28 – Upload-Seite

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| F Oberfläche | MVP | 4 | nein |

**Ziel:** Dateien per Drag & Drop oder Auswahl hochladen bzw. Text einfügen, mit verständlichen Inline-Fehlern.

**Voraussetzungen:** S-27.

**Eingaben und Referenzen:** [10.4.5](#k10-4-5), [9.2](#k9-2); A-001, A-002, A-004, A-034.

**Aufgaben:**
1. `pages/versions/create.tsx` mit `Dropzone`, Text-Umschalter, Label-Feld und Fehlerliste bauen.
2. `VersionController@create` liefert `limits` und `suggestedLabel`.
3. `forceFormData` beim Datei-Upload (**[NV]**, Prüfschritt laut [10.4.5](#k10-4-5)).

**Dateien:** `resources/js/pages/versions/create.tsx`, `app/Http/Controllers/VersionController.php`, `resources/js/i18n/de.ts`.

**Spezifikation:**
- Seite nach [10.4.5](#k10-4-5).
- Formularfelder: `label` (Vorbelegung `suggestedLabel`), `spec_file` (File oder null), `spec_text` (String oder leer). Der Umschalter-Zustand `mode` (`file|text`) wird **nicht** gesendet; im jeweils anderen Modus wird das Feld vor dem Senden geleert.
- Fehlerschlüssel vom Server: `label`, `spec_file`, `spec_text` und `spec` (Liste).
- Die Größenprüfung im Client nutzt `limits.maxKb * 1024`.

**Befehle:** gemeinsame Prüfbefehle. Manuell: `broken.yaml` hochladen → „Zeile 4: YAML-Syntaxfehler.“; `swagger2.yaml` → Text V01; Demo-v1 → Redirect plus Toast.

**Tests:**
- `UploadVersionTest` bleibt grün
- neu `UploadVersionTest::test_create_page_props` (`suggestedLabel = 'v1'` bei 0 Versionen)

**Abnahmekriterien:**
- [ ] Datei per Tastatur auswählbar
- [ ] Drag & Drop funktioniert
- [ ] Die Fehlerliste wird vorgelesen (`aria-live`)
- [ ] Dateien über 2 MB werden schon im Client abgefangen

**Verständnis-Notiz:** Die Clientprüfung ist Komfort, die Serverprüfung ist Sicherheit. *Interviewfrage:* „Reicht die Größenprüfung im Browser?“ Antwort: Nein. Clientseitige Prüfungen lassen sich umgehen.

**Fehlerbehandlung:** Kommt die Datei nicht an, prüfen, ob `forceFormData` gesetzt ist bzw. ob Inertia Dateien automatisch erkennt.

**Commit / Protokoll:** Commit `S-28: feat(ui): Upload-Seite mit Dropzone und Inline-Fehlern`.

---

<a id="s-29"></a>
#### S-29 – Diff-Ansicht

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| F Oberfläche | MVP | 5 | nein |

**Ziel:** Die Seite `comparisons/show` nach [10.4.6](#k10-4-6).

**Voraussetzungen:** S-28.

**Eingaben und Referenzen:** [10.4.6](#k10-4-6), E-42; A-016, A-031.

**Aufgaben:**
1. `VerdictBanner`, Filterleiste (Chips + Consumer-Select, Zustand in der URL), Akkordeon je Schweregrad, Detail mit Regelsatz, Vorher/Nachher und betroffenen Consumern bauen.
2. Polling bei `pending`/`running`.
3. Breadcrumb „API › v2 › Vergleich“.
4. Jeder Eintrag erhält ein Anker-`id`.

**Dateien:** `resources/js/pages/comparisons/show.tsx`, `resources/js/i18n/de.ts` (inklusive `rules.R01…R12.title/sentence`).

**Spezifikation:**
- Seite nach [10.4.6](#k10-4-6).
- URL-Parameter: `severity` (kommagetrennt aus `breaking,potential,compatible`; Standard: alle) und `consumer` (ID oder fehlend = alle). Sie werden mit `router.get(url, params, { preserveState: true, replace: true, only: [] })` aktualisiert. Ist das mit Inertia 3 nicht möglich, wird nur `history.replaceState` genutzt (**[NV]**).
- Regelsätze `rules.Rnn.sentence` = erster Satz der Definition in [8.6](#k8-6).
- Vorher/Nachher mit `CodeBlock` und `JSON.stringify(x, null, 2)`; bei `null` erscheint „—“.

**Befehle:** gemeinsame Prüfbefehle. Manuell mit Demo-Daten: Banner-Text genau „Blockieren – 2 Breaking Changes betreffen 1 Consumer“; Filter „Mobile-App“ → 2 Einträge (R03, R08); Filter „Kompatibel“ allein → 1 Eintrag (R05).

**Tests:** `ComparisonPageTest` bleibt grün; Vitest `change-filter.test.ts` deckt die Filterlogik ab.

**Abnahmekriterien:**
- [ ] Die manuellen Filterproben stimmen
- [ ] Schweregrad überall als Icon + Text
- [ ] Die URL-Parameter stellen den Filter nach einem Reload wieder her

**Verständnis-Notiz:** Die Gruppierung nach Schweregrad mit Consumer-Filter macht aus der Liste eine Entscheidungsgrundlage (FACT §3). *Interviewfrage:* „Warum zeigen Sie Fingerprint-JSON statt eines Text-Diffs?“ (E-42).

**Fehlerbehandlung:** Bei großen Listen (> 500 Änderungen) ruckelt die Seite. Dann ist das Akkordeon standardmäßig zugeklappt. Eine Virtualisierung braucht eine neue Abhängigkeit und damit eine Freigabe.

**Commit / Protokoll:** Commit `S-29: feat(ui): Diff-Ansicht mit Urteil und Filtern`.

---

<a id="s-30"></a>
#### S-30 – Consumer bearbeiten (Baum)

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| F Oberfläche | MVP | 6 | nein |

**Ziel:** Barrierefreie Baumauswahl der Nutzung nach [10.4.7](#k10-4-7), mit Suche und Taste `/`.

**Voraussetzungen:** S-29.

**Eingaben und Referenzen:** [10.4.7](#k10-4-7), [9.6](#k9-6), Q35, E-40; A-013, A-039.

**Aufgaben:**
1. `UsageTree` mit Rollen, Tastatur, Nachladen, Auswahllogik und Suche bauen.
2. `pages/consumers/edit.tsx` mit Formular, Löschen-Dialog und Empty State.
3. `resources/js/lib/tree-selection.ts` (reine Funktionen `toggle`, `stateOf`) plus `tree-selection.test.ts`.
4. Performance-Probe (U-06): Eine synthetische Spec mit 2 000 Operationen erzeugt ein kleines PHP-Skript in `tests/Fixtures/generated/` (gitignored). Upload, dann die Zeit für das erste Rendern des Baums messen und protokollieren.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `resources/js/components/contractlens/usage-tree.tsx` | Baum |
| `resources/js/pages/consumers/edit.tsx` | Seite |
| `resources/js/lib/tree-selection.ts` + `.test.ts` | Auswahllogik |
| `resources/js/i18n/de.ts` | Texte |
| `.gitignore` | `tests/Fixtures/generated/` |

**Spezifikation:**
- Komponente und Verhalten nach [10.4.7](#k10-4-7).
- `tree-selection.ts`:
  - `toggle(selected: string[], location: string): string[]`: hinzufügen und überdeckte entfernen bzw. entfernen
  - `stateOf(selected: string[], location: string): 'checked' | 'mixed' | 'unchecked'`
  - `isLockedByAncestor(selected, location): boolean`
- Das Nachladen läuft per `fetch` mit Wayfinder-URL von `apis.tree` und `Accept: application/json`. Gecacht wird in einer `Map<string, TreeNode[]>` je Elternknoten.
- Die Such-Eingabe hat `aria-label` = `t('pages.consumer.search')` und die Tastenkombination `/`; ein `keydown`-Listener auf `document` ignoriert Ereignisse aus `input`/`textarea`.

**Befehle:** gemeinsame Prüfbefehle. Manuell: mit Tastatur allein (ohne Maus) `GET /orders/{orderId} › Responses › 200 › items › [] › price` anhaken und speichern; `/` fokussiert die Suche; Suche „price“ findet das Feld.

**Tests:**
- Vitest `tree-selection.test.ts`: Anhaken eines Elternknotens entfernt Kinder-Präfixe; `stateOf` liefert `mixed`
- `ConsumerTest` bleibt grün

**Abnahmekriterien:**
- [ ] Die Tastaturprobe ist bestanden
- [ ] Die ARIA-Attribute sind vorhanden (Prüfung über das Accessibility-Tree-Werkzeug des Browsers oder in S-33 mit axe)
- [ ] Die Performance-Probe ist protokolliert (Zielwert: erste Ebene < 1 s)

**Verständnis-Notiz:** Der Baum ist eine der zwei anspruchsvollen UI-Komponenten (FACT Ü5). Das APG-Muster gibt Tastatur und Rollen vor. *Interviewfrage:* „Wie macht man einen Baum barrierefrei?“ Antwort: Rollen `tree`/`treeitem`/`group`, roving tabindex, Pfeiltasten nach APG, `aria-checked` für die Mehrfachauswahl.

**Fehlerbehandlung / Rückfall:** Ist der Baum nach drei Versuchen nicht stabil, schlägt der Agent an HP-5 die Ersatzlösung „Präfix-Textliste“ vor (FACT §15, [10.4.7](#k10-4-7)). Gebaut wird sie erst nach Freigabe.

**Commit / Protokoll:** Commit `S-30: feat(ui): Consumer-Baum mit Tastatur und Suche`.

---

<a id="s-31"></a>
#### S-31 – Impact-Matrix

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| F Oberfläche | MVP | 6 | nein |

**Ziel:** Die Seite `comparisons/impact` nach [10.4.8](#k10-4-8), inklusive Listenansicht auf schmalen Bildschirmen.

**Voraussetzungen:** S-30.

**Eingaben und Referenzen:** [10.4.8](#k10-4-8), E-41; A-015, A-037, A-039.

**Aufgaben:**
1. `ImpactTable` (Tabelle, Legende, Zellen-Links, Tooltip) und die Listenansicht bauen.
2. Umschalter „nur betroffene“/„alle“.
3. Breadcrumb „API › v2 › Impact“.

**Dateien:** `resources/js/components/contractlens/impact-table.tsx`, `resources/js/pages/comparisons/impact.tsx`, `resources/js/i18n/de.ts`.

**Spezifikation:**
- Seite nach [10.4.8](#k10-4-8) und E-41.
- Zellenlink: `<URL von apis.comparisons.show>?consumer=<consumerId>#change-<id>`, also Query vor Hash. Diese Form gilt auch für die Links in [10.4.8](#k10-4-8).
- `<caption>` = „Betroffene Consumer je Änderung (v1 → v2)“.
- Die Tabelle hat `className="hidden md:table"`, die Liste `md:hidden`.

**Befehle:** gemeinsame Prüfbefehle. Manuell mit Demo:
- Spalte Mobile-App: „betroffen“ bei `…items[].price` und `…param.header.x-tenant`
- Spalte Web-Shop: „betroffen“ bei `…response.200[].status` und `…param.query.limit`
- bei 375 px Breite die Listenansicht

**Tests:** `ComparisonPageTest::test_impact_props_matrix` bleibt grün.

**Abnahmekriterien:**
- [ ] Die Matrix entspricht [12.5](#k12-5)
- [ ] `<table>`, `<caption>` und `<th scope>` vorhanden
- [ ] Unter 768 px ist die Liste sichtbar und die Tabelle verborgen

**Verständnis-Notiz:** Das ist der Live-Demo-Moment (FACT §17: „Impact-Matrix nach Upload von v2“). *Interviewfrage:* „Wie liest man die Matrix?“

**Fehlerbehandlung:** Sind die Zellen bei vielen Consumern zu schmal, scrollt die Tabelle horizontal in einem fokussierbaren Container mit `role="region"`.

**Commit / Protokoll:** Commit `S-31: feat(ui): Impact-Matrix mit responsiver Listenansicht`.

---

<a id="s-32"></a>
#### S-32 – Einstellungen: Export und Löschdialog

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| F Oberfläche | MVP | 9 | **ja, HP-5** |

**Ziel:** Export-Button und ergänzter Löschtext in den Einstellungen. Danach sieht sich der Mensch die gesamte Oberfläche an.

**Voraussetzungen:** S-31.

**Eingaben und Referenzen:** [10.4.9](#k10-4-9); A-024.

**Aufgaben:**
1. In `pages/settings/profile.tsx` den Link „Daten exportieren (JSON)“ ergänzen und den Löschtext erweitern.
2. HP-5-Bericht mit der Checkliste [10.1](#k10-1) (UI-1 bis UI-14) schreiben, je Punkt „erfüllt“ oder „offen“ plus Ort.
3. **F-08:** Frage an dich, welche optionalen Schritte gebaut werden. Als Multiple Choice mit Mehrfachauswahl O-01 bis O-07, Empfehlung aus [4.2](#k4-2).

**Dateien:** `resources/js/pages/settings/profile.tsx`, `resources/js/i18n/de.ts`.

**Spezifikation:**
- Nach [10.4.9](#k10-4-9).
- Der Export ist ein normaler Link (`<a href download>`), kein Inertia-Visit, damit der Browser die Datei speichert.
- Der Löschtext steht unter dem Schlüssel `settings.delete.warning_contractlens`.

**Befehle:** gemeinsame Prüfbefehle. Manuell: Der Export lädt eine JSON-Datei herunter; der Löschdialog zeigt den ergänzten Text.

**Tests:** `AccountExportTest` und `AccountDeletionTest` bleiben grün.

**Abnahmekriterien:**
- [ ] Export- und Löschdialog funktionieren
- [ ] **HP-5:** Du gehst alle Seiten durch (Checkliste [10.1](#k10-1)) und beantwortest F-08

**Verständnis-Notiz:** Export und Löschung sind Datenschutzgrundlagen (FACT Ü2). Im Interview zeigen sie, dass du die DSGVO-Rechte Auskunft/Portabilität und Löschung technisch mitdenkst, ohne Rechtsberatung zu behaupten. *Interviewfrage:* „Welche DSGVO-Aspekte haben Sie berücksichtigt?“

**Fehlerbehandlung:** keine Besonderheiten.

**Commit / Protokoll:** Commit `S-32: feat(ui): Einstellungen mit Export`, danach der HP-5-Bericht.

---

### Etappe H – Qualität (Tag 8–9)

Etappe G (optionale Schritte) steht in [14](#k14). Sie wird zwischen S-32 und S-33 ausgeführt, soweit an HP-5 freigegeben.

<a id="s-33"></a>
#### S-33 – Playwright, E2E-Hauptablauf und axe

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| H Qualität | MVP | 8 | nein |

**Ziel:** `e2e/main-flow.spec.ts` und `e2e/a11y.spec.ts` laufen nach [12.6](#k12-6).

**Voraussetzungen:** S-32 und alle freigegebenen O-Schritte; F-11 beantwortet (Standard: A, nur CI).

**Eingaben und Referenzen:** [12.6](#k12-6), W-10, U-03, Q20, Q21; A-032, A-039, A-074, A-076, DoD-5, DoD-7.

**Aufgaben:**
1. `npm init playwright@latest` ausführen ([V] Q20). Antworten: TypeScript; Ordner `e2e`; GitHub-Actions-Workflow **nein** (eigener Job in S-34); Browser installieren: ja, nur wenn F-11 = B/C, sonst nein.
2. Die generierte Beispieldatei löschen.
3. `npm install -D @axe-core/playwright` ([V] Q21).
4. `playwright.config.ts` nach [12.6](#k12-6) schreiben, `e2e/global-setup.ts` anlegen und `.env.e2e.example` anlegen. `.env.e2e` lokal aus dem Beispiel erzeugen, mit `DB_PASSWORD` aus `.env`; den `APP_KEY` erzeugt `php artisan key:generate --env=e2e` (**[NV]**, Prüfschritt: Danach ist `APP_KEY` in `.env.e2e` gesetzt, nicht in `.env`; das per `Select-String` prüfen).
5. Die beiden Spec-Dateien nach [12.6](#k12-6) schreiben. Selektoren über Rollen und Texte (`getByRole`, `getByText`) mit den deutschen Texten aus `de.ts`. **Keine** CSS-Klassen-Selektoren.
6. Lokal nur bei F-11 = B/C ausführen; sonst den Lauf in S-34 über CI prüfen.

**Dateien:**

| Pfad | Zweck |
|---|---|
| `package.json`, `package-lock.json` | Abhängigkeiten |
| `playwright.config.ts` | Konfiguration |
| `e2e/main-flow.spec.ts`, `e2e/a11y.spec.ts`, `e2e/global-setup.ts` | Tests |
| `.env.e2e.example` | Beispielumgebung |
| `.gitignore` | Playwright-Ordner, falls nicht schon in S-04 |

**Spezifikation:**
- Ablauf, Konfiguration und `.env.e2e.example` nach [12.6](#k12-6).
- `main-flow.spec.ts` ist ein einziger `test()` mit `test.step()` je Punkt 1–11, damit der Bericht lesbar bleibt.
- Die Konsole wird mit `page.on('console', m => m.type() === 'error' && errors.push(m.text()))` beobachtet, Fremdanfragen mit `page.on('request', r => new URL(r.url()).hostname !== '127.0.0.1' && foreign.push(r.url()))`.
- Dateien werden über `page.setInputFiles(<label-Locator>, <Pfad>)` hochgeladen. Die Pfade sind relativ zum Projekt (`database/seeders/demo/…`).

**Befehle** (lokal nur bei F-11 = B/C):

```powershell
npx playwright install chromium          # lokal ohne --with-deps (Windows); CI nutzt --with-deps
npx playwright test --project=chromium
```

Erwartet: `2 passed`. Bei F-11 = A: Die Lauffähigkeit wird in S-34 im CI-Job geprüft.

**Tests:** die beiden Spec-Dateien.

**Abnahmekriterien:**
- [ ] Der E2E-Hauptablauf deckt alle 11 Punkte aus [12.6](#k12-6) ab
- [ ] axe meldet 0 Verstöße `serious/critical`
- [ ] Die Listen für Konsolenfehler und fremde Hosts sind leer
- [ ] Die Tests nutzen keine festen Wartezeiten (`waitForTimeout` verboten), sondern Web-First-Assertions

**Verständnis-Notiz:** Ein einziger E2E-Hauptablauf (FACT Ü3) prüft das Zusammenspiel. Die Details prüfen die schnelleren Tests darunter. *Interviewfrage:* „Wie vermeiden Sie flaky E2E-Tests?“ Antwort: deterministische Daten, Queue `sync`, rollenbasierte Selektoren, keine festen Wartezeiten.

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| `webServer.env` greift nicht ([NV]) | `command: 'php artisan serve --env=e2e …'` testen; laut Q30 lädt `--env` die Datei `.env.e2e` für den Artisan-Prozess. Ob der Server-Kindprozess sie erbt, mit einer Testseite prüfen (Datenbankname in `php artisan about`). |
| axe-Verstoß „color-contrast“ | die Tokens in [10.2](#k10-2) um eine Stufe anpassen |

**Commit / Protokoll:** Commit `S-33: test(e2e): Playwright-Hauptablauf und axe-Prüfung`.

---

<a id="s-34"></a>
#### S-34 – CI-Job `e2e`

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| H Qualität | MVP | 8 | nein |

**Ziel:** GitHub Actions führt nach den Unit- und Feature-Tests den E2E-Ablauf aus.

**Voraussetzungen:** S-33.

**Eingaben und Referenzen:** [12.7](#k12-7); A-074, A-077, DoD-7.

**Aufgaben:**
1. Den Job `e2e` in `.github/workflows/ci.yml` nach [12.7](#k12-7) ergänzen.
2. Die Version von `actions/upload-artifact` auf github.com/actions/upload-artifact prüfen und protokollieren.
3. Push, dann den CI-Lauf prüfen.

**Dateien:** `.github/workflows/ci.yml`.

**Spezifikation:**
- Job `e2e` nach [12.7](#k12-7), mit `needs: tests` und `runs-on: ubuntu-latest`. Der Service `mariadb:11.8` hat `MARIADB_DATABASE: contractlens_e2e`.
- Umgebung: `APP_ENV: e2e`, `DB_DATABASE: contractlens_e2e`, `DB_USERNAME`/`DB_PASSWORD` wie im Job `tests`, `CI: true`.
- Schritte in dieser Reihenfolge: checkout, setup-php 8.5, setup-node, `composer install`, `npm ci`, `npm run build`, APP_KEY erzeugen, `.env.e2e` kopieren, Playwright-Browser installieren, Tests, Artefakt bei `failure()`.

**Befehle:** `git push`; den Lauf prüft der Mensch oder `gh run watch`, falls `gh` vorhanden und angemeldet ist.

**Tests:** Die Jobs `tests` (8.4, 8.5) und `e2e` sind grün.

**Abnahmekriterien:**
- [ ] Alle drei Job-Läufe sind grün
- [ ] Bei einem absichtlichen Fehler (lokaler Branch, nicht gemergt) wird der Report als Artefakt hochgeladen. Die Probe ist optional und wird nur protokolliert, wenn sie gemacht wurde.

**Verständnis-Notiz:** Mit diesem Job ist DoD-7 erfüllt. *Interviewfrage:* „Was passiert in Ihrer CI-Pipeline?“

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| E2E läuft in CI, aber nicht lokal (W-10) | Das ist ein erwartbarer Zustand unter Windows 10; CI ist maßgeblich. |
| Port-Konflikt in CI | Port 8001 ist frei, sonst anpassen |

**Commit / Protokoll:** Commit `S-34: ci(e2e): Playwright-Job in GitHub Actions`.

---

<a id="s-35"></a>
#### S-35 – Manuelle Prüfungen

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| H Qualität | MVP | 9 | **ja, HP-7** |

**Ziel:** Die manuellen Prüfungen aus §13 sind durchgeführt und protokolliert.

**Voraussetzungen:** S-34.

**Eingaben und Referenzen:** FACT §13 „Manuell“; A-036, A-038, A-075, A-076.

**Aufgaben:** Der Agent bereitet die Checkliste in `PROGRESS.md` vor und startet die Demo (`php artisan migrate:fresh --seed`, `composer run dev`). **Du** prüfst und hakst ab:
1. Tastaturbedienung im Baum: Fokus sichtbar, Pfeiltasten, Leertaste, `/`.
2. Tastatur auf allen Seiten: Tab-Reihenfolge logisch, kein Fokusverlust in Dialogen (Escape schließt).
3. Dark Mode auf allen Seiten: lesbar, Schweregrade unterscheidbar.
4. Matrix bei 375 px (Browser-Entwicklerwerkzeuge): Listenansicht.
5. `prefers-reduced-motion` (Emulation in den Entwicklerwerkzeugen): keine Animation beim Aufklappen.
6. Browser-Konsole auf allen Seiten: keine Fehler.
7. Lokales Upload-Limit: Datei mit 2,1 MB → verständliche Meldung.

**Dateien:** `PROGRESS.md`.

**Spezifikation:**
- Checkliste in `PROGRESS.md` unter der Überschrift `## Manuelle Prüfung (S-35)` mit den 7 Punkten aus den Aufgaben.
- Je Punkt: `[ ]`/`[x]`, Datum, Befund, Seite.
- Ein Befund verweist auf den verursachenden Schritt (z. B. `→ S-30`).

**Befehle:** keine neuen.

**Tests:** manuell.

**Abnahmekriterien:**
- [ ] Alle 7 Punkte sind abgehakt oder als Befund mit Schritt-Bezug erfasst
- [ ] Befunde sind im Scope behoben, danach gilt **HP-7** frei

**Verständnis-Notiz:** Automatische Barrierefreiheitsprüfungen finden nur einen Teil der Probleme, das ist allgemein bekannt (INFERENCE). Deshalb gibt es diese manuelle Runde. *Interviewfrage:* „Was findet axe nicht?“ Antwort: zum Beispiel unlogische Fokusreihenfolge oder unverständliche Texte.

**Fehlerbehandlung:** Jeden Befund dem UI-Schritt zuordnen, aus dem er stammt, und dort im Scope beheben. Commit mit dem Präfix des ursprünglichen Schritts, z. B. `S-30: fix(ui): …`.

**Commit / Protokoll:** Commit `S-35: docs(progress): manuelle Prüfung abgeschlossen`, danach der HP-7-Bericht.

---

### Etappe I – Abschluss (Tag 10)

<a id="s-36"></a>
#### S-36 – README, ADR, Architekturdiagramm, Screenshots, Video-Skript

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| I Abschluss | MVP | 10 | nein |

**Ziel:** Die Dokumentation nach [15.4](#k15-4)–[15.8](#k15-8) ist vollständig.

**Voraussetzungen:** S-35.

**Eingaben und Referenzen:** [15](#k15); A-079, A-080, DoD-9.

**Aufgaben:**
1. `README.md` nach der Struktur in [15.4](#k15-4) schreiben.
2. `docs/rules.md` anlegen: die 12 Regeln mit je einem Satz, Schweregrad und Randfällen, abgeleitet aus [8.6](#k8-6). Das ist zugleich die Spezifikation aus Ü5 Tag 1, Punkt 4.
3. `docs/adr/0001-eigene-diff-engine.md` nach [15.6](#k15-6) anlegen.
4. `docs/architecture.md` mit dem Diagramm aus [15.5](#k15-5) anlegen.
5. Screenshots nach `docs/screenshots/` legen: Dashboard, Diff, Impact-Matrix, Test-Output der Regel-Suite. Sie entstehen per Playwright-Skript `e2e/screenshots.spec.ts` (nur manuell gestartet, nicht im CI). Das Bild `impact-matrix.png` nach `public/images/` kopieren (Landingpage).
6. `docs/video-script.md` nach [15.7](#k15-7) anlegen.

**Dateien:** `README.md`, `docs/rules.md`, `docs/adr/0001-eigene-diff-engine.md`, `docs/architecture.md`, `docs/video-script.md`, `docs/screenshots/*.png`, `public/images/impact-matrix.png`, `e2e/screenshots.spec.ts`.

**Spezifikation:**
- README nach [15.4](#k15-4), Diagramm nach [15.5](#k15-5), ADR nach [15.6](#k15-6), Video-Skript nach [15.7](#k15-7).
- `docs/rules.md` ist eine Tabelle mit den Spalten Code, Name, Schweregrad, Definition (ein Satz), Randfälle und Fixture-Ordner.
- Die Screenshots heißen `dashboard.png`, `diff.png`, `impact-matrix.png` und `rule-tests.png`, Fenster 1280 × 800, heller Modus.
- `e2e/screenshots.spec.ts` ist mit `test.skip(!!process.env.CI)` vom CI ausgeschlossen.

**Befehle:**

```powershell
npx playwright test e2e/screenshots.spec.ts --project=chromium   # nur lokal, wenn F-11 = B/C; sonst Screenshots manuell
composer test
```

**Tests:** keine neuen. Die bestehenden bleiben grün.

**Abnahmekriterien:**
- [ ] Die README-Checkliste [15.4](#k15-4) ist vollständig
- [ ] Das ADR folgt der Vorlage
- [ ] Vier Screenshots liegen vor
- [ ] Alle Links im README funktionieren (Sichtprüfung auf GitHub)

**Verständnis-Notiz:** Die Dokumentation ist Teil des Portfolios. Ein Reviewer liest zuerst das README (FACT §17). *Interviewfrage:* „Welche Grenzen hat Ihr Tool?“ Antwort aus der README-Sektion „Grenzen“.

**Fehlerbehandlung:** Kann der Agent keine Screenshots erstellen (F-11 = A), macht sie der Mensch. Der Schritt bleibt dann bis zum Eingang der Bilder `in_progress`.

**Commit / Protokoll:** Commit `S-36: docs: README, Regeln, ADR, Architektur, Screenshots, Video-Skript`.

---

<a id="s-37"></a>
#### S-37 – Gesamtabnahme und Release

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| I Abschluss | MVP | 10 | **ja, HP-8** |

**Ziel:** Alle DoD-Kriterien sind nachgewiesen; ein frischer Klon startet die Demo; Release-Tag `v0.1.0`.

**Voraussetzungen:** S-36.

**Eingaben und Referenzen:** [15.1](#k15-1)–[15.3](#k15-3), [2.4](#k2-4); DoD-1 bis DoD-9.

**Aufgaben:**
1. Frischstart-Probe in einem neuen Ordner `C:\dev\contractlens-verify` (Docker-Container weiterlaufen lassen):
   1. Klon von GitHub
   2. `.env` aus `.env.example` mit lokalen DB-Werten anlegen (Mensch trägt das Passwort ein oder kopiert `.env`)
   3. `composer setup`
   4. `php artisan migrate --seed`
   5. `php artisan serve` und `php artisan queue:work` in zwei Terminals
   6. Demo prüfen
2. Gesamtprüfung nach [15.1](#k15-1).
3. Checkliste DoD nach [15.2](#k15-2) mit Nachweisen.
4. HP-8-Bericht.
5. Nach Freigabe: `git tag v0.1.0` und `git push --tags`.
6. Den Probeordner löschen, nach Rückfrage.

**Dateien:** `PROGRESS.md`.

**Spezifikation:**
- Gesamtprüfung G-1 bis G-10 nach [15.1](#k15-1).
- DoD-Nachweise als Tabelle nach [15.2](#k15-2) in `PROGRESS.md`, je Zeile Datum und Befehl/Ort.
- Der Tag `v0.1.0` ist annotiert (`git tag -a v0.1.0 -m "ContractLens v0.1.0"`).

**Befehle:**

```powershell
git clone <Repo-URL> C:\dev\contractlens-verify
Set-Location C:\dev\contractlens-verify
Copy-Item ..\contractlens\.env .env      # enthält lokale Geheimnisse – nur lokal, nie committen
composer setup                            # [V] Q4 – install, key, migrate, npm install, npm run build
php artisan migrate --seed
php artisan serve --port=8002
```

Erwartet:
- `composer setup` → Exit-Code 0
- `migrate --seed` → ohne Fehler
- http://127.0.0.1:8002 → Landingpage; Login als neue Nutzerin und Demo-Login, sofern das Flag lokal gesetzt ist

Hinweis: `composer setup` erzeugt einen neuen `APP_KEY`. Weil `.env` kopiert wurde, wird dieser überschrieben. Das ist für die Probe unschädlich.

**Tests:** `composer test`, `npx vitest run`, CI grün (letzter Lauf auf `main`).

**Abnahmekriterien:**
- [ ] Jedes DoD-Kriterium hat einen Nachweis in [15.2](#k15-2)
- [ ] Die Frischstart-Probe ist erfolgreich
- [ ] Die Demo ist geprobt (Mensch, mit Stoppuhr, 3–5 min)
- [ ] **HP-8** frei, Tag `v0.1.0` gesetzt

**Verständnis-Notiz:** Der Frischstart beweist, dass das Projekt nicht nur auf deinem Rechner läuft. *Interviewfrage:* „Wie lange braucht ein neuer Entwickler bis zur laufenden Demo?“ Antwort: die gemessene Zeit aus dieser Probe.

**Fehlerbehandlung:** Scheitert die Frischstart-Probe, ist das ein Doku- oder Setup-Fehler. Ursache beheben, README anpassen, die Probe wiederholen.

**Commit / Protokoll:** Commit `S-37: docs(progress): Gesamtabnahme`, danach Tag `v0.1.0`.

---

<a id="k14"></a>
## 14. Optionale Schritte (Etappe G, Tag 7–8)

> **Lernteil:** *Was:* die „sinnvollen Zusatzfunktionen“ aus §6 und den Dark-Mode-Feinschliff aus §15. *Warum optional:* §15 nennt sie „streichbar“, und der Kern geht vor (Ü5). *Interviewfrage:* „Was haben Sie bewusst weggelassen und warum?“

**Bedingung für alle O-Schritte:** Sie sind an HP-5 ausdrücklich freigegeben (F-08). Abhängigkeiten: O-02 braucht O-01; O-06 braucht O-05 und HP-6; O-03, O-04, O-05 und O-07 sind unabhängig voneinander. Reihenfolge: O-01 → O-07, nicht freigegebene werden übersprungen (in `PROGRESS.md` als `skipped (nicht freigegeben)`).

<a id="o-01"></a>
#### O-01 – CI-Tokens verwalten

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| G Zusätze | Optional | 7 | nein |

**Ziel:** In den Einstellungen lassen sich CI-Tokens je API erzeugen (Klartext einmalig sichtbar), auflisten und widerrufen.

**Voraussetzungen:** S-32, Freigabe O-01.

**Eingaben und Referenzen:** [7.2.8](#k7-2), [9.1](#k9-1) (optional), [10.4.9](#k10-4-9), 11.11, E-38; A-059, A-091.

**Aufgaben:**
1. Migration `create_ci_tokens_table`, Model `CiToken` (`$hidden = ['token_hash']`) und `Api::ciTokens()` anlegen.
2. `CiTokenPolicy::delete(User, CiToken)` anlegen: Besitz über `$token->api->user_id`, sonst `denyAsNotFound`.
3. `StoreCiTokenRequest`: `api_id` gehört dem Nutzer (`Rule::exists('apis','id')->where('user_id', auth()->id())`).
4. `CiTokenController` implementieren:
   - `index`: Props `tokens` mit `{id, name, api: {name, slug}, created_at, last_used_at, revoked_at}` und `apis` mit `{id, name}`
   - `store`: `$plain = 'clt_'.Str::random(40)`; speichern mit `hash('sha256', $plain)`; `Inertia::flash('newToken', $plain)`; Redirect
   - `destroy`: setzt `revoked_at = now()`
5. Seite `settings/tokens.tsx` und der Navigationseintrag bauen.
6. `CiTokenTest` schreiben.

**Dateien:** Migration, `app/Models/CiToken.php`, `app/Models/Api.php`, `app/Policies/CiTokenPolicy.php`, `app/Http/Requests/StoreCiTokenRequest.php`, `app/Http/Controllers/Settings/CiTokenController.php`, `routes/settings.php`, `resources/js/pages/settings/tokens.tsx`, Kit-Settings-Navigation, `resources/js/i18n/de.ts`, `tests/Feature/Ci/CiTokenTest.php`.

**Spezifikation:** Der Klartext erscheint **nur** in der Flash-Antwort nach `store`, nie in Logs und nie in späteren Props.

**Befehle:**

```powershell
php artisan migrate
php artisan test --filter=CiTokenTest
npm run build
composer test
```

**Tests:**

| Test | Erwartung |
|---|---|
| `test_plaintext_is_shown_once_and_hash_stored` | Flash `newToken` beginnt mit `clt_`, DB enthält nur den Hash, ein zweiter GET liefert kein `newToken` |
| `test_foreign_api_id_is_rejected` | Validierungsfehler |
| `test_revoke_sets_revoked_at` | `revoked_at` gesetzt |
| `test_foreign_token_revoke_returns_404` | 404 |

**Abnahmekriterien:**
- [ ] `CiTokenTest` ist grün
- [ ] In der Tabelle `ci_tokens` stehen keine Klartexte (`SELECT token_hash` hat Länge 64)
- [ ] `ApiIsolationTest` ist um die Token-Routen erweitert und grün

**Verständnis-Notiz:** Einmal anzeigen, nur den Hash speichern: dasselbe Muster wie bei GitHub- und Cloud-Tokens. *Interviewfrage:* „Was passiert, wenn jemand den Token verliert?“ Antwort: widerrufen und einen neuen erzeugen; einen alten kann man nicht wiederherstellen.

**Fehlerbehandlung:** Das Flash ist im Client nicht sichtbar → `usePage().flash` prüfen (Q5) und das Teilen in `HandleInertiaRequests` prüfen.

**Commit / Protokoll:** Commit `O-01: feat(ci): CI-Tokens verwalten`.

---

<a id="o-02"></a>
#### O-02 – CI-Endpunkt `POST /api/ci/{api}/check`

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| G Zusätze | Optional | 7 | nein |

**Ziel:** Eine Pipeline schickt eine Spezifikation und erhält ein JSON-Urteil nach [9.4](#k9-4).

**Voraussetzungen:** O-01.

**Eingaben und Referenzen:** [6.3.5](#k6-3), [9.3](#k9-3), [9.4](#k9-4), E-36, E-37; A-090, DoD-6.

**Aufgaben:**
1. `routes/api.php` anlegen und in `bootstrap/app.php` registrieren (`withRouting(api: …)`, [9.3](#k9-3)). **Nicht** `install:api` ausführen.
2. Middleware `AuthenticateCiToken` anlegen:
   - Bearer-Token holen (`$request->bearerToken()`, **[NV]**, Prüfschritt: Laravel-13-Doku „Requests“)
   - Token suchen über `$api->ciTokens()->where('token_hash', hash('sha256', $t))->whereNull('revoked_at')->first()`
   - Fehlt er, 401 als JSON nach [9.3](#k9-3)
   - Gefunden: `last_used_at` aktualisieren (ohne `updated_at` zu berühren: `saveQuietly` oder `timestamps=false`)
3. Rate Limiter `ci` eintragen.
4. `CiCheckRequest` anlegen: Feld `spec` required, `file`, `max:2048`, `extensions:json,yaml,yml`. Fehler kommen als JSON 422 im Format [9.3](#k9-3). Dafür `failedValidation` überschreiben oder den Exception-Renderer für `api/*` in `bootstrap/app.php` nutzen.
5. `CiCheckService::check(Api $api, string $raw, SpecFormat $f): array`:
   - `SpecAnalysisService::analyze`
   - Basis = neueste `parsed`-Version, sonst 409
   - `DiffEngine`, `ImpactCalculator`, `VerdictCalculator`
   - Ergebnis nach [9.4](#k9-4)
   - `SpecLog::event('ci.check', ['api_id', 'duration_ms', 'change_count', 'verdict'])`
   - `SpecException` → 422 mit `issues`
6. `Api\CiCheckController` anlegen (invokable).
7. Das Schema als Datei `docs/schemas/ci-check-result.schema.json` ablegen.
8. `CiCheckTest` schreiben.
9. Den `curl`-Beispielaufruf im README unter „CI“ ergänzen (in S-36 übernommen).

**Spezifikation:**
- Routen, Fehlerformat und Antwortschema nach [9.3](#k9-3) und [9.4](#k9-4).
- Middleware-Reihenfolge `['throttle:ci', AuthenticateCiToken::class]`: Das Limit greift auch bei ungültigen Tokens.
- `counts.breaking_affecting` = `VerdictResult::breakingAffecting`. `affected_consumers[].name` steht nur in der CI-Antwort (für das Pipeline-Log). Diese Namen hat die Nutzerin selbst vergeben, sie gehören nicht in das Server-Log.
- `features.ci` wird `true` gesetzt (Landingpage, S-25).

**Dateien:** `routes/api.php`, `bootstrap/app.php`, `app/Http/Middleware/AuthenticateCiToken.php`, `app/Http/Requests/CiCheckRequest.php`, `app/Services/CiCheckService.php`, `app/Http/Controllers/Api/CiCheckController.php`, `app/Providers/AppServiceProvider.php`, `docs/schemas/ci-check-result.schema.json`, `tests/Feature/Ci/CiCheckTest.php`.

**Befehle:**

```powershell
php artisan route:list --path=api
php artisan test --filter=CiCheckTest
composer test
```

Manuell (bash/Git-Bash, Token aus O-01, Demo-API): den `curl`-Aufruf aus [9.3](#k9-3) mit `order-service-v2.yaml` gegen eine API mit nur v1 ausführen. Erwartet: `"verdict":"block"`.

**Tests:**

| Test | Erwartung |
|---|---|
| `test_valid_token_returns_verdict_json` | 200, alle Pflichtfelder aus [9.4](#k9-4), `verdict=block` für Demo-v2 gegen v1 |
| `test_missing_token_is_401`, `test_unknown_token_is_401`, `test_revoked_token_is_401`, `test_token_of_other_api_is_401` | 401, `error.code=invalid_token` |
| `test_no_base_version_is_409` | 409 |
| `test_invalid_spec_is_422_with_issues` | 422, `issues[0].line` gesetzt |
| `test_31st_request_is_429` | 429 |
| `test_nothing_is_persisted` | Anzahl `api_versions`/`comparisons` unverändert |
| `test_no_session_cookie` | Antwort ohne `Set-Cookie` für die Session |
| `test_last_used_at_is_updated` | gesetzt |

**Abnahmekriterien:**
- [ ] `CiCheckTest` ist grün
- [ ] Die `curl`-Demo ist protokolliert
- [ ] DoD-6 ist erfüllt

**Verständnis-Notiz:** Das Release-Gate als API (FACT §4) macht ContractLens in CI-Pipelines nutzbar. Die Pipeline entscheidet selbst über `jq`, ob sie bricht. *Interviewfrage:* „Warum antworten Sie bei ‚block‘ mit 200 statt 4xx?“ Antwort: Die Anfrage war erfolgreich, das Urteil ist Inhalt. HTTP-Fehlercodes sind für Fehler der Anfrage reserviert.

**Fehlerbehandlung:**

| Befund | Maßnahme |
|---|---|
| API-Fehler kommen als HTML | Prüfen, ob die Anfrage `Accept: application/json` trägt; der Renderer gilt laut Agentenbericht für `api/*` (Q2/Q7), sonst `shouldRenderJsonWhen` in `bootstrap/app.php` (**[NV]**) |

**Commit / Protokoll:** Commit `O-02: feat(ci): CI-Endpunkt mit Token und JSON-Urteil`.

---

<a id="o-03"></a>
#### O-03 – Changelog-Export (Markdown)

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| G Zusätze | Optional | 7 | nein |

**Ziel:** Ein Vergleich lässt sich als Markdown-Changelog herunterladen.

**Voraussetzungen:** S-32, Freigabe O-03.

**Eingaben und Referenzen:** [9.1](#k9-1) (optional); A-092.

**Aufgaben:**
1. `ChangelogRenderer::render(Comparison $c, VerdictResult $r): string` implementieren.
2. `ChangelogController` implementieren: Antwort mit `Content-Type: text/markdown; charset=UTF-8` und `Content-Disposition: attachment; filename="changelog-<base>-<target>.md"`.
3. Den Button auf der Diff-Seite ergänzen und `features.changelog` auf `true` setzen.
4. `ChangelogExportTest` schreiben.

**Spezifikation (Format):**

```markdown
# Changelog <API-Name>: <base> → <target>

**Urteil:** <Bannertext>  ·  Erstellt: <YYYY-MM-DD HH:MM> UTC

## Breaking (<n>)
- **<Regeltitel>** – `<display_location>`
  <Regelsatz>. Betroffen: <Consumer, kommagetrennt | „kein registrierter Consumer“>

## Potenziell breaking (<n>)
…
## Kompatibel (<n>)
…
## Akzeptiert (<n>)          # nur wenn > 0 (O-04)
- **<Regeltitel>** – `<display_location>` – Begründung: <accepted_reason>
```

Escaping: Backticks in `display_location` werden durch `'` ersetzt. Consumer-Namen und Begründungen werden mit `\` vor `` \ ` * _ [ ] # < > `` maskiert. Leere Abschnitte erscheinen mit „Keine.“.

**Dateien:** `app/Services/ChangelogRenderer.php`, `app/Http/Controllers/ChangelogController.php`, `routes/web.php`, `config/contractlens.php`, `resources/js/pages/comparisons/show.tsx`, `tests/Feature/Comparisons/ChangelogExportTest.php`, `tests/Unit/Services/ChangelogRendererTest.php`.

**Befehle:**

```powershell
php artisan test --filter="ChangelogExportTest|ChangelogRendererTest"
composer test
npm run build
```

**Tests:**

| Test | Erwartung |
|---|---|
| `ChangelogRendererTest::test_demo_changelog_matches_snapshot` | Ausgabe = `tests/Fixtures/changelog/demo.md`; der Agent erstellt die Snapshot-Datei, du prüfst sie |
| `test_escaping` | Name `Web*Shop` wird zu `Web\*Shop` |
| `ChangelogExportTest::test_download_headers` | Header wie oben |
| `test_foreign_comparison_404` | 404 |

**Abnahmekriterien:**
- [ ] Die Tests sind grün
- [ ] Das heruntergeladene Demo-Changelog ist in Markdown lesbar (Sichtprüfung)

**Verständnis-Notiz:** Das Changelog ist die Kommunikation an die betroffenen Teams (FACT §3 Mehrwert). *Interviewfrage:* „Warum Snapshot-Tests hier?“ Antwort: Ein Textformat lässt sich so am einfachsten exakt prüfen.

**Fehlerbehandlung:** Umlaute erscheinen falsch → Datei als UTF-8 ohne BOM ausliefern, Charset im Header prüfen.

**Commit / Protokoll:** Commit `O-03: feat(export): Markdown-Changelog`.

---

<a id="o-04"></a>
#### O-04 – Änderungen akzeptieren

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| G Zusätze | Optional | 7 | nein |

**Ziel:** Eine Änderung lässt sich mit Begründung als „akzeptiert (mit Consumer abgestimmt)“ markieren und wieder zurücknehmen. Danach wird das Urteil neu berechnet.

**Voraussetzungen:** S-32, Freigabe O-04.

**Eingaben und Referenzen:** [8.9](#k8-9), [8.10](#k8-10), [9.1](#k9-1) (optional), E-33; A-093.

**Aufgaben:**
1. `AcceptChangeRequest` anlegen.
2. `ChangeAcceptanceController` (`store`, `destroy`) implementieren. Beide setzen voraus, dass `comparison.status = done`, sonst 409 bzw. ein Validierungsfehler. Danach folgt `refresh`.
3. Diff-Seite:
   - Button „Akzeptieren“ öffnet einen Dialog mit Pflicht-Textfeld „Begründung“
   - Badge „Akzeptiert“ mit Begründung
   - Button „Zurücknehmen“
   - `features.accept` auf `true`
4. `AcceptChangeTest` schreiben.

**Spezifikation:**
- Logik nach [8.9](#k8-9) und [8.10](#k8-10).
- `store` setzt `accepted_at`/`accepted_reason` nur, wenn die Änderung noch offen ist. Ist sie schon akzeptiert, ist das ein Validierungsfehler `reason` → „bereits akzeptiert“.
- `destroy` auf eine offene Änderung bewirkt nichts und gibt 303 zurück.
- Die UI zeigt das Badge „Akzeptiert“ mit `accepted_reason` im Tooltip und als Text im aufgeklappten Eintrag.

**Dateien:** `app/Http/Requests/AcceptChangeRequest.php`, `app/Http/Controllers/ChangeAcceptanceController.php`, `routes/web.php`, `config/contractlens.php`, `resources/js/pages/comparisons/show.tsx`, `resources/js/i18n/de.ts`, `tests/Feature/Comparisons/AcceptChangeTest.php`.

**Befehle:**

```powershell
php artisan test --filter=AcceptChangeTest
composer test
npm run build
```

**Tests:**

| Test | Erwartung |
|---|---|
| `test_accepting_both_affecting_breaking_changes_turns_demo_from_block_to_review` | Demo: R03 und R08 akzeptieren → `review`, weil R07 offen bleibt |
| `test_accepting_all_open_breaking_and_potential_affecting_changes_gives_pass` | alle drei breaking-Änderungen und R11 akzeptieren → `pass` |
| `test_reason_required_min_3` | Validierungsfehler |
| `test_unaccept_restores_block` | `block` |
| `test_change_of_other_comparison_returns_404` | 404 |

**Abnahmekriterien:**
- [ ] Die Tests sind grün
- [ ] In der UI wechselt das Banner nach dem Akzeptieren ohne vollständigen Reload (Inertia-Redirect zurück)

**Verständnis-Notiz:** Nicht jeder Bruch ist ein Fehler. Mit dem Betroffenen abgestimmte Brüche sollen das Release nicht blockieren, müssen aber dokumentiert sein. *Interviewfrage:* „Warum gilt die Akzeptanz nur für einen Vergleich?“ (E-33).

**Fehlerbehandlung:** Das Urteil ändert sich nicht → prüfen, ob `refresh` aufgerufen wird und ob die Akzeptanz in `ChangeState` ankommt.

**Commit / Protokoll:** Commit `O-04: feat(comparisons): Änderungen akzeptieren mit Begründung`.

---

<a id="o-05"></a>
#### O-05 – KI-Migrationshinweis mit Fake-Generator (ohne externen Aufruf)

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| G Zusätze | Optional | 8 | nein |

**Ziel:** Je Consumer lässt sich auf Knopfdruck ein Migrationshinweis erzeugen. Standard ist der `FakeMigrationNoteGenerator` ohne Netzwerkzugriff (F-04). Es gibt Validierung, Cache, Limits, Fallback-Templates und Opt-in pro API.

**Voraussetzungen:** S-32, Freigabe O-05.

**Eingaben und Referenzen:** FACT §11, [7.2.9](#k7-2), [9.5](#k9-5), 11.18, E-45; A-063, A-094.

**Aufgaben:**
1. Migrationen `create_ai_notes_table` und `add_ai_opt_in_to_apis_table`, Model `AiNote`.
2. Domain `app/Domain/Ai/`:
   - Interface `MigrationNoteGenerator { public function generate(MigrationNoteInput $input): array; public function model(): string; }`. Die Rückgabe ist das rohe, noch nicht validierte Array.
   - `MigrationNoteInput` (readonly) mit `list<array{change_id:int, code:string, rule:string, location:string, before:?array, after:?array}> $changes`. **Keine** Consumer-Namen, keine Beschreibungen, keine Spec.
   - `MigrationNoteValidator::validate(array $note, list<int> $allowedIds): bool` nach [9.5](#k9-5).
   - `FallbackTemplates::forChange(array $change): string` mit einem deutschen Satz je Regelcode R01–R12, z. B. R08 → „Feld :location hat jetzt den Typ :after statt :before – Parsing anpassen.“
   - `FakeMigrationNoteGenerator` deterministisch: `summary` = „:n Änderungen betreffen diesen Consumer.“, `steps` = je Change `{change_id, action: FallbackTemplates, example: null}`; `model()` = `fake`.
3. `MigrationNoteService::request(Comparison $c, Consumer $consumer): AiNote|null`:
   1. `api.ai_opt_in` muss gesetzt sein, sonst `AuthorizationException` (403 mit Meldung)
   2. offene Änderungen wählen, die den Consumer treffen (ImpactMatrix), nach Sortierung höchstens 30 (`ai.max_changes`)
   3. `input_hash = sha256(json_encode(input, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE))`
   4. Cache-Treffer in `ai_notes` → zurückgeben
   5. sonst `GenerateMigrationNoteJob` dispatchen
4. `GenerateMigrationNoteJob`:
   1. `generate`, dann `validate`
   2. Ist das Ergebnis ungültig, **ein** weiterer Versuch
   3. Bleibt es ungültig: Fallback, also `content` aus `FallbackTemplates` mit `model = 'fallback-templates'` und UI-Hinweis „KI-Hinweis nicht verfügbar – Standardtexte“ (FACT §11)
   4. Speichern
   5. `SpecLog::event('ai.note', ['comparison_id', 'consumer_id', 'outcome'])`
5. Container-Bindung `MigrationNoteGenerator` → nach `config('contractlens.ai.driver')`: `fake` (Standard) bzw. `ollama` (erst O-06; vorher wirft der Wert `ollama` eine `\InvalidArgumentException`).
6. Route `apis.migration-notes.store` (throttle `ai-notes`) und Route `PATCH /apis/{api:slug}/ai-opt-in` (`apis.ai-opt-in`, `can:update,api`, Feld `ai_opt_in` boolean) anlegen.
7. UI:
   - Schalter „KI-Hinweise erlauben (Opt-in)“ mit Datenschutztext auf API-Detail
   - Button „Migrationshinweis“ je Consumer-Spalte der Impact-Matrix
   - Anzeige der Note in einem Panel mit Herkunft (`model`), Polling bis vorhanden
   - `features.aiNotes` auf `true`
8. Tests schreiben.

**Dateien:**
- Migrationen
- `app/Models/AiNote.php`, `app/Models/Api.php`
- `app/Domain/Ai/*.php` (6 Dateien)
- `app/Services/MigrationNoteService.php`
- `app/Jobs/GenerateMigrationNoteJob.php`
- `app/Http/Controllers/MigrationNoteController.php`, `ApiController.php` (Opt-in)
- `app/Providers/AppServiceProvider.php`
- `routes/web.php`
- `config/contractlens.php`
- `docs/schemas/migration-note.schema.json`
- `resources/js/pages/apis/show.tsx`, `comparisons/impact.tsx`, `i18n/de.ts`
- `tests/Feature/Ai/MigrationNoteTest.php`, `tests/Unit/Domain/Ai/{MigrationNoteValidatorTest,FallbackTemplatesTest}.php`

**Spezifikation:**
- Ausgabeschema [9.5](#k9-5); Datensparsamkeit 11.18; Limits E-45.
- Die Prop `notes` auf `comparisons/impact` ist `Record<consumerId, {content, model, created_at} | null>`.
- Der Datenschutztext zum Opt-in (`pages.api.ai_opt_in.help`) lautet: „Erlaubt, für Migrationshinweise nur die strukturierten Änderungen (Regel, Ort, vorher/nachher) zu verarbeiten. Standard ist ein lokaler Generator ohne Netzwerk.“
- Die Fallback-Templates nutzen `display_location` nicht; sie arbeiten mit `location`, weil die Eingabe keine Anzeigenamen enthält.

**Befehle:**

```powershell
php artisan migrate
php artisan test --filter="MigrationNote|FallbackTemplates"
composer test
npm run build
```

**Tests:**

| Test | Erwartung |
|---|---|
| `test_requires_opt_in` | 403 |
| `test_input_contains_only_structured_changes` | Der Generator-Spy erhält nur die 6 erlaubten Schlüssel je Change |
| `test_cache_hit_does_not_call_generator_again` | Der Spy wird 1× aufgerufen |
| `test_invalid_json_retries_once_then_falls_back` | Fake-Variante `InvalidOutputGenerator` (Testklasse) → 2 Aufrufe, `model = fallback-templates` |
| `test_unknown_change_id_is_invalid` | Validator → false |
| `test_max_30_changes` | Eingabe gekürzt auf 30 |
| `test_daily_limit_21st_request_is_429` | 429 |
| `test_no_http_request_with_fake_driver` | `Http::preventStrayRequests()` (**[NV]**, Laravel-HTTP-Client-Doku) und keine Exception |
| `FallbackTemplatesTest` | für jeden Code R01–R12 ein nicht leerer Satz |

**Abnahmekriterien:**
- [ ] Alle Tests sind grün
- [ ] Ohne Opt-in gibt es keinen Button (UI) bzw. 403 (API)
- [ ] Kein Netzwerkzugriff im Standardbetrieb

**Verständnis-Notiz:** Die KI ist bewusst nicht der Kern (FACT §4). Sie formuliert nur, was die deterministische Engine bereits berechnet hat. Das Ergebnis wird validiert, und ein Fallback hält die Funktion ohne KI nutzbar (FACT §11). *Interviewfrage:* „Wie verhindern Sie Halluzinationen?“ Antwort: strukturierte Ein- und Ausgabe, ein Validator prüft die IDs gegen die Eingabe, sonst greift der Fallback. Die Fakten kommen nie aus der KI.

**Fehlerbehandlung:** Bleibt der Job hängen → Worker prüfen; Timeout 60 s (`#[Timeout(60)]`).

**Commit / Protokoll:** Commit `O-05: feat(ai): Migrationshinweis mit Fake-Generator, Validierung und Fallback`.

---

<a id="o-06"></a>
#### O-06 – Ollama-Adapter (lokales Modell)

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| G Zusätze | Optional | 8 | **HP-6 vorher** |

**Ziel:** Ein lokales Ollama-Modell kann den Fake ersetzen, aktiviert per `.env`.

**Voraussetzungen:** O-05; HP-6 frei (Modellname F-09, Ollama installiert). **Kein** externer Anbieter, kein Firmenschlüssel (F-04).

**Eingaben und Referenzen:** Q27, [9.5](#k9-5); A-095.

**Aufgaben:**
1. `OllamaMigrationNoteGenerator` mit dem Laravel-HTTP-Client implementieren:

   ```
   POST {OLLAMA_BASE_URL}/api/chat
   { "model": OLLAMA_MODEL, "stream": false, "format": <Schema 9.5>,
     "messages": [ {"role":"system","content": SYSTEM_PROMPT},
                   {"role":"user","content": json_encode(input)} ] }
   ```

   - Antwort: `json_decode($response['message']['content'], true)` ([V] Q27)
   - Timeout aus der Konfiguration (60 s)
   - HTTP-Fehler → `RuntimeException`; der Job behandelt sie wie ungültige Ausgabe (Retry, dann Fallback)
2. `SYSTEM_PROMPT` (deutsch, als Konstante): „Du formulierst kurze Migrationshinweise für Entwickler. Nutze ausschließlich die gegebenen Änderungen. Erfinde keine Felder, Pfade oder IDs. Antworte nur mit JSON gemäß Schema. Jede change_id muss aus der Eingabe stammen.“
3. Bindung bei `CONTRACTLENS_AI_DRIVER=ollama`. Fehlt `OLLAMA_MODEL`, bricht der Boot mit einer klaren Meldung ab.
4. In `.env.example` `OLLAMA_BASE_URL=http://localhost:11434` und `OLLAMA_MODEL=` (leer) eintragen.

**Spezifikation:**
- Anfrage und Prompt wie in den Aufgaben 1 und 2.
- `model()` liefert `config('contractlens.ai.ollama.model')`.
- `generate()` gibt das dekodierte Array zurück; es wird nicht validiert, denn das übernimmt der Job.
- Kein Logging von Prompt oder Antwort.

**Dateien:** `app/Domain/Ai/OllamaMigrationNoteGenerator.php` (nutzt `Illuminate\Http\Client`; deshalb **nicht** unter `Domain/Spec`), `app/Providers/AppServiceProvider.php`, `.env.example`, `tests/Feature/Ai/OllamaMigrationNoteGeneratorTest.php`.

**Befehle:**

```powershell
php artisan test --filter=OllamaMigrationNoteGeneratorTest
# manuell nach HP-6, mit laufendem Ollama:
$env:CONTRACTLENS_AI_DRIVER='ollama'; php artisan config:clear
```

**Tests** (`Http::fake`, **[NV]** Laravel-HTTP-Client-Doku):

| Test | Erwartung |
|---|---|
| `test_valid_response_is_used` | gefälschte Antwort mit gültigem JSON in `message.content` → Note mit `model = <name>` |
| `test_invalid_content_falls_back` | Fallback |
| `test_http_500_falls_back` | Fallback |
| `test_request_body_contains_schema_and_no_extra_data` | `Http::assertSent`: `format` gesetzt, `stream=false`, die User-Nachricht enthält nur die Eingabe |

**Abnahmekriterien:**
- [ ] Die Tests sind grün
- [ ] Ein manueller Lauf mit dem lokalen Modell ist protokolliert: Ergebnis gültig oder Fallback, Laufzeit
- [ ] Der Standard bleibt `fake`

**Verständnis-Notiz:** Lokale Modelle verlassen den Rechner nicht und vermeiden damit Datenschutz- und Kostenfragen (FACT §11, Ü4). Sie laufen aber nicht auf Free-Web-Services. *Interviewfrage:* „Warum nicht direkt einen Cloud-Anbieter?“ Antwort: Opt-in, Datensparsamkeit und Kosten. Außerdem ist der Firmenschlüssel nicht für private Projekte freigegeben.

**Fehlerbehandlung:** Das Modell liefert kein gültiges JSON → den Fallback akzeptieren (das ist gewollt); den Modellwechsel entscheidest du.

**Commit / Protokoll:** Commit `O-06: feat(ai): optionaler Ollama-Adapter`.

---

<a id="o-07"></a>
#### O-07 – Dark-Mode-Feinschliff

| Etappe | Kategorie | Tag | Haltepunkt |
|---|---|---|---|
| G Zusätze | Optional | 8 | nein |

**Ziel:** Kontraste sind in beiden Modi geprüft und korrekt (FACT §8 „Kontraste in beiden Modi prüfen“).

**Voraussetzungen:** S-32, Freigabe O-07. S-33 muss danach den dunklen Modus mit prüfen.

**Eingaben und Referenzen:** [10.2](#k10-2); A-040.

**Aufgaben:**
1. `e2e/a11y.spec.ts` um einen zweiten Durchlauf erweitern: `page.emulateMedia({ colorScheme: 'dark' })` mit Appearance „System“ im Kit (**[NV]**, Prüfschritt: Das Kit liest `prefers-color-scheme`, wenn „System“ gewählt ist).
2. Kontrastverstöße über die Tokens beheben.
3. Prüfen, dass Code-Blöcke und die Matrixzellen in beiden Modi lesbar sind.

**Spezifikation:**
- Tokens nach [10.2](#k10-2).
- Zielkontrast für Text ≥ 4,5:1, für große Schrift und Icons ≥ 3:1 (WCAG AA; geprüft durch axe-Regel `color-contrast`).
- Werte werden nur in `.dark` geändert, nie in den Komponenten.

**Dateien:** `resources/css/app.css`, `e2e/a11y.spec.ts`.

**Befehle:** wie S-33 bzw. im CI-Job `e2e`.

**Tests:** `a11y.spec.ts` (hell + dunkel) mit 0 `serious/critical`.

**Abnahmekriterien:**
- [ ] axe ist in beiden Modi grün
- [ ] Die Sichtprüfung an HP-7 ist bestanden

**Verständnis-Notiz:** Die Entwickler-Zielgruppe nutzt oft den Dark Mode (FACT §8). *Interviewfrage:* „Wie prüfen Sie Kontraste?“

**Fehlerbehandlung:** keine Besonderheiten.

**Commit / Protokoll:** Commit `O-07: style(ui): Kontraste im Dark Mode geprüft`.

---

<a id="k15"></a>
## 15. Abschluss und Abnahme

> **Lernteil:** *Was:* Gesamtprüfung, DoD-Nachweise, Demo, Dokumentation und ehrliche Darstellung. *Warum:* Die Berichte in deinem Ordner warnen ausdrücklich vor unbelegten Behauptungen („Overclaiming“, FACT Ü1). Jede Aussage im README braucht deshalb einen Beleg. *Interviewfrage:* „Was haben Sie selbst gemacht, was die KI?“ Antwort nach [15.8](#k15-8).

<a id="k15-1"></a>
### 15.1 Gesamtprüfung (in [S-37](#s-37))

| Nr. | Prüfung | Befehl / Ort | Erwartung |
|---|---|---|---|
| G-1 | PHP-Tests, Stil, Analyse | `composer test` | grün |
| G-2 | Fixture-Suite strikt | `php artisan test --filter=DiffEngineFixtureTest` | `39 passed` |
| G-3 | TS-Unit | `npx vitest run` | grün |
| G-4 | CI | GitHub Actions, letzter Lauf auf `main` | `tests` (8.4, 8.5) und `e2e` grün |
| G-5 | Frischstart | [S-37](#s-37) Aufgabe 1 | Demo läuft |
| G-6 | Geheimnisse | `git log --all --name-only --format="" \| Select-String -Pattern '^\.env$\|\.env\.e2e$'` | keine Treffer |
| G-7 | Ausschlüsse | Suche nach `swagger: "2.0"`-Unterstützung, HAR, Webhooks, Teams im Code (`Select-String -Path app -Pattern 'har\|webhook\|team' -Recurse -CaseSensitive:$false`) | keine Funktion aus „Spätere Version“ (Treffer im Kit wie `--teams` gibt es nicht, weil die Option nicht gewählt wurde) |
| G-8 | Debug | README-Hinweis `APP_DEBUG=false` bei öffentlicher Demo | vorhanden |
| G-9 | Logs | `SpecLoggingTest` | grün |
| G-10 | Traceability | [17.4](#k17-4): jede MVP-/freigegebene Anforderung hat einen grünen Test oder einen abgehakten manuellen Nachweis | vollständig |

<a id="k15-2"></a>
### 15.2 Checkliste Definition of Done mit Nachweis

| DoD | Kriterium (FACT §16) | Nachweis (einzutragen in `PROGRESS.md`) |
|---|---|---|
| DoD-1 | Registrierung/Login, fremde APIs nicht abrufbar (Test) | Testlauf `ApiIsolationTest`, Kit-Auth-Tests: Datum, Ergebnis |
| DoD-2 | OpenAPI 3.0/3.1 JSON/YAML, verständliche Fehler | `SpecParserTest`, `SpecValidatorTest`, `UploadVersionTest`; E2E-Schritt 4 |
| DoD-3 | 12 Regeln mit grünen Fixture-Tests | G-2 |
| DoD-4 | Queue, Status im UI, Fehlschläge in UI und `failed_jobs` | `AnalyzeVersionJobTest`, HP-4-Probe (`php artisan queue:failed`) |
| DoD-5 | Impact-Matrix zeigt den betroffenen Consumer der Demo | E2E-Schritt 9, Screenshot |
| DoD-6 | CI-Endpunkt (falls nicht gestrichen) | `CiCheckTest`, `curl`-Protokoll, oder „gestrichen an HP-5“ |
| DoD-7 | Playwright-Hauptablauf und GitHub Actions grün | G-4 |
| DoD-8 | `composer setup` + `npm run build` + `migrate --seed` | G-5 |
| DoD-9 | README und Video 3–5 min | [15.4](#k15-4) abgehakt; Video-Datei (Mensch) |

<a id="k15-3"></a>
### 15.3 Demo-Ablauf (3–5 min, FACT §17)

| Zeit | Inhalt | Aktion |
|---|---|---|
| 0:00–0:30 | Problem: „Ein Feld ändert sich – wer bricht?“ | Landingpage |
| 0:30–1:30 | v1/v2 hochladen, Urteil „Blockieren“ | API „Order Service“ (frisch angelegt oder Demo), v2 hochladen, Stepper, Banner |
| 1:30–2:30 | Impact-Matrix: Breaking nur bei Mobile-App; der Web-Shop ist nur potenziell betroffen | Matrix, Zelle anklicken, Diff mit Consumer-Filter |
| 2:30–3:00 | CI-Aufruf per `curl` zeigt JSON (falls O-02) | Terminal |
| 3:00–4:00 | Architektur und Regel-Tests: Fixture-Suite, Kaskadenfilter, Urteilslogik | `docs/architecture.md`, Ausgabe `php artisan test --filter=DiffEngineFixtureTest` |
| 4:00–4:30 | Grenzen und nächster Schritt | README „Grenzen“ |

Live demonstrieren: die Impact-Matrix nach dem Upload von v2 (FACT §17). Plan B ist das Video (FACT Ü4).

<a id="k15-4"></a>
### 15.4 README-Struktur (Checkliste)

1. Titel, Ein-Satz-Beschreibung, CI-Badge, Screenshot der Impact-Matrix
2. Problem und Lösung (aus §2/§3, gekürzt)
3. Funktionen: MVP und die umgesetzten Zusätze, ehrlich markiert
4. Schnellstart (Windows/PowerShell): Voraussetzungen, `docker compose up -d --wait`, `.env`, `composer setup`, `php artisan migrate --seed`, `composer run dev` bzw. Server und Worker getrennt; Demo-Login-Flag
5. Regeln: Tabelle R01–R12 mit Schweregrad und einem Satz (aus `docs/rules.md`)
6. Urteilslogik und Impact (Kurzfassung von [8.7](#k8-7)/[8.8](#k8-8))
7. **Grenzen:**
   - nur interne `$ref`; kein Swagger 2.0 und keine OpenAPI 3.2
   - `oneOf`/`anyOf` werden als „unbekannt“ geführt
   - ignorierte Schlüsselwörter (E-22)
   - Hinzufügungen werden nicht gemeldet
   - Enum-Einengung im Request wird nicht erkannt (U-05)
   - nur JSON-Medientypen
   - Parameter-Schemas werden flach verglichen
   - Limits (2 MB, 200 000 Knoten, 20 000 Fingerprints)
8. Architektur (Diagramm [15.5](#k15-5), Link auf ADR)
9. Tests: Pyramide, Befehle, Anzahl Fixtures, Hinweis auf den roten Commit (TDD-Nachweis)
10. Sicherheit: Kurzliste aus [11](#k11), Hinweis `APP_DEBUG=false` bei öffentlicher Demo
11. CI-Nutzung mit `curl` (falls O-02)
12. KI-Hinweis (falls O-05): Fake-Standard, Opt-in, lokales Modell optional
13. Entstehung und KI-Unterstützung ([15.8](#k15-8))
14. Lizenz (deine Wahl, z. B. MIT; das entscheidest du)

<a id="k15-5"></a>
### 15.5 Architekturdiagramm (`docs/architecture.md`, Mermaid wird von GitHub gerendert)

```mermaid
flowchart LR
  B[Browser<br/>React + Inertia] -- Session + CSRF --> C[Controllers<br/>Form Requests · Policies]
  P[CI-Pipeline] -- Bearer Token --> A["POST /api/ci/:api/check"]
  C --> S[Services]
  A --> S
  S --> D[Domain/Spec<br/>Parser → Validator → Normalizer → DiffEngine → Impact → Verdict]
  S --> Q[(Queue: jobs)]
  Q --> J[Jobs<br/>AnalyzeVersion · CompareVersions · MigrationNote]
  J --> S
  S --> M[(MariaDB)]
  S --> F[(storage/app/private/specs)]
```

<a id="k15-6"></a>
### 15.6 ADR-Vorlage `docs/adr/0001-eigene-diff-engine.md`

```markdown
# ADR 0001: Eigene Diff-Engine statt Bibliothek

- Status: angenommen
- Datum: <YYYY-MM-DD>
- Kontext: ContractLens muss Breaking Changes zwischen zwei OpenAPI-Versionen erkennen und mit einem
  Nutzungsregister verknüpfen. Bestehende Werkzeuge (z. B. oasdiff, Go, Apache-2.0) liefern Änderungslisten,
  kennen aber keine Consumer.
- Entscheidung: Eine eigene, framework-freie PHP-Engine aus Normalizer (Fingerprints) und 12 Regelklassen.
- Alternativen:
  1. oasdiff als Binary aufrufen: großer Regelumfang, aber eine Laufzeitabhängigkeit außerhalb von PHP;
     die Ausgabe müsste auf Locations gemappt werden; geringe Eigenleistung.
  2. OpenAPI-PHP-Bibliothek zum Parsen: weniger eigener Code, aber eine schwergewichtige Abhängigkeit
     und kein Einfluss auf die Normalisierung.
- Konsequenzen:
  + vollständig mit Fixtures testbar, deterministisch, erklärbar
  + Locations passen direkt zum Nutzungsregister
  − kleinerer Regelumfang (12 Regeln); Sonderfälle (oneOf, externe $ref) bewusst ausgeschlossen
  − Wartung der Regeln liegt bei mir
- Belege: Fixture-Suite tests/Fixtures/specs (39 Fälle), Commit S-06 (rot) → S-13 (grün)
```

<a id="k15-7"></a>
### 15.7 Video-Skript (`docs/video-script.md`, 3–5 min)

1. **Intro (20 s):** „Ich bin … Dieses Projekt beantwortet: Wenn sich eine API ändert, wen trifft es?“
2. **Problem (20 s):** Diff-Listen sind lang; die meisten Änderungen betreffen niemanden.
3. **Demo (2 min):** dem Ablauf aus [15.3](#k15-3) folgen. Beim Banner laut lesen: „2 Breaking Changes betreffen 1 Consumer.“
4. **Technik (1 min):** Fingerprints (ein Beispiel `toLine` zeigen), 12 Regeln, Kaskadenfilter, Impact-Regel (Request trifft alle Aufrufer, Response nur Nutzer des Felds).
5. **Qualität (30 s):** Fixture-Suite, CI-Lauf, axe.
6. **Ehrlichkeit (20 s):** Grenzen; Rolle des KI-Assistenten ([15.8](#k15-8)).
7. **Abschluss (10 s):** Link zum Repo.

Aufnahme: lokale Demo mit frischem `migrate:fresh --seed`, Browserfenster auf 1280 × 800, Schriftgröße 125 %.

<a id="k15-8"></a>
### 15.8 Ehrliche Darstellung der KI-Unterstützung im Portfolio

- **Im README offen nennen:** „Umgesetzt mit Unterstützung eines KI-Codierassistenten nach einem selbst erstellten Build-Playbook (`docs/BUILD_PLAYBOOK.md`).“
- **Klar trennen, was du selbst verantwortest:**
  - Auswahl und Abgrenzung der Regeln
  - erwartete Ergebnisse aller Fixtures (HP-2)
  - Entscheidungen im Entscheidungsprotokoll
  - Prüfungen an den Haltepunkten
  - Demo und Doku
- **Nicht behaupten,** jede Zeile selbst geschrieben zu haben. Behaupte auch kein TDD ohne Beleg. Der Beleg ist der rote Commit S-06 und die Git-Historie (FACT Ü1: Warnung vor Overclaiming).
- **Interview-Vorbereitung:** Erkläre drei Stellen im Code frei: `Location::isPrefix`, `R08ResponseFieldTypeChanged` und `VerdictCalculator`. Begründe zwei Entscheidungen aus [4.1](#k4-1).
- **Commit-Trailer:** Fügt dein Werkzeug automatisch einen Co-Author-Trailer hinzu, bleibt er stehen. Er belegt die Zusammenarbeit transparent.

---

<a id="k16"></a>
## 16. Risiken und Gegenmaßnahmen

| Nr. | Risiko | Quelle | Wahrscheinlichkeit / Wirkung | Gegenmaßnahme | Schritt |
|---|---|---|---|---|---|
| R-1 | OpenAPI-Vielfalt (`allOf/oneOf/anyOf`, `nullable` 3.0 vs. Typlisten 3.1) | FACT §15 | hoch / mittel | `allOf` mergen, `oneOf`/`anyOf` als unbekannt, Typkanon [8.4.4](#k8-4-4), Normalizer-Fixtures | S-10 |
| R-2 | `$ref`-Zyklen und tiefe Schemas | FACT §15 | mittel / hoch | Stack-Zykluserkennung, Tiefenlimits | S-09, S-10 |
| R-3 | Umbenannte Pfadplatzhalter | FACT §15 | hoch / mittel | `{}`-Normalisierung, positionsbasierte Pfadparameter | S-09 |
| R-4 | Zeitfresser Schema-Sonderfälle an Tag 2–3 | FACT §15 | hoch / hoch | Kürzungsregel 8/12 an HP-3 (Ü5) | S-13, HP-3 |
| R-5 | Queue-Worker vergessen | FACT §14 Tag 4 | hoch / mittel | Worker-Hinweis nach 30 s; `composer run dev` startet `queue:listen` | S-27 |
| R-6 | UI-Detailarbeit frisst Zeit | FACT §14 Tag 5/9 | mittel / mittel | Checkliste [10.1](#k10-1), erst Liste, dann Details; „Checkliste abarbeiten, dann stoppen“ | S-29, HP-5 |
| R-7 | Baum-Performance bei großen Specs | FACT §14 Tag 6 | mittel / mittel | Nachladen per Endpunkt, Suche serverseitig, Messung U-06, Ersatzlösung Präfix-Textliste | S-20, S-30 |
| R-8 | Starter-Kit unter Windows / php.ini | FACT §14 Tag 1 | mittel / mittel | scoop-PHP statt Herd (W-9), Prüfung in S-00 | S-00, S-01 |
| R-9 | Deployment-Probleme | FACT §14 Tag 10 | – | entfällt (F-03 nur lokal); Video als Plan B | S-36 |
| R-10 | **Playwright auf Windows 10 nicht unterstützt** | Q20 (zusätzlich, belegt) | hoch / mittel | E2E verbindlich in CI (Ubuntu); lokal nur WSL oder Versuch (F-11) | S-33, S-34 |
| R-11 | **Vite+ (`vp`) im Kit, Verhalten unter Windows unbekannt** | Q4 (zusätzlich) | mittel / mittel | Build-Prüfung in S-01; Abweichungen melden (U-02) | S-01 |
| R-12 | **Inertia 3 statt 2** (neue API, weniger Beispiele) | Q3/Q5 (zusätzlich) | mittel / niedrig | Doku-Links je Schritt; `usePoll`/Flash verifiziert | S-24ff. |
| R-13 | **YAML-Schwachstelle (CVE-2026-45304)** in alten `symfony/yaml`-Versionen | Q17 (zusätzlich) | niedrig nach Fix / hoch | `^8.1`, eigene Knotenlimits | S-03, S-07 |
| R-14 | **OneDrive-Synchronisation** sperrt Dateien | INFERENCE (zusätzlich) | mittel / mittel | Projekt unter `C:\dev` (E-01) | S-01 |
| R-15 | Unterschiede PHP 8.4/8.5 | W-5 (zusätzlich) | niedrig / niedrig | CI-Matrix | S-04 |
| R-16 | Agent weicht vom Playbook ab oder ergänzt Funktionen | allgemein | mittel / hoch | Arbeitsregeln [1.2](#k1-2), Haltepunkte, G-7 | alle |
| R-17 | Testlauf löscht Entwicklungsdaten | allgemein | niedrig / hoch | E-52 | S-03 |
| R-18 | Starter-Kit-Struktur weicht von den Annahmen ab (Pfadnamen) | U-08 | mittel / niedrig | Protokoll in S-01, Regel [1.6](#k1-6) | S-01ff. |

---

<a id="k17"></a>
## 17. Anhang

<a id="k17-1"></a>
### 17.1 Glossar

| Begriff | Bedeutung im Projekt |
|---|---|
| API (Model `Api`) | eine Schnittstelle, die eine Nutzerin verwaltet. Nicht zu verwechseln mit der CI-REST-Route. |
| Version (`ApiVersion`) | eine hochgeladene Spezifikation einer API mit Label (z. B. `v2`) |
| Vergleich (`Comparison`) | Diff zwischen Basis- (alt) und Zielversion (neu) |
| Änderung (`Change`) | ein Regeltreffer mit Code (R01–R12), Schweregrad und Location. Domain-VO und Eloquent-Model heißen gleich ([6.4.1](#k6-4-1)). |
| Consumer | ein Nutzer der API (z. B. „Mobile-App“) |
| Nutzung / Usage (`ConsumerUsage`) | ein Location-Präfix, das ein Consumer verwendet |
| Location | kanonischer Schlüssel nach [8.4.1](#k8-4-1), z. B. `GET /orders/{} › response.200.items[].price` |
| Display-Location | Location mit Originalnamen (`{orderId}`) zur Anzeige |
| opKey | erstes Segment einer Location: `METHODE /normalisierter/pfad` |
| Fingerprint | normalisierter Eintrag einer Spezifikation an einer Location ([8.4.2](#k8-4-2)) |
| Normalisierung | Umwandlung einer Spezifikation in Fingerprints (`$ref`, `allOf`, Platzhalter) |
| Regel (Rule) | Klasse, die aus alten und neuen Fingerprints Änderungen ableitet |
| Schweregrad (Severity) | `breaking`, `potential` (potenziell breaking), `compatible` (kompatibel) |
| Urteil (Verdict) | `pass` (freigeben), `review` (prüfen), `block` (blockieren) |
| Impact / Impact-Matrix | welche Änderung welchen Consumer trifft ([8.8](#k8-8)) |
| Kaskadenfilter | entfernt Folgeänderungen unterhalb einer Ursache ([8.6.0](#k8-6-0)) |
| Offen / akzeptiert | Eine Änderung ohne bzw. mit `accepted_at` |
| Fixture | Testdateien `old`/`new`/`expected.json` |
| Strikter Modus | Fixture-Test ohne `incomplete`-Ausnahmen (ab S-13) |
| HP | Haltepunkt, an dem der Mensch freigibt ([1.3](#k1-3)) |
| Platzhalterseite | minimale TSX-Seite, damit Inertia-Tests vor der UI laufen |
| Wayfinder | Laravel-Werkzeug, das typsichere TS-Funktionen für Routen erzeugt (Q31) |
| Fortify | Laravel-Backend für Auth-Abläufe, vom Kit genutzt (Q3) |
| Inertia | Brücke zwischen Laravel-Controllern und React-Seiten ohne eigene REST-API (Q5) |
| CI-Token | Bearer-Token je API für den CI-Endpunkt (O-01/O-02), gespeichert als sha256 |
| MigrationNoteGenerator | Interface für KI-Migrationshinweise. Standard ist der Fake ohne Netzwerk (O-05). |
| `[V]` / `[NV]` | verifiziert / nicht verifiziert ([0.1](#k0-1)) |

<a id="k17-2"></a>
### 17.2 Namenskonventionen (Kurzfassung, maßgeblich ist [6.4.1](#k6-4-1))

- **Tabellen** snake_case im Plural, **Models** im Singular, **Enums** string-backed mit kleinen Werten.
- **Regelklassen** `R<nn><Name>`; `id()` in snake_case, `code()` = `R<nn>`.
- **Routen** `apis.<ressource>.<aktion>`; **Seiten** `<bereich>/<seite>` in Kleinbuchstaben.
- **Tests:** Klassen `<Gegenstand>Test`, Methoden `test_<verhalten_in_snake_case>`.
- **Fixtures:** `r<nn>_<rule_id>/<buchstabe>_<kurzname>/`.
- **Commits:** `S-nn:` bzw. `O-nn:` + Conventional-Commit-Typ.
- **`.env`-Schlüssel:** `CONTRACTLENS_*` für eigene, `OLLAMA_*` für den Adapter.

<a id="k17-3"></a>
### 17.3 Befehlsübersicht mit Quellenstatus

| Befehl | Zweck | Status |
|---|---|---|
| `composer global require laravel/installer` | Installer | [V] Q2 |
| `laravel new contractlens --react --phpunit --npm --no-boost` | Projekt | [V] Q2 (Optionen aus dem Quelltext; Prüfschritt `--help`) |
| `composer global config bin-dir --absolute` | Bin-Pfad | [NV] |
| `composer require symfony/yaml:^8.1` | YAML | [V] Q15 |
| `docker compose up -d --wait` | MariaDB | [V] Q24 |
| `healthcheck.sh --connect --innodb_initialized` | DB-Health | [V] Q23 |
| `php artisan migrate`, `migrate:fresh --seed`, `make:migration` | DB | [V] Laravel-Standard (Q6/Q11) |
| `php artisan db:show` | DB-Info | [NV] |
| `php artisan lang:publish` | Sprachdateien | [NV] |
| `php artisan test`, `--filter` | Tests | [V] Q12 |
| `composer test` / `composer lint` / `composer run dev` / `composer setup` | Kit-Skripte | [V] Q4, Q37 (`lint` laut Agentenbericht Q4) |
| `php artisan queue:work --tries=1 --timeout=120` | Worker | [V] Q6 |
| `php artisan queue:failed` | fehlgeschlagene Jobs | [NV] (Standardbefehl, Doku-Abschnitt „Dealing With Failed Jobs“ prüfen) |
| `php artisan route:list --path=…` | Routen | [NV] (Option `--path` prüfen) |
| `php artisan wayfinder:generate` | TS-Routen | [V] Q31 |
| `php artisan key:generate --env=e2e` | E2E-Schlüssel | [NV] |
| `php artisan about --only=environment` | Umgebung | [NV] |
| `npm run build` | Build (`vp build`) | [V] Q4 |
| `npm install -D vitest`, `npx vitest run` | TS-Tests | [V] Q32 |
| `npx tsc --noEmit` / `npm run types` | Typprüfung | [NV] |
| `npm init playwright@latest` | Playwright | [V] Q20 |
| `npx playwright install --with-deps chromium` | Browser (CI) | [V] Q20 |
| `npx playwright test --project=chromium` | E2E | [V] Q20 |
| `npm install @axe-core/playwright` (als `-D`) | axe | [V] Q21 |
| `git check-ignore -v .env` | Git-Hygiene | [V] Git-Standard |
| `gh run list` / `gh run watch` | CI-Status | [NV] (nur wenn `gh` installiert) |
| `curl … -F spec=@openapi.yaml`, `jq -e` | CI-Demo | [NV] (Standardwerkzeuge, in Git-Bash/CI) |

<a id="k17-4"></a>
### 17.4 Traceability-Matrix (Anforderung → Schritt → Test)

| Anforderung | Schritte | Tests / Nachweis |
|---|---|---|
| A-001 Datei-Upload | S-18, S-28 | `UploadVersionTest` (yaml/json), E2E-3 |
| A-002 Text einfügen | S-18, S-28 | `UploadVersionTest::test_pasted_text_…` |
| A-003 3.0/3.1 | S-08, S-10 | `SpecValidatorTest` V02/V03, Fixture `r05/c`, `n07` |
| A-004 Fehler mit Pfad/Zeile | S-07, S-08, S-18, S-28 | `SpecParserTest::test_broken_yaml_reports_line_4`, `UploadVersionTest::test_invalid_yaml_shows_line_number`, E2E-4 |
| A-005 interne `$ref` | S-09, S-10 | `RefResolverTest`, `n02`, `n03` |
| A-006 allOf/oneOf | S-10 | `n04`, `n05`, Fixture `r07/c` |
| A-007 Platzhalter | S-09 | `PathNormalizerTest`, `r01/c` |
| A-008 12 Regeln | S-06, S-11–S-13 | `DiffEngineFixtureTest` (36) |
| A-009 Schweregrade | S-12, S-13 | `r05/b`, `r08/b`, `r11/a`, `r12/b` |
| A-010 Urteil | S-14, S-19 | `VerdictCalculatorTest`, `CompareVersionsJobTest` |
| A-011 API anlegen | S-17, S-26 | `CreateApiTest` |
| A-012 Consumer CRUD | S-20, S-27, S-30 | `ConsumerTest` |
| A-013 Baum, Suche, `/` | S-20, S-30 | `ApiTreeTest`, `tree-selection.test.ts`, E2E-5, HP-7 |
| A-014 Impact | S-14, S-19 | `ImpactCalculatorTest`, `ComparisonPageTest::test_impact_props_matrix` |
| A-015 Impact-Matrix | S-31 | E2E-9 |
| A-016 Diff-Ansicht | S-19, S-29 | `ComparisonPageTest`, `change-filter.test.ts`, E2E-7/8 |
| A-017 Auth | S-01, S-25 | Kit-Auth-Tests, E2E-1 |
| A-018 Isolation | S-16 | `ApiIsolationTest` |
| A-019 Queue + Polling | S-18, S-19, S-27 | `AnalyzeVersionJobTest`, `CompareVersionsJobTest`, manuelle Probe S-27 |
| A-020 failed_jobs + UI | S-18, S-27 | `AnalyzeVersionJobTest::test_invalid_spec_marks_failed_and_lands_in_failed_jobs`, HP-4 |
| A-021 Zeitleiste/Stepper | S-19, S-27 | `ApiShowTest`, HP-5 |
| A-022 Dashboard | S-17, S-26 | `DashboardTest` |
| A-023 Landingpage/Demo-Login | S-23, S-25 | `DemoLoginTest`, `WelcomePageTest` |
| A-024 Export/Löschen | S-21, S-32 | `AccountExportTest`, `AccountDeletionTest` |
| A-025 Duplikate | S-15, S-18 | `ModelRelationsTest::test_unique_spec_hash_per_api`, `UploadVersionTest::test_duplicate_spec_is_rejected` |
| A-026 Worker-Hinweis | S-19, S-27 | `ApiShowTest::test_worker_hint_after_30_seconds` |
| A-027 Demo-Seeder | S-06, S-23 | `DemoSeederTest`, `_engine/demo_order_service` |
| A-030–A-036 UI-Regeln | S-24–S-32 | HP-5-Checkliste [10.1](#k10-1), `severity.test.ts` |
| A-037 Matrix 375 px | S-31 | E2E-10, HP-7 |
| A-038 Dark Mode | S-24 | HP-7 |
| A-039 A11y | S-30, S-31, S-33 | `a11y.spec.ts`, HP-7 |
| A-040 Dark-Mode-Feinschliff | O-07 | `a11y.spec.ts` (dunkel) |
| A-050 Größe/Typ | S-18 | `UploadVersionTest` (2 MB, Endung, binär) |
| A-051 keine Objekte | S-07 | `SpecParserTest::test_php_object_tag_is_rejected` |
| A-052 Tiefe/Knoten | S-03, S-07 | `SpecParserTest::test_billion_laughs_is_rejected`, `SpecLimitsTest` |
| A-053 `$ref`-Tiefe | S-09 | `RefResolverTest` (51 Glieder) |
| A-054 Login-Limit | S-01, S-22 | `LoginThrottleTest` |
| A-055 Policies/Scoping | S-16 | `ApiIsolationTest` |
| A-056 CSRF / CI zustandslos | S-22, O-02 | `CsrfTest`, `CiCheckTest::test_no_session_cookie` |
| A-057 Rate Limits | S-18, S-22, O-02 | `RateLimitTest`, `CiCheckTest::test_31st_request_is_429` |
| A-058 privater Speicher | S-18, S-22 | `PrivateStorageTest` |
| A-059 Token-Hashing | O-01 | `CiTokenTest` |
| A-060 Logging | S-18, S-22 | `SpecLoggingTest` |
| A-061 Löschung mit Dateien | S-21 | `AccountDeletionTest` |
| A-062 Geheimnisse/Debug | S-02, S-04, S-36, S-37 | `git check-ignore`, G-6, G-8 |
| A-063 KI-Datensparsamkeit | O-05 | `MigrationNoteTest` |
| A-070 Fixtures test-first | S-06 | roter Commit `S-06: test(red)`, G-2 |
| A-071 Normalizer/Impact-Tests | S-10, S-14 | `NormalizerTest`, `ImpactCalculatorTest` |
| A-072 Feature-Tests | S-16–S-23 | [12.4](#k12-4) |
| A-073 Fehlerfälle | S-07, S-08, S-18 | `UploadVersionTest` (5 Fehlerfälle), [12.3.3](#k12-3-3) |
| A-074 E2E | S-33, S-34 | `main-flow.spec.ts` |
| A-075 manuell | S-35 | HP-7 |
| A-076 keine Konsolenfehler | S-33, S-35 | E2E-11, HP-7 |
| A-077 CI grün | S-04, S-34 | G-4 |
| A-078 Pint/PHPStan | S-01ff. | `composer test` |
| A-079 README/ADR/Diagramm | S-36 | [15.4](#k15-4)–[15.6](#k15-6) |
| A-080 Video | S-36, S-37 | HP-8 (Mensch) |
| A-081 lokaler Start | S-23, S-37 | G-5 |
| A-082 MariaDB/Docker | S-02, S-04 | `docker compose ps`, CI-Service |
| A-090 CI-Endpunkt | O-02 | `CiCheckTest` |
| A-091 CI-Tokens | O-01 | `CiTokenTest` |
| A-092 Changelog | O-03 | `ChangelogExportTest`, `ChangelogRendererTest` |
| A-093 Akzeptieren | O-04 | `AcceptChangeTest` |
| A-094 KI-Hinweis | O-05 | `MigrationNoteTest`, `MigrationNoteValidatorTest`, `FallbackTemplatesTest` |
| A-095 Ollama | O-06 | `OllamaMigrationNoteGeneratorTest` |
| A-X01–A-X07 Ausschlüsse | – | G-7 |

Abdeckung: Jede Anforderung A-001 bis A-095 hat mindestens einen Schritt und einen Test oder manuellen Nachweis. Die Ausschlüsse sind über G-7 geprüft.

<a id="k17-5"></a>
### 17.5 Lernteil: mögliche Fragen im Vorstellungsgespräch (gesammelt)

| Thema | Frage | Kernaussage der Antwort | Abschnitt |
|---|---|---|---|
| Produkt | Was unterscheidet ContractLens von oasdiff? | Nutzungsregister und Impact-Matrix; Urteil statt Liste | [2](#k2) |
| Architektur | Warum eine framework-freie Domain? | Unit-Tests ohne App, klare Grenzen | [6.2](#k6-2) |
| Architektur | Warum Inertia statt REST-SPA? | eine Codebasis, Session/CSRF, kein API-Design für die UI | [5](#k5) |
| Algorithmus | Was ist ein Fingerprint? | normalisierter Eintrag pro Location; macht den Vergleich zum Mengenvergleich | [8.4](#k8-4) |
| Algorithmus | Warum Segment- statt String-Präfix? | `items` ≠ `itemsCount` | [8.4.1](#k8-4-1) |
| Algorithmus | Wie erkennen Sie `$ref`-Zyklen? | Stack aktiver Referenzen | [8.4.5](#k8-4-5) |
| Semantik | Warum ist ein neuer Response-Enum-Wert nur potenziell brechend? | Tolerante Clients brechen nicht, erschöpfende `switch` schon | [R11](#r11) |
| Semantik | Warum ist `integer → number` im Request kompatibel? | Erweiterung vs. Einengung (Robustheitsprinzip) | [8.4.4](#k8-4-4) |
| Semantik | Wann blockieren Sie? | breaking mit Betroffenen oder ohne Consumer-Wissen | [8.7](#k8-7) |
| Tests | Wie belegen Sie TDD? | roter Commit S-06, dann schrittweise grün | [12](#k12) |
| Tests | Wie vermeiden Sie flaky E2E-Tests? | Queue `sync`, deterministische Daten, Rollen-Selektoren | [S-33](#s-33) |
| Sicherheit | OWASP A01 – wie verhindert? | Policy + `scopeBindings` + 404 + Datenprovider-Test | [11](#k11) |
| Sicherheit | YAML-Risiken? | `PARSE_OBJECT`, Billion Laughs, CVE-Fix, Knotenlimit | [8.2](#k8-2) |
| Sicherheit | Warum Token-Hash ohne Salt? | hohe Entropie, Indexsuche; Salt bringt hier nichts | [9](#k9) |
| Datenschutz | Wie halten Sie Spec-Inhalte aus Logs? | `SpecLog`-Positivliste, Exceptions ohne Snippet, Marker-Test | [6.4.4](#k6-4-4) |
| KI | Wie verhindern Sie Halluzinationen? | strukturierte I/O, ID-Validierung, Fallback; Fakten nur aus der Engine | [O-05](#o-05) |
| Prozess | Wie haben Sie mit dem KI-Assistenten gearbeitet? | Playbook, Haltepunkte, eigene Fixture-Erwartungen | [15.8](#k15-8) |
| Prozess | Was haben Sie bewusst weggelassen? | Spätere Version (§6) + Gründe | [2.3](#k2-3) |
| Betrieb | Warum Queue für die Analyse? | große Specs, Benutzerantwort sofort, Status per Polling | [6.3](#k6-3) |
| Datenbank | Warum MariaDB auch in Tests? | gleiche Engine, Kollation/JSON-Verhalten | [S-02](#s-02) |

---

*Ende des Playbooks.*
