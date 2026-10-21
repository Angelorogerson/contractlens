<?php

declare(strict_types=1);

namespace App\Domain\Spec\Normalization;

use App\Domain\Spec\Limits;
use App\Domain\Spec\Parsing\SpecLimitException;
use App\Domain\Spec\Validation\SpecValidationException;
use App\Domain\Spec\Validation\SpecValidator;
use App\Domain\Spec\Validation\ValidationIssue;

/**
 * Löst interne $ref auf (8.4.5). Zyklen erkennt der Stack im ResolutionContext,
 * die Kettentiefe begrenzt limits.maxRefDepth.
 */
final class RefResolver
{
    /** @var array<string, array<mixed>> Ergebnis-Cache pro normalize-Aufruf */
    private array $cache = [];

    /**
     * @param  array<mixed>  $doc
     */
    public function __construct(private readonly array $doc, private readonly Limits $limits) {}

    /**
     * @return array<mixed>|CycleMarker
     */
    public function resolve(string $ref, ResolutionContext $ctx): array|CycleMarker
    {
        if (! str_starts_with($ref, '#')) {
            throw SpecValidationException::single('', 'spec.validation.ref_external');
        }

        if ($ctx->has($ref)) {
            return new CycleMarker($ref);
        }

        if ($ctx->depth + 1 > $this->limits->maxRefDepth) {
            throw new SpecLimitException('spec.limit.ref_depth');
        }

        if (isset($this->cache[$ref])) {
            return $this->cache[$ref];
        }

        $target = SpecValidator::lookup($this->doc, $ref);

        if (! is_array($target)) {
            throw new SpecValidationException([new ValidationIssue('', 'spec.validation.ref_unresolvable', ['ref' => $ref])]);
        }

        return $this->cache[$ref] = $target;
    }
}
