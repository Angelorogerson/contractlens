<?php

declare(strict_types=1);

namespace App\Domain\Spec\Impact;

use App\Domain\Spec\Diff\Change;
use App\Domain\Spec\Model\InvalidLocationException;
use App\Domain\Spec\Model\Location;

/**
 * Präfixabgleich nach E-32 (8.8).
 */
final class ImpactCalculator
{
    /** Operationsbezogen (R01, R02) oder requestseitig: trifft jeden Aufrufer der Operation. */
    private const OPERATION_OR_REQUEST = ['R01', 'R02', 'R03', 'R04', 'R05', 'R06', 'R10'];

    /**
     * @param  list<Change>  $changes
     * @param  array<int, list<string>>  $usagesByConsumer
     */
    public function calculate(array $changes, array $usagesByConsumer): ImpactMatrix
    {
        $affected = [];

        foreach ($changes as $index => $change) {
            $affected[$index] = [];

            foreach ($usagesByConsumer as $consumerId => $prefixes) {
                foreach ($prefixes as $prefix) {
                    if ($this->hits($change, $prefix)) {
                        $affected[$index][] = (int) $consumerId;
                        break;
                    }
                }
            }
        }

        return new ImpactMatrix($affected);
    }

    private function hits(Change $change, string $prefix): bool
    {
        try {
            if (in_array($change->code, self::OPERATION_OR_REQUEST, true)) {
                return Location::opKey($prefix) === Location::opKey($change->location);
            }

            // responseseitig (R07, R08, R09, R11, R12): Oberbegriff in beide Richtungen
            return Location::isPrefix($prefix, $change->location) || Location::isPrefix($change->location, $prefix);
        } catch (InvalidLocationException) {
            return false;
        }
    }
}
