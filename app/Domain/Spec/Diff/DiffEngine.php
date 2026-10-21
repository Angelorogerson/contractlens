<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff;

use App\Domain\Spec\Model\Fingerprints;

/**
 * Wendet alle Regeln an, unterdrückt Folgeänderungen und sortiert (8.6.0).
 */
final class DiffEngine
{
    /** @var list<Rule> */
    private readonly array $rules;

    /**
     * @param  iterable<Rule>  $rules
     */
    public function __construct(iterable $rules)
    {
        $this->rules = array_values([...$rules]);
    }

    /**
     * @return list<Change>
     */
    public function compare(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($this->rules as $rule) {
            foreach ($rule->apply($old, $new) as $change) {
                $changes[] = $change;
            }
        }

        // Kaskadenfilter folgt in S-13; bis dahin Durchreicher.
        return self::sort($changes);
    }

    /**
     * Sortierung: Schweregrad (breaking, potential, compatible), dann Location byteweise, dann Code.
     *
     * @param  list<Change>  $changes
     * @return list<Change>
     */
    public static function sort(array $changes): array
    {
        usort($changes, static fn (Change $a, Change $b): int => ($a->severity->rank() <=> $b->severity->rank())
            ?: strcmp($a->location, $b->location)
            ?: strcmp($a->code, $b->code));

        return $changes;
    }
}
