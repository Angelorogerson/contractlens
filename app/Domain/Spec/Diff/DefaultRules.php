<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff;

use App\Domain\Spec\Diff\Rules\R01OperationRemoved;
use App\Domain\Spec\Diff\Rules\R02MethodRemoved;
use App\Domain\Spec\Diff\Rules\R03RequiredParameterAdded;
use App\Domain\Spec\Diff\Rules\R04ParameterBecameRequired;
use App\Domain\Spec\Diff\Rules\R05ParameterTypeChanged;
use App\Domain\Spec\Diff\Rules\R06RequiredRequestFieldAdded;
use App\Domain\Spec\Diff\Rules\R07ResponseFieldRemoved;
use App\Domain\Spec\Diff\Rules\R08ResponseFieldTypeChanged;
use App\Domain\Spec\Diff\Rules\R09ResponseFieldNoLongerRequired;
use App\Domain\Spec\Diff\Rules\R10RequestEnumValueRemoved;
use App\Domain\Spec\Diff\Rules\R11ResponseEnumValueAdded;
use App\Domain\Spec\Diff\Rules\R12ResponseStatusRemoved;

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
            new R05ParameterTypeChanged,
            new R06RequiredRequestFieldAdded,
            new R07ResponseFieldRemoved,
            new R08ResponseFieldTypeChanged,
            new R09ResponseFieldNoLongerRequired,
            new R10RequestEnumValueRemoved,
            new R11ResponseEnumValueAdded,
            new R12ResponseStatusRemoved,
        ];
    }
}
