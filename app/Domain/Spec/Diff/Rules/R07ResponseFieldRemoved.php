<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Model\Location;

/**
 * R07: Response-Feld entfernt, der Elternknoten existiert in der neuen Version weiter. breaking.
 */
final class R07ResponseFieldRemoved implements Rule
{
    public function id(): string
    {
        return 'response_field_removed';
    }

    public function code(): string
    {
        return 'R07';
    }

    public function apply(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($old->all() as $loc => $before) {
            $loc = (string) $loc;

            if ($before->kind !== 'field' || $before->side !== 'response' || RuleHelpers::isArrayEntry($loc) || $new->has($loc)) {
                continue;
            }

            $parent = Location::parent($loc);

            if ($parent !== null && $new->has($parent)) {
                $changes[] = RuleHelpers::change($this, Severity::Breaking, $loc, $old, $new, [
                    'type' => $before->type,
                    'required' => $before->required,
                ], null);
            }
        }

        return $changes;
    }
}
