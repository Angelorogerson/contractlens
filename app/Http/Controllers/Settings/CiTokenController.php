<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCiTokenRequest;
use App\Models\Api;
use App\Models\CiToken;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CI-Tokens erzeugen, auflisten, widerrufen (O-01). Der Klartext erscheint nur einmal im Flash.
 */
class CiTokenController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $apiIds = $user->apis()->pluck('id');

        return Inertia::render('settings/tokens', [
            'tokens' => CiToken::query()->whereIn('api_id', $apiIds)->with('api')->orderByDesc('id')->get()
                ->map(fn (CiToken $token): array => [
                    'id' => $token->id,
                    'name' => $token->name,
                    'api' => ['name' => $token->api->name, 'slug' => $token->api->slug],
                    // F10: Endpunkt für das Aufruf-Beispiel; das Token selbst steht nie darin
                    'ci_url' => config('contractlens.features.ci') ? route('ci.check', $token->api) : null,
                    'created_at' => $token->created_at?->toIso8601String(),
                    'last_used_at' => $token->last_used_at?->toIso8601String(),
                    'revoked_at' => $token->revoked_at?->toIso8601String(),
                ])->values()->all(),
            'apis' => $user->apis()->orderBy('name')->get()
                ->map(fn (Api $api): array => ['id' => $api->id, 'name' => $api->name])->values()->all(),
        ]);
    }

    public function store(StoreCiTokenRequest $request): RedirectResponse
    {
        $plain = 'clt_'.Str::random(40);   // E-38

        Api::query()->findOrFail((int) $request->validated('api_id'))->ciTokens()->create([
            'name' => (string) $request->validated('name'),
            'token_hash' => hash('sha256', $plain),
        ]);

        Inertia::flash('newToken', $plain);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.token.created')]);

        return back(303);
    }

    public function destroy(CiToken $ciToken): RedirectResponse
    {
        if ($ciToken->revoked_at === null) {
            $ciToken->update(['revoked_at' => now()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.token.revoked')]);

        return back(303);
    }
}
