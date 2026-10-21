<?php

declare(strict_types=1);

namespace App\Domain\Spec\Normalization;

/**
 * Unveränderlicher Stack der gerade aktiven Referenzen eines Auflösungspfads (8.4.5).
 */
final readonly class ResolutionContext
{
    /**
     * @param  list<string>  $stack
     */
    public function __construct(public array $stack = [], public int $depth = 0) {}

    public static function empty(): self
    {
        return new self;
    }

    public function push(string $ref): self
    {
        return new self([...$this->stack, $ref], $this->depth + 1);
    }

    public function has(string $ref): bool
    {
        return in_array($ref, $this->stack, true);
    }
}
