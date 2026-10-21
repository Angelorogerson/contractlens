<?php

namespace App\Http\Controllers;

use App\Models\Api;
use App\Models\Comparison;
use App\Services\ComparisonVerdictService;
use App\Services\MigrationNoteService;
use Inertia\Inertia;
use Inertia\Response;

class ImpactController extends Controller
{
    public function show(Api $api, Comparison $comparison, ComparisonVerdictService $verdicts, MigrationNoteService $notes): Response
    {
        $props = ComparisonController::pageProps($api, $comparison, $verdicts);

        // matrix: Consumer-ID → IDs der Änderungen, die ihn treffen
        $matrix = [];
        foreach ($props['consumers'] as $consumer) {
            $matrix[$consumer['id']] = [];
        }
        foreach ($props['changes'] as $change) {
            foreach ($change['affected_consumer_ids'] as $consumerId) {
                $matrix[$consumerId][] = $change['id'];
            }
        }

        return Inertia::render('comparisons/impact', [
            ...$props,
            'matrix' => (object) $matrix,
            'aiOptIn' => $api->ai_opt_in,
            // O-05: Record<consumerId, Note|null>; nur Notes zur aktuellen Eingabe
            'notes' => fn (): object => (object) ($props['features']['aiNotes'] ? $notes->notesFor($comparison) : []),
        ]);
    }
}
