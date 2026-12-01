<?php

/*
 * Vertrauenswürdige Reverse-Proxys (gelesen von Laravels TrustProxies-Middleware).
 * Im Standard-Deployment beendet FrankenPHP/Caddy TLS selbst – dann bleibt TRUSTED_PROXIES leer.
 * Steht davor ein weiterer Proxy oder Load-Balancer, dessen IPs kommagetrennt eintragen,
 * damit HTTPS, sichere Cookies und die IP-Drosselung stimmen.
 */
return [
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
