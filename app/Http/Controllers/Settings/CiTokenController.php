<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCiTokenRequest;
use App\Models\Api;
use App\Models\CiToken;
use App\Models\User;
use App\Services\AccountQuota;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
                    // Funktion 11: Ablauf; die Bewertung kommt vom Server, damit die Uhr des Browsers keine Rolle spielt
                    'expires_at' => $token->expires_at?->toIso8601String(),
                    'expired' => $token->isExpired(),
                    'expiring_soon' => ! $token->isExpired() && $token->expires_at !== null
                        && $token->expires_at->lessThanOrEqualTo(now()->addDays(CiToken::EXPIRY_WARNING_DAYS)),
                ])->values()->all(),
            'apis' => $user->apis()->orderBy('name')->get()
                ->map(fn (Api $api): array => ['id' => $api->id, 'name' => $api->name])->values()->all(),
        ]);
    }

    public function store(StoreCiTokenRequest $request, AccountQuota $quota): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $quota->assert($user, 'tokens', 'name');
        $plain = self::plainToken();
        $lifetime = $request->lifetimeDays();

        Api::query()->findOrFail((int) $request->validated('api_id'))->ciTokens()->create([
            'name' => (string) $request->validated('name'),
            'token_hash' => hash('sha256', $plain),
            'expires_at' => $lifetime === null ? null : now()->addDays($lifetime),
        ]);

        Inertia::flash('newToken', $plain);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.token.created')]);

        return back(303);
    }

    /**
     * Funktion 11: neues Token für dieselbe API mit demselben Namen und derselben Laufzeit.
     * Das alte Token gilt noch 24 h (Übergangszeit für die Pipeline); läuft es ohnehin früher ab,
     * bleibt das frühere Datum.
     */
    public function rotate(CiToken $ciToken, AccountQuota $quota): RedirectResponse
    {
        if ($ciToken->revoked_at !== null || $ciToken->isExpired()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('contractlens.token.not_rotatable')]);

            return back(303);
        }

        $full = $quota->exceeded($ciToken->api->user, 'tokens');

        if ($full !== null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $full]);

            return back(303);
        }

        $plain = self::plainToken();

        DB::transaction(function () use ($ciToken, $plain): void {
            $lifetime = $ciToken->lifetimeDays();
            $graceEnd = now()->addHours(CiToken::ROTATION_GRACE_HOURS);

            $ciToken->api->ciTokens()->create([
                'name' => $ciToken->name,
                'token_hash' => hash('sha256', $plain),
                'expires_at' => $lifetime === null ? null : now()->addDays($lifetime),
            ]);

            if ($ciToken->expires_at === null || $ciToken->expires_at->greaterThan($graceEnd)) {
                $ciToken->update(['expires_at' => $graceEnd]);
            }
        });

        Inertia::flash('newToken', $plain);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.token.rotated')]);

        return back(303);
    }

    private static function plainToken(): string
    {
        return 'clt_'.Str::random(40);   // E-38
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
