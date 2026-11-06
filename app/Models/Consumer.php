<?php

namespace App\Models;

use Database\Factories\ConsumerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $api_id
 * @property string $name
 * @property string|null $contact_note
 * @property Carbon|null $usage_confirmed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'contact_note'])]
class Consumer extends Model
{
    /** @use HasFactory<ConsumerFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'usage_confirmed_at' => 'datetime',
        ];
    }

    /**
     * F9: Alter der Nutzungsbestätigung in ganzen Tagen; null = nie bestätigt.
     */
    public function usageAgeDays(?Carbon $now = null): ?int
    {
        if ($this->usage_confirmed_at === null) {
            return null;
        }

        return max(0, (int) floor($this->usage_confirmed_at->diffInDays($now ?? now(), false)));
    }

    /**
     * F9: Nutzung gilt als veraltet, wenn sie nie oder vor mindestens `usage_stale_days` Tagen bestätigt wurde.
     * Nur ein Hinweis – das Urteil bleibt davon unberührt.
     */
    public function isUsageStale(?Carbon $now = null): bool
    {
        $age = $this->usageAgeDays($now);

        return $age === null || $age >= (int) config('contractlens.consumer.usage_stale_days', 90);
    }

    /**
     * @return BelongsTo<Api, $this>
     */
    public function api(): BelongsTo
    {
        return $this->belongsTo(Api::class);
    }

    /**
     * @return HasMany<ConsumerUsage, $this>
     */
    public function usages(): HasMany
    {
        return $this->hasMany(ConsumerUsage::class);
    }
}
