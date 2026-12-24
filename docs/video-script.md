# Demo-Video: Drehbuch

Zwei Fassungen, beide ohne Ton und ohne Musik, mit deutschen Einblendungen, 1920 × 1080, 30 fps:

- **Kurzfassung (ca. 90 s)** für LinkedIn und Bewerbungen
- **Langfassung (ca. 3 min)** für README und Gespräche

Das Video entsteht per Skript aus der echten App der lokalen Docker-Demo, nicht aus einer Bildschirmaufnahme von Hand. So ist es reproduzierbar und zeigt genau den Stand, den ein Arbeitgeber mit `docker-compose.demo.yml` selbst startet.

## Neu erzeugen

```bash
docker compose -f docker-compose.demo.yml down -v
docker compose -f docker-compose.demo.yml up -d --build --wait
node video/record.mjs short
node video/record.mjs long
```

Ergebnis in `video/out/` (nicht im Repository): `contractlens-demo-90s.webm`, `contractlens-demo-3min.webm` und je ein Vorschaubild. Aufnahme mit dem Chrome-Screencast von Playwright, kodiert als VP9 mit dem ffmpeg, das Playwright mitbringt. Titelkarten, Untertitel, Mauszeiger und Hervorhebungen kommen aus `video/overlay.js` und werden nur während der Aufnahme eingeblendet; der Code der App bleibt unverändert.

## Gestaltung

- **Ein Gedanke pro Szene**, höchstens zwei Zeilen Text, mindestens 3 Sekunden Lesezeit
- **Markenfarben und Logo der App** (Indigo, Systemschrift), dunkle Titelkarten, helle App
- **Hervorhebung** des Elements, um das es gerade geht; der Rest wird abgedunkelt
- **Nummerierte Schritte 1–4** wie in der App und auf der Landingpage: Hochladen, Vergleichen, Zuordnen, Entscheiden
- **Nur echte Zahlen** aus dem Projekt: 18 Regeln, 58 Fixture-Fälle, über 600 automatisierte Tests (PHPUnit, Vitest, Playwright)

## Kurzfassung

| Szene         | Bild                                                                                | Einblendung                                                                                   |
| ------------- | ----------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------- |
| Hook          | Titelkarte mit Logo                                                                 | „Ein Feld ändert sich – wer bricht?“                                                          |
| Problem       | Karte mit acht Diff-Zeilen; sechs verblassen, zwei werden als „Mobile-App“ markiert | „Diff-Listen sind lang. Die meisten Änderungen treffen niemanden.“                            |
| Lösung        | Landingpage, Klick auf „Demo ansehen“                                               | „ContractLens verbindet den Diff mit dem Wissen, wer welches Feld nutzt.“                     |
| 1 Hochladen   | Version v3 als Text einfügen; v3 macht `limit` und `quantity` zur Pflicht           | „Eine neue Version der OpenAPI-Spezifikation“                                                 |
| 2 Vergleichen | Versionsliste, v3 läuft live durch hochgeladen → geparst → verglichen               | „18 feste Regeln, im Hintergrund vom Queue-Worker berechnet“                                  |
| 3 Zuordnen    | Nutzungsbaum des Web-Shops                                                          | „Jeder Consumer markiert, was er wirklich nutzt“                                              |
| 4 Entscheiden | Impact-Matrix: Urteilsbanner, dann die Matrix                                       | „Blockieren – Breaking Changes treffen den Web-Shop“, „Die Mobile-App ist nicht betroffen“    |
| Technik       | Karte mit Stack und Kennzahlen                                                      | Laravel 13, PHP 8.5, React 19, TypeScript, Inertia, Tailwind, MariaDB, Docker, GitHub Actions |
| Abspann       | Name, Repository, Startbefehl                                                       |                                                                                               |

## Zusätzlich in der Langfassung

| Szene           | Bild                                                                  | Einblendung                                              |
| --------------- | --------------------------------------------------------------------- | -------------------------------------------------------- |
| Nachvollziehbar | Diff-Ansicht, Suche „quantity“, Details mit vorher/nachher            | „Jede Meldung ist nachvollziehbar“                       |
| Akzeptieren     | Dialog mit Begründung, danach rechnet das Urteil neu                  | „Abgestimmt? Dann akzeptieren.“                          |
| Release-Gate    | Karte mit `curl`-Aufruf und JSON-Antwort                              | „Das gleiche Urteil in der CI-Pipeline“                  |
| Architektur     | Kette Parser → Validator → Normalizer → Diff-Engine → Impact → Urteil | „Ein fachlicher Kern ohne Framework“                     |
| Qualität        | Kennzahlen und Auszug der Fixture-Suite                               | „Jede Regel mit drei Testfällen – zuerst rot, dann grün“ |
| Responsiv       | Impact-Seite auf 390 px im Handyrahmen                                | „Auch auf dem Handy lesbar“                              |
| Ehrlich bleiben | Grenzen und Entstehung mit KI-Unterstützung                           |                                                          |

## Hochladen

- **LinkedIn:** Beitrag mit Video oder unter Profil → Projekte als Medium. Falls LinkedIn WebM ablehnt, die Datei einmal in MP4 umwandeln (z. B. über ein kostenloses Konvertierungsprogramm) oder als nicht gelistetes YouTube-Video hochladen und verlinken.
- **GitHub:** als Anhang am Release v1.0; den Link dann im README unter „Demo-Video“ eintragen.
