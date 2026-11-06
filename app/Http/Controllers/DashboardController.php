<?php

namespace App\Http\Controllers;

use App\Models\Api;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        // eager mit latestOfMany: keine N+1-Abfragen
        $apis = $user->apis()
            ->with(['latestVersion', 'latestComparison'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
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
