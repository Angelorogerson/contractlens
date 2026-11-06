<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Fingerprints;

/**
 * R17: Operation, Parameter oder Schema-Feld ist neu `deprecated: true`. kompatibel.
 *
 * Ändert das Urteil nicht, zeigt aber früh, welche Consumer betroffen sind. Bereits abgekündigte,
 * neu hinzugekommene oder wieder freigegebene Stellen ergeben nichts. In 3.0 wird `deprecated`
 * neben einem `$ref` ignoriert (E-18).
 */
final class R17NewlyDeprecated implements Rule
{
    public function id(): string
    {
        return 'newly_deprecated';
    }

    public function code(): string
    {
        return 'R17';
    }

    public function apply(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($old->all() as $loc => $before) {
            $loc = (string) $loc;
            $after = $new->get($loc);

            if ($after === null || $before->deprecated || ! $after->deprecated || ! in_array($after->kind, ['operation', 'parameter', 'field'], true)) {
                continue;
            }

            $changes[] = RuleHelpers::change($this, Severity::Compatible, $loc, $old, $new, ['deprecated' => false], ['deprecated' => true]);
        }

        return $changes;
    }
}
