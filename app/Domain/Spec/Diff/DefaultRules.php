<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff;

final class DefaultRules
{
    /**
     * Die Regeln in der Reihenfolge R01 … R12 (6.2).
     *
     * @return list<Rule>
     */
    public static function all(): array
    {
        return [];
    }
}
