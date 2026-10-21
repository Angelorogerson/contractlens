<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Model\Location;

/**
 * R12: Statuscode einer weiterhin existierenden Operation entfernt.
 * breaking bei 2xx/3xx, sonst potenziell (E-29).
 */
final class R12ResponseStatusRemoved implements Rule
{
    public function id(): string
    {
        return 'response_status_removed';
    }

    public function code(): string
    {
        return 'R12';
    }

    public function apply(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($old->all() as $loc => $before) {
            $loc = (string) $loc;

            if ($before->kind !== 'response' || $new->has($loc)) {
                continue;
            }

            $segments = Location::segments($loc);   // [opKey, 'response', status]

            if (count($segments) !== 3 || ! $new->has($segments[0])) {
                continue;
            }

            $status = $segments[2];
            $severity = in_array($status[0] ?? '', ['2', '3'], true) ? Severity::Breaking : Severity::Potential;
            $changes[] = RuleHelpers::change($this, $severity, $loc, $old, $new, ['status' => $status], null);
        }

        return $changes;
    }
}
