<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Fingerprints;

/**
 * R09: Response-Feld ist nicht mehr garantiert (required true → false). breaking (E-28).
 */
final class R09ResponseFieldNoLongerRequired implements Rule
{
    public function id(): string
    {
        return 'response_field_no_longer_required';
    }

    public function code(): string
    {
        return 'R09';
    }

    public function apply(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($old->all() as $loc => $before) {
            $loc = (string) $loc;
            $after = $new->get($loc);

            if ($before->kind !== 'field' || $before->side !== 'response' || $after === null || $after->kind !== 'field' || $after->side !== 'response') {
                continue;
            }

            if ($before->required && ! $after->required) {
                $changes[] = RuleHelpers::change($this, Severity::Breaking, $loc, $old, $new, ['required' => true], ['required' => false]);
            }
        }

        return $changes;
    }
}
