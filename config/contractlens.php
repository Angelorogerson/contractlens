<?php

return [
    'limits' => [
        'max_bytes' => 2 * 1024 * 1024,
        'max_depth' => 64,
        'max_nodes' => 200_000,
        'max_ref_depth' => 50,
        'max_fingerprints' => 20_000,
        'max_schema_depth' => 32,
        'yaml_max_aliases' => 128,
        'max_issues' => 20,
        // Rechenschritte beim Auflösen von $ref/allOf: verschachtelte allOf verdoppeln die Arbeit je Ebene
        'max_schema_work' => 250_000,
        // Gesamtgröße der Fingerprints: ein langer Enum hinter vielen $ref vervielfacht sich sonst
        'max_fingerprint_bytes' => 8 * 1024 * 1024,
        // wie die Spalte changes.location
        'max_location_length' => 1024,
    ],
    // Ablage der Rohdateien: disk | database (für Hosts ohne dauerhafte Platte, ADR 0003)
    'spec_store' => env('CONTRACTLENS_SPEC_STORE', 'disk'),
    // Obergrenzen je Konto (AccountQuota)
    'quota' => [
        'demo' => ['apis' => 5, 'versions' => 12, 'consumers' => 12, 'tokens' => 5],
        'user' => [
            'apis' => (int) env('CONTRACTLENS_QUOTA_APIS', 50),
            'versions' => (int) env('CONTRACTLENS_QUOTA_VERSIONS', 500),
            'consumers' => (int) env('CONTRACTLENS_QUOTA_CONSUMERS', 500),
            'tokens' => (int) env('CONTRACTLENS_QUOTA_TOKENS', 100),
        ],
    ],
    // Nur setzen, wenn ein vorgeschalteter Dienst den Header immer selbst überschreibt (Cloudflare: CF-Connecting-IP)
    'client_ip_header' => env('CONTRACTLENS_CLIENT_IP_HEADER'),
    // „Passwort vergessen“ braucht einen Mailversand; ohne ihn abschalten
    'password_reset' => (bool) env('CONTRACTLENS_PASSWORD_RESET', true),
    'verdict' => ['block_min_affecting' => 1, 'review_min_potential' => 1],
    // F9: usage_stale_days – ab diesem Alter gilt eine bestätigte Nutzung als veraltet (nur Hinweis)
    'consumer' => ['max_prefixes' => 500, 'usage_stale_days' => 90],
    // OP-5: Seitengröße für Wurzeln und Kinder, Cache des Baum-Index je Version (Store null = Standard-Store)
    'tree' => ['search_limit' => 50, 'page_size' => 200, 'cache_store' => env('CONTRACTLENS_TREE_CACHE_STORE', 'file'), 'cache_ttl' => 86_400],
    'worker_hint_seconds' => 30,
    // Schalter der optionalen Schritte: O-02 → ci, O-03 → changelog, O-04 → accept, O-05 → ai_notes
    'features' => ['accept' => true, 'changelog' => true, 'ai_notes' => true, 'ci' => true],
    // Demo-Login (E-39). mode: shared = ein festes Demo-Konto (lokal, e2e); visitor = jeder Klick legt ein
    // eigenes Konto mit den Demo-Daten an, das nach lifetime_hours gelöscht wird (öffentliche Demo).
    'demo' => [
        'login_enabled' => env('CONTRACTLENS_DEMO_LOGIN', false),
        'email' => 'demo@contractlens.test',
        'mode' => env('CONTRACTLENS_DEMO_MODE', 'shared'),
        'lifetime_hours' => (int) env('CONTRACTLENS_DEMO_LIFETIME_HOURS', 24),
        'max_visitors' => (int) env('CONTRACTLENS_DEMO_MAX_VISITORS', 200),
        // neue Demo-Konten je IP-Adresse und Tag
        'daily_per_ip' => (int) env('CONTRACTLENS_DEMO_DAILY_PER_IP', 20),
        // erst nach dieser Zeit ohne Aktivität darf ein Konto bei vollem Kontingent weichen
        'evict_idle_minutes' => 30,
    ],
    // Selbstregistrierung (Fortify); für eine öffentliche Demo abschalten
    'registration' => (bool) env('CONTRACTLENS_REGISTRATION', true),
    // Impressum und Datenschutz (Pflichtangaben des Betreibers); contractlens:preflight meldet Lücken
    'legal' => [
        'name' => env('CONTRACTLENS_LEGAL_NAME'),
        'street' => env('CONTRACTLENS_LEGAL_STREET'),
        'city' => env('CONTRACTLENS_LEGAL_CITY'),
        'country' => env('CONTRACTLENS_LEGAL_COUNTRY'),
        'email' => env('CONTRACTLENS_LEGAL_EMAIL'),
        'phone' => env('CONTRACTLENS_LEGAL_PHONE'),
        // Namen und Sitz der Hosting-Dienstleister, z. B. „Render Services, Inc., USA“
        'hosting' => env('CONTRACTLENS_LEGAL_HOSTING'),
    ],
    'source_url' => env('CONTRACTLENS_SOURCE_URL', 'https://github.com/Angelorogerson/contractlens'),
    'ai' => [
        'driver' => env('CONTRACTLENS_AI_DRIVER', 'fake'),     // fake | ollama (O-06)
        'max_changes' => 30, 'daily_limit' => 20,
        'ollama' => ['base_url' => env('OLLAMA_BASE_URL', 'http://localhost:11434'), 'model' => env('OLLAMA_MODEL'), 'timeout' => 30],
    ],
];
