<?php

declare(strict_types=1);

namespace App\Domain\Spec\Validation;

final readonly class ValidationIssue
{
    /**
     * @param  string  $path  Punktnotation, z. B. paths./orders.get.responses (FACT §8)
     * @param  array<string, scalar|null>  $params
     * @param  int|null  $line  nur bei Syntaxfehlern belegt
     */
    public function __construct(
        public string $path,
        public string $messageKey,
        public array $params = [],
        public ?int $line = null,
    ) {}
}
