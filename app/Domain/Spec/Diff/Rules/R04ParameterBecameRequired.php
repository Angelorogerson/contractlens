<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Fingerprints;

/**
 * R04: bestehender Parameter wird Pflicht. breaking.
 */
final class R04ParameterBecameRequired implements Rule
{
    public function id(): string
    {
        return 'parameter_became_required';
    }

    public function code(): string
    {
        return 'R04';
    }

    public function apply(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($old->all() as $loc => $before) {
            $loc = (string) $loc;
            $after = $new->get($loc);

            if ($before->kind !== 'parameter' || $after === null || $after->kind !== 'parameter') {
                continue;
            }

            if (! $before->required && $after->required) {
                $changes[] = RuleHelpers::change($this, Severity::Breaking, $loc, $old, $new, ['required' => false], ['required' => true]);
            }
        }

        return $changes;
    }
}
