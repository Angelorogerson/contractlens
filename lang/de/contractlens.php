<?php

return [
    'api' => [
        'created' => 'API angelegt.',
    ],
    'ci' => [
        'invalid_token' => 'Token ungültig, widerrufen oder abgelaufen.',
        'not_found' => 'API nicht gefunden.',
        'no_base_version' => 'Die API hat noch keine analysierte Version als Basis.',
        'invalid_spec' => 'Die Spezifikation ist ungültig.',
        'rate_limited' => 'Zu viele Anfragen. Bitte warte eine Minute.',
    ],
    'ai' => [
        'opt_in_required' => 'KI-Hinweise sind für diese API nicht erlaubt. Aktiviere das Opt-in auf der API-Seite.',
        'requested' => 'Migrationshinweis wird erzeugt …',
        'opt_in_saved' => 'Einstellung gespeichert.',
    ],
    'change' => [
        'already_accepted' => 'Diese Änderung ist bereits akzeptiert.',
    ],
    'comparison' => [
        'unexpected' => 'Der Vergleich ist unerwartet fehlgeschlagen. Starte ihn erneut oder lade die Version noch einmal hoch.',
        'stale' => 'Der Vergleich wurde nicht abgeschlossen (Queue-Worker abgebrochen?). Starte ihn erneut.',
        'retried' => 'Vergleich wird erneut gestartet.',
        'not_retryable' => 'Nur fehlgeschlagene Vergleiche können erneut gestartet werden.',
    ],
    'consumer' => [
        'created' => 'Consumer angelegt.',
        'updated' => 'Consumer gespeichert.',
        'deleted' => 'Consumer gelöscht.',
    ],
    'usage' => [
        'confirmed' => 'Nutzung als unverändert bestätigt.',
        'no_version' => 'Es gibt noch keine analysierte Version, gegen die die Liste aufgelöst werden kann.',
        'too_many_lines' => 'Die Liste darf höchstens :max Einträge enthalten.',
    ],
    'token' => [
        'created' => 'CI-Token erzeugt.',
        'revoked' => 'CI-Token widerrufen.',
        'rotated' => 'Neues CI-Token erzeugt. Das alte gilt noch 24 Stunden.',
        'not_rotatable' => 'Widerrufene oder abgelaufene Tokens lassen sich nicht rotieren. Erzeuge ein neues Token.',
    ],
    'version' => [
        'uploaded' => 'Version hochgeladen – Analyse läuft',
    ],
];
