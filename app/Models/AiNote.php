<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * KI-Migrationshinweis je Vergleich und Consumer (7.2.9, O-05). `content` folgt Schema 9.5.
 *
 * @property int $id
 * @property int $comparison_id
 * @property int $consumer_id
 * @property string $input_hash
 * @property array{summary: string, steps: list<array{change_id: int, action: string, example: string|null}>} $content
 * @property string $model
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['comparison_id', 'consumer_id', 'input_hash', 'content', 'model'])]
class AiNote extends Model
{
    public const FALLBACK_MODEL = 'fallback-templates';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['content' => 'array'];
    }

    /**
     * @return BelongsTo<Comparison, $this>
     */
    public function comparison(): BelongsTo
    {
        return $this->belongsTo(Comparison::class);
    }

    /**
     * @return BelongsTo<Consumer, $this>
     */
    public function consumer(): BelongsTo
    {
        return $this->belongsTo(Consumer::class);
    }
}
