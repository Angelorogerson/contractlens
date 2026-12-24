# ContractLens – Projektdokumentation

Stand: 06.11.2026, Branch `landingpage` (enthält `stabilisierung` und `features`). Quelle der Wahrheit ist der Code. Pfadangaben beziehen sich auf den Projektordner `ContractLens/`.

Diese Datei ist die zentrale Einstiegsdokumentation. Sie erklärt, **was** ContractLens ist, **wie** die Teile zusammenarbeiten und **warum** sie so gebaut sind. Vertiefende Einzeldokumente sind am Ende verlinkt.

---

## Inhalt

1. [Überblick: Problem, Lösung, Zielgruppe](#1-überblick-problem-lösung-zielgruppe)
2. [Was ContractLens nicht ist (Abgrenzung)](#2-was-contractlens-nicht-ist-abgrenzung)
3. [Begriffe](#3-begriffe)
4. [MVP-Umfang und Zusatzmodule](#4-mvp-umfang-und-zusatzmodule)
5. [Seiten, Navigation und Bereiche](#5-seiten-navigation-und-bereiche)
6. [Benutzerabläufe und Use Cases](#6-benutzerabläufe-und-use-cases)
7. [Fachlicher Kern: von der Datei zum Urteil](#7-fachlicher-kern-von-der-datei-zum-urteil)
8. [KI-Funktion: Migrationshinweise](#8-ki-funktion-migrationshinweise)
9. [CI-Integration (Release-Gate)](#9-ci-integration-release-gate)
10. [Architektur](#10-architektur)
11. [Datenmodell und Datenbank](#11-datenmodell-und-datenbank)
12. [Datenflüsse und Hintergrundprozesse](#12-datenflüsse-und-hintergrundprozesse)
13. [HTTP-Schnittstellen (Routen)](#13-http-schnittstellen-routen)
14. [Authentifizierung, Besitz und Berechtigungen](#14-authentifizierung-besitz-und-berechtigungen)
15. [Sicherheit und Datenschutz](#15-sicherheit-und-datenschutz)
16. [Fehlerbehandlung und Zustände](#16-fehlerbehandlung-und-zustände)
17. [Frontend im Detail](#17-frontend-im-detail)
18. [Tests und Qualitätssicherung](#18-tests-und-qualitätssicherung)
19. [Konfiguration, Betrieb und Deployment](#19-konfiguration-betrieb-und-deployment)
20. [Bekannte Einschränkungen und offene Punkte](#20-bekannte-einschränkungen-und-offene-punkte)
21. [Weiterführende Dokumente](#21-weiterführende-dokumente)

---

## 1. Überblick: Problem, Lösung, Zielgruppe

**Problem.** Wenn sich eine HTTP-Schnittstelle (API) ändert, ist die entscheidende Frage nicht „Was hat sich geändert?“, sondern „**Wen** bricht diese Änderung?“. Klassische Diff-Werkzeuge liefern lange Änderungslisten. Die meisten Einträge betreffen aber niemanden, und die wenigen gefährlichen gehen darin unter. Teams verzögern Releases dann aus Unsicherheit oder rollen Änderungen aus, die einen Abnehmer unbemerkt brechen.

**Lösung.** ContractLens vergleicht zwei Versionen einer OpenAPI-Spezifikation (3.0 oder 3.1, JSON oder YAML) mit einer **deterministischen Diff-Engine aus 18 festen Regeln**. Es kombiniert das Ergebnis mit einem **Nutzungsregister je Consumer**: Für jeden Abnehmer der API ist hinterlegt, welche Operationen und Felder er tatsächlich verwendet. Daraus entstehen:

- eine **Impact-Matrix** (Änderung × Consumer: wer ist betroffen?),
- ein **Release-Urteil**: _freigeben_, _prüfen_ oder _blockieren_, zum Beispiel „Blockieren – 2 Breaking Changes betreffen 1 Consumer“.

Dasselbe Urteil steht über einen **CI-Endpunkt** auch automatisierten Pipelines zur Verfügung.

**Zielgruppe.** Teams, die eine API bereitstellen und deren Abnehmer kennen: Backend-Entwickler, API-Owner, Release-Verantwortliche und Plattform-Teams mit CI-Pipelines.

**Projektkontext.** ContractLens ist ein Portfolio-Projekt. Es wurde nach einem selbst erstellten Build-Playbook (`docs/BUILD_PLAYBOOK.md`) mit Unterstützung eines KI-Codierassistenten umgesetzt; das Arbeitsprotokoll steht in `PROGRESS.md`. Laut Projektentscheidung läuft es **nur lokal** und wird per Video präsentiert. Ein Deployment gibt es nicht.

---

## 2. Was ContractLens nicht ist (Abgrenzung)

Diese Dokumentation entstand aus einer allgemeinen Vorlage, die Themen eines Bewerbungs- bzw. Jobsuche-Werkzeugs nennt. **Keines dieser Themen ist in ContractLens implementiert oder vorgesehen.** Geprüft wurde per Codesuche in `app/`, `resources/js/`, `database/` und `config/`:

| Thema aus der Vorlage                 | Status in ContractLens                                                                                                                                |
| ------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| CV-Verwaltung, CV-Optimierung         | nicht vorhanden                                                                                                                                       |
| Job-Matching, Bewertungen von Stellen | nicht vorhanden                                                                                                                                       |
| Interview-Simulation                  | nicht vorhanden                                                                                                                                       |
| Standard/Simple- und Advanced-Mode    | nicht vorhanden; es gibt nur eine Oberfläche, in der vier Zusatzmodule per Konfigurationsschalter an- oder abgeschaltet werden können (Abschnitt 4.2) |
| Admin-Funktionen, Rollen              | nicht vorhanden; es gibt nur „angemeldete Person besitzt ihre eigenen APIs“ (Abschnitt 14)                                                            |
| Externe KI-Dienste in der Cloud       | nicht vorhanden; Standard ist ein lokaler Generator ohne Netzwerk, optional ein lokales Ollama (Abschnitt 8)                                          |

Ebenfalls **bewusst ausgeschlossen** (Playbook §2.3 und `docs/features-2026-11.md`): Teams, Benachrichtigungen, GitHub-App, Ableitung aus HAR- oder Log-Dateien, externe `$ref`, Swagger 2.0, Vergleich beliebiger Versionspaare, Löschen oder Bearbeiten einzelner APIs bzw. Versionen.

---

## 3. Begriffe

| Begriff                        | Bedeutung                                                                                                                                                                                   |
| ------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **API**                        | Eine überwachte Schnittstelle (z. B. „Order Service“). Gehört genau einem Benutzerkonto, hat einen eindeutigen Slug für URLs.                                                               |
| **Version**                    | Eine hochgeladene OpenAPI-Datei mit Label (z. B. `v2`). Wird analysiert und in „Fingerprints“ zerlegt.                                                                                      |
| **Vergleich**                  | Ergebnis von _vorherige geparste Version → neue Version_ derselben API. Entsteht automatisch nach dem Upload.                                                                               |
| **Änderung**                   | Ein Treffer einer der 18 Regeln, mit Ort (Location), Schweregrad und Vorher/Nachher-Werten.                                                                                                 |
| **Schweregrad**                | `breaking` (bricht sicher), `potential` (potenziell breaking), `compatible` (kompatibel, nur informativ).                                                                                   |
| **Consumer**                   | Ein Abnehmer der API: Team, App oder Dienst.                                                                                                                                                |
| **Nutzung / Nutzungsregister** | Die Liste der Location-Präfixe, die ein Consumer verwendet, ausgewählt im Baum.                                                                                                             |
| **Location**                   | Kanonischer Pfad zu einem Element, z. B. `GET /orders/{} › response.200.items[].price`. Platzhalternamen werden zu `{}` normalisiert, damit `{id}` und `{orderId}` gleich behandelt werden. |
| **Impact**                     | Welche Consumer von welcher Änderung betroffen sind.                                                                                                                                        |
| **Urteil (Verdict)**           | `pass` (freigeben), `review` (prüfen), `block` (blockieren).                                                                                                                                |
| **Akzeptieren**                | Eine Änderung mit Begründung bewusst hinnehmen; sie zählt dann im Urteil dieses Vergleichs nicht mehr.                                                                                      |

---

## 4. MVP-Umfang und Zusatzmodule

### 4.1 MVP (immer aktiv)

| Bereich      | Funktion                                                                                                                                                                                                                                   |
| ------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Konto        | Registrieren, Anmelden, Passwort zurücksetzen, 2FA (TOTP), Passkeys, Profil, Passwort ändern, Darstellung (hell/dunkel/System), **Konto-Export** (JSON) und **Konto-Löschung**                                                             |
| APIs         | API anlegen (Name, Beschreibung), Dashboard aller eigenen APIs mit letztem Urteil                                                                                                                                                          |
| Versionen    | Upload als Datei (Drag & Drop oder Auswahl) oder als eingefügter Text; Beispiel-Spezifikation „Order Service“ v1/v2 per Klick einfügbar; verständliche Fehler mit Zeile bzw. Pfad                                                          |
| Analyse      | Parsen, Grenzen prüfen, Minimalvalidierung, Normalisierung inkl. interner `$ref` (mit Zyklenschutz), `allOf`-Zusammenführung                                                                                                               |
| Vergleich    | Diff-Engine mit 18 Regeln und Kaskadenfilter, automatischer Vergleich mit der Vorversion, Fortschrittsanzeige, erneutes Starten fehlgeschlagener Vergleiche                                                                                |
| Diff-Ansicht | Urteil mit Erklärung, Filter nach Schweregrad, Consumer, Regel und Suchtext (in der URL teilbar), Gruppierung nach Schweregrad, Vorher/Nachher                                                                                             |
| Consumer     | Anlegen, Bearbeiten, Löschen; Nutzung im Baum mit Tastatur und Suche (`/`); Nutzung von anderem Consumer übernehmen; verwaiste Nutzungen erkennen; Nutzung als Liste importieren/exportieren und bestätigen, Hinweis auf veraltete Nutzung |
| Impact       | Impact-Matrix (ab 768 px Tabelle, darunter Liste), Kurzinfo je Consumer zum Kopieren                                                                                                                                                       |
| Hilfe        | Öffentliche Seite „Regeln & Begriffe“ (`/regeln`), Landingpage mit Ablauf und Grenzen                                                                                                                                                      |
| Demo         | Demo-Login mit vorbereiteten Daten (lokal festes Konto, öffentlich befristet je Besucher)                                                                                                                                                  |

### 4.2 Zusatzmodule (Schalter in `config/contractlens.php` → `features`)

Alle vier stehen standardmäßig auf `true`. Ein abgeschaltetes Modul ist in der Oberfläche **und** auf dem Server deaktiviert: Die Middleware `feature:*` beantwortet seine Routen mit 404.

| Schlüssel   | Modul                     | Kurzbeschreibung                                                                                                                                                  |
| ----------- | ------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `ci`        | CI-Tokens und CI-Endpunkt | `POST /api/ci/{slug}/check` liefert das Urteil als JSON für Pipelines (Abschnitt 9)                                                                               |
| `changelog` | Markdown-Changelog        | Download und Vorschau mit Kopieren-Knopf                                                                                                                          |
| `accept`    | Akzeptieren               | Änderung mit Begründung (3–500 Zeichen) für **diesen** Vergleich akzeptieren und zurücknehmen; per Opt-in je API auch in Folgevergleiche und CI übernehmen (UC-4) |
| `ai_notes`  | Migrationshinweis         | Hinweis je Consumer, pro API per Opt-in, standardmäßig ohne Netzwerk (Abschnitt 8)                                                                                |

> Die Schalter sind fest in der Konfigurationsdatei eingetragen und nicht über `.env` steuerbar.

**Opt-in „Akzeptanzen übernehmen“** (`apis.carry_acceptances`, Standard **aus**) gehört zum Modul `accept`: Ist das Modul abgeschaltet, gibt es keine Übernahme, und die Routen für Schalter und Widerruf antworten mit 404.

---

## 5. Seiten, Navigation und Bereiche

### 5.1 Navigation

- **Öffentlich:** Startseite (`/`) mit Header-Navigation (Regeln & Begriffe, Anmelden/Registrieren bzw. Dashboard) und Footer; `/regeln`.
- **Angemeldet:** linke Seitenleiste (`components/app-sidebar.tsx`) mit _Dashboard_, Liste der eigenen APIs (höchstens 20, danach „Alle anzeigen“), _Regeln & Begriffe_ und _Einstellungen_, ganz unten _Systemstatus_. Oben steht eine Breadcrumb-Navigation. Auf kleinen Bildschirmen wird die Seitenleiste zum ausklappbaren Panel.
- **Einstellungen** (`layouts/settings/layout.tsx`): Profil, Sicherheit, Darstellung, CI-Tokens.

### 5.2 Seiten

| Seite (Datei unter `resources/js/pages`) | Route                       | Zweck                                                                                                                                                                                                                                                                                                           |
| ---------------------------------------- | --------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `welcome.tsx`                            | `/`                         | Landingpage: Nutzenversprechen mit Produkt-Mockup, Ablauf in Schritten, „Was am Ende vorliegt“, „Vertrauen und Grenzen“, Abschluss-CTA. Mockups bestehen aus echten UI-Bausteinen und Demo-Daten (`components/landing/*`).                                                                                      |
| `rules.tsx`                              | `/regeln`                   | Urteilslogik, Begriffe, alle 18 Regeln mit Anker (aus der Diff-Ansicht verlinkt)                                                                                                                                                                                                                                |
| `auth/*`                                 | `/login`, `/register`, …    | Fortify-Seiten: Anmelden, Registrieren, Passwort vergessen/zurücksetzen, Passwort bestätigen, 2FA-Challenge                                                                                                                                                                                                     |
| `dashboard.tsx`                          | `/dashboard`                | Karten aller APIs: letztes Urteil, offene Breaking Changes, Zahl betroffener Consumer; Leerzustand mit drei Schritten                                                                                                                                                                                           |
| `apis/create.tsx`                        | `/apis/create`              | API anlegen                                                                                                                                                                                                                                                                                                     |
| `apis/show.tsx`                          | `/apis/{slug}`              | Kopfbereich (Upload, Consumer anlegen, KI-Opt-in, CI-Aufruf) und Tabs _Versionen_ (Zeitleiste mit Status-Stepper), _Consumer_ (Tabelle), _Letzter Vergleich_. Öffnet den Ergebnis-Tab, wenn der neueste Vergleich fertig ist und zur neuesten Version gehört; `?consumer=new` öffnet Consumer-Tab und Formular. |
| `versions/create.tsx`                    | `…/versions/create`         | Upload per Datei oder Text, Beispiel-Spezifikationen, Fehlerliste                                                                                                                                                                                                                                               |
| `comparisons/show.tsx`                   | `…/comparisons/{id}`        | Diff-Ansicht: Urteil, Filter, Änderungen, Akzeptieren, Changelog-Download und -Vorschau                                                                                                                                                                                                                         |
| `comparisons/impact.tsx`                 | `…/comparisons/{id}/impact` | Impact-Matrix, Filter „nur betroffene“, Kurzinfo, Migrationshinweise                                                                                                                                                                                                                                            |
| `consumers/edit.tsx`                     | `…/consumers/{id}/edit`     | Name, Kontaktnotiz, Nutzungsbaum, Suche, „Nutzung übernehmen von …“, verwaiste Nutzungen, Löschen, Link zur Impact-Matrix                                                                                                                                                                                       |
| `settings/profile.tsx`                   | `/settings/profile`         | Profil, Konto-Export, Konto löschen                                                                                                                                                                                                                                                                             |
| `settings/security.tsx`                  | `/settings/security`        | Passwort, 2FA, Passkeys (Passwortbestätigung nötig)                                                                                                                                                                                                                                                             |
| `settings/appearance.tsx`                | `/settings/appearance`      | hell / dunkel / System                                                                                                                                                                                                                                                                                          |
| `settings/tokens.tsx`                    | `/settings/tokens`          | CI-Tokens erzeugen (Klartext nur einmal sichtbar, Laufzeit 30/90/180 Tage oder ohne Ablauf), rotieren, widerrufen, Ablauf mit Warnung ≤ 14 Tage, Aufruf-Beispiel                                                                                                                                                |
| `status.tsx`                             | `/status`                   | Systemstatus: Worker und Scheduler zuletzt gesehen, wartende und fehlgeschlagene Jobs (nur Anzahl), je mit Ampel, Text, Icon und Befehl                                                                                                                                                                         |

---

## 6. Benutzerabläufe und Use Cases

### UC-1: Erste Schritte (neues Konto)

1. Registrieren → Dashboard mit Leerzustand („In drei Schritten zum Release-Urteil“).
2. „Erste API anlegen“ → API-Seite.
3. „Version hochladen“ → Datei wählen oder „Text einfügen“ → „Beispiel v1 einfügen“ → _Hochladen_.
4. Die API-Seite zeigt den Fortschritt (hochgeladen → geparst → verglichen). Bei v1 ist kein Vergleich nötig.
5. v2 hochladen → der Vergleich startet automatisch → Urteil in der Zeitleiste.

### UC-2: Consumer und Nutzung erfassen

1. „Consumer anlegen“ (Name, optionale Kontaktnotiz) → Weiterleitung zur Bearbeiten-Seite.
2. Im Baum Operationen oder Felder anhaken. Mit der Tastatur: Pfeile, Pos1/Ende, Leertaste zum Auswählen, Enter zum Aufklappen. Alternativ mit `/` suchen. Ein angehakter Oberbegriff schließt seine Kinder ein. Große Ebenen erscheinen seitenweise (200 Einträge); „Mehr laden“ am Ende der Ebene holt die nächste Seite (per Tab erreichbar, Ergebnis wird angesagt).
3. Optional „Nutzung übernehmen von …“ (anderer Consumer derselben API).
4. Optional **„Als Liste importieren“** (F8): eine Location pro Zeile einfügen (Anzeigeformat mit `›` oder `>`, Platzhalternamen wie `{orderId}` erlaubt, `#`-Kommentare und Leerzeilen werden ignoriert, höchstens 500 Einträge), Modus „hinzufügen“ oder „ersetzen“. Der Server löst die Liste gegen die Version auf, die der Baum zeigt (`POST …/consumers/{id}/usage/resolve`): Bekannte Einträge landen in der Formularauswahl, unbekannte und ungültige werden mit Zeilennummer gemeldet. Gespeichert wird erst mit _Speichern_.
5. _Speichern_ → alle Urteile der API werden neu berechnet → „Zur Impact-Matrix“. Speichern setzt außerdem `usage_confirmed_at`.
6. **„Als Liste exportieren“** (F8): gespeicherte Nutzung als Text zum Kopieren oder als `.txt` (`GET …/usage/export`) – zum Abstimmen mit dem Consumer-Team.
7. **„Nutzung unverändert bestätigen“** (F9, `POST …/usage/confirm`): setzt nur den Bestätigungszeitpunkt. Ist eine erfasste Nutzung nie oder länger als `contractlens.consumer.usage_stale_days` (90) Tage nicht bestätigt, zeigen Consumer-Tabelle sowie Diff- und Impact-Seite einen Hinweis. Das Urteil selbst ändert sich dadurch nicht.

### UC-3: Release prüfen

1. Diff-Ansicht öffnen: Banner mit Urteil und Erklärung.
2. Filtern nach Schweregrad, Consumer, Regel oder Pfad; die Filter stehen in der URL und lassen sich teilen.
3. Je Änderung: Regel (verlinkt zur Regel-Erklärung), Ort, Vorher/Nachher, betroffene Consumer (verlinkt zur Nutzungspflege).
4. Impact-Matrix für den Überblick „wer ist betroffen?“, „Kurzinfo kopieren“ je Consumer zum Weitergeben.

### UC-4: Änderung bewusst akzeptieren

Bei einer Änderung „Akzeptieren“ wählen → Begründung eingeben → Die Änderung zählt im Urteil dieses Vergleichs nicht mehr und erscheint im Changelog als akzeptiert. „Zurücknehmen“ macht das rückgängig. Standardmäßig gelten Akzeptanzen **nur für diesen Vergleich** und nicht im CI-Endpunkt (E-33/E-37).

**Variante mit Opt-in (K16 / Funktion 7):**

1. Auf der API-Seite „Akzeptanzen in Folgevergleiche und CI übernehmen“ einschalten (Erklärtext am Schalter, Standard aus). Einschalten bewertet alle Vergleiche der API neu.
2. Beim Akzeptieren zusätzlich die Gültigkeit wählen: 30 Tage, **90 Tage** (Standard) oder ohne Ablauf. Es entsteht eine **Signatur-Akzeptanz** der API (Abschnitt 7.6).
3. Jeder Vergleich der API, der dieselbe Änderung enthält (gleiche Regel, gleicher Ort, gleiches Vorher/Nachher), übernimmt die Akzeptanz bei der nächsten Urteilsberechnung. Die Diff-Ansicht kennzeichnet sie mit „Übernommen“ (Tooltip „übernommen aus früherem Vergleich“ mit Ablaufdatum), der Changelog mit „übernommen aus früherem Vergleich“.
4. Der CI-Check zählt dieselben Änderungen als akzeptiert (Abschnitt 9) – App und Pipeline urteilen gleich.
5. Widerrufen: in der Liste „Übernommene Akzeptanzen“ auf der API-Seite (mit Bestätigungsdialog), durch „Zurücknehmen“ der Quelle oder „Übernahme widerrufen“ an einer übernommenen Änderung. Übernommene Akzeptanzen werden dann wieder offen, die direkte Akzeptanz im Ursprungsvergleich bleibt (außer man nimmt sie selbst zurück).
6. Ausschalten des Opt-ins öffnet alle übernommenen Akzeptanzen wieder; direkte bleiben. **E-33 und E-37 sind nur bei eingeschaltetem Opt-in aufgehoben.**

### UC-5: Changelog weitergeben

„Changelog herunterladen“ (`.md`) oder die Vorschau aufklappen und kopieren.

### UC-6: Migrationshinweis je Consumer

KI-Opt-in auf der API-Seite einschalten → in der Impact-Matrix „Migrationshinweis“ beim Consumer → Hinweis mit Schritten je Änderung, gekennzeichnet nach Herkunft (Abschnitt 8).

### UC-7: Release-Gate in der CI

CI-Token erzeugen → in der Pipeline die neue Spezifikation an den CI-Endpunkt senden → Pipeline schlägt bei `block` fehl (Abschnitt 9).

### UC-8: Fehlerfälle

- Ungültige Datei → Fehlerliste mit Zeile bzw. Pfad, nichts wird gespeichert.
- Analyse fehlgeschlagen → Fehlermeldung an der Version, neu hochladen.
- Vergleich fehlgeschlagen oder hängend → „Erneut starten“ (Abschnitt 16).
- Queue-Worker läuft nicht → Hinweis nach 30 s, automatische Aktualisierung pausiert nach Zeitlimit.

### UC-9: Daten mitnehmen oder löschen

Profil → „Export“ lädt alle eigenen Daten als JSON. „Konto löschen“ (mit Passwort) entfernt Konto, Daten, Dateien und Sitzungen.

### UC-10: Demo ansehen

Die Demo-Daten erzeugt `php artisan migrate --seed` (`database/seeders/DemoSeeder.php`): Demo-Konto `demo@contractlens.test` (Zufallspasswort) mit der API „Order Service“ (v1 → v2) und den Consumern „Web-Shop“ und „Mobile-App“. Ein erneuter Seed löscht das alte Demo-Konto vollständig und legt es neu an. Mit `CONTRACTLENS_DEMO_LOGIN=true` zeigt die Startseite „Demo ansehen“. Im Modus `CONTRACTLENS_DEMO_MODE=shared` (Standard, lokal und e2e) meldet der Button sich als dieses Konto an, ohne Passwort; fehlt das Konto, antwortet er mit 404. Erwartetes Urteil: „Blockieren – 2 Breaking Changes betreffen 1 Consumer“.

**Öffentliche Demo** (`CONTRACTLENS_DEMO_MODE=visitor`, Stand 01.12.2026): Jeder Klick legt über `DemoAccountService` ein eigenes Konto mit denselben Demo-Daten an (`users.demo_expires_at` = jetzt + 24 h, Zufallspasswort, Adresse `demo-…@contractlens.test`). Ein Banner nennt den Löschzeitpunkt. Name, E-Mail, Passwort und Anmeldeverfahren lassen sich im Demo-Konto nicht ändern (Middleware `not-demo`, 403; in der Oberfläche ausgeblendet). `php artisan contractlens:purge-demo` (stündlich geplant) löscht abgelaufene Konten über die normale Kontolöschung samt Dateien. Höchstens `CONTRACTLENS_DEMO_MAX_VISITORS` (Standard 200) Demo-Konten sind gleichzeitig offen; danach zeigt die Startseite eine Meldung.

---

## 7. Fachlicher Kern: von der Datei zum Urteil

Der Kern liegt framework-frei unter `app/Domain/Spec`. Er nutzt keine Laravel-Klassen, damit er isoliert testbar ist und Entscheidungen nachvollziehbar bleiben. Warum eine eigene Engine statt einer Bibliothek: [ADR 0001](adr/0001-eigene-diff-engine.md).

```
Rohtext ─► SpecParser ─► SpecLimits ─► SpecValidator ─► Normalizer ─► Fingerprints
                                                                        │
Fingerprints(alt) + Fingerprints(neu) ─► DiffEngine (R01–R18) ─► CascadeFilter ─► Änderungen
Änderungen + Nutzungsregister ─► ImpactCalculator ─► ImpactMatrix ─► VerdictCalculator ─► Urteil
```

### 7.1 Parsen und Grenzen (`Parsing/`)

- JSON oder YAML (symfony/yaml). YAML wird ohne Objekte, Konstanten und benutzerdefinierte Tags geparst; ungültige Typen lösen einen Fehler aus.
- Grenzen aus `config/contractlens.php → limits`: 2 MB, Tiefe 64, 200 000 Knoten (Alias-Kopien zählen mit), 128 YAML-Aliase, `$ref`-Kettentiefe 50, 20 000 Fingerprints, Schema-Tiefe 32, höchstens 20 gemeldete Fehler.
- Fehlertexte enthalten keinen Originalinhalt der Datei.

### 7.2 Minimalvalidierung (`Validation/SpecValidator.php`, V01–V11)

Geprüft wird genau das, was die Engine braucht, keine vollständige OpenAPI-Validierung:

- Wurzel ist ein Objekt; Swagger 2.0 wird mit Hinweis abgelehnt; `openapi` ist vorhanden und hat Version 3.0.x oder 3.1.x.
- `paths` ist vorhanden und nicht leer; jeder Pfad beginnt mit `/`; Pfadeinträge sind Objekte; `responses` ist ein Objekt.
- `$ref` ist nur intern (`#/…`) erlaubt und muss auflösbar sein.
- Keine zwei Pfade, die sich nur im Platzhalternamen unterscheiden.

Meldungen: `lang/de/spec.php`.

### 7.3 Normalisierung (`Normalization/`)

Der `Normalizer` zerlegt jede Operation in **Fingerprints**: Ort (Location) → Beschreibung (Typ, Pflicht, Enum, Statuscodes …). Dabei passiert Folgendes:

- Interne `$ref` werden aufgelöst (`RefResolver`, Zyklen werden markiert statt endlos aufgelöst).
- `allOf` wird zusammengeführt (`SchemaFlattener`). `oneOf`/`anyOf` haben den Typ „unbekannt“, tragen aber ihre Varianten (Identität → Prüfsumme) für R18.
- Pfad-Platzhalter werden zu `{}` normalisiert (`PathNormalizer`).
- Nur JSON-Medientypen werden berücksichtigt; welche angeboten werden, steht an der Wurzel von Request-Body und Response (R16).
- Seit Format 2 zusätzlich: effektive Security je Operation (Operation-`security`, sonst globales; leer oder `{}` = offen, R13), `deprecated` an Operation, Parameter und Feld (R17), Einschränkungen (`maxLength`, `minimum`, `pattern`, `format` …) nur auf der Request-Seite (R14). Die Textform (`toLine`) bleibt unverändert.

Die Fingerprints werden je Version in `api_versions.fingerprints` gespeichert (`Fingerprints::FORMAT = 2`). So muss ein Vergleich die Dateien nicht erneut parsen. Ältere Formate werden beim Zugriff über `ApiVersion::fingerprintsObject()` (`FingerprintRefresher`) aus der privat gespeicherten Datei neu normalisiert und gespeichert, damit keine Scheinänderungen entstehen; vorab per `php artisan contractlens:refingerprint`. Fehlt die Datei, schlägt der Vergleich mit einem Hinweis auf die Version fehl (CI: 409 `base_unavailable`), der Nutzungsbaum zeigt die alten Daten weiter an.

### 7.4 Diff-Engine und Regeln (`Diff/`)

`DiffEngine` wendet die 18 Regeln (`Diff/Rules/R01…R18`) auf alte und neue Fingerprints an:

| Code | Regel                                                               | Schweregrad           |
| ---- | ------------------------------------------------------------------- | --------------------- |
| R01  | Operation entfernt (Pfad hat keine Operation mehr)                  | breaking              |
| R02  | Methode entfernt (Pfad existiert noch)                              | breaking              |
| R03  | Neuer Pflicht-Parameter (Query/Header/Cookie)                       | breaking              |
| R04  | Parameter wird Pflicht                                              | breaking              |
| R05  | Typ von Parameter/Request geändert (reine Erweiterung kompatibel)   | breaking / compatible |
| R06  | Neues oder neu verpflichtendes Request-Body-Feld                    | breaking              |
| R07  | Response-Feld entfernt (Elternobjekt existiert weiter)              | breaking              |
| R08  | Response-Typ geändert (reine Einengung kompatibel)                  | breaking / compatible |
| R09  | Response-Feld nicht mehr garantiert (Pflicht → optional)            | breaking              |
| R10  | Enum-Wert im Request entfernt                                       | breaking              |
| R11  | Neuer Enum-Wert in der Response                                     | potential             |
| R12  | Statuscode entfernt (`2xx`/`3xx` breaking, sonst potential)         | breaking / potential  |
| R13  | Authentifizierung verschärft (Teil der Alternativen weg: potential) | breaking / potential  |
| R14  | Request-Einschränkung verschärft (Grenze, `pattern`, `format`)      | potential             |
| R15  | Enum im Request neu eingeführt (schließt U-05)                      | breaking              |
| R16  | JSON-Medientyp entfernt (Request oder Response)                     | breaking              |
| R17  | Neu abgekündigt (`deprecated: true`)                                | compatible            |
| R18  | `oneOf`/`anyOf`-Variante entfernt oder geändert                     | potential             |

Der **Kaskadenfilter** (`CascadeFilter`) unterdrückt Folgeänderungen: Fehlt eine ganze Operation (R01), werden nicht zusätzlich all ihre Felder gemeldet; ebenso nach einem entfernten JSON-Medientyp (R16). Ob ein Typwechsel kompatibel ist, entscheidet `TypeCoverage`. Randfälle und die Fixture-Ordner beschreibt [docs/rules.md](rules.md).

### 7.5 Impact (`Impact/ImpactCalculator.php`)

Für jede Änderung und jeden Consumer wird geprüft, ob ein Nutzungspräfix trifft:

- **Operations- und Request-Regeln** (R01–R06, R10, R13–R15): Es genügt, dass der Consumer **irgendetwas in derselben Operation** nutzt, denn ein neuer Pflicht-Parameter oder eine neue Authentifizierung bricht jeden Aufrufer.
- **Regeln auf beiden Seiten** (R16–R18): an Operation, Parameter oder Request wie Request-Regeln, in der Response wie Response-Regeln.
- **Response-Regeln** (R07–R09, R11, R12): Der Consumer muss **das Feld oder einen Ober- bzw. Unterbegriff davon** nutzen. Verglichen wird segmentweise, `price` trifft also nicht `priceNet`.

### 7.6 Urteil (`Verdict/VerdictCalculator.php`)

Es zählen nur **offene** (nicht akzeptierte) Änderungen:

| Urteil         | Bedingung                                                                                                                                                                      |
| -------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **blockieren** | mindestens eine breaking-Änderung trifft einen Consumer – **oder** es gibt keine Consumer und mindestens eine breaking-Änderung                                                |
| **prüfen**     | breaking-Änderung ohne registrierten Betroffenen – **oder** eine potenzielle Änderung trifft einen Consumer – **oder** keine Consumer und mindestens eine potenzielle Änderung |
| **freigeben**  | sonst                                                                                                                                                                          |

Die Schwellen (`verdict.block_min_affecting`, `verdict.review_min_potential`) stehen in der Konfiguration. Die Oberfläche warnt, wenn ein Consumer **ohne Nutzung** das Urteil beeinflusst: Mit Consumern, aber ohne Nutzung, wird aus „blockieren“ ein „prüfen“.

**Akzeptiert** heißt entweder _direkt_ im Vergleich gesetzt oder – nur mit Opt-in der API (`apis.carry_acceptances`) – _übernommen_ aus einer **Signatur-Akzeptanz** (`CarriedAcceptanceService`):

- **Signatur:** `sha256` über kanonisches JSON `{"after", "before", "code", "location"}`; Objektschlüssel rekursiv sortiert, Listen in ihrer Reihenfolge, ohne Schweregrad, Anzeige-Ort und IDs. Gleiche Änderung → gleiche Signatur, auch nach dem Weg durch die JSON-Spalte.
- **Abgleich:** `ComparisonVerdictService::refresh()` ruft vor jeder Urteilsberechnung `CarriedAcceptanceService::apply()` auf – also bei neuen Vergleichen (`CompareVersionsJob`) und bei jeder Neubewertung. Offene Änderungen mit aktiver (nicht widerrufener, nicht abgelaufener) Signatur erhalten `accepted_at`, `accepted_reason` mit dem Präfix „[übernommen]“ und `carried_acceptance_id`. Übernommene Akzeptanzen ohne aktive Signatur werden wieder offen. **Direkt gesetzte Akzeptanzen werden nie überschrieben.**
- **Ablauf ohne Scheduler:** API-Seite, Diff-/Impact-Seite und Dashboard bewerten Vergleiche mit abgelaufener übernommener Akzeptanz vor der Anzeige neu (`refreshExpiredCarries`). Der CI-Check prüft den Ablauf ohnehin bei jedem Aufruf.
- **Ohne Opt-in** gilt die bisherige Regel unverändert: Akzeptanz nur im eigenen Vergleich (E-33).

---

## 8. KI-Funktion: Migrationshinweise

**Zweck.** Für einen betroffenen Consumer einen kurzen, umsetzbaren Hinweis erzeugen: Zusammenfassung plus ein Schritt je Änderung, optional mit Beispiel.

**Grundsatz.** Die Fakten (welche Änderung, wo, welcher Schweregrad) kommen **immer aus der Diff-Engine**. Ein Sprachmodell formuliert höchstens den Text.

**Workflow** (`MigrationNoteController` → `MigrationNoteService` → `GenerateMigrationNoteJob`):

1. Voraussetzungen werden serverseitig geprüft: Modul `ai_notes` aktiv, **Opt-in der API** (`apis.ai_opt_in`, Standard aus), Besitz, Tageslimit 20 Anfragen je Benutzer.
2. **Eingabe** (`Domain/Ai/MigrationNoteInput`): nur die offenen Änderungen, die diesen Consumer treffen, höchstens 30. Je Änderung `change_id`, Code, Regel, Ort und Vorher/Nachher. **Keine Consumer-Namen**, keine Kontaktnotizen und nicht die Spezifikation selbst. Pfade, Feldnamen und Enum-Werte sind aber Teil der Eingabe.
3. **Cache**: Existiert schon eine Note für (Vergleich, Consumer, Hash der Eingabe), wird sie wiederverwendet.
4. **Job**: Generator aufrufen → Ausgabe validieren (`MigrationNoteValidator`) → bei ungültiger Ausgabe **einmal wiederholen** → sonst **Standardtexte** (`FallbackTemplates`). Auch wenn der Job abbricht (`failed()`), werden Standardtexte gespeichert, damit die Oberfläche nicht endlos wartet.
5. Die Oberfläche fragt den Stand ab, bis die Note da ist (mit Zeitlimit).

**Generatoren** (`config/contractlens.php → ai.driver`):

- `fake` (Standard): deterministisch aus Vorlagen, **ohne Netzwerk**.
- `ollama`: lokales Modell über `OLLAMA_BASE_URL` und `OLLAMA_MODEL`. Der Prompt erklärt Spec-Werte ausdrücklich zu Daten und nicht zu Anweisungen. Timeout 30 s je Versuch, Verbindungsaufbau 5 s, keine Redirects, Antwort im JSON-Schema-Format (`resources/schemas/migration-note.schema.json`).

**Validierung.** Exakte Schlüssel (`summary`, `steps`), Längengrenzen, höchstens 30 Schritte, jede `change_id` muss aus der Eingabe stammen und darf nur einmal vorkommen. Steuer- und Bidi-Zeichen werden abgelehnt.

**Kennzeichnung in der UI** (`migration-note-panel.tsx`): „KI-Vorschlag – ungeprüft. Maßgeblich sind die Änderungen aus der Diff-Engine.“ bei einem Sprachmodell. „Herkunft: regelbasierte Standardtexte (ohne Sprachmodell)“ beim Fake-Generator oder Rückfall. Beim Rückfall erscheint zusätzlich „KI-Hinweis nicht verfügbar – Standardtexte“. Alle Texte werden als reiner Text gerendert, nicht als HTML.

**Status.** Der Ollama-Adapter ist nur mit simulierten HTTP-Antworten getestet. Ein Lauf mit einem echten Modell steht aus (OP-7).

---

## 9. CI-Integration (Release-Gate)

**Endpunkt:** `POST /api/ci/{slug}/check`, Formularfeld `spec` (Datei, max. 2 MB, `.json`/`.yaml`/`.yml`), Header `Authorization: Bearer <Token>`.

**Ablauf** (`CiCheckService`): Token prüfen → die neueste **geparste** Version der API als Basis nehmen → neue Datei synchron analysieren → Diff, Impact und Urteil berechnen. **Ohne Opt-in zählen Akzeptanzen hier nicht**, alle Änderungen gelten als offen (E-37). **Mit Opt-in** der API gelten Änderungen mit aktiver Signatur-Akzeptanz (Abschnitt 7.6) als akzeptiert: Sie fließen nicht in `verdict`, die offenen Zähler und `affected_consumers` ein. **Es wird nichts gespeichert.**

**Antwort bei Erfolg:** immer HTTP 200, das Urteil steht im Body. Schema: `docs/schemas/ci-check-result.schema.json` mit `verdict`, `api`, `base_version`, `counts`, `changes` (inkl. betroffener Consumer-Namen), `affected_consumers`. Additiv seit K16: `changes[].accepted` (bool) und `counts.accepted` (int, ohne Opt-in immer `false` bzw. 0). `counts.breaking`, `potential`, `compatible` und `breaking_affecting` zählen nur offene Änderungen; `verdict` folgt derselben Logik wie in der App (Abschnitt 7.6).

**Fehler:** 401 `invalid_token`, 404 `not_found`, 409 `no_base_version` bzw. `base_unavailable` (Basis veraltet, Datei fehlt), 422 `invalid_spec` (mit `issues`), 429 `rate_limited`. Ein **abgelaufenes** Token bekommt bewusst dieselbe Antwort wie ein unbekanntes oder widerrufenes (401 `invalid_token`).

**Tokens** (`settings/tokens`): je API, Name frei wählbar. Gespeichert wird **nur der SHA-256-Hash**, der Klartext wird genau einmal angezeigt. `last_used_at` wird gepflegt, Widerruf über `revoked_at`. **Ablauf** (`expires_at`, Funktion 11): beim Erzeugen 30, 90 (Standard) oder 180 Tage oder „ohne Ablauf“; Tokens aus der Zeit vor der Spalte bleiben unbefristet. Die Seite zeigt das Ablaufdatum, warnt bei ≤ 14 Tagen und markiert abgelaufene Tokens. **Rotieren** (`POST settings/tokens/{id}/rotate`, nur Besitzer, 10/min, Bestätigungsdialog) erzeugt ein neues Token für dieselbe API mit gleichem Namen und gleicher Laufzeit, zeigt den Klartext einmal und setzt das Ablaufdatum des alten auf „jetzt + 24 h“ (Übergangszeit); ein früheres Ablaufdatum bleibt erhalten. Widerrufene oder abgelaufene Tokens lassen sich nicht rotieren. Die App zeigt einen kopierbaren `curl`-Aufruf mit der echten URL und dem Token nur als Platzhalter `$CONTRACTLENS_TOKEN`. Die Pipeline schlägt mit `--fail-with-body` und `jq -e '.verdict == "pass" or .verdict == "review"'` fehl, sowohl bei `block` als auch bei jedem HTTP-Fehler.

---

## 10. Architektur

### 10.1 Technologie-Stack

| Schicht            | Technologie                                                                                                                               |
| ------------------ | ----------------------------------------------------------------------------------------------------------------------------------------- |
| Backend            | PHP 8.4/8.5, Laravel 13, Laravel Fortify (Auth), Laravel Passkeys, symfony/yaml                                                           |
| Frontend           | Inertia.js v3, React 19 (mit React Compiler), TypeScript, Tailwind CSS 4, Radix-UI-Bausteine (shadcn-Stil), lucide-react, sonner (Toasts) |
| Routen im Frontend | Laravel Wayfinder (typisierte Routen-Helfer unter `resources/js/routes`, `resources/js/actions`)                                          |
| Build              | Vite 8 über `vite-plus` (`vp build`, `vp check`)                                                                                          |
| Datenbank          | MariaDB 11.8 (lokal per Docker, Port 3307)                                                                                                |
| Queue              | Laravel-Datenbank-Queue (Tabelle `jobs`)                                                                                                  |
| Tests              | PHPUnit, Vitest, Playwright + axe-core                                                                                                    |
| Qualität           | Pint (PHP-Formatierung), PHPStan, `vp check` (Format + Lint), `tsc`                                                                       |

### 10.2 Schichten

```mermaid
flowchart LR
  B[Browser<br/>React + Inertia] -- Session + CSRF --> C[Controllers<br/>Form Requests · Policies]
  P[CI-Pipeline] -- Bearer Token --> A["POST /api/ci/:slug/check"]
  C --> S[Services]
  A --> S
  S --> D[Domain/Spec<br/>Parser → Validator → Normalizer → DiffEngine → Impact → Verdict]
  S --> Q[(Queue: jobs)]
  Q --> J[Jobs<br/>AnalyzeVersion · CompareVersions · MigrationNote]
  J --> S
  S --> M[(MariaDB)]
  S --> F[(storage/app/private/specs)]
```

- **Controller** (`app/Http/Controllers`) bleiben dünn: Validierung über Form Requests, Autorisierung über Policies und Middleware, dann Aufruf eines Services und Rückgabe einer Inertia-Seite oder Weiterleitung mit Toast.
- **Services** (`app/Services`) verbinden Domain, Eloquent, Dateien und Queue:

| Service                                           | Aufgabe                                                                                                               |
| ------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------- |
| `SpecUploadService`                               | Datei privat unter Zufallsnamen speichern, Version anlegen, Analyse-Job starten; doppelte Spezifikationen abfangen    |
| `SpecAnalysisService`                             | Domain-Pipeline Parser → Fingerprints ausführen, Fehlermeldungen aufbereiten                                          |
| `ComparisonService`                               | Diff zweier Versionen berechnen und Änderungen speichern (Transaktion)                                                |
| `ComparisonVerdictService`                        | Impact und Urteil berechnen und am Vergleich speichern; nach Consumer-Änderungen alle Vergleiche der API neu bewerten |
| `ConsumerUsageService`                            | Nutzungspräfixe synchronisieren (minimieren: Kinder eines gewählten Oberbegriffs entfallen)                           |
| `ApiTreeService`                                  | Baum der neuesten geparsten Version: Wurzeln/Kinder seitenweise, Suche, verwaiste Präfixe; Index je Version im Cache  |
| `ChangelogRenderer`                               | Markdown-Changelog (Markdown-sicher escaped)                                                                          |
| `CiCheckService`                                  | Release-Gate ohne Speichern                                                                                           |
| `MigrationNoteService`                            | Opt-in, Eingabe, Cache, Job-Dispatch, Noten für die Anzeige                                                           |
| `AccountExportService` / `AccountDeletionService` | Datenexport bzw. Löschung inkl. Dateien und Sitzungen                                                                 |
| `SpecLog`                                         | strukturiertes Logging nur mit erlaubten Feldern (Positivliste)                                                       |

- **Jobs** (`app/Jobs`): `AnalyzeVersionJob`, `CompareVersionsJob`, `GenerateMigrationNoteJob` (Abschnitt 12).
- **Domain** (`app/Domain`): `Spec/*` (Abschnitt 7) und `Ai/*` (Abschnitt 8).

### 10.3 Frontend-Struktur (`resources/js`)

| Ordner                     | Inhalt                                                                                                                                                                                                                                                                                                             |
| -------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `pages/`                   | Inertia-Seiten (Abschnitt 5.2)                                                                                                                                                                                                                                                                                     |
| `layouts/`                 | App-Layout mit Seitenleiste, Auth-Layout, Einstellungs-Layout                                                                                                                                                                                                                                                      |
| `components/contractlens/` | Fachkomponenten: `usage-tree`, `impact-table`, `verdict-banner`, `severity-badge`, `status-stepper`, `dropzone`, `accept-change`, `migration-note-panel`, `ci-snippet`, `poll-status-hint`, `worker-hint`, `comparison-failed`, `unused-consumers-hint`, `confirm-dialog`, `copy-button`, `empty-state`, `tabs`, … |
| `components/landing/`      | Bausteine der Landingpage mit Demo-Daten                                                                                                                                                                                                                                                                           |
| `components/ui/`           | generische UI-Bausteine (Button, Dialog, Input, Sidebar, …)                                                                                                                                                                                                                                                        |
| `hooks/`                   | u. a. `use-status-poll` (robustes Polling), `use-appearance`, `use-clipboard`, `use-flash-toast`                                                                                                                                                                                                                   |
| `lib/`                     | reine Logik mit Vitest-Tests: `change-filter` (URL-Filter), `tree-selection`, `tree-paging`, `location`, `severity`, `consumer-brief`, `rules`                                                                                                                                                                     |
| `i18n/`                    | alle UI-Texte auf Deutsch (`de.ts`), Funktion `t()`                                                                                                                                                                                                                                                                |
| `routes/`, `actions/`      | von Wayfinder generierte, typisierte Routen                                                                                                                                                                                                                                                                        |

---

## 11. Datenmodell und Datenbank

### 11.1 Beziehungen

```mermaid
erDiagram
  users ||--o{ apis : besitzt
  apis ||--o{ api_versions : hat
  apis ||--o{ comparisons : hat
  apis ||--o{ consumers : hat
  apis ||--o{ ci_tokens : hat
  apis ||--o{ change_acceptances : "akzeptiert (K16)"
  change_acceptances |o--o{ changes : "übernommen in"
  api_versions ||--o{ comparisons : "Basis / Ziel"
  comparisons ||--o{ changes : enthält
  consumers ||--o{ consumer_usages : nutzt
  comparisons ||--o{ ai_notes : hat
  consumers ||--o{ ai_notes : für
```

Alle Fremdschlüssel löschen kaskadierend. Wird ein Konto gelöscht, verschwinden damit alle abhängigen Daten. Ausnahmen (K16): `changes.carried_acceptance_id` und `change_acceptances.source_change_id` werden beim Löschen des Ziels auf `null` gesetzt.

### 11.2 Fachtabellen

| Tabelle              | Wichtige Spalten                                                                                                                                                                                                    | Indizes / Regeln                                                           |
| -------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------- |
| `apis`               | `user_id`, `name` (100), `slug` (120, eindeutig, mit Zufallsanteil), `description`, `ai_opt_in` (Standard false), `carry_acceptances` (Standard false, K16)                                                         | `slug` unique                                                              |
| `api_versions`       | `api_id`, `label` (50), `spec_hash` (sha256), `storage_path`, `openapi_version`, `status` (pending/parsed/failed), `error_message`, `fingerprints` (JSON), `operation_count`                                        | unique (`api_id`,`label`), unique (`api_id`,`spec_hash`)                   |
| `comparisons`        | `api_id`, `base_version_id`, `target_version_id`, `status` (pending/running/done/failed), `verdict` (pass/review/block), `breaking_count`, `potential_count`, `affected_consumer_count` (nullable), `error_message` | unique (`base_version_id`,`target_version_id`)                             |
| `changes`            | `comparison_id`, `rule`, `code` (R01…), `severity`, `location`, `display_location`, `before`/`after` (JSON), `accepted_at`, `accepted_reason` (500), `carried_acceptance_id` (nullable, K16)                        | Index (`comparison_id`,`severity`)                                         |
| `change_acceptances` | `api_id`, `signature` (char 64), `code`, `display_location`, `reason` (500), `accepted_at`, `expires_at` (nullable), `revoked_at` (nullable), `source_change_id` (nullable)                                         | unique (`api_id`,`signature`); erneutes Akzeptieren aktualisiert die Zeile |
| `consumers`          | `api_id`, `name` (100), `contact_note` (500), `usage_confirmed_at` (nullable, F9)                                                                                                                                   | unique (`api_id`,`name`)                                                   |
| `consumer_usages`    | `consumer_id`, `location_prefix` (512, binäre Kollation)                                                                                                                                                            | unique (`consumer_id`,`location_prefix`)                                   |
| `ci_tokens`          | `api_id`, `name`, `token_hash` (sha256, eindeutig), `last_used_at`, `revoked_at`, `expires_at` (nullable = unbefristet)                                                                                             | `token_hash` unique                                                        |
| `ai_notes`           | `comparison_id`, `consumer_id`, `input_hash`, `content` (JSON), `model`                                                                                                                                             | unique (`comparison_id`,`consumer_id`,`input_hash`)                        |

**Systemtabellen** aus Laravel und Fortify: `users` (inkl. 2FA-Spalten), `passkeys`, `sessions`, `password_reset_tokens`, `cache`, `jobs`, `job_batches`, `failed_jobs`.

### 11.3 Dateien

Spezifikationen liegen **nicht** in der Datenbank, sondern privat unter `storage/app/private/specs/<uuid>.<json|yaml>`. Die Datenbank kennt nur den Pfad. Das hält die Tabellen klein und verhindert, dass Dateien über das Web erreichbar sind.

### 11.4 Enums

`App\Enums\VersionStatus` (Pending, Parsed, Failed), `App\Enums\ComparisonStatus` (Pending, Running, Done, Failed); im Domain-Kern `Severity` und `Verdict`.

---

## 12. Datenflüsse und Hintergrundprozesse

### 12.1 Upload → Analyse → Vergleich

```mermaid
sequenceDiagram
  participant U as Browser
  participant C as VersionController
  participant S as SpecUploadService
  participant Q as Queue
  participant A as AnalyzeVersionJob
  participant V as CompareVersionsJob
  U->>C: POST Version (Datei oder Text)
  C->>C: StoreVersionRequest (Label, Größe, Endung, UTF-8, kein NUL)
  C->>S: store()
  S->>S: Datei privat speichern, Version "pending"
  S->>Q: AnalyzeVersionJob
  C-->>U: Weiterleitung zur API-Seite (Polling startet)
  Q->>A: handle()
  A->>A: Parse → Validate → Normalize → Fingerprints, Status "parsed" (oder "failed" mit Meldung)
  A->>Q: Vergleich vorherige geparste Version → diese Version
  A->>Q: ggf. nachgeholter Vergleich diese → nächste Version
  Q->>V: handle()
  V->>V: Status atomar pending→running, Diff speichern, Impact + Urteil, "done"
  U->>U: Polling sieht "done" → Urteil
```

**Warum asynchron?** Große Spezifikationen können Sekunden dauern. Die Queue hält Requests kurz, und die Oberfläche zeigt den Fortschritt.

### 12.2 Robustheit der Jobs

- `#[Tries(1)]`: kein automatisches Wiederholen. Fachfehler sind endgültig, unerwartete Fehler setzen den Status über `failed()`.
- Timeouts: Analyse und Vergleich 120 s, Migrationshinweis 90 s. Die Queue-Einstellung `retry_after` steht auf **180 s** und liegt damit über dem längsten Timeout, sonst könnte ein Job doppelt laufen.
- `CompareVersionsJob` beansprucht den Vergleich **atomar**: Nur ein Lauf kommt von `pending` nach `running`. `failed()` überschreibt nie ein fertiges Ergebnis.
- Werden zwei Versionen schnell nacheinander hochgeladen und die neuere zuerst fertig, holt `AnalyzeVersionJob` den Vergleich der Nachbarversionen nach. Die Zeitleiste zeigt den neuesten Vergleich je Version.
- **Erneut starten** (`ComparisonRetryController`): nur für `failed`, Status zurück auf `pending`, Job neu starten.
- **Bereinigung hängender Vergleiche**: `php artisan contractlens:reap-stale {--minutes=15}` setzt `pending`/`running`-Vergleiche, die älter als die Schwelle sind (mindestens 5 Minuten), auf `failed`. Der Scheduler (`routes/console.php`) führt das stündlich aus, aber **nur**, wenn `php artisan schedule:work` bzw. ein Cron für `schedule:run` läuft.

### 12.2a Systemstatus und Lebenszeichen (Funktion 10)

- **Worker-Lebenszeichen:** `AppServiceProvider` hängt `SystemHeartbeat::workerBeat()` an `Queue::looping` (jeder Schleifendurchlauf, auch ohne Jobs) und `Queue::before`. Geschrieben wird in den Cache (`contractlens:heartbeat:worker`), aber je Worker-Prozess höchstens alle 30 s; die Drosselung liegt im Singleton und kostet keinen Lesezugriff.
- **Scheduler-Lebenszeichen:** `routes/console.php` enthält neben dem unveränderten Reaper-Eintrag `Schedule::call(...)->everyMinute()` (Name `contractlens:heartbeat`), der `contractlens:heartbeat:scheduler` schreibt.
- **Auswertung** (`SystemStatusService`): Worker und Scheduler gelten bis 2 min nach dem letzten Lebenszeichen als aktiv. Wartende Jobs sind nicht reservierte, fällige Einträge der Tabelle `jobs`; ältester > 1 min gelb, > 5 min rot. Fehlgeschlagene Jobs werden über den Failed-Job-Provider nur **gezählt**. Ohne Worker ist der Status rot, wenn Jobs warten, sonst gelb; fehlender Scheduler ist gelb. Bei `QUEUE_CONNECTION=sync` (E2E) ist kein Worker nötig.
- **Oberfläche:** `/status` lädt die Teil-Prop `system` alle 10 s nach (höchstens 5 min, dann Pause mit „Aktualisieren“). Zusätzlich zeigt das App-Layout einen dezenten Hinweis, wenn Jobs warten und seit über 2 min kein Worker-Lebenszeichen kam. Die Prop `workerMissing` ist eine Inertia-**once**-Prop: Sie wird beim ersten Seitenaufruf und danach höchstens einmal je Minute berechnet, nicht bei jeder Navigation.

### 12.3 Neubewertung nach Consumer-Änderungen

Anlegen, Speichern oder Löschen eines Consumers sowie Akzeptieren und Zurücknehmen lösen `ComparisonVerdictService` aus. Mit Opt-in „Akzeptanzen übernehmen“ (K16) bewerten Akzeptieren, Zurücknehmen, Widerrufen und das Umschalten des Opt-ins **alle** fertigen Vergleiche der API neu, damit übernommene Akzeptanzen überall gleich sind. Er berechnet Impact und Urteil der betroffenen Vergleiche neu, **synchron** im Request. Grund: Die Daten liegen schon als Fingerprints bzw. Änderungen vor, die Berechnung ist schnell.

### 12.4 Polling im Frontend

`hooks/use-status-poll.ts` lädt nur die betroffenen Teil-Props neu (Inertia `only`), solange etwas in Arbeit ist:

- Intervall 2 s, Modus `rest` (keine überlappenden Anfragen).
- Server- oder Netzwerkfehler → Polling stoppt, Hinweis „Der aktuelle Stand konnte nicht abgerufen werden“.
- Nach 3 Minuten ohne Ergebnis (Migrationshinweise: 150 s) → Hinweis „Läuft der Queue-Worker?“ mit „Erneut prüfen“.
- Zusätzlich zeigt `WorkerHint` auf der API-Seite nach 30 s Wartezeit einen Hinweis auf `php artisan queue:work`.

---

## 13. HTTP-Schnittstellen (Routen)

### 13.1 Web (`routes/web.php`, Sitzung + CSRF)

| Methode             | Pfad                                                                        | Controller                      | Schutz                                   |
| ------------------- | --------------------------------------------------------------------------- | ------------------------------- | ---------------------------------------- |
| GET                 | `/`                                                                         | Closure → `welcome`             | öffentlich                               |
| GET                 | `/regeln`                                                                   | Closure → `rules`               | öffentlich                               |
| POST                | `/demo-login`                                                               | `DemoLoginController`           | Gast, 10/min, nur wenn aktiviert         |
| GET                 | `/dashboard`                                                                | `DashboardController@index`     | auth                                     |
| GET/POST            | `/apis/create`, `/apis`                                                     | `ApiController`                 | auth                                     |
| GET                 | `/apis/{slug}`                                                              | `ApiController@show`            | `can:view`                               |
| PATCH               | `/apis/{slug}/ai-opt-in`                                                    | `ApiController@updateAiOptIn`   | `feature:ai_notes`, `can:update`         |
| GET/POST            | `/apis/{slug}/versions/create`, `/apis/{slug}/versions`                     | `VersionController`             | `can:update`, Upload 10/min              |
| GET                 | `/apis/{slug}/comparisons/{id}`                                             | `ComparisonController@show`     | `can:view`                               |
| POST                | `…/comparisons/{id}/retry`                                                  | `ComparisonRetryController`     | `can:update`, 10/min                     |
| GET                 | `…/comparisons/{id}/impact`                                                 | `ImpactController@show`         | `can:view`                               |
| GET                 | `…/comparisons/{id}/changelog`                                              | `ChangelogController`           | `feature:changelog`, `can:view`          |
| POST/DELETE         | `…/changes/{change}/accept`                                                 | `ChangeAcceptanceController`    | `feature:accept`, `can:update`           |
| POST                | `…/consumers/{consumer}/migration-note`                                     | `MigrationNoteController@store` | `feature:ai_notes`, `can:update`, 20/Tag |
| POST/GET/PUT/DELETE | `/apis/{slug}/consumers…`                                                   | `ConsumerController`            | `can:update`                             |
| GET                 | `/apis/{slug}/tree?parent=…&offset=…&limit=…` bzw. `?q=…`                   | `ApiTreeController` (JSON)      | `can:view`, 120/min                      |
| POST/GET/POST       | `…/consumers/{consumer}/usage/resolve`, `…/usage/export`, `…/usage/confirm` | `ConsumerUsageListController`   | `can:update`, 30/60/30 je min            |
| GET                 | `/status`, `/status.json`                                                   | `SystemStatusController`        | auth; JSON 60/min, 503 bei `error`       |
| PATCH               | `/apis/{slug}/carry-acceptances`                                            | `CarriedAcceptanceController`   | `feature:accept`, `can:update`, 30/min   |
| DELETE              | `/apis/{slug}/acceptances/{acceptance}`                                     | `CarriedAcceptanceController`   | `feature:accept`, `can:update`, 30/min   |

Alle `/apis/{slug}/…`-Routen nutzen **gescopte Route-Bindings**: Ein Vergleich, Consumer, eine Änderung oder eine Signatur-Akzeptanz (`Api::acceptances()`) wird nur innerhalb der eigenen API gefunden.

### 13.2 Einstellungen (`routes/settings.php`)

Profil (GET/PATCH), Export (GET, 5/min), CI-Tokens (GET, POST 10/min, DELETE mit `can:delete`, POST `…/rotate` mit `can:rotate` und 10/min), Konto löschen (DELETE, Passwort), Sicherheit (GET mit Passwortbestätigung), Passwort (PUT, 6/min), Darstellung (GET) sowie `/.well-known/passkey-endpoints`.

### 13.3 API (`routes/api.php`, zustandslos)

`POST /api/ci/{slug}/check` mit `feature:ci`, `throttle:ci` (30/min je Token **und** 60/min je IP) und `AuthenticateCiToken`. Fehler werden im CI-Format gerendert (`bootstrap/app.php`).

### 13.4 Fortify-Routen

Login (5/min je E-Mail+IP), Registrierung, Logout, Passwort-Reset, 2FA-Challenge (5/min), Passkey-Login (10/min).

---

## 14. Authentifizierung, Besitz und Berechtigungen

- **Authentifizierung:** Laravel Fortify. Registrierung und Passwort-Reset sind aktiv; 2FA (TOTP mit Wiederherstellungscodes) und Passkeys sind optional pro Konto. Die **E-Mail-Verifizierung ist bewusst aus** (E-04: lokal kein Mailserver). Die Middleware `verified` lässt deshalb jeden angemeldeten Benutzer durch, und Reset-Mails landen mit `MAIL_MAILER=log` im Log.
- **Rollen:** keine. Es gibt kein Admin-Konto und keine Teams.
- **Besitzmodell:** Jede API gehört genau einem Benutzer. `ApiPolicy` erlaubt `view`/`update` nur dem Besitzer und antwortet Fremden mit **404 statt 403**, damit nicht erkennbar ist, ob eine API existiert. `CiTokenPolicy` regelt Widerrufen und Rotieren von Tokens (Fremde: 404).
- **CI-Zugriff:** über Bearer-Token je API statt Sitzung. Die Middleware `AuthenticateCiToken` sucht den SHA-256-Hash, ignoriert widerrufene und abgelaufene Tokens (Scope `usable`) und prüft die Zuordnung zur API.
- **Demo-Login:** nur, wenn `CONTRACTLENS_DEMO_LOGIN=true` ist (seit 01.12.2026 auch in `production`, damit die öffentliche Demo funktioniert). Die Sitzung wird beim Login erneuert. Im Besucher-Modus bekommt jeder Besucher ein eigenes Konto; Besitz-Isolation gilt wie für jedes andere Konto.
- **Registrierung:** abschaltbar mit `CONTRACTLENS_REGISTRATION=false` (öffentliche Demo); dann gibt es weder `/register` noch „Konto anlegen“.
- **Passwortregeln:** in Produktion streng (`Password::defaults`), sonst Laravel-Standard.

---

## 15. Sicherheit und Datenschutz

| Bereich            | Mechanismus                                                                                                                                                                                                                                     |
| ------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Isolation          | Policies mit 404, gescopte Bindings, Token-Prüfung gegen die API                                                                                                                                                                                |
| Uploads            | 2 MB, Endungen `.json/.yaml/.yml`, UTF-8 und kein NUL-Byte, Label-Regex; YAML ohne Objekte, Konstanten und Tags; Grenzen für Tiefe, Knoten, Aliase und `$ref`; nur interne `$ref` (kein SSRF über Referenzen)                                   |
| Speicherung        | Dateien privat unter UUID-Namen, nie öffentlich ausgeliefert                                                                                                                                                                                    |
| Geheimnisse        | CI-Tokens nur als SHA-256; Klartext einmalig; Ablauf (Standard 90 Tage) und Rotation mit 24 h Übergangszeit begrenzen die Wirkung geleakter Tokens; Passwort, 2FA und Passkey-Daten nicht im Export; `$hidden` an Modellen                      |
| Betriebsstatus     | `/status` und `/status.json` nur angemeldet; nur Zeitpunkte und Zahlen, keine Job-Payloads, Queue-Inhalte oder Exception-Texte                                                                                                                  |
| Ausgabe            | React rendert Texte escaped; Changelog wird Markdown-sicher escaped und mit `Content-Disposition: attachment` geliefert                                                                                                                         |
| Header             | `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, HSTS bei HTTPS (`SecurityHeaders`, global)                                                                |
| CSRF               | Laravel-Standard für Web-Routen; CI-API zustandslos                                                                                                                                                                                             |
| Rate Limits        | Login 5/min, 2FA 5/min, Passkeys 10/min, Uploads 10/min, Baum 120/min, Export 5/min, Passwort 6/min, Token-Erzeugung 10/min, Token-Rotation 10/min, Status-JSON 60/min, Retry 10/min, Demo 10/min, CI 30/min je Token + 60/min je IP, KI 20/Tag |
| Feature-Schalter   | serverseitig durchgesetzt (`EnsureFeatureEnabled`)                                                                                                                                                                                              |
| Logging            | `SpecLog` schreibt nur erlaubte Felder (IDs, Kennzahlen, Ergebnis), nie Inhalte aus Spezifikationen, Consumer-Namen oder Benutzer-IDs bei Löschung                                                                                              |
| Externe Ressourcen | keine Web-Fonts, keine CDNs; KI standardmäßig ohne Netzwerk                                                                                                                                                                                     |
| Betroffenenrechte  | Konto-Export (JSON inkl. Rohtext der Spezifikationen) und vollständige Löschung (Datenbank-Kaskade, Dateien nach dem Commit, Sitzungen anderer Geräte)                                                                                          |
| Datenbank          | `DB::prohibitDestructiveCommands` in Produktion                                                                                                                                                                                                 |

Hinweis für jede öffentliche Vorführung: `APP_DEBUG=false` setzen.

---

## 16. Fehlerbehandlung und Zustände

| Situation                                       | Verhalten                                                                                                                                                                      |
| ----------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Validierungsfehler im Formular                  | Inline-Fehler am Feld; Spezifikationsfehler als Liste mit Zeile bzw. Pfad; doppelte Spezifikation → Hinweis auf die vorhandene Version                                         |
| Spezifikation fachlich ungültig                 | Version `failed` mit Meldung in der Zeitleiste; neu hochladen                                                                                                                  |
| Unerwarteter Analysefehler                      | Version `failed` mit allgemeiner Meldung (`failed()`-Hook)                                                                                                                     |
| Vergleich fehlgeschlagen                        | Alert mit Meldung und Button **Erneut starten** auf Diff- und Impact-Seite                                                                                                     |
| Worker abgebrochen, Vergleich hängt             | Reaper setzt ihn nach 15 min auf `failed` → Erneut starten                                                                                                                     |
| Kein Queue-Worker                               | Hinweis nach 30 s; Polling pausiert nach 3 min mit „Erneut prüfen“; App-weiter Hinweis mit Link auf `/status`, wenn Jobs warten und seit > 2 min kein Worker-Lebenszeichen kam |
| Scheduler läuft nicht                           | `/status` zeigt gelb mit Befehl `php artisan schedule:work`                                                                                                                    |
| CI-Token abgelaufen                             | 401 `invalid_token` wie bei falschem Token; Tokens-Seite markiert „abgelaufen“, Warnung ab 14 Tagen Restlaufzeit                                                               |
| Rotieren eines widerrufenen/abgelaufenen Tokens | Fehler-Toast, nichts wird angelegt                                                                                                                                             |
| Server- oder Netzwerkfehler beim Polling        | Polling stoppt, Hinweis statt Fehler-Modal im Takt                                                                                                                             |
| KI-Ausgabe ungültig oder Timeout                | einmal wiederholen, dann Standardtexte; Kennzeichnung in der UI                                                                                                                |
| Baum lädt nicht                                 | Fehlerzeile mit „Erneut versuchen“ (per Tastatur bedienbar); Suche zeigt einen eigenen Fehlertext statt „keine Treffer“                                                        |
| Fremder Zugriff                                 | 404                                                                                                                                                                            |
| Zu viele Anfragen                               | 429 (Web: Fehlerseite bzw. Toast; CI: `rate_limited`)                                                                                                                          |
| Destruktive Aktionen                            | Bestätigungsdialog, gegen Doppelklick gesperrt                                                                                                                                 |
| Kopieren nicht möglich (http, verweigert)       | sichtbare Meldung statt stillem Scheitern                                                                                                                                      |
| Leere Zustände                                  | jeweils mit Erklärung und nächster Aktion (Dashboard, Versionen, Consumer, Vergleich, Impact)                                                                                  |

---

## 17. Frontend im Detail

- **Inertia:** Der Server rendert Seitennamen und Props, React rendert die Seite. Navigation ohne Vollreload. Teil-Reloads (`only`) für Polling und die Changelog-Vorschau, die erst beim Aufklappen geladen wird.
- **Geteilte Props** (`HandleInertiaRequests`): App-Name, angemeldeter Benutzer, Seitenleisten-Status, bis zu 20 eigene APIs für die Navigation (`sidebarApis`, `sidebarApisMore`); dazu Flash-Toasts und Validierungsfehler.
- **Texte:** ausschließlich über `t('…')` aus `i18n/de.ts`. Ein fehlender Schlüssel erzeugt im Entwicklungsmodus eine Warnung.
- **Filter in der URL** (`lib/change-filter.ts`): Schweregrade, Consumer, Regel, Suchtext; ungültige Werte aus der URL werden verworfen.
- **Nutzungsbaum** (`usage-tree.tsx`): lädt Kinder bei Bedarf über `/tree`, große Ebenen seitenweise mit „Mehr laden“ (`lib/tree-paging.ts`, Live-Region, Fokus auf den ersten neuen Eintrag, `aria-setsize` = Gesamtzahl), Rollen `tree`/`treeitem`, Tastatursteuerung, Suche mit Entprellung, veraltete Antworten werden verworfen, Tri-State-Checkboxen (`lib/tree-selection.ts`).
- **Barrierefreiheit:** semantische Tabellen mit `caption`/`scope`, Live-Regionen für Statuswechsel, sichtbare Fokusringe (Kontrast ≥ 3:1), Schweregrade immer mit Icon, Text und Farbe, globale Regel für `prefers-reduced-motion`, deutsche Screenreader-Texte. Geprüft mit axe in hellem und dunklem Modus (E2E).
- **Responsive:** Impact-Matrix unter 768 px als Liste; mobile Seitenleiste; geprüft bei 375 px.
- **Darstellung:** hell, dunkel oder System (Cookie `appearance`).
- **Landingpage:** Einblendungen nur mit `motion-safe:`, keine neue Animationsbibliothek (`tw-animate-css`, IntersectionObserver-Hook).

---

## 18. Tests und Qualitätssicherung

| Ebene         | Werkzeug                            | Umfang                                                                                                                                                                                                                                                      |
| ------------- | ----------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Unit (PHP)    | PHPUnit, `tests/Unit`               | Domain-Klassen (Parser, Validator, Normalizer, Regeln, Impact, Urteil, KI-Validator, Vorlagen), Changelog-Renderer                                                                                                                                          |
| Fixtures      | `tests/Fixtures/specs`              | `DiffEngineFixtureTest`: 57 Fälle (3 je Regel + 3 Engine-Fälle, inkl. Demo) im strikten Modus; weitere Fixtures für Normalizer, ungültige Dateien und den Changelog-Snapshot                                                                                |
| Feature (PHP) | PHPUnit, `tests/Feature`            | Upload, Jobs, Policies und Isolation, Rate Limits, CI-Endpunkt, Tokens, Export/Löschung, KI-Hinweis inkl. Ollama mit simulierten Antworten, Demo, Sicherheit (CSRF, Logging, privater Speicher), Stabilisierung (`Stability/`), Feature-Runde (`Features/`) |
| Frontend      | Vitest, `resources/js/**/*.test.ts` | Filter, Location, Schweregrade, Baum-Auswahl, Kurzinfo, i18n                                                                                                                                                                                                |
| E2E           | Playwright, `e2e/`                  | Hauptablauf (registrieren → hochladen → Consumer → Vergleich → Impact), axe ohne serious/critical in hell und dunkel, Screenshots für die Doku                                                                                                              |
| Statisch      | Pint, PHPStan, `tsc`, `vp check`    | Formatierung, Typen, Lint                                                                                                                                                                                                                                   |

**Stand 07.11.2026 (R13–R18):** PHPUnit 455 Tests (446 bestanden, 9 übersprungen), Vitest 43; Pint, PHPStan, `tsc`, Lint und Build grün. Playwright zuletzt am 06.11.2026 mit 4 grünen Tests.

**Befehle:**

```powershell
composer test                               # Pint, Typprüfung, PHPUnit
php artisan test                            # nur PHPUnit (ohne das 300-s-Limit von composer)
npx vitest run
npx playwright test --project=chromium      # braucht .env.e2e; E2E_PORT setzen, falls 8001 belegt
```

**CI** (`.github/workflows/ci.yml`): Job `tests` mit PHP 8.4 und 8.5 gegen einen MariaDB-Service (Build, `composer test`, Vitest), danach Job `e2e` mit Playwright. Er läuft erst, wenn das Repository auf GitHub liegt (OP-3).

**Testentwicklung:** Die Fixture-Suite wurde zuerst rot eingecheckt und dann grün implementiert (TDD-Nachweis in README und `PROGRESS.md`).

---

## 19. Konfiguration, Betrieb und Deployment

### 19.1 Voraussetzungen

PHP 8.4/8.5 (mit `pdo_mysql`, `intl`, `mbstring`, `fileinfo`, `zip`; `upload_max_filesize` ≥ 4M), Composer, Node 22, Docker Desktop.

### 19.2 Lokal starten

```powershell
docker compose up -d --wait        # MariaDB 11.8 auf 127.0.0.1:3307
copy .env.example .env             # DB-Zugang eintragen
composer setup                     # install, key:generate, migrate, npm install, build
php artisan migrate --seed         # Demo-Daten
composer run dev                   # Server, Queue-Worker, Vite
```

Ohne `composer run dev` müssen Server und Worker getrennt laufen: `php artisan serve` und `php artisan queue:work --tries=1 --timeout=120`. Für die Bereinigung hängender Vergleiche zusätzlich `php artisan schedule:work`.

Ob Worker und Scheduler laufen, zeigt **`/status`** (Sidebar unten). Für ein Monitoring liefert `GET /status.json` (angemeldet) `status` (`ok`/`warning`/`error`), `worker`/`scheduler` (`last_seen_at`, `age_seconds`), `pending` (`count`, `oldest_age_seconds`) und `failed` (`count`); bei `error` antwortet der Endpunkt mit HTTP 503. Die Lebenszeichen liegen im Cache (`CACHE_STORE=database`); ein `cache:clear` setzt sie zurück, bis Worker bzw. Scheduler sich wieder melden (≤ 30 s bzw. ≤ 1 min).

### 19.3 Wichtige Umgebungsvariablen

| Variable                                             | Bedeutung                                    |
| ---------------------------------------------------- | -------------------------------------------- |
| `APP_ENV`, `APP_DEBUG`, `APP_URL`                    | Laravel-Standard                             |
| `DB_*`                                               | MariaDB-Zugang (lokal Port 3307)             |
| `QUEUE_CONNECTION=database`                          | Datenbank-Queue (E2E: `sync`)                |
| `DB_QUEUE_RETRY_AFTER`                               | Standard 180 s                               |
| `SESSION_DRIVER=database`, `CACHE_STORE=database`    | Sitzungen und Cache in der Datenbank         |
| `MAIL_MAILER=log`                                    | Mails nur im Log                             |
| `CONTRACTLENS_DEMO_LOGIN`                            | Demo-Login an/aus                            |
| `CONTRACTLENS_DEMO_MODE`                             | `shared` (festes Konto) oder `visitor`       |
| `CONTRACTLENS_DEMO_LIFETIME_HOURS`, `…_MAX_VISITORS` | Lebensdauer (24) und Obergrenze (200)        |
| `CONTRACTLENS_REGISTRATION`                          | Selbstregistrierung an/aus (Standard an)     |
| `TRUSTED_PROXIES`                                    | IPs eines vorgelagerten Proxys               |
| `CONTRACTLENS_AI_DRIVER`                             | `fake` (Standard) oder `ollama`              |
| `CONTRACTLENS_TREE_CACHE_STORE`                      | Cache-Store des Baum-Index (Standard `file`) |
| `OLLAMA_BASE_URL`, `OLLAMA_MODEL`                    | lokales Ollama                               |

Fachliche Grenzen, Urteils-Schwellen, Feature-Schalter und KI-Limits stehen in `config/contractlens.php` (Abschnitte 4.2, 7.1, 7.6, 8).

### 19.4 Deployment

Seit 01.12.2026 gibt es ein Produktions-Setup für eine öffentliche Demo: `Dockerfile` (FrankenPHP mit Caddy, automatisches HTTPS), `docker-compose.prod.yml` mit den Diensten `web`, `worker`, `scheduler` und `mariadb` (alle `restart: unless-stopped`) und die Vorlage `.env.production.example`. Anleitung: [deployment.md](deployment.md). Lokal geprüft wurden Build, alle Dienste, Demo-Login, Upload über den Worker, `/status` und der Neustart; ein echtes HTTPS-Zertifikat und der Betrieb auf einem Linux-Server sind noch nicht geprüft.

Seit 24.12.2026 läuft dasselbe Image auch in einem einzigen Container mit Postgres (Rolle `all`, gedacht für Render Free und Neon): [deployment-render.md](deployment-render.md), Entscheidungen in [ADR 0002](adr/0002-render-und-postgres.md) und [ADR 0003](adr/0003-spec-ablage.md). Eine Live-URL gibt es noch nicht.

---

## 20. Bekannte Einschränkungen und offene Punkte

### 20.1 Fachliche Grenzen (README „Grenzen“)

- nur interne `$ref`; kein Swagger 2.0, keine OpenAPI 3.2 (werden mit Meldung abgelehnt)
- `oneOf`/`anyOf` werden nur über ihre Varianten verglichen (R18, potential), nicht Feld für Feld; neue Varianten und ein Wechsel zwischen Komposition und festem Typ werden nicht gemeldet
- ignorierte Schlüsselwörter: u. a. `additionalProperties`, `not`, `discriminator`, `multipleOf`; `pattern`, `format` und Grenzen nur auf der Request-Seite (R14)
- R13 vergleicht nur Namen und Scopes der Security-Schemata, nicht deren Definition; fällt nur eine von mehreren Alternativen weg, ist das potential
- **Hinzufügungen** (neue Operation, neues optionales Feld, neuer Statuscode) werden nicht gemeldet
- nur JSON-Medientypen; Parameter-Schemas werden flach verglichen
- Vergleich immer nur „vorherige geparste Version → neue Version“, keine frei wählbaren Paare
- Akzeptanzen gelten ohne Opt-in nur für einen Vergleich und nicht im CI-Endpunkt; mit Opt-in je API auch in Folgevergleichen und CI

### 20.2 Technische Einschränkungen

- APIs und Versionen lassen sich nicht einzeln löschen oder bearbeiten, nur über die Kontolöschung (bewusste Entscheidung, Playbook §2.3).
- Der CI-Endpunkt unterscheidet unbekannte API (404) und falsches Token (401). Ob ein Slug existiert, ist damit erkennbar; der Zufallsanteil im Slug erschwert das Raten.
- Der Reaper wirkt nur bei laufendem Scheduler. Ob er läuft, zeigt `/status`.
- Systemstatus: Die Lebenszeichen sagen nur, dass **ein** Worker bzw. Scheduler lebt, nicht wie viele und nicht auf welcher Queue. Ein Job, der länger als 2 min läuft, kann den Worker kurz als „nicht gesehen“ erscheinen lassen (Timeout ist 120 s). `/status.json` braucht eine Sitzung; ohne Login gibt es `GET /health` mit drei Statuswörtern.
- CI-Tokens: Die Laufzeit eines rotierten Tokens wird aus `created_at`/`expires_at` abgeleitet und auf 30/90/180 Tage gerundet. Abgelaufene Tokens bleiben als Datensatz erhalten (wie widerrufene). Es gibt keine Benachrichtigung vor dem Ablauf außer der Warnung auf der Tokens-Seite.
- Feature-Schalter nur in der Konfigurationsdatei, nicht über `.env`.
- Baum-Performance (OP-5, erledigt 2026-11-06): Wurzeln und Kinder kommen seitenweise (200), der Baum-Index liegt je Version im Cache (Datei-Store, Schlüssel mit `Fingerprints::FORMAT`, Index-Revision, Version, `spec_hash`, `updated_at`) und wird nach der Analyse vorgewärmt. Bei 2 000 Operationen: `consumers.edit` ca. 0,2–0,4 s statt 2,5–5,1 s, Props 29 KB statt 280 KB, Teil-Requests 0,1–0,3 s statt 1,2–2,4 s (Messtest `TreePerformanceTest`). Restgrenze: Fehlt der Index (Cache geleert), braucht der erste Aufruf weiter ca. 2 s; die Suche liefert höchstens 50 Treffer ohne Paging.
- Auf langsamen Rechnern bricht `composer test` PHPUnit nach 300 s ab; dann `php artisan test` direkt nutzen.

### 20.3 Projektstatus und bewusst offene Punkte (Stand 05.12.2026)

**Version 1.0 ist abgeschlossen.** Code, Tests und Doku liegen öffentlich auf GitHub (`Angelorogerson/contractlens`), die CI ist grün, Lizenz MIT. Ausprobieren ohne Server: `docker compose -f docker-compose.demo.yml up -d --build` (Port 8088), Ablauf wie im Betrieb (Web, Worker, Scheduler, MariaDB).

Erledigt seit dem ersten Stand: GitHub-Repository und CI (OP-3/OP-9), Lizenz (OP-8), alle Branches in `main`, Sicherheits-Updates der Abhängigkeiten, Besucher-Demo, Docker-Betrieb.

Bewusst nicht umgesetzt:

- **Öffentliches Hosting:** seit 24.12.2026 vorbereitet, aber noch nicht bereitgestellt. Audit und Freigabestand: [audit/AUDIT-2026-12.md](audit/AUDIT-2026-12.md).
- **Echter Lauf mit Ollama (OP-7):** nur mit simulierten Antworten getestet; Standard ist der Fake-Generator.
- **Handprüfung der Fixture-Erwartungen und des Changelog-Snapshots (OP-4/OP-6).**
- **Video (OP-10):** optional, Skript in `docs/video-script.md`.
- **Mailversand:** `MAIL_MAILER=log`, „Passwort vergessen“ schreibt den Link nur ins Log und lässt sich mit `CONTRACTLENS_PASSWORD_RESET=false` abschalten.
- `upload_max_filesize` lokal (OP-1): betrifft nur die lokale PHP-Installation; das Docker-Image setzt 4 MB.

### 20.4 Zurückgestellte Ideen

Mehrere Änderungen auf einmal akzeptieren; Löschen und Bearbeiten einzelner APIs und Versionen; Vergleich frei wählbarer Versionspaare; Hinzufügungen melden (neue Operationen und Felder).

---

## 21. Weiterführende Dokumente

| Dokument                                                              | Inhalt                                                        |
| --------------------------------------------------------------------- | ------------------------------------------------------------- |
| [README.md](../README.md)                                             | Kurzüberblick, Schnellstart, Regeln, CI-Nutzung               |
| [docs/rules.md](rules.md)                                             | Regeln mit Randfällen und Fixture-Ordnern                     |
| [docs/architecture.md](architecture.md)                               | Architekturdiagramm                                           |
| [docs/adr/0001-eigene-diff-engine.md](adr/0001-eigene-diff-engine.md) | Entscheidung für die eigene Engine                            |
| [docs/schemas/](schemas/)                                             | JSON-Schemas der CI-Antwort und des Migrationshinweises       |
| [docs/BUILD_PLAYBOOK.md](BUILD_PLAYBOOK.md)                           | Verbindliche Spezifikation, nach der gebaut wurde             |
| [PROGRESS.md](../PROGRESS.md)                                         | Arbeitsprotokoll, Entscheidungen, Abweichungen, offene Punkte |
| [docs/stabilisierung-2026-11.md](stabilisierung-2026-11.md)           | Stabilisierungsrunde (Jobs, Sicherheit, A11y)                 |
| [docs/features-2026-11.md](features-2026-11.md)                       | Feature-Runde F1–F13 mit Gate und Testanleitung               |
| [docs/landingpage-2026-11.md](landingpage-2026-11.md)                 | Landingpage, Designentscheidungen, Belege                     |
| [docs/video-script.md](video-script.md)                               | Drehbuch für das Präsentationsvideo                           |
