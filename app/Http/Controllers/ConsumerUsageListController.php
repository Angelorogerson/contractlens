<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResolveUsageListRequest;
use App\Models\Api;
use App\Models\Consumer;
use App\Services\ApiTreeService;
use App\Services\UsageListService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * F8: Nutzung als Liste importieren (nur auflösen, gespeichert wird über das Formular) und exportieren.
 * F9: Nutzung unverändert bestätigen.
 */
class ConsumerUsageListController extends Controller
{
    public function resolve(ResolveUsageListRequest $request, Api $api, Consumer $consumer, ApiTreeService $tree, UsageListService $lists): JsonResponse
    {
        $version = $tree->latestParsed($api);

        if ($version === null) {
            return response()->json(['message' => __('contractlens.usage.no_version')], 422);
        }

        return response()->json([
            'version' => ['id' => $version->id, 'label' => $version->label],
            ...$lists->resolve($version, (string) $request->validated('text')),
        ]);
    }

    public function download(Api $api, Consumer $consumer, ApiTreeService $tree, UsageListService $lists): Response
    {
        $text = $lists->export($consumer, $tree->latestParsed($api));
        $name = 'nutzung-'.(Str::slug($consumer->name) ?: 'consumer').'.txt';

        return response($text === '' ? '' : $text."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function confirm(Api $api, Consumer $consumer): RedirectResponse
    {
        // Nur der Zeitstempel: Präfixe und Urteile bleiben unverändert.
        $consumer->forceFill(['usage_confirmed_at' => now()])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.usage.confirmed')]);

        return back(303);
    }
}
