# ADR 0003: Spezifikationen wahlweise als Datei oder in der Datenbank

- Status: angenommen
- Datum: 2026-12-24
- Kontext: Hochgeladene Spezifikationen lagen nur auf der Platte. Auf Hosts mit flüchtiger Platte wären sie nach jedem Neustart weg; Analyse, Export und Neuberechnung schlügen dann fehl.
- Entscheidung: Ein kleiner Dienst (`App\Services\SpecStore`) kapselt den Zugriff. `CONTRACTLENS_SPEC_STORE=disk` (Standard, unverändert) oder `database` (Tabelle `spec_files`).
- Alternativen:
  1. Objektspeicher (S3, R2): sauberer für große Mengen, aber ein weiterer Dienst mit Konto und Schlüsseln.
  2. Rohdatei nicht aufheben: bricht Export und Neuberechnung bei neuem Fingerprint-Format.
- Konsequenzen:
  + keine Datei geht bei einem Neustart verloren, keine zusätzlichen Zugangsdaten
  − Datenbank wächst mit den Uploads; Mengengrenzen je Konto und die Löschung nach 24 Stunden begrenzen das
  − ein Wechsel des Treibers verschiebt vorhandene Dateien nicht
