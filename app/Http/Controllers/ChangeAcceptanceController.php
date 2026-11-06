<?php

namespace App\Http\Controllers;

use App\Enums\ComparisonStatus;
use App\Http\Requests\AcceptChangeRequest;
use App\Models\Api;
use App\Models\Change;
use App\Models\Comparison;
use App\Services\CarriedAcceptanceService;
use App\Services\ComparisonVerdictService;
use Illuminate\Http\RedirectResponse;

/**
 * Akzeptieren und Zurücknehmen einer Änderung (8.9, O-04). Ohne Opt-in gilt sie nur für diesen
 * Vergleich (E-33). Mit Opt-in der API (K16) entsteht zusätzlich eine Signatur-Akzeptanz, die in
 * alle Vergleiche der API und in den CI-Check übernommen wird.
 */
class ChangeAcceptanceController extends Controller
{
    public function __construct(
        private readonly ComparisonVerdictService $verdicts,
        private readonly CarriedAcceptanceService $carried,
    ) {}

    public function store(AcceptChangeRequest $request, Api $api, Comparison $comparison, Change $change): RedirectResponse
    {
        abort_unless($comparison->status === ComparisonStatus::Done, 409);

        $reason = $request->string('reason')->toString();
        $change->update(['accepted_at' => now(), 'accepted_reason' => $reason, 'carried_acceptance_id' => null]);

        if ($api->carriesAcceptances()) {
            $this->carried->remember($api, $change, $reason, $request->expiry());
            $this->verdicts->refreshApi($api);
        } else {
            $this->verdicts->refresh($comparison);
        }

        return back(303);
    }

    public function destroy(Api $api, Comparison $comparison, Change $change): RedirectResponse
    {
        abort_unless($comparison->status === ComparisonStatus::Done, 409);

        // Auf eine offene Änderung bewirkt das nichts
        if ($change->accepted_at === null) {
            return back(303);
        }

        // K16: Zurücknehmen widerruft auch die Signatur-Akzeptanz (übernommen oder Quelle)
        $revoked = $this->carried->revokeFor($api, $change);

        if (! $change->isCarried()) {
            $change->update(['accepted_at' => null, 'accepted_reason' => null]);
        }

        if ($revoked) {
            $this->verdicts->refreshApi($api);   // öffnet übernommene Akzeptanzen in allen Vergleichen
        } else {
            $this->verdicts->refresh($comparison);
        }

        return back(303);
    }
}
