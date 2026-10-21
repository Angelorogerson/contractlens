<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff;

use App\Domain\Spec\Diff\Rules\R01OperationRemoved;
use App\Domain\Spec\Diff\Rules\R02MethodRemoved;
use App\Domain\Spec\Diff\Rules\R03RequiredParameterAdded;
use App\Domain\Spec\Diff\Rules\R04ParameterBecameRequired;

final class DefaultRules
{
    /**
     * Die Regeln in der Reihenfolge R01 … R12 (6.2).
     *
     * @return list<Rule>
     */
    public static function all(): array
    {
        return [
            new R01OperationRemoved,
            new R02MethodRemoved,
            new R03RequiredParameterAdded,
            new R04ParameterBecameRequired,
        ];
    }
}
