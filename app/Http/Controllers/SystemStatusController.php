<?php

namespace App\Http\Controllers;

use App\Services\SystemStatusService;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Funktion 10: Systemstatus (Worker, Scheduler, Warteschlange, fehlgeschlagene Jobs).
 * Nur Zeitpunkte und Zahlen – keine Payloads, keine Exception-Texte.
 */
class SystemStatusController extends Controller
{
    public function show(SystemStatusService $status): Response
    {
        return Inertia::render('status', [
            'system' => $status->snapshot(),
        ]);
    }

    /**
     * Healthcheck für den Betrieb: 200 bei `ok`/`warning`, 503 bei `error`.
     */
    public function json(SystemStatusService $status): JsonResponse
    {
        $snapshot = $status->snapshot();

        return response()->json($snapshot, $snapshot['status'] === 'error' ? 503 : 200)
            ->header('Cache-Control', 'no-store');
    }
}
