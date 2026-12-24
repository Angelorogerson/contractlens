<?php

return [
    'syntax' => [
        'yaml' => 'YAML-Syntaxfehler.',
        'yaml_line' => 'Zeile :line: YAML-Syntaxfehler.',
        'json' => 'JSON-Syntaxfehler (:detail).',
        'json_line' => 'Zeile :line: JSON-Syntaxfehler (:detail).',
    ],
    'limit' => [
        'size' => 'Die Datei ist größer als 2 MB.',
        'depth' => 'Die Spezifikation ist zu tief verschachtelt (max. 64 Ebenen).',
        'nodes' => 'Die Spezifikation ist zu groß (max. 200.000 Elemente).',
        'yaml_aliases' => 'Zu viele YAML-Aliase.',
        'ref_depth' => '`$ref`-Kette zu tief (max. 50).',
        'fingerprints' => 'Die Spezifikation ist zu komplex (max. 20.000 Einträge).',
        'schema_work' => 'Die Spezifikation verschachtelt `allOf` und `$ref` zu stark und lässt sich nicht in vertretbarer Zeit auswerten.',
        'fingerprint_bytes' => 'Die Spezifikation ergibt zu viele Daten (max. 8 MB nach dem Auflösen aller Verweise).',
        'location' => 'Ein Pfad oder Feldname ist zu lang (max. 1.024 Zeichen je Ort).',
        'nul' => 'Die Spezifikation enthält ein NUL-Zeichen.',
    ],
    'validation' => [
        'invalid' => 'Die Spezifikation ist ungültig.',
        'root_not_object' => 'Die Datei muss ein OpenAPI-Objekt enthalten.',
        'swagger2' => 'Swagger/OpenAPI 2.0 wird nicht unterstützt. Bitte nach OpenAPI 3.0 oder 3.1 konvertieren.',
        'openapi_missing' => 'Pflichtfeld `openapi` fehlt.',
        'openapi_unsupported' => 'OpenAPI-Version :version wird nicht unterstützt (nur 3.0.x und 3.1.x).',
        'paths_missing' => 'ContractLens benötigt das Feld `paths`.',
        'paths_empty' => '`paths` enthält keine Pfade.',
        'path_slash' => 'Pfad muss mit `/` beginnen.',
        'path_item' => 'Pfadeintrag muss ein Objekt sein.',
        'ref_external' => 'Externe Referenz wird nicht unterstützt (nur `#/…`).',
        'ref_unresolvable' => 'Referenz :ref existiert nicht.',
        'responses' => '`responses` muss ein Objekt sein.',
        'path_duplicate' => 'Pfad ist gleichwertig zu :other (nur Platzhalternamen unterscheiden sich).',
    ],
    'upload' => [
        'duplicate' => 'Diese Spezifikation wurde bereits als Version :label hochgeladen.',
        'binary' => 'Die Datei ist keine Textdatei (UTF-8).',
        'file_extension' => 'Erlaubt sind .json, .yaml und .yml.',
        'too_large' => 'Die Datei ist größer als 2 MB.',
    ],
    'analysis' => [
        'unexpected' => 'Die Analyse ist unerwartet fehlgeschlagen. Bitte lade die Datei erneut hoch.',
        'stale' => 'Die Analyse wurde nicht abgeschlossen, zum Beispiel wegen eines Neustarts. Bitte lade die Datei erneut hoch.',
    ],
    'location' => [
        'invalid' => 'Ungültiger Pfad. Beispiel: GET /orders/{id} > response.200.items[].price',
    ],
];
