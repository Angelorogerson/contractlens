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
        'base_unavailable' => 'Die Basisversion muss neu analysiert werden, ihre Spezifikationsdatei ist aber nicht mehr lesbar. Lade die Version erneut hoch.',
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
    'demo' => [
        'full' => 'Gerade sind sehr viele Demo-Konten offen. Bitte versuche es in einigen Minuten noch einmal.',
        'expired' => 'Dein Demo-Konto ist abgelaufen und wurde mit allen Daten gelöscht. Du kannst jederzeit eine neue Demo starten.',
        'api_description' => 'Bestellungen und Positionen',
        'locked' => 'Im Demo-Konto lassen sich Kontodaten, Passwort und Anmeldeverfahren nicht ändern.',
    ],
    'quota' => [
        'apis' => 'Die Obergrenze von :max APIs je Konto ist erreicht.',
        'versions' => 'Die Obergrenze von :max Versionen je Konto ist erreicht.',
        'consumers' => 'Die Obergrenze von :max Consumern je Konto ist erreicht.',
        'tokens' => 'Die Obergrenze von :max CI-Tokens je Konto ist erreicht.',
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
    'tree' => [
        'param' => 'Parameter',
        'response' => 'Responses',
        'items' => '[] Elemente',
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
    // Fingerprints älterer Formate werden aus der gespeicherten Datei neu erzeugt (Fingerprints::FORMAT).
    'fingerprints' => [
        'source_missing' => 'Version „:label“ muss für die neuen Regeln neu analysiert werden, ihre Spezifikationsdatei fehlt aber. Lade die Version erneut hoch.',
        'source_invalid' => 'Version „:label“ muss für die neuen Regeln neu analysiert werden, ihre Spezifikationsdatei lässt sich aber nicht mehr verarbeiten. Lade die Version erneut hoch.',
    ],
];
