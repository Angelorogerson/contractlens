<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Model\Location;

/**
 * R06: Request-Body-Pflichtfeld neu oder bisher optional (E-27), auch requestBody.required false → true.
 * Der Elternknoten muss in der alten Version existieren. breaking.
 */
final class R06RequiredRequestFieldAdded implements Rule
{
    public function id(): string
    {
        return 'required_request_field_added';
    }

    public function code(): string
    {
        return 'R06';
    }

    public function apply(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($new->all() as $loc => $after) {
            $loc = (string) $loc;

            if (! in_array($after->kind, ['field', 'request_body'], true) || $after->side !== 'request' || ! $after->required) {
                continue;
            }

            if ($after->kind === 'field' && RuleHelpers::isArrayEntry($loc)) {
                continue;
            }

            $before = $old->get($loc);
            $parent = Location::parent($loc);

            if (($before !== null && $before->required) || $parent === null || ! $old->has($parent)) {
                continue;
            }

            $changes[] = RuleHelpers::change(
                $this,
                Severity::Breaking,
                $loc,
                $old,
                $new,
                $before !== null ? ['required' => false] : null,
                ['required' => true, 'type' => $after->type],
            );
        }

        return $changes;
    }
}
