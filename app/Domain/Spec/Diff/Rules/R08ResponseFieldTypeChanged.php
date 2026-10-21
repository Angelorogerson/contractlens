<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Diff\TypeCoverage;
use App\Domain\Spec\Model\Fingerprints;

/**
 * R08: Typ auf der Response-Seite geändert (Wurzel oder Feld inklusive []).
 * kompatibel bei Einengung covers(old, new), sonst breaking.
 */
final class R08ResponseFieldTypeChanged implements Rule
{
    public function id(): string
    {
        return 'response_field_type_changed';
    }

    public function code(): string
    {
        return 'R08';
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

            if (! TypeCoverage::comparable($before->type, $after->type) || $before->type === $after->type) {
                continue;
            }

            $severity = TypeCoverage::covers((string) $before->type, (string) $after->type) ? Severity::Compatible : Severity::Breaking;
            $changes[] = RuleHelpers::change($this, $severity, $loc, $old, $new, ['type' => $before->type], ['type' => $after->type]);
        }

        return $changes;
    }
}
