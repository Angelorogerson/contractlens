<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Spec\Parsing;

use App\Domain\Spec\Limits;
use App\Domain\Spec\Parsing\SpecLimitException;
use App\Domain\Spec\Parsing\SpecLimits;
use PHPUnit\Framework\TestCase;

class SpecLimitsTest extends TestCase
{
    /**
     * Wurzel-Array plus ($nodes - 1) Skalare = $nodes Knoten.
     *
     * @return array<int, string>
     */
    private function docWithNodes(int $nodes): array
    {
        return array_fill(0, $nodes - 1, 'x');
    }

    /**
     * @return array<mixed>
     */
    private function nested(int $depth): array
    {
        $doc = ['leaf' => 1];
        for ($i = 1; $i < $depth; $i++) {
            $doc = ['k' => $doc];
        }

        return $doc;
    }

    public function test_200000_nodes_are_ok(): void
    {
        (new SpecLimits(Limits::defaults()))->assertWithinLimits($this->docWithNodes(200_000));
        $this->addToAssertionCount(1);
    }

    public function test_200001_nodes_are_rejected(): void
    {
        $this->expectExceptionObject(new SpecLimitException('spec.limit.nodes'));
        (new SpecLimits(Limits::defaults()))->assertWithinLimits($this->docWithNodes(200_001));
    }

    public function test_depth_64_is_ok(): void
    {
        (new SpecLimits(Limits::defaults()))->assertWithinLimits($this->nested(64));
        $this->addToAssertionCount(1);
    }

    public function test_depth_65_is_rejected(): void
    {
        $this->expectExceptionObject(new SpecLimitException('spec.limit.depth'));
        (new SpecLimits(Limits::defaults()))->assertWithinLimits($this->nested(65));
    }
}
