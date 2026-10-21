<?php

namespace App\Http\Controllers;

use App\Enums\ComparisonStatus;
use App\Http\Requests\AcceptChangeRequest;
use App\Models\Api;
use App\Models\Change;
use App\Models\Comparison;
use App\Services\ComparisonVerdictService;
use Illuminate\Http\RedirectResponse;

/**
 * Akzeptieren und Zurücknehmen einer Änderung (8.9, O-04). Gilt nur für diesen Vergleich (E-33).
 */
class ChangeAcceptanceController extends Controller
{
    public function __construct(private readonly ComparisonVerdictService $verdicts) {}

    public function store(AcceptChangeRequest $request, Api $api, Comparison $comparison, Change $change): RedirectResponse
    {
        abort_unless($comparison->status === ComparisonStatus::Done, 409);

        $change->update(['accepted_at' => now(), 'accepted_reason' => $request->string('reason')->toString()]);
        $this->verdicts->refresh($comparison);

        return back(303);
    }

    public function destroy(Api $api, Comparison $comparison, Change $change): RedirectResponse
    {
        abort_unless($comparison->status === ComparisonStatus::Done, 409);

        // Auf eine offene Änderung bewirkt das nichts
        if ($change->accepted_at !== null) {
            $change->update(['accepted_at' => null, 'accepted_reason' => null]);
            $this->verdicts->refresh($comparison);
        }

        return back(303);
    }
}
