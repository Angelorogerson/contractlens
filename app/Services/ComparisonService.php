<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Spec\Diff\Change as DetectedChange;
use App\Domain\Spec\Diff\DiffEngine;
use App\Models\Comparison;
use Illuminate\Support\Facades\DB;

final class ComparisonService
{
    public function __construct(private readonly DiffEngine $engine) {}

    /**
     * Vergleicht Basis und Ziel und ersetzt die gespeicherten Änderungen (6.3.3).
     *
     * @return list<DetectedChange>
     */
    public function run(Comparison $comparison): array
    {
        $comparison->loadMissing(['base', 'target']);
        $changes = $this->engine->compare(
            $comparison->base->fingerprintsObject(),
            $comparison->target->fingerprintsObject(),
        );

        DB::transaction(function () use ($comparison, $changes): void {
            $comparison->changes()->delete();

            foreach ($changes as $change) {
                $comparison->changes()->create([
                    'rule' => $change->rule,
                    'code' => $change->code,
                    'severity' => $change->severity,
                    'location' => $change->location,
                    'display_location' => $change->displayLocation,
                    'before' => $change->before,
                    'after' => $change->after,
                ]);
            }
        });

        return $changes;
    }
}
