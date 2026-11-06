<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Fingerprints;

/**
 * R18: Eine oneOf/anyOf-Variante ist entfallen oder hat sich geändert. potenziell (konservativ).
 *
 * Identität einer Variante: Name aus `$ref`, sonst Signatur aus Typ und sortierten Property-Namen.
 * „Geändert“ heißt: gleiche Identität, aber andere Prüfsumme des abgeflachten Inhalts. Welche
 * Variante ein Consumer sendet oder erwartet, ist unbekannt – daher potenziell, auf beiden Seiten.
 * Reihenfolge und neue Varianten ergeben nichts; ein Wechsel zwischen Komposition und festem Typ
 * wird nicht verglichen.
 */
final class R18CompositeVariantChanged implements Rule
{
    public function id(): string
    {
        return 'composite_variant_changed';
    }

    public function code(): string
    {
        return 'R18';
    }

    public function apply(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($old->all() as $loc => $before) {
            $loc = (string) $loc;
            $after = $new->get($loc);

            if ($after === null || $before->variants === null || $after->variants === null || $before->side !== $after->side) {
                continue;
            }

            $removed = array_map('strval', array_keys(array_diff_key($before->variants, $after->variants)));
            $changed = [];

            foreach (array_intersect_key($before->variants, $after->variants) as $identity => $digest) {
                $now = $after->variants[$identity];

                // leere Prüfsumme = Budget erschöpft, Inhalt unbekannt → kein Vergleich
                if ($digest !== '' && $now !== '' && $digest !== $now) {
                    $changed[] = (string) $identity;
                }
            }

            if ($removed === [] && $changed === []) {
                continue;
            }

            $changes[] = RuleHelpers::change($this, Severity::Potential, $loc, $old, $new,
                ['variants' => array_map('strval', array_keys($before->variants))],
                ['variants' => array_map('strval', array_keys($after->variants)), 'removed' => $removed, 'changed' => $changed],
            );
        }

        return $changes;
    }
}
