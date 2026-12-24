<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SystemStatusService;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * Öffentlicher Bereitschafts-Check: nur drei Wörter, keine Zahlen, Versionen oder Fehlertexte.
 * /up prüft bewusst keine Datenbank, damit der Host-Check die Datenbank nicht dauernd weckt.
 */
class HealthController extends Controller
{
    public function __invoke(SystemStatusService $status): JsonResponse
    {
        try {
            $snapshot = $status->snapshot();
            $body = ['status' => $snapshot['status'] === 'ok' ? 'ok' : 'degraded', 'database' => 'ok', 'worker' => $snapshot['worker']['status']];
            $code = 200;
        } catch (Throwable $e) {
            report($e);
            $body = ['status' => 'error', 'database' => 'error', 'worker' => 'unknown'];
            $code = 503;
        }

        return response()->json($body, $code, ['Cache-Control' => 'no-store']);
    }
}
