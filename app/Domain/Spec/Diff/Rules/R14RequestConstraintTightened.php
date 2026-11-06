<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Bound;
use App\Domain\Spec\Model\Fingerprints;

/**
 * R14: Einschränkung eines Request-Parameters oder Request-Body-Felds verschärft. potenziell.
 *
 * Betrachtet maxLength/minLength, maxItems/minItems, maximum/minimum samt exclusive*, pattern und
 * format. Verschärft heißt: engere Grenze, neue Grenze oder neues bzw. geändertes pattern/format.
 * Ob gesendete Werte wirklich gegen die neue Grenze verstoßen, ist unbekannt – daher potenziell.
 * Gelockerte oder entfallene Grenzen und die Response-Seite ergeben nichts.
 */
final class R14RequestConstraintTightened implements Rule
{
    public function id(): string
    {
        return 'request_constraint_tightened';
    }

    public function code(): string
    {
        return 'R14';
    }

    public function apply(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($old->all() as $loc => $before) {
            $loc = (string) $loc;
            $after = $new->get($loc);

            if ($after === null || $after->constraints === null || ! RuleHelpers::isRequestSide($before) || ! RuleHelpers::isRequestSide($after)) {
                continue;
            }

            $was = $before->constraints ?? [];
            $tightened = [];

            foreach ($after->constraints as $key => $value) {
                if (self::tightened($key, $was[$key] ?? null, $value)) {
                    $tightened[] = $key;
                }
            }

            if ($tightened === []) {
                continue;
            }

            $changes[] = RuleHelpers::change($this, Severity::Potential, $loc, $old, $new,
                ['constraints' => array_intersect_key($was, array_flip($tightened))],
                ['constraints' => array_intersect_key($after->constraints, array_flip($tightened))],
            );
        }

        return $changes;
    }

    /**
     * @param  int|float|string|array{int|float, bool}|null  $was
     * @param  int|float|string|array{int|float, bool}  $now
     */
    private static function tightened(string $key, mixed $was, mixed $now): bool
    {
        return match ($key) {
            'maxLength', 'maxItems' => is_numeric($now) && (! is_numeric($was) || $now < $was),
            'minLength', 'minItems' => is_numeric($now) && $now > (is_numeric($was) ? $was : 0),
            'max', 'min' => is_array($now) && (! is_array($was) || Bound::tighter($now, $was, $key === 'max')),
            'pattern', 'format' => $now !== $was,
            default => false,
        };
    }
}
