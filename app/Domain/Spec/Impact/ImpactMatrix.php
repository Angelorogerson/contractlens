<?php

declare(strict_types=1);

namespace App\Domain\Spec\Impact;

/**
 * Ergebnis der Impact-Berechnung: Änderungsindex → betroffene Consumer-IDs.
 */
final readonly class ImpactMatrix
{
    /** @var array<int, list<int>> */
    private array $affected;

    /**
     * @param  array<int, list<int>>  $affected  Index der Änderung → Consumer-IDs
     */
    public function __construct(array $affected)
    {
        $sorted = [];

        foreach ($affected as $index => $ids) {
            $ids = array_values(array_unique($ids));
            sort($ids);
            $sorted[$index] = $ids;
        }

        $this->affected = $sorted;
    }

    /**
     * @return list<int> aufsteigend sortiert
     */
    public function affectedConsumers(int $changeIndex): array
    {
        return $this->affected[$changeIndex] ?? [];
    }

    /**
     * @return list<int> Indizes der Änderungen, die den Consumer treffen
     */
    public function changesFor(int $consumerId): array
    {
        $indexes = [];

        foreach ($this->affected as $index => $ids) {
            if (in_array($consumerId, $ids, true)) {
                $indexes[] = $index;
            }
        }

        return $indexes;
    }

    /**
     * @return array<int, list<int>>
     */
    public function toArray(): array
    {
        return $this->affected;
    }
}
