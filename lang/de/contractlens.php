<?php

return [
    'api' => [
        'created' => 'API angelegt.',
    ],
    'ci' => [
        'invalid_token' => 'Token ungültig oder widerrufen.',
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
    'acceptance' => [
        'carried_reason' => '[übernommen] :reason',
        'opt_in_saved' => 'Einstellung gespeichert.',
        'revoked' => 'Übernommene Akzeptanz widerrufen.',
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
    'token' => [
        'created' => 'CI-Token erzeugt.',
        'revoked' => 'CI-Token widerrufen.',
    ],
    'version' => [
        'uploaded' => 'Version hochgeladen – Analyse läuft',
    ],
];
