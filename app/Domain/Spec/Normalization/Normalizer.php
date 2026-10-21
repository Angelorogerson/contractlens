<?php

declare(strict_types=1);

namespace App\Domain\Spec\Normalization;

use App\Domain\Spec\Limits;
use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Validation\ValidatedSpec;

final class Normalizer
{
    public function __construct(public readonly Limits $limits) {}

    public function normalize(ValidatedSpec $spec): Fingerprints
    {
        throw new \LogicException('not implemented');
    }
}
