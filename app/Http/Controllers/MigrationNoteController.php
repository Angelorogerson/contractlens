<?php

namespace App\Http\Controllers;

use App\Models\Api;
use App\Models\Comparison;
use App\Models\Consumer;
use App\Services\MigrationNoteService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class MigrationNoteController extends Controller
{
    public function store(Api $api, Comparison $comparison, Consumer $consumer, MigrationNoteService $notes): RedirectResponse
    {
        $note = $notes->request($comparison, $consumer);

        if ($note === null) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.ai.requested')]);
        }

        return back(303);
    }
}
