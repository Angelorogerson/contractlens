<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff;

use App\Domain\Spec\Model\Fingerprints;

final class DiffEngine
{
    /** @var list<Rule> */
    public readonly array $rules;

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
        return [];
    }
}
