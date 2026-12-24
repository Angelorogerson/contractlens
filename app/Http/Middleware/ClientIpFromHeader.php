<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hinter mehreren Proxys enthält X-Forwarded-For auch Einträge, die der Besucher selbst mitgeschickt hat.
 * Setzt der vorgeschaltete Dienst die Besucheradresse in einem eigenen Header (Cloudflare: CF-Connecting-IP),
 * zählt nur dieser. Läuft vor TrustProxies und wirkt nur mit gesetztem TRUSTED_PROXIES.
 */
final class ClientIpFromHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = config('contractlens.client_ip_header');

        if (is_string($header) && $header !== '') {
            $ip = $request->headers->get($header);

            if (is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP) !== false) {
                $request->headers->set('X-Forwarded-For', $ip);
            } else {
                // ohne den Header keine ungeprüfte Angabe übernehmen
                $request->headers->remove('X-Forwarded-For');
            }
        }

        return $next($request);
    }
}
