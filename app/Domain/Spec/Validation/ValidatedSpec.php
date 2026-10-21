<?php

declare(strict_types=1);

namespace App\Domain\Spec\Validation;

final readonly class ValidatedSpec
{
    /**
     * @param  array<mixed>  $doc
     */
    public function __construct(
        public array $doc,
        public string $openapiVersion,
        public bool $is31,
    ) {}
}
