# Stabilisierungsrunde November 2026

Branch `stabilisierung` (von `main` @ `2fe517d`). Ziel: die bestehende App ohne Neuentwicklung stabiler, verständlicher und präsentationsreif machen – Stabilität vor Veränderung, kleine nachvollziehbare Commits.

## Vorgehen

1. **Baseline** vor jeder Änderung: `composer test` (Pint, PHPStan, PHPUnit 364 bestanden / 9 übersprungen), Vitest 37, `tsc`, `vp check`, `npm run build` – alles grün.
2. **Analyse durch sieben spezialisierte, nur lesende Agents** (keine Paralleländerungen):
   Inventur/Architektur · Produkt/Kernabläufe · UI/A11y/Responsive · Frontend-Logik · Backend/Daten · KI · Sicherheit/Datenschutz.
3. **Umsetzung zentral** in drei thematischen Commits, jeweils mit Tests.
4. **Unabhängiger Review** des gesamten Diffs durch einen weiteren Agenten; drei Befunde direkt behoben.
5. **Browser-Durchlauf** des Kernablaufs (Demo-Login → API anlegen → Beispiel v1/v2 → Vergleich → Consumer → Impact-Matrix → KI-Hinweis), hell/dunkel, 375 px; Konsole ohne Fehler; Header per `curl` geprüft.

## Wichtigste Befunde und Maßnahmen

| Priorität      | Befund                                                                                                                                                      | Maßnahme                                                                                                                                 |
| -------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| Stabilität     | `retry_after` (90 s) kleiner als Job-Timeout (120 s): Job konnte doppelt laufen, `failed()` überschrieb fertige Ergebnisse                                  | `retry_after` 180 s, Vergleich wird atomar beansprucht, `failed()` nur für laufende Vergleiche                                           |
| Stabilität     | Zwei schnelle Uploads: wurde v2 vor v1 fertig, fehlte der Vergleich v1 → v2 dauerhaft                                                                       | Vergleich wird nachgeholt; Zeitleiste zeigt den neuesten Vergleich je Version                                                            |
| Stabilität     | KI-Job ohne `failed()`, Timeout zu knapp: UI wartete endlos auf „Wird erzeugt …“                                                                            | Standardtexte auch bei Abbruch, HTTP-Timeout 30 s, Job 90 s                                                                              |
| Stabilität     | Polling lief bei Serverfehlern endlos (Fehler-Modal alle 2 s) und überlappte                                                                                | `useStatusPoll`: Modus `rest`, Stopp bei Fehlern und nach Zeitlimit, Hinweis mit „Erneut prüfen“                                         |
| Sicherheit     | Feature-Schalter nur im Frontend; Endpunkte blieben erreichbar                                                                                              | Middleware `feature:*` → 404                                                                                                             |
| Sicherheit     | Keine Sicherheits-Header                                                                                                                                    | `nosniff`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS bei HTTPS                                                    |
| Sicherheit     | CI-Rate-Limit mit wechselnden Tokens umgehbar                                                                                                               | zusätzliches Limit je IP                                                                                                                 |
| Datenschutz    | Sitzungen anderer Geräte blieben nach Kontolöschung                                                                                                         | werden mitgelöscht                                                                                                                       |
| KI             | Validator ließ doppelte IDs und Steuer-/Bidi-Zeichen zu; Prompt markierte Spec-Werte nicht als Daten                                                        | Validierung verschärft, Prompt ergänzt, keine Redirects                                                                                  |
| KI/Transparenz | Fake-Ausgabe erschien als „Herkunft: fake“, echte KI-Ausgabe ohne Kennzeichnung                                                                             | „regelbasierte Standardtexte“ bzw. Badge „KI-Vorschlag – ungeprüft“                                                                      |
| Frontend       | Doppelklick in Bestätigungsdialogen löste zwei DELETEs aus; Baumsuche zeigte veraltete Antworten und Fehler als „keine Treffer“; Kopieren scheiterte still  | behoben                                                                                                                                  |
| Nutzerführung  | Ohne eigene OpenAPI-Datei kam man nicht weiter; Leerzustände ohne Aktion; kein Rückweg vom Consumer zum Ergebnis; Urteil unerklärt                          | Beispiel v1/v2 einfügbar, Aktions-Buttons, Link „Zur Impact-Matrix“, Erklärzeile im Urteil, drei Schritte auf Start- und Dashboard-Seite |
| Accessibility  | Fokusring ~1,9:1, rote Texte im Dark Mode kaum lesbar, Retry-Button im Baum per Tastatur unbedienbar, englische Screenreader-Texte, zu breite Live-Regionen | behoben                                                                                                                                  |
| Aufräumen      | ungenutzter Starter-Kit-Code mit Links auf Laravel-Repo/Docs                                                                                                | entfernt                                                                                                                                 |

## Bewusst nicht geändert (mit Begründung)

- **Demo-Login nur lokal/e2e**: bewusste Sicherheitsentscheidung; die App wird laut Projektentscheidung nur lokal und per Video gezeigt.
- **CI-Endpunkt unterscheidet 404/401** (Slug-Existenz erkennbar): dokumentiertes API-Verhalten, Slug hat 36⁶ Zufallsanteil; Änderung würde Tests und Doku-Vertrag brechen.
- **Kein Löschen/Bearbeiten von APIs und Versionen**: im Build-Playbook (§2.3) bewusst ausgeschlossen; nur mit einer neuen Produktentscheidung angehen.
- **Kein Reaper für hängende `running`-Vergleiche nach Worker-Absturz**: die UI zeigt jetzt einen Hinweis statt endlos zu laden; ein Scheduler-Befehl wäre der nächste Schritt.
- **Passkeys/2FA aus dem Starter-Kit**: funktionieren, bleiben.

## Ergebnis

- PHPUnit: 384 Tests (375 bestanden, 9 übersprungen wie in der Baseline) – 11 neue Tests in `tests/Feature/Stability` und `tests/Unit/Domain/Ai`
- Vitest 37, `tsc`, `vp check`, Build: grün
- E2E (Playwright): siehe Abschlussbericht im Chat

## Offen für dich

- Die Punkte aus `PROGRESS.md` → „Offene Punkte“ (Push/CI, Video, Lizenz, Ollama-Lauf) bleiben unverändert offen.
- Beim Browser-Test wurde in der lokalen Entwicklungs-DB unter dem Demo-Konto die API „Review Test API“ mit Consumer „Mobile-App“ angelegt. Entfernen geht mit `php artisan migrate:fresh --seed` (setzt alle lokalen Daten zurück).
