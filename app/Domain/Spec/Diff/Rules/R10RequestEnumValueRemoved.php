<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Fingerprints;

/**
 * R10: Enum-Wert auf der Request-Seite entfernt (Parameter oder Feld). breaking.
 * Fällt enum ganz weg oder kommt neu hinzu, gibt es keine Änderung (U-05).
 */
final class R10RequestEnumValueRemoved implements Rule
{
    public function id(): string
    {
        return 'request_enum_value_removed';
    }

    public function code(): string
    {
        return 'R10';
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

            if ($before->enum === null || $before->enum === [] || $after->enum === null || $after->enum === []) {
                continue;
            }

            $removed = array_values(array_filter($before->enum, static fn (mixed $v): bool => ! in_array($v, (array) $after->enum, true)));

            if ($removed !== []) {
                $changes[] = RuleHelpers::change($this, Severity::Breaking, $loc, $old, $new, ['enum' => $before->enum], [
                    'enum' => $after->enum,
                    'removed' => $removed,
                ]);
            }
        }

        return $changes;
    }
}
