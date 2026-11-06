<?php

namespace App\Models;

use App\Domain\Spec\Verdict\Verdict;
use App\Enums\ComparisonStatus;
use Database\Factories\ComparisonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $api_id
 * @property int $base_version_id
 * @property int $target_version_id
 * @property ComparisonStatus $status
 * @property Verdict|null $verdict
 * @property int $breaking_count
 * @property int $potential_count
 * @property int|null $affected_consumer_count
 * @property string|null $error_message
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['api_id', 'base_version_id', 'target_version_id', 'status', 'verdict', 'breaking_count', 'potential_count', 'affected_consumer_count', 'error_message'])]
class Comparison extends Model
{
    /** @use HasFactory<ComparisonFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'breaking_count' => 0,
        'potential_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ComparisonStatus::class,
            'verdict' => Verdict::class,
            'breaking_count' => 'integer',
            'potential_count' => 'integer',
            'affected_consumer_count' => 'integer',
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
     * @return BelongsTo<ApiVersion, $this>
     */
    public function base(): BelongsTo
    {
        return $this->belongsTo(ApiVersion::class, 'base_version_id');
    }

    /**
     * @return BelongsTo<ApiVersion, $this>
     */
    public function target(): BelongsTo
    {
        return $this->belongsTo(ApiVersion::class, 'target_version_id');
    }

    /**
     * @return HasMany<Change, $this>
     */
    public function changes(): HasMany
    {
        return $this->hasMany(Change::class);
    }

    /**
     * Consumer der API dieses Vergleichs – für gescopte Bindings unter /comparisons/{comparison}/consumers (O-05).
     *
     * @return HasMany<Consumer, $this>
     */
    public function consumers(): HasMany
    {
        return $this->hasMany(Consumer::class, 'api_id', 'api_id');
    }

    /**
     * @return HasMany<AiNote, $this>
     */
    public function aiNotes(): HasMany
    {
        return $this->hasMany(AiNote::class);
    }
}
