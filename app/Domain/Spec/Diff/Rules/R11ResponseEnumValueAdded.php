<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Fingerprints;

/**
 * R11: neuer Enum-Wert in der Response. potenziell breaking: Clients mit erschöpfendem switch
 * können am unbekannten Wert scheitern, tolerante nicht (FACT §9, §17).
 */
final class R11ResponseEnumValueAdded implements Rule
{
    public function id(): string
    {
        return 'response_enum_value_added';
    }

    public function code(): string
    {
        return 'R11';
    }

    public function apply(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($old->all() as $loc => $before) {
            $loc = (string) $loc;
            $after = $new->get($loc);

            if ($after === null || ! RuleHelpers::isResponseSide($before) || ! RuleHelpers::isResponseSide($after)) {
                continue;
            }

            if ($before->enum === null || $before->enum === [] || $after->enum === null || $after->enum === []) {
                continue;
            }

            $added = array_values(array_filter($after->enum, static fn (mixed $v): bool => ! in_array($v, (array) $before->enum, true)));

            if ($added !== []) {
                $changes[] = RuleHelpers::change($this, Severity::Potential, $loc, $old, $new, ['enum' => $before->enum], [
                    'enum' => $after->enum,
                    'added' => $added,
                ]);
            }
        }

        return $changes;
    }
}
