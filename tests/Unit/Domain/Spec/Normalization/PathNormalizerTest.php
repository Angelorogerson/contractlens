<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Spec\Normalization;

use App\Domain\Spec\Normalization\PathNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PathNormalizerTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function cases(): iterable
    {
        yield 'placeholder' => ['/orders/{id}', '/orders/{}'];
        yield 'trailing slash' => ['/orders/{orderId}/', '/orders/{}'];
        yield 'two placeholders' => ['/orders/{orderId}/items/{itemId}', '/orders/{}/items/{}'];
        yield 'placeholder with suffix' => ['/files/{name}.json', '/files/{}.json'];
        yield 'double slash' => ['//orders', '/orders'];
        yield 'root' => ['/', '/'];
    }

    #[DataProvider('cases')]
    public function test_normalize(string $input, string $expected): void
    {
        $this->assertSame($expected, PathNormalizer::normalize($input));
    }
}
