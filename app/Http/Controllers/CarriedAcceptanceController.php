<?php

namespace App\Http\Controllers;

use App\Models\Api;
use App\Models\ChangeAcceptance;
use App\Services\CarriedAcceptanceService;
use App\Services\ComparisonVerdictService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * K16 / Funktion 7: Opt-in „Akzeptanzen übernehmen“ je API und Widerruf einzelner Signatur-Akzeptanzen.
 * Besitz über can:update,api, die Akzeptanz über das gescopte Binding (404 für Fremde).
 */
class CarriedAcceptanceController extends Controller
{
    public function __construct(
        private readonly ComparisonVerdictService $verdicts,
        private readonly CarriedAcceptanceService $carried,
    ) {}

    public function update(Request $request, Api $api): RedirectResponse
    {
        $validated = $request->validate(['carry_acceptances' => ['required', 'boolean']]);
        $enabled = (bool) $validated['carry_acceptances'];

        if ($api->carry_acceptances !== $enabled) {
            $api->update(['carry_acceptances' => $enabled]);
            // Einschalten übernimmt aktive Signaturen, Ausschalten öffnet übernommene Akzeptanzen wieder
            $this->verdicts->refreshApi($api);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.acceptance.opt_in_saved')]);

        return back(303);
    }

    public function destroy(Api $api, ChangeAcceptance $acceptance): RedirectResponse
    {
        if ($this->carried->revoke($acceptance)) {
            $this->verdicts->refreshApi($api);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.acceptance.revoked')]);

        return back(303);
    }
}
