<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Spec\Normalization;

use App\Domain\Spec\Limits;
use App\Domain\Spec\Normalization\CycleMarker;
use App\Domain\Spec\Normalization\RefResolver;
use App\Domain\Spec\Normalization\ResolutionContext;
use App\Domain\Spec\Parsing\SpecLimitException;
use App\Domain\Spec\Validation\SpecValidationException;
use PHPUnit\Framework\TestCase;

class RefResolverTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $schemas
     */
    private function resolver(array $schemas): RefResolver
    {
        return new RefResolver(['components' => ['schemas' => $schemas]], Limits::defaults());
    }

    /**
     * Folgt $ref, solange vorhanden – wie der SchemaFlattener.
     *
     * @return array<mixed>|CycleMarker
     */
    private function follow(RefResolver $resolver, string $ref, ?ResolutionContext $ctx = null): array|CycleMarker
    {
        $ctx ??= ResolutionContext::empty();

        while (true) {
            $target = $resolver->resolve($ref, $ctx);

            if ($target instanceof CycleMarker || ! isset($target['$ref'])) {
                return $target;
            }

            $ctx = $ctx->push($ref);
            $ref = (string) $target['$ref'];
        }
    }

    public function test_simple_ref(): void
    {
        $order = ['type' => 'object', 'properties' => ['id' => ['type' => 'string']]];

        $this->assertSame($order, $this->follow($this->resolver(['Order' => $order]), '#/components/schemas/Order'));
    }

    public function test_chain(): void
    {
        $resolver = $this->resolver([
            'A' => ['$ref' => '#/components/schemas/B'],
            'B' => ['$ref' => '#/components/schemas/C'],
            'C' => ['type' => 'object', 'properties' => ['id' => ['type' => 'string']]],
        ]);

        $this->assertSame(['id' => ['type' => 'string']], $this->follow($resolver, '#/components/schemas/A')['properties'] ?? null);
    }

    public function test_cycle_returns_marker(): void
    {
        $start = hrtime(true);
        $resolver = $this->resolver([
            'Node' => ['type' => 'object', 'properties' => ['child' => ['$ref' => '#/components/schemas/Node']]],
        ]);
        $ctx = ResolutionContext::empty()->push('#/components/schemas/Node');

        $result = $resolver->resolve('#/components/schemas/Node', $ctx);

        $this->assertInstanceOf(CycleMarker::class, $result);
        $this->assertSame('#/components/schemas/Node', $result->ref);
        $this->assertLessThan(1.0, (hrtime(true) - $start) / 1e9);
    }

    public function test_escaped_pointer(): void
    {
        $resolver = $this->resolver(['a/b' => ['type' => 'string'], 'c~d' => ['type' => 'integer']]);

        $this->assertSame(['type' => 'string'], $resolver->resolve('#/components/schemas/a~1b', ResolutionContext::empty()));
        $this->assertSame(['type' => 'integer'], $resolver->resolve('#/components/schemas/c~0d', ResolutionContext::empty()));
    }

    public function test_missing_ref_is_v09(): void
    {
        try {
            $this->resolver(['Order' => ['type' => 'object']])->resolve('#/components/schemas/Nope', ResolutionContext::empty());
            $this->fail('SpecValidationException erwartet');
        } catch (SpecValidationException $e) {
            $this->assertSame('spec.validation.ref_unresolvable', $e->issues()[0]->messageKey);
        }
    }

    public function test_external_ref_is_v08(): void
    {
        try {
            $this->resolver([])->resolve('common.yaml#/X', ResolutionContext::empty());
            $this->fail('SpecValidationException erwartet');
        } catch (SpecValidationException $e) {
            $this->assertSame('spec.validation.ref_external', $e->issues()[0]->messageKey);
        }
    }

    public function test_chain_deeper_than_50_is_rejected(): void
    {
        $build = function (int $links): RefResolver {
            $schemas = [];
            for ($i = 1; $i <= $links; $i++) {
                $schemas["S$i"] = ['$ref' => '#/components/schemas/S'.($i + 1)];
            }
            $schemas['S'.($links + 1)] = ['type' => 'string'];

            return $this->resolver($schemas);
        };

        // Startreferenz + 49 weitere $ref-Werte = Kette mit 50 Gliedern: erlaubt
        $this->assertSame(['type' => 'string'], $this->follow($build(49), '#/components/schemas/S1'));

        // Startreferenz + 50 weitere = 51 Glieder: abgelehnt
        $this->expectExceptionObject(new SpecLimitException('spec.limit.ref_depth'));
        $this->follow($build(50), '#/components/schemas/S1');
    }
}
