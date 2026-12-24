# ADR 0002: Öffentliche Demo auf Render Free mit Postgres bei Neon

- Status: angenommen, noch nicht bereitgestellt
- Datum: 2026-12-24
- Kontext: ContractLens soll über einen öffentlichen Link gezeigt werden, ohne laufende Kosten. Das bisherige Setup braucht einen Server mit vier Diensten und MariaDB.
- Entscheidung: Ein Container auf Render Free mit Webserver, Worker und Zeitplan (Rolle `all` in `docker/entrypoint.sh`), Datenbank bei Neon (Postgres). MariaDB bleibt die Datenbank für Entwicklung und Compose; die CI prüft beide.
- Alternativen:
  1. eigener Linux-Server mit `docker-compose.prod.yml`: schneller und ohne Schlafpause, aber kostenpflichtig und mit Wartung. Bleibt möglich.
  2. nur Docker und Video: kein Aufwand, aber niemand kann die App mit einem Klick testen.
- Konsequenzen:
  + keine laufenden Kosten, HTTPS und Bereitstellung aus GitHub
  + derselbe Code auf zwei Datenbanken geprüft
  − 512 MB und 0,1 CPU: Alles Teure beim Start liegt vorbereitet im Image (Bytecode-Cache), Messwerte stehen im Audit
  − der Dienst schläft nach 15 Minuten ohne Besuch; der erste Aufruf danach dauert deutlich länger
  − die Platte ist flüchtig, deshalb [ADR 0003](0003-spec-ablage.md)
  − kein Dauer-Ping gegen das Einschlafen: Er verbraucht die Freistunden aller Dienste im Konto und hält die Datenbank wach
