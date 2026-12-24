<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sprache der Antwort: ?lang= (teilbarer Link, wird gemerkt), sonst Cookie des Umschalters, sonst Browser,
 * sonst APP_LOCALE. Läuft global, damit auch Fehlerseiten und die CI-API die richtige Sprache haben.
 */
final class SetLocale
{
    public const LOCALES = ['en', 'de'];

    public const COOKIE = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        $chosen = self::known($request->query('lang'));
        $locale = $chosen
            ?? self::known($request->cookies->get(self::COOKIE))
            ?? ($request->headers->has('Accept-Language') ? $request->getPreferredLanguage(self::LOCALES) : null)
            ?? (string) config('app.locale');

        app()->setLocale($locale);

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        if ($chosen !== null) {
            // lesbar für den Umschalter im Browser, enthält nur „de“ oder „en“
            $response->headers->setCookie(Cookie::create(self::COOKIE, $chosen, now()->addYear(), '/', null, $request->isSecure(), false, false, 'lax'));
        }

        return $response;
    }

    private static function known(mixed $value): ?string
    {
        return in_array($value, self::LOCALES, true) ? $value : null;
    }
}
