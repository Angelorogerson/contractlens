<?php

namespace App\Http\Middleware;

use App\Exceptions\CiCheckException;
use App\Models\Api;
use App\Models\CiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bearer-Token der CI-API prüfen (E-36, 6.3.5): nur der Hash wird verglichen, nur Tokens dieser API.
 */
class AuthenticateCiToken
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();
        $api = $request->route('api');

        $token = is_string($plain) && $plain !== '' && $api instanceof Api
            ? $api->ciTokens()->where('token_hash', hash('sha256', $plain))->usable()->first()
            : null;

        // Funktion 11: abgelaufene Tokens bekommen bewusst dieselbe Antwort wie falsche oder
        // widerrufene (401 invalid_token) – der CI-Vertrag bleibt unverändert.

        // Mit einem abgelaufenen Demo-Konto enden auch dessen Tokens, selbst wenn es noch nicht gelöscht ist.
        if (! $token instanceof CiToken || $api->user->demo_expires_at?->isPast() === true) {
            return CiCheckException::response(401, 'invalid_token');
        }

        // updated_at bleibt unberührt
        $token->timestamps = false;
        $token->forceFill(['last_used_at' => now()])->saveQuietly();

        return $next($request);
    }
}
