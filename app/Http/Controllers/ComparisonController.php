<?php

namespace App\Http\Controllers;

use App\Enums\ComparisonStatus;
use App\Models\Api;
use App\Models\Change;
use App\Models\Comparison;
use App\Models\Consumer;
use App\Services\ComparisonVerdictService;
use Inertia\Inertia;
use Inertia\Response;

class ComparisonController extends Controller
{
    public function show(Api $api, Comparison $comparison, ComparisonVerdictService $verdicts): Response
    {
        return Inertia::render('comparisons/show', self::pageProps($api, $comparison, $verdicts));
    }

    /**
     * Gemeinsame Props von comparisons/show und comparisons/impact (10.4.6, 10.4.8).
     *
     * @return array<string, mixed>
     */
    public static function pageProps(Api $api, Comparison $comparison, ComparisonVerdictService $verdicts): array
    {
        $comparison->loadMissing(['base', 'target']);
        ['result' => $result, 'matrix' => $matrix, 'changes' => $changes] = $verdicts->evaluate($comparison);
        $done = $comparison->status === ComparisonStatus::Done;

        return [
            'api' => ['name' => $api->name, 'slug' => $api->slug],
            'comparison' => [
                'id' => $comparison->id,
                'status' => $comparison->status->value,
                'verdict' => $comparison->verdict?->value,
                'breaking_count' => $comparison->breaking_count,
                'potential_count' => $comparison->potential_count,
                'error_message' => $comparison->error_message,
                'base' => ['id' => $comparison->base->id, 'label' => $comparison->base->label],
                'target' => ['id' => $comparison->target->id, 'label' => $comparison->target->label],
                'created_at' => $comparison->created_at?->toIso8601String(),
            ],
            'changes' => $changes->map(fn (Change $c, int $i): array => [
                'id' => $c->id,
                'code' => $c->code,
                'rule' => $c->rule,
                'severity' => $c->severity->value,
                'location' => $c->location,
                'display_location' => $c->display_location,
                'before' => $c->before,
                'after' => $c->after,
                'accepted_at' => $c->accepted_at?->toIso8601String(),
                'accepted_reason' => $c->accepted_reason,
                'affected_consumer_ids' => $matrix->affectedConsumers($i),
            ])->values()->all(),
            'consumers' => $api->consumers()->orderBy('name')->get()
                ->map(fn (Consumer $c): array => ['id' => $c->id, 'name' => $c->name])->values()->all(),
            'banner' => $done ? $result->bannerParams() : null,
            'features' => [
                'accept' => (bool) config('contractlens.features.accept'),
                'changelog' => (bool) config('contractlens.features.changelog'),
                'aiNotes' => (bool) config('contractlens.features.ai_notes'),
            ],
        ];
    }
}
