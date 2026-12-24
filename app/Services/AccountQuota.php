<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\CiToken;
use App\Models\Consumer;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Obergrenzen je Konto (config contractlens.quota), damit ein einzelnes Konto Datenbank und Worker nicht füllt.
 * Demo-Konten haben engere Grenzen. Gezählt wird ohne Sperre: Gleichzeitige Anfragen können die Grenze
 * um wenige Einträge überschreiten, das begrenzt die Drossel der Schreibrouten.
 */
final class AccountQuota
{
    /**
     * @param  'apis'|'versions'|'consumers'|'tokens'  $kind
     */
    public function exceeded(User $user, string $kind): ?string
    {
        $limit = (int) config('contractlens.quota.'.($user->isDemo() ? 'demo' : 'user').'.'.$kind);

        if ($this->count($user, $kind) < $limit) {
            return null;
        }

        return (string) __('contractlens.quota.'.$kind, ['max' => $limit]);
    }

    /**
     * @param  'apis'|'versions'|'consumers'|'tokens'  $kind
     *
     * @throws ValidationException
     */
    public function assert(User $user, string $kind, string $field): void
    {
        $message = $this->exceeded($user, $kind);

        if ($message !== null) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    /**
     * @param  'apis'|'versions'|'consumers'|'tokens'  $kind
     */
    private function count(User $user, string $kind): int
    {
        $apiIds = Api::query()->where('user_id', $user->id)->select('id');

        return match ($kind) {
            'apis' => $user->apis()->count(),
            'versions' => ApiVersion::query()->whereIn('api_id', $apiIds)->count(),
            'consumers' => Consumer::query()->whereIn('api_id', $apiIds)->count(),
            'tokens' => CiToken::query()->whereIn('api_id', $apiIds)->count(),
        };
    }
}
