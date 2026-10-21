<?php

return [
    'syntax' => [
        'yaml' => 'YAML-Syntaxfehler.',
        'json' => 'JSON-Syntaxfehler (:detail).',
    ],
    'limit' => [
        'size' => 'Die Datei ist größer als 2 MB.',
        'depth' => 'Die Spezifikation ist zu tief verschachtelt (max. 64 Ebenen).',
        'nodes' => 'Die Spezifikation ist zu groß (max. 200.000 Elemente).',
        'yaml_aliases' => 'Zu viele YAML-Aliase.',
        'ref_depth' => '`$ref`-Kette zu tief (max. 50).',
        'fingerprints' => 'Die Spezifikation ist zu komplex (max. 20.000 Einträge).',
    ],
    'validation' => [
        'invalid' => 'Die Spezifikation ist ungültig.',
        'root_not_object' => 'Die Datei muss ein OpenAPI-Objekt enthalten.',
    ],
    'location' => [
        'invalid' => 'Ungültiger Pfad. Beispiel: GET /orders/{id} > response.200.items[].price',
    ],
];
