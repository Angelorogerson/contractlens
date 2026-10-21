<?php

namespace App\Models;

use Database\Factories\ConsumerUsageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $consumer_id
 * @property string $location_prefix
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['location_prefix'])]
class ConsumerUsage extends Model
{
    /** @use HasFactory<ConsumerUsageFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Consumer, $this>
     */
    public function consumer(): BelongsTo
    {
        return $this->belongsTo(Consumer::class);
    }
}
