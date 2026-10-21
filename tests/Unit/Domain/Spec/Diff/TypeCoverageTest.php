<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Spec\Diff;

use App\Domain\Spec\Diff\TypeCoverage;
use PHPUnit\Framework\TestCase;

class TypeCoverageTest extends TestCase
{
    public function test_number_covers_integer(): void
    {
        $this->assertTrue(TypeCoverage::covers('number', 'integer'));
    }

    public function test_integer_does_not_cover_number(): void
    {
        $this->assertFalse(TypeCoverage::covers('integer', 'number'));
    }

    public function test_nullable_string_covers_string(): void
    {
        $this->assertTrue(TypeCoverage::covers('string|null', 'string'));
        $this->assertFalse(TypeCoverage::covers('string', 'string|null'));
    }

    public function test_different_types_do_not_cover(): void
    {
        $this->assertFalse(TypeCoverage::covers('number', 'string'));
        $this->assertTrue(TypeCoverage::covers('object|array', 'array'));
    }

    public function test_any_and_unknown_are_not_comparable(): void
    {
        $this->assertFalse(TypeCoverage::comparable('any', 'string'));
        $this->assertFalse(TypeCoverage::comparable('string', 'unknown'));
        $this->assertFalse(TypeCoverage::comparable(null, 'string'));
        $this->assertTrue(TypeCoverage::comparable('integer', 'string|null'));
    }
}
