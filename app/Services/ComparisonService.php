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

            $now = now();
            $rows = array_map(static fn (DetectedChange $change): array => [
                'comparison_id' => $comparison->id,
                'rule' => $change->rule,
                'code' => $change->code,
                'severity' => $change->severity->value,
                'location' => $change->location,
                // die Anzeige nutzt die Originalnamen der Platzhalter und kann deshalb länger sein
                'display_location' => mb_substr($change->displayLocation, 0, 1024),
                'before' => $change->before === null ? null : json_encode($change->before, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'after' => $change->after === null ? null : json_encode($change->after, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ], $changes);

            // in Blöcken: einzelne INSERTs kosten bei entfernter Datenbank je eine Netzrunde
            foreach (array_chunk($rows, 200) as $chunk) {
                $comparison->changes()->getModel()->newQuery()->insert($chunk);
            }
        });

        return $changes;
    }
}
