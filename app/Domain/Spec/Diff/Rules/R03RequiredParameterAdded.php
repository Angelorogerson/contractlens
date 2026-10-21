<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Model\Location;

/**
 * R03: neuer Pflicht-Parameter (query, header, cookie) an einer bestehenden Operation. breaking.
 */
final class R03RequiredParameterAdded implements Rule
{
    public function id(): string
    {
        return 'required_parameter_added';
    }

    public function code(): string
    {
        return 'R03';
    }

    public function apply(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($new->all() as $loc => $fp) {
            $loc = (string) $loc;

            if ($fp->kind !== 'parameter' || ! $fp->required || $old->has($loc)) {
                continue;
            }

            $segments = Location::segments($loc);   // [opKey, 'param', in, name]

            if (! in_array($segments[2] ?? '', ['query', 'header', 'cookie'], true) || ! $old->has($segments[0])) {
                continue;
            }

            $changes[] = RuleHelpers::change($this, Severity::Breaking, $loc, $old, $new, null, [
                'in' => $segments[2],
                'name' => $fp->display,
                'type' => $fp->type,
                'required' => true,
            ]);
        }

        return $changes;
    }
}
