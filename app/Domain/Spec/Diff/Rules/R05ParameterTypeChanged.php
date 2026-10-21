<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Diff\TypeCoverage;
use App\Domain\Spec\Model\Fingerprints;

/**
 * R05: Typ auf der Request-Seite geändert (Parameter, Body-Wurzel, Body-Felder; E-26).
 * kompatibel bei Erweiterung covers(new, old), sonst breaking.
 */
final class R05ParameterTypeChanged implements Rule
{
    public function id(): string
    {
        return 'parameter_type_changed';
    }

    public function code(): string
    {
        return 'R05';
    }

    public function apply(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($old->all() as $loc => $before) {
            $loc = (string) $loc;
            $after = $new->get($loc);

            if ($after === null || ! RuleHelpers::isRequestSide($before) || ! RuleHelpers::isRequestSide($after)) {
                continue;
            }

            if (! TypeCoverage::comparable($before->type, $after->type) || $before->type === $after->type) {
                continue;
            }

            $severity = TypeCoverage::covers((string) $after->type, (string) $before->type) ? Severity::Compatible : Severity::Breaking;
            $changes[] = RuleHelpers::change($this, $severity, $loc, $old, $new, ['type' => $before->type], ['type' => $after->type]);
        }

        return $changes;
    }
}
