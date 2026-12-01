# ADR 0001: Eigene Diff-Engine statt Bibliothek

- Status: angenommen
- Datum: 2026-10-21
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
- Belege: Fixture-Suite tests/Fixtures/specs (39 Fälle), Commit S-06 (rot, `501387b`) → S-13 (grün, `09b7b4c`)
