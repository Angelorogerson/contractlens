<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Signatur-Akzeptanz einer API (K16): gilt per Opt-in für alle Vergleiche der API und den CI-Check,
 * solange sie weder widerrufen noch abgelaufen ist.
 *
 * @property int $id
 * @property int $api_id
 * @property string $signature
 * @property string $code
 * @property string $display_location
 * @property string $reason
 * @property Carbon $accepted_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $revoked_at
 * @property int|null $source_change_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['signature', 'code', 'display_location', 'reason', 'accepted_at', 'expires_at', 'revoked_at', 'source_change_id'])]
class ChangeAcceptance extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * Nicht widerrufen und nicht abgelaufen.
     *
     * @param  Builder<ChangeAcceptance>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('revoked_at')
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /**
     * @return BelongsTo<Api, $this>
     */
    public function api(): BelongsTo
    {
        return $this->belongsTo(Api::class);
    }

    /**
     * @return BelongsTo<Change, $this>
     */
    public function sourceChange(): BelongsTo
    {
        return $this->belongsTo(Change::class, 'source_change_id');
    }

    /**
     * Änderungen, in die diese Akzeptanz übernommen wurde.
     *
     * @return HasMany<Change, $this>
     */
    public function carriedChanges(): HasMany
    {
        return $this->hasMany(Change::class, 'carried_acceptance_id');
    }
}
