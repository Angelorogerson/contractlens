# Deployment: öffentliche Demo auf Render Free und Neon

Ein Container bei Render führt Webserver, Worker und Zeitplan aus, die Datenbank (Postgres) liegt bei Neon. Beide Tarife kosten nichts. Warum so: [ADR 0002](adr/0002-render-und-postgres.md). Für einen eigenen Server mit MariaDB gilt [deployment.md](deployment.md).

## Grenzen, die du kennen solltest

- Nach 15 Minuten ohne Besuch schläft der Dienst. Der nächste Aufruf wartet, bis der Container gestartet ist: lokal mit denselben Grenzen gemessen 14 bis 43 s, dazu 7 bis 12 s für die erste Seite. Für einen Beitrag auf LinkedIn hilft deshalb das Demo-Video neben dem Link.
- Render vergibt 750 Freistunden im Monat für **alle** kostenlosen Dienste eines Workspace zusammen.
- Die Tarife können sich ändern: [Render Free](https://render.com/docs/free), [Neon](https://neon.com/docs/introduction/plans).

## 1. Datenbank bei Neon

1. Projekt anlegen, Region **AWS Europe (Frankfurt)**, Postgres 17.
2. Unter **Connect** die Verbindung **ohne** Pooling wählen (Hostname ohne `-pooler`) und kopieren. Das ist `DB_URL`. Der Container öffnet nur wenige Verbindungen, und Migrationen laufen direkt am zuverlässigsten.

## 2. Schlüssel erzeugen

```bash
php artisan key:generate --show
```

Die Ausgabe ist `APP_KEY`. Nicht ins Repository schreiben. Ändert sich der Schlüssel später, werden alle Besucher abgemeldet.

## 3. Dienst bei Render

1. Den Stand auf `main` pushen und warten, bis die CI grün ist.
2. Bei Render **New → Blueprint** wählen und das Repository verbinden. Render liest `render.yaml`.
3. Die abgefragten Werte eintragen:

| Variable                                         | Wert                                                                 |
| ------------------------------------------------ | -------------------------------------------------------------------- |
| `APP_KEY`                                        | aus Schritt 2                                                        |
| `APP_URL`                                        | die Adresse des Dienstes, z. B. `https://contractlens.onrender.com`  |
| `DB_URL`                                         | aus Schritt 1                                                        |
| `CONTRACTLENS_LEGAL_NAME` und die drei folgenden | Name, Straße, Ort und E-Mail für das Impressum (öffentlich sichtbar) |

Ist der Name schon vergeben, hängt Render etwas an die Adresse an. Dann `APP_URL` im Dashboard anpassen, sonst stimmen Link-Vorschau und Weiterleitungen nicht.

Render fragt diese Werte nur beim ersten Anlegen ab. Spätere Änderungen macht man unter **Environment**. `autoDeployTrigger: checksPass` rollt nur Commits mit grüner CI aus.

## 4. Prüfen

- Im Log steht nach dem Start „Preflight bestanden.“ Fehlt etwas, steht dort, welche Variable.
- `https://…/health` antwortet mit `{"status":"ok","database":"ok","worker":"ok"}`. Direkt nach dem Aufwachen kann der Status kurz `degraded` sein.
- Startseite in Deutsch und Englisch, Impressum und Datenschutz mit deinen Angaben.
- „Demo ansehen“, danach eine eigene Datei hochladen und den Vergleich öffnen.
- **Besucheradresse:** Die Drosseln zählen je Adresse aus `CF-Connecting-IP`. Dass Render diesen Header selbst setzt und einen mitgeschickten überschreibt, ist nur aus Forenbeiträgen bekannt. So prüfen: mehr als 30 Anfragen in einer Minute an `/health` senden, jede mit einem anderen erfundenen Header `CF-Connecting-IP`. Es muss trotzdem 429 kommen.
- Link-Vorschau mit dem [Post Inspector von LinkedIn](https://www.linkedin.com/post-inspector/).

## Rollback

1. Dienst öffnen, Seite **Deploys**, beim letzten guten Stand **Rollback** wählen. Render schaltet damit das automatische Ausrollen ab.
2. Fehler beheben, danach unter **Settings** das automatische Ausrollen wieder einschalten.
3. Kostenlose Dienste behalten alte Stände nur 7 Tage. Danach hilft ein `git revert` und ein neuer Lauf.

Migrationen werden dabei nicht zurückgedreht. Alle Inhalte sind Demo-Daten mit 24 Stunden Lebensdauer; im Notfall kann die Datenbank bei Neon geleert werden, der nächste Start legt sie neu an.

## Störungen

| Anzeichen                                             | Ursache und Abhilfe                                                                               |
| ----------------------------------------------------- | ------------------------------------------------------------------------------------------------- |
| Dienst startet nicht, „APP_KEY fehlt“                 | Variable unter **Environment** setzen                                                             |
| Dienst startet nicht, Log zeigt einen Datenbankfehler | `DB_URL` prüfen: Ohne Datenbank bricht der Start bei den Migrationen ab                           |
| `/health` meldet `database: error`                    | Datenbank im Betrieb ausgefallen; bei Neon nachsehen, ob das Monatskontingent verbraucht ist      |
| `/health` meldet einen fehlenden Worker               | Log nach „worker beendet“ durchsuchen; der Worker startet von selbst neu, sonst **Manual Deploy** |
| Meldung „Die Demo ist gerade ausgelastet“             | Obergrenze `CONTRACTLENS_DEMO_MAX_VISITORS` erreicht; Konten laufen nach 24 Stunden ab            |
| Demo sofort abschalten                                | `CONTRACTLENS_DEMO_LOGIN=false` setzen oder den Dienst mit **Suspend** anhalten                   |
