<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SystemStatusService;
use App\Support\ClientAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Öffentlicher Bereitschafts-Check: nur drei Wörter, keine Zahlen, Versionen oder Fehlertexte.
 * Der Host-Check nutzt /livez bzw. /up und prüft bewusst keine Datenbank, sonst hielte er sie dauernd wach.
 */
class HealthController extends Controller
{
    public function __invoke(Request $request, SystemStatusService $status): JsonResponse
    {
        try {
            // Hier statt als Middleware: Der Zähler liegt in derselben Datenbank, deren Ausfall gemeldet werden soll
            if (! RateLimiter::attempt('health:'.ClientAddress::key($request), 30, fn (): bool => true)) {
                return response()->json(['status' => 'rate_limited'], 429, ['Retry-After' => '60']);
            }

            $snapshot = $status->snapshot();
            $body = ['status' => $snapshot['worker']['status'] === 'ok' ? 'ok' : 'degraded', 'database' => 'ok', 'worker' => $snapshot['worker']['status']];
            $code = 200;
        } catch (Throwable $e) {
            report($e);
            $body = ['status' => 'error', 'database' => 'error', 'worker' => 'unknown'];
            $code = 503;
        }

        return response()->json($body, $code, ['Cache-Control' => 'no-store']);
    }
}
