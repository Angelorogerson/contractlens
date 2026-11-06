<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * CI-Token je API (E-36). Gespeichert wird nur der sha256-Hash (E-38).
 * Funktion 11: `expires_at` (null = unbefristet); abgelaufene Tokens gelten wie widerrufene als ungültig.
 *
 * @property int $id
 * @property int $api_id
 * @property string $name
 * @property string $token_hash
 * @property Carbon|null $last_used_at
 * @property Carbon|null $revoked_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'token_hash', 'last_used_at', 'revoked_at', 'expires_at'])]
#[Hidden(['token_hash'])]
class CiToken extends Model
{
    /** Funktion 11: wählbare Laufzeiten in Tagen; daneben „ohne Ablauf“. */
    public const LIFETIMES = [30, 90, 180];

    public const DEFAULT_LIFETIME = 90;

    /** Übergangszeit beim Rotieren, in der das alte Token noch gilt. */
    public const ROTATION_GRACE_HOURS = 24;

    /** Ab so wenigen Resttagen warnt die Tokens-Seite. */
    public const EXPIRY_WARNING_DAYS = 14;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Api, $this>
     */
    public function api(): BelongsTo
    {
        return $this->belongsTo(Api::class);
    }

    /**
     * Nicht widerrufen und nicht abgelaufen.
     *
     * @param  Builder<CiToken>  $query
     */
    public function scopeUsable(Builder $query): void
    {
        $query->whereNull('revoked_at')
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lessThanOrEqualTo(now());
    }

    /**
     * Laufzeit in Tagen, mit der das Token erzeugt wurde (für die Rotation); null = ohne Ablauf.
     * Wird auf die nächste wählbare Laufzeit abgebildet, damit z. B. ein bereits verkürztes Token
     * keine krumme Laufzeit vererbt.
     */
    public function lifetimeDays(): ?int
    {
        if ($this->expires_at === null) {
            return null;
        }

        $days = $this->created_at === null ? self::DEFAULT_LIFETIME : (int) round($this->created_at->diffInDays($this->expires_at));
        $closest = self::DEFAULT_LIFETIME;

        foreach (self::LIFETIMES as $lifetime) {
            if (abs($lifetime - $days) < abs($closest - $days)) {
                $closest = $lifetime;
            }
        }

        return $closest;
    }
}
