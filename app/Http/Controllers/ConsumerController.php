<?php

namespace App\Http\Controllers;

use App\Enums\ComparisonStatus;
use App\Http\Requests\StoreConsumerRequest;
use App\Http\Requests\UpdateConsumerRequest;
use App\Models\Api;
use App\Models\Consumer;
use App\Services\AccountQuota;
use App\Services\ApiTreeService;
use App\Services\ComparisonVerdictService;
use App\Services\ConsumerUsageService;
use App\Services\UsageFreshness;
use App\Services\UsageListService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ConsumerController extends Controller
{
    public function store(StoreConsumerRequest $request, Api $api, ComparisonVerdictService $verdicts, AccountQuota $quota): RedirectResponse
    {
        $quota->assert($api->user, 'consumers', 'name');
        $consumer = $api->consumers()->create($request->validated());

        // Die Anzahl der Consumer fließt ins Urteil ein (E-30), deshalb neu bewerten (E-34).
        $verdicts->refreshApi($api);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.consumer.created')]);

        return to_route('apis.consumers.edit', [$api, $consumer], 303);
    }

    public function edit(Api $api, Consumer $consumer, ApiTreeService $tree, UsageListService $lists): Response
    {
        $version = $tree->latestParsedHead($api);
        /** @var list<string> $prefixes */
        $prefixes = $consumer->usages()->orderBy('id')->pluck('location_prefix')->map(fn (mixed $p): string => (string) $p)->values()->all();

        return Inertia::render('consumers/edit', [
            'api' => ['name' => $api->name, 'slug' => $api->slug],
            'consumer' => ['id' => $consumer->id, 'name' => $consumer->name, 'contact_note' => $consumer->contact_note],
            'prefixes' => $prefixes,
            // F6: gespeicherte Nutzung, die in der Baum-Version nicht mehr vorkommt
            'orphanedPrefixes' => $version === null ? [] : $tree->orphanedPrefixes($version, $prefixes),
            // F7: Nutzung anderer Consumer derselben API zum Übernehmen
            'otherConsumers' => $api->consumers()->whereKeyNot($consumer->id)->with('usages')->orderBy('name')->get()
                ->map(fn (Consumer $c): array => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'prefixes' => $c->usages->pluck('location_prefix')->map(fn (mixed $p): string => (string) $p)->values()->all(),
                ])->values()->all(),
            'version' => $version === null ? null : ['id' => $version->id, 'label' => $version->label],
            'roots' => $version === null ? [] : $tree->page($version, null)['nodes'], // OP-5: erste Seite, Rest per apis.tree
            // Rückweg zum Ergebnis: die Nutzung wird gepflegt, um die Impact-Matrix zu füllen
            'latestComparisonId' => $api->comparisons()->where('status', ComparisonStatus::Done)->max('id'),
            // F8: gespeicherte Nutzung als Textliste im Anzeigeformat
            'usageExport' => $lists->export($consumer, $version),
            'maxPrefixes' => (int) config('contractlens.consumer.max_prefixes', 500),
            // F9: Stand der Nutzungsbestätigung
            'usageConfirmation' => UsageFreshness::of($consumer),
        ]);
    }

    public function update(UpdateConsumerRequest $request, Api $api, Consumer $consumer, ConsumerUsageService $usages): RedirectResponse
    {
        // F9: Speichern der Nutzung gilt als Bestätigung
        $consumer->forceFill([...$request->safe()->only(['name', 'contact_note']), 'usage_confirmed_at' => now()])->save();

        /** @var list<string> $prefixes */
        $prefixes = array_values(array_map('strval', (array) $request->validated('prefixes', [])));
        $usages->sync($consumer, $prefixes);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.consumer.updated')]);

        return back(303);
    }

    public function destroy(Api $api, Consumer $consumer, ComparisonVerdictService $verdicts): RedirectResponse
    {
        $consumer->delete();
        $verdicts->refreshApi($api);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.consumer.deleted')]);

        return to_route('apis.show', $api, 303);
    }
}
