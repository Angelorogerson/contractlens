<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff;

use App\Domain\Spec\Model\Fingerprints;

interface Rule
{
    /** snake_case-Name, z. B. response_field_removed */
    public function id(): string;

    /** R01 … R18 */
    public function code(): string;

    /**
     * @return list<Change>
     */
    public function apply(Fingerprints $old, Fingerprints $new): array;
}
