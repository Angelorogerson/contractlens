<?php

namespace App\Models;

use App\Domain\Spec\Diff\Severity;
use Database\Factories\ChangeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Gespeicherte Änderung. Heißt wie das Domain-VO App\Domain\Spec\Diff\Change (6.4.1).
 *
 * @property int $id
 * @property int $comparison_id
 * @property string $rule
 * @property string $code
 * @property Severity $severity
 * @property string $location
 * @property string $display_location
 * @property array<string, mixed>|null $before
 * @property array<string, mixed>|null $after
 * @property Carbon|null $accepted_at
 * @property string|null $accepted_reason
 * @property int|null $carried_acceptance_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['rule', 'code', 'severity', 'location', 'display_location', 'before', 'after', 'accepted_at', 'accepted_reason', 'carried_acceptance_id'])]
class Change extends Model
{
    /** @use HasFactory<ChangeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'severity' => Severity::class,
            'before' => 'array',
            'after' => 'array',
            'accepted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Comparison, $this>
     */
    public function comparison(): BelongsTo
    {
        return $this->belongsTo(Comparison::class);
    }

    /**
     * K16: Signatur-Akzeptanz, aus der diese Akzeptanz übernommen wurde (null = direkt gesetzt oder offen).
     *
     * @return BelongsTo<ChangeAcceptance, $this>
     */
    public function carriedAcceptance(): BelongsTo
    {
        return $this->belongsTo(ChangeAcceptance::class, 'carried_acceptance_id');
    }

    public function isCarried(): bool
    {
        return $this->carried_acceptance_id !== null;
    }

    /**
     * Begründung für die Anzeige; übernommene Akzeptanzen sind gekennzeichnet. Ältere Zeilen enthalten
     * die deutsche Kennzeichnung noch im gespeicherten Text.
     */
    public function displayReason(): ?string
    {
        if ($this->accepted_reason === null || ! $this->isCarried()) {
            return $this->accepted_reason;
        }

        $reason = (string) preg_replace('/^\[übernommen\] /u', '', $this->accepted_reason);

        return (string) __('contractlens.acceptance.carried_reason', ['reason' => $reason]);
    }
}
