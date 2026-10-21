<?php

declare(strict_types=1);

namespace App\Domain\Spec\Verdict;

use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Impact\ImpactMatrix;

/**
 * Release-Urteil pass/review/block (8.7, E-30). Nur offene (nicht akzeptierte) Änderungen zählen.
 */
final class VerdictCalculator
{
    public function __construct(
        private readonly int $blockMinAffecting = 1,
        private readonly int $reviewMinPotential = 1,
    ) {}

    /**
     * @param  list<ChangeState>  $changes  Index = Index in der ImpactMatrix
     */
    public function calculate(array $changes, ImpactMatrix $m, int $consumerCount): VerdictResult
    {
        $breakingOpen = $potentialOpen = $compatibleOpen = $breakingAffecting = $potentialAffecting = 0;
        $breakingConsumers = [];
        $affectedConsumers = [];

        foreach ($changes as $index => $state) {
            if ($state->accepted) {
                continue;
            }

            $affected = $m->affectedConsumers($index);

            switch ($state->change->severity) {
                case Severity::Breaking:
                    $breakingOpen++;
                    if ($affected !== []) {
                        $breakingAffecting++;
                        $breakingConsumers = [...$breakingConsumers, ...$affected];
                        $affectedConsumers = [...$affectedConsumers, ...$affected];
                    }
                    break;
                case Severity::Potential:
                    $potentialOpen++;
                    if ($affected !== []) {
                        $potentialAffecting++;
                        $affectedConsumers = [...$affectedConsumers, ...$affected];
                    }
                    break;
                case Severity::Compatible:
                    $compatibleOpen++;
                    break;
            }
        }

        $verdict = match (true) {
            $breakingAffecting >= $this->blockMinAffecting,
            $consumerCount === 0 && $breakingOpen >= 1 => Verdict::Block,
            $breakingOpen - $breakingAffecting >= 1,
            $potentialAffecting >= $this->reviewMinPotential,
            $consumerCount === 0 && $potentialOpen >= 1 => Verdict::Review,
            default => Verdict::Pass,
        };

        return new VerdictResult(
            $verdict,
            $breakingOpen,
            $potentialOpen,
            $compatibleOpen,
            $breakingAffecting,
            self::uniqueSorted($breakingConsumers),
            self::uniqueSorted($affectedConsumers),
            $consumerCount,
        );
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    private static function uniqueSorted(array $ids): array
    {
        $ids = array_values(array_unique($ids));
        sort($ids);

        return $ids;
    }
}
