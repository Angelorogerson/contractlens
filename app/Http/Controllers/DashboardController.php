<?php

namespace App\Http\Controllers;

use App\Enums\ComparisonStatus;
use App\Models\Api;
use App\Models\User;
use App\Services\ComparisonVerdictService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, ComparisonVerdictService $verdicts): Response
    {
        /** @var User $user */
        $user = $request->user();
        // K16: abgelaufene übernommene Akzeptanzen wieder öffnen, damit die Karten aktuelle Urteile zeigen
        $verdicts->refreshExpiredCarries(array_values($user->apis()->where('carry_acceptances', true)->pluck('id')->map(fn (mixed $id): int => (int) $id)->all()));

        // eager mit latestOfMany: keine N+1-Abfragen
        $apis = $user->apis()
            ->with([
                // ohne das große Fingerprint-JSON
                'latestVersion' => fn ($q) => $q->select(['api_versions.id', 'api_versions.api_id', 'api_versions.label', 'api_versions.status', 'api_versions.created_at']),
                'latestComparison',
            ])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            // F13: Vergleiche von vor der Spalte einmalig nachbewerten, statt keine Zahl zu zeigen
            ->each(function (Api $api) use ($verdicts): void {
                $latest = $api->latestComparison;

                if ($latest !== null && $latest->status === ComparisonStatus::Done && $latest->affected_consumer_count === null) {
                    // nur die neue Zahl schreiben – gespeichertes Urteil und Zähler bleiben unangetastet
                    $latest->update(['affected_consumer_count' => count($verdicts->evaluate($latest)['result']->affectedConsumerIds)]);
                }
            })
            ->map(fn (Api $api): array => [
                'name' => $api->name,
                'slug' => $api->slug,
                'description' => $api->description,
                'latestVersion' => $api->latestVersion === null ? null : [
                    'label' => $api->latestVersion->label,
                    'status' => $api->latestVersion->status->value,
                    'created_at' => $api->latestVersion->created_at?->toIso8601String(),
                ],
                'latestComparison' => $api->latestComparison === null ? null : [
                    'id' => $api->latestComparison->id,
                    'verdict' => $api->latestComparison->verdict?->value,
                    'status' => $api->latestComparison->status->value,
                    'breaking_count' => $api->latestComparison->breaking_count,
                    'affected_consumer_count' => $api->latestComparison->affected_consumer_count,
                ],
            ])
            ->values()
            ->all();

        return Inertia::render('dashboard', ['apis' => $apis]);
    }
}
