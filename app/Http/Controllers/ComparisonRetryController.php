<?php

namespace App\Http\Controllers;

use App\Enums\ComparisonStatus;
use App\Jobs\CompareVersionsJob;
use App\Models\Api;
use App\Models\Comparison;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * F1: Einen fehlgeschlagenen Vergleich erneut starten. Nur `failed` wird zurückgesetzt –
 * laufende oder fertige Vergleiche bleiben unberührt (atomar über die Status-Bedingung).
 */
class ComparisonRetryController extends Controller
{
    public function __invoke(Api $api, Comparison $comparison): RedirectResponse
    {
        $reset = Comparison::query()
            ->whereKey($comparison->id)
            ->where('status', ComparisonStatus::Failed)
            ->update(['status' => ComparisonStatus::Pending, 'error_message' => null]);

        if ($reset === 1) {
            CompareVersionsJob::dispatch($comparison->refresh());
            Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.comparison.retried')]);
        } else {
            Inertia::flash('toast', ['type' => 'info', 'message' => __('contractlens.comparison.not_retryable')]);
        }

        return back(303);
    }
}
