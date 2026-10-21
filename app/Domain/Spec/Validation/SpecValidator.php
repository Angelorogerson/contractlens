<?php

declare(strict_types=1);

namespace App\Domain\Spec\Validation;

use App\Domain\Spec\Limits;

final class SpecValidator
{
    public function __construct(public readonly Limits $limits) {}

    /**
     * @param  array<mixed>  $doc
     */
    public function validate(array $doc): ValidatedSpec
    {
        throw new \LogicException('not implemented');
    }
}
