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
        'base_unavailable' => 'Die Basisversion muss neu analysiert werden, ihre Spezifikationsdatei ist aber nicht mehr lesbar. Lade die Version erneut hoch.',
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
    'token' => [
        'created' => 'CI-Token erzeugt.',
        'revoked' => 'CI-Token widerrufen.',
    ],
    'version' => [
        'uploaded' => 'Version hochgeladen – Analyse läuft',
    ],
    // Fingerprints älterer Formate werden aus der gespeicherten Datei neu erzeugt (Fingerprints::FORMAT).
    'fingerprints' => [
        'source_missing' => 'Version „:label“ muss für die neuen Regeln neu analysiert werden, ihre Spezifikationsdatei fehlt aber. Lade die Version erneut hoch.',
        'source_invalid' => 'Version „:label“ muss für die neuen Regeln neu analysiert werden, ihre Spezifikationsdatei lässt sich aber nicht mehr verarbeiten. Lade die Version erneut hoch.',
    ],
];
