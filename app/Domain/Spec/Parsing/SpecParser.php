<?php

declare(strict_types=1);

namespace App\Domain\Spec\Parsing;

use App\Domain\Spec\Limits;

final class SpecParser
{
    public function __construct(public readonly Limits $limits) {}

    /**
     * @return array<mixed>
     */
    public function parse(string $raw, SpecFormat $format): array
    {
        throw new \LogicException('not implemented');
    }
}
