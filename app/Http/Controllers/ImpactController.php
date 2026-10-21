<?php

namespace App\Http\Controllers;

use App\Models\Api;
use App\Models\Comparison;
use App\Services\ComparisonVerdictService;
use Inertia\Inertia;
use Inertia\Response;

class ImpactController extends Controller
{
    public function show(Api $api, Comparison $comparison, ComparisonVerdictService $verdicts): Response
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

        return Inertia::render('comparisons/impact', [...$props, 'matrix' => (object) $matrix]);
    }
}
