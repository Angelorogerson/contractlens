<?php

declare(strict_types=1);

namespace App\Domain\Spec\Parsing;

use App\Domain\Spec\Limits;

/**
 * Knoten- und Tiefenlimit (8.2). Zählt logische Knoten, also auch Alias-Kopien,
 * iterativ mit eigenem Stack und bricht sofort beim Überschreiten ab.
 */
final class SpecLimits
{
    public function __construct(private readonly Limits $limits) {}

    /**
     * @param  array<mixed>  $doc
     */
    public function assertWithinLimits(array $doc): void
    {
        /** @var \SplStack<array{mixed, int}> $stack */
        $stack = new \SplStack;
        $stack->push([$doc, 1]);
        $nodes = 0;

        while (! $stack->isEmpty()) {
            [$node, $depth] = $stack->pop();

            if (++$nodes > $this->limits->maxNodes) {
                throw new SpecLimitException('spec.limit.nodes');
            }

            if (! is_array($node)) {
                continue;
            }

            if ($depth > $this->limits->maxDepth) {
                throw new SpecLimitException('spec.limit.depth');
            }

            foreach ($node as $child) {
                $stack->push([$child, $depth + 1]);
            }
        }
    }
}
