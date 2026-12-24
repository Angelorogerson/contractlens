<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Grundlegende Sicherheits-Header für alle Web- und API-Antworten (kein Framing, kein MIME-Sniffing,
 * sparsamer Referrer, Content-Security-Policy mit Nonce je Antwort). HSTS nur über HTTPS, damit lokale Entwicklung über http nicht bricht.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        // Der Vite-Dev-Server lädt Module von einem anderen Port; dort gilt die Richtlinie nicht.
        if (! Vite::isRunningHot()) {
            $headers->set('Content-Security-Policy', self::policy($nonce));
        }

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    /**
     * Skripte nur aus dem eigenen Build oder mit Nonce. Inline-Styles bleiben erlaubt, weil Radix und
     * Sonner Positionen als style-Attribut setzen.
     */
    private static function policy(string $nonce): string
    {
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
