<?php

namespace App\Http\Controllers;

use App\Enums\ComparisonStatus;
use App\Enums\VersionStatus;
use App\Http\Requests\StoreApiRequest;
use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\Comparison;
use App\Models\Consumer;
use App\Models\User;
use App\Services\AccountQuota;
use App\Services\CarriedAcceptanceService;
use App\Services\ComparisonVerdictService;
use App\Services\UsageFreshness;
use App\Support\StoredMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApiController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('apis/create');
    }

    public function store(StoreApiRequest $request, AccountQuota $quota): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $quota->assert($user, 'apis', 'name');
        $api = $user->apis()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.api.created')]);

        return to_route('apis.show', $api, 303);
    }

    /**
     * Opt-in für KI-Migrationshinweise (O-05).
     */
    public function updateAiOptIn(Request $request, Api $api): RedirectResponse
    {
        $validated = $request->validate(['ai_opt_in' => ['required', 'boolean']]);
        $api->update(['ai_opt_in' => (bool) $validated['ai_opt_in']]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.ai.opt_in_saved')]);

        return back(303);
    }

    public function show(Api $api, ComparisonVerdictService $verdicts, CarriedAcceptanceService $carried): Response
    {
        // K16: abgelaufene übernommene Akzeptanzen wieder öffnen, bevor Urteile angezeigt werden
        $verdicts->refreshExpiredCarries([$api->id]);

        $comparisons = $api->comparisons()->with(['base:id,label', 'target:id,label'])->orderByDesc('id')->get();
        // Neuester Vergleich je Zielversion (nach einem nachgeholten Vergleich kann es zwei geben)
        $byTarget = $comparisons->unique('target_version_id')->keyBy('target_version_id');
        $latest = $comparisons->first();

        return Inertia::render('apis/show', [
            'api' => ['name' => $api->name, 'slug' => $api->slug, 'description' => $api->description, 'ai_opt_in' => $api->ai_opt_in, 'carry_acceptances' => $api->carry_acceptances],
            'features' => ['aiNotes' => (bool) config('contractlens.features.ai_notes'), 'accept' => (bool) config('contractlens.features.accept')],
            // K16: aktive Signatur-Akzeptanzen zum Widerrufen (nur mit Modul `accept`)
            'carriedAcceptances' => fn (): array => config('contractlens.features.accept') ? $carried->listFor($api) : [],
            // F10: nur die Endpunkt-URL – das Token bleibt im Snippet ein Platzhalter
            'ciUrl' => config('contractlens.features.ci') ? route('ci.check', $api) : null,
            'versions' => fn (): array => $api->versions()->orderByDesc('id')->get(ApiVersion::HEAD_COLUMNS)
                ->map(fn (ApiVersion $v): array => [
                    'id' => $v->id,
                    'label' => $v->label,
                    'status' => $v->status->value,
                    'openapi_version' => $v->openapi_version,
                    'operation_count' => $v->operation_count,
                    'error_message' => StoredMessage::render($v->error_message),
                    'created_at' => $v->created_at?->toIso8601String(),
                    'comparison' => self::comparisonSummary($byTarget->get($v->id)),
                ])->values()->all(),
            'consumers' => fn (): array => $api->consumers()->withCount('usages')->orderBy('name')->get()
                ->map(fn (Consumer $c): array => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'contact_note' => $c->contact_note,
                    'usage_count' => (int) $c->getAttribute('usages_count'),
                    'usage_confirmation' => UsageFreshness::of($c),
                ])->values()->all(),
            'latestComparison' => fn (): ?array => $latest === null ? null : [
                ...(array) self::comparisonSummary($latest),
                'base_label' => $latest->base->label,
                'target_label' => $latest->target->label,
            ],
            'pendingSince' => fn (): ?string => $this->pendingSince($api),
        ]);
    }

    /**
     * @return array{id: int, status: string, verdict: string|null, breaking_count: int, potential_count: int}|null
     */
    public static function comparisonSummary(?Comparison $comparison): ?array
    {
        return $comparison === null ? null : [
            'id' => $comparison->id,
            'status' => $comparison->status->value,
            'verdict' => $comparison->verdict?->value,
            'breaking_count' => $comparison->breaking_count,
            'potential_count' => $comparison->potential_count,
        ];
    }

    /**
     * Ältester created_at einer wartenden Version oder eines wartenden/laufenden Vergleichs (A-026).
     */
    private function pendingSince(Api $api): ?string
    {
        $times = array_filter([
            $api->versions()->where('status', VersionStatus::Pending)->min('created_at'),
            $api->comparisons()->whereIn('status', [ComparisonStatus::Pending, ComparisonStatus::Running])->min('created_at'),
        ]);

        return $times === [] ? null : now()->parse((string) min($times))->toIso8601String();
    }
}
