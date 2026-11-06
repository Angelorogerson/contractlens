<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Fingerprints;

/**
 * R15: Ein Parameter oder Request-Feld hatte kein `enum` (bzw. `const`) und hat jetzt eins. breaking
 * (schließt U-05). Abgrenzung zu R10: Hatte die alte Version schon ein `enum`, ist ausschließlich
 * R10 zuständig (Wert entfernt). Ein boolean-Enum mit true und false schränkt nichts ein.
 */
final class R15RequestEnumAdded implements Rule
{
    public function id(): string
    {
        return 'request_enum_added';
    }

    public function code(): string
    {
        return 'R15';
    }

    public function apply(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($old->all() as $loc => $before) {
            $loc = (string) $loc;
            $after = $new->get($loc);

            if ($after === null || ! in_array($before->kind, ['parameter', 'field'], true) || $before->side !== 'request' || $after->side !== 'request') {
                continue;
            }

            if (($before->enum !== null && $before->enum !== []) || $after->enum === null || $after->enum === []) {
                continue;
            }

            if ($after->type === 'boolean' && in_array(true, $after->enum, true) && in_array(false, $after->enum, true)) {
                continue;
            }

            $changes[] = RuleHelpers::change($this, Severity::Breaking, $loc, $old, $new, ['type' => $before->type], [
                'type' => $after->type,
                'enum' => $after->enum,
            ]);
        }

        return $changes;
    }
}
