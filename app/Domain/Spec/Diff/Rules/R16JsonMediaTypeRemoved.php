<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Fingerprints;

/**
 * R16: Request-Body oder Response (weiterhin vorhanden) bot einen JSON-Medientyp an, der fehlt. breaking.
 *
 * Verglichen werden Medientypen kleingeschrieben und ohne Parameter, `application/json; charset=utf-8`
 * gleicht also `application/json`. Zusätzliche Medientypen ergeben nichts. Feldänderungen unterhalb
 * unterdrückt der Kaskadenfilter. Entfällt der ganze Request-Body bzw. Status, ist R16 nicht zuständig.
 */
final class R16JsonMediaTypeRemoved implements Rule
{
    public function id(): string
    {
        return 'json_media_type_removed';
    }

    public function code(): string
    {
        return 'R16';
    }

    public function apply(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($old->all() as $loc => $before) {
            $loc = (string) $loc;
            $after = $new->get($loc);

            if ($after === null || $before->media === null || ! in_array($before->kind, ['request_body', 'response'], true) || $after->kind !== $before->kind) {
                continue;
            }

            $removed = array_values(array_diff($before->media, $after->media ?? []));

            if ($removed !== []) {
                $changes[] = RuleHelpers::change($this, Severity::Breaking, $loc, $old, $new, ['media' => $before->media], [
                    'media' => $after->media ?? [],
                    'removed' => $removed,
                ]);
            }
        }

        return $changes;
    }
}
