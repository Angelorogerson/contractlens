<?php

namespace App\Http\Controllers;

use App\Enums\ComparisonStatus;
use App\Models\Api;
use App\Models\Change;
use App\Models\Comparison;
use App\Models\Consumer;
use App\Services\ChangelogRenderer;
use App\Services\ComparisonVerdictService;
use App\Services\UsageFreshness;
use App\Support\StoredMessage;
use Inertia\Inertia;
use Inertia\Response;

class ComparisonController extends Controller
{
    public function show(Api $api, Comparison $comparison, ComparisonVerdictService $verdicts, ChangelogRenderer $renderer): Response
    {
        $withChangelog = (bool) config('contractlens.features.changelog') && $comparison->status === ComparisonStatus::Done;

        return Inertia::render('comparisons/show', [
            ...self::pageProps($api, $comparison, $verdicts),
            // F8: Vorschau erst auf Anforderung (Teil-Reload), derselbe escapende Renderer wie der Download
            'changelogMarkdown' => Inertia::optional(fn (): ?string => $withChangelog
                ? $renderer->render($comparison, $verdicts->evaluate($comparison)['result'])
                : null),
        ]);
    }

    /**
     * Gemeinsame Props von comparisons/show und comparisons/impact (10.4.6, 10.4.8).
     *
     * @return array<string, mixed>
     */
    public static function pageProps(Api $api, Comparison $comparison, ComparisonVerdictService $verdicts): array
    {
        $comparison->loadMissing(['base:id,label', 'target:id,label']);
        // K16: abgelaufene übernommene Akzeptanzen vor der Anzeige wieder öffnen (kein Scheduler nötig)
        if ($verdicts->refreshExpiredCarries([$api->id]) > 0) {
            $comparison->refresh();
        }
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
                'error_message' => StoredMessage::render($comparison->error_message),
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
                'accepted_reason' => $c->displayReason(),
                // K16: aus früherem Vergleich übernommen (Signatur-Akzeptanz der API)
                'accepted_carried' => $c->isCarried(),
                'carried_expires_at' => $c->carriedAcceptance?->expires_at?->toIso8601String(),
                'affected_consumer_ids' => $matrix->affectedConsumers($i),
            ])->values()->all(),
            // F5: usage_count, damit Consumer ohne erfasste Nutzung sichtbar werden
            'consumers' => $api->consumers()->withCount('usages')->orderBy('name')->get()
                ->map(fn (Consumer $c): array => ['id' => $c->id, 'name' => $c->name, 'usage_count' => (int) $c->usages_count])->values()->all(),
            // F9: veraltete Nutzung nur als Hinweis (das Urteil bleibt unverändert)
            'staleUsage' => UsageFreshness::staleConsumers($api),
            'banner' => $done ? $result->bannerParams() : null,
            'features' => [
                'accept' => (bool) config('contractlens.features.accept'),
                'changelog' => (bool) config('contractlens.features.changelog'),
                'aiNotes' => (bool) config('contractlens.features.ai_notes'),
            ],
            // K16: eigener Prop (features bleibt unverändert) – Opt-in „Akzeptanzen übernehmen“ aktiv
            'carryAcceptances' => $api->carriesAcceptances(),
        ];
    }
}
