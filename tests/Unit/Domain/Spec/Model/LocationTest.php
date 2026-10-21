<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Spec\Model;

use App\Domain\Spec\Model\InvalidLocationException;
use App\Domain\Spec\Model\Location;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LocationTest extends TestCase
{
    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function segmentCases(): iterable
    {
        yield 'operation only' => ['GET /orders/{}', ['GET /orders/{}']];
        yield 'nested response field' => [
            'GET /orders/{} › response.200.items[].price',
            ['GET /orders/{}', 'response', '200', 'items', '[]', 'price'],
        ];
        yield 'array root' => ['GET /orders/{} › response.200[]', ['GET /orders/{}', 'response', '200', '[]']];
        yield 'header parameter' => [
            'POST /orders › param.header.x-request-id',
            ['POST /orders', 'param', 'header', 'x-request-id'],
        ];
    }

    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('segmentCases')]
    public function test_segments(string $location, array $expected): void
    {
        $this->assertSame($expected, Location::segments($location));
    }

    public function test_segments_of_empty_string_is_invalid(): void
    {
        $this->expectException(InvalidLocationException::class);
        Location::segments('');
    }

    public function test_segments_without_method_and_path_is_invalid(): void
    {
        $this->expectException(InvalidLocationException::class);
        Location::segments('response.200.items');
    }

    public function test_op_key(): void
    {
        $this->assertSame('GET /orders/{}', Location::opKey('GET /orders/{} › response.200.items[].price'));
    }

    public function test_is_prefix_equal_counts(): void
    {
        $this->assertTrue(Location::isPrefix('GET /orders/{} › response.200', 'GET /orders/{} › response.200'));
    }

    public function test_is_prefix_true_prefix(): void
    {
        $this->assertTrue(Location::isPrefix('GET /orders/{}', 'GET /orders/{} › response.200.items[].price'));
        $this->assertTrue(Location::isPrefix('GET /orders/{} › response.200.items', 'GET /orders/{} › response.200.items[].price'));
    }

    public function test_is_prefix_respects_segment_boundaries(): void
    {
        $this->assertFalse(Location::isPrefix('GET /orders/{} › response.200.items', 'GET /orders/{} › response.200.itemsCount'));
    }

    public function test_is_prefix_different_op_keys(): void
    {
        $this->assertFalse(Location::isPrefix('GET /orders', 'GET /orders/{} › response.200'));
        $this->assertFalse(Location::isPrefix('GET /orders/{} › response.200.items[].price', 'GET /orders/{} › response.200.items'));
    }

    public function test_parent(): void
    {
        $this->assertNull(Location::parent('GET /orders/{}'));
        $this->assertSame('POST /orders', Location::parent('POST /orders › request'));
        $this->assertSame('GET /orders › param.query', Location::parent('GET /orders › param.query.limit'));
        $this->assertSame('GET /orders/{} › response.200.items', Location::parent('GET /orders/{} › response.200.items[]'));
        $this->assertSame('GET /orders/{} › response.200.items[]', Location::parent('GET /orders/{} › response.200.items[].price'));
    }

    public function test_escape(): void
    {
        $this->assertSame('a~1b', Location::escape('a.b'));
        $this->assertSame('~0', Location::escape('~'));
        $this->assertSame('c~2d~3', Location::escape('c[d]'));
        $this->assertSame('x~4y', Location::escape('x›y'));
        $this->assertSame('~01', Location::escape('~1'));
    }

    public function test_normalize_input_replaces_separator(): void
    {
        $this->assertSame(
            'GET /orders/{} › response.200.items[].price',
            Location::normalizeInput('GET /orders/{id} > response.200.items[].price'),
        );
    }

    public function test_normalize_input_uppercases_method_and_normalizes_path(): void
    {
        $this->assertSame('GET /orders/{}', Location::normalizeInput('  get /orders/{orderId}/  '));
        $this->assertSame('POST /orders › request', Location::normalizeInput('post /orders › request'));
    }

    public function test_normalize_input_accepts_virtual_groups(): void
    {
        $this->assertSame('GET /orders › param', Location::normalizeInput('GET /orders > param'));
        $this->assertSame('GET /orders › response', Location::normalizeInput('GET /orders › response'));
    }

    public function test_normalize_input_rejects_unknown_method(): void
    {
        $this->expectException(InvalidLocationException::class);
        Location::normalizeInput('FETCH /orders');
    }

    public function test_normalize_input_rejects_garbage(): void
    {
        $this->expectException(InvalidLocationException::class);
        Location::normalizeInput('irgendwas');
    }

    public function test_normalize_input_rejects_invalid_section(): void
    {
        $this->expectException(InvalidLocationException::class);
        Location::normalizeInput('GET /orders > body.items');
    }

    public function test_exception_carries_translation_key(): void
    {
        try {
            Location::normalizeInput('irgendwas');
            $this->fail('Exception erwartet');
        } catch (InvalidLocationException $e) {
            $this->assertSame('spec.location.invalid', $e->getMessageKey());
            $this->assertSame('spec.location.invalid', $e->getMessage());
        }
    }
}
