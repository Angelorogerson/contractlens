<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Spec\Impact;

use App\Domain\Spec\Diff\Change;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Impact\ImpactCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ImpactCalculatorTest extends TestCase
{
    /**
     * @return iterable<string, array{list<string>, string, string, bool}>
     */
    public static function cases(): iterable
    {
        $price = 'GET /orders/{} › response.200.items[].price';

        yield 'I-1 gleiche Location' => [[$price], 'R08', $price, true];
        yield 'I-2 Consumer nutzt Oberbegriff' => [['GET /orders/{}'], 'R07', $price, true];
        yield 'I-3 Änderung am Oberbegriff' => [[$price], 'R12', 'GET /orders/{} › response.200', true];
        yield 'I-4 Segmentgrenze' => [[$price], 'R07', 'GET /orders/{} › response.200.items[].priceNet', false];
        yield 'I-5 requestseitig trifft jeden Aufrufer' => [[$price], 'R03', 'GET /orders/{} › param.query.tenant', true];
        yield 'I-6 anderer opKey' => [['GET /orders'], 'R03', 'GET /orders/{} › param.query.tenant', false];
        yield 'I-7 keine Präfixe' => [[], 'R08', $price, false];
        yield 'I-8 Methode entfernt' => [['GET /orders/{}'], 'R02', 'GET /orders/{}', true];
    }

    /**
     * @param  list<string>  $prefixes
     */
    #[DataProvider('cases')]
    public function test_hit_rule(array $prefixes, string $code, string $location, bool $hit): void
    {
        $change = new Change(strtolower($code), $code, Severity::Breaking, $location, $location, null, null);
        $matrix = (new ImpactCalculator)->calculate([$change], [7 => $prefixes]);

        $this->assertSame($hit ? [7] : [], $matrix->affectedConsumers(0));
        $this->assertSame($hit ? [0] : [], $matrix->changesFor(7));
    }

    public function test_matrix_is_sorted_and_serializable(): void
    {
        $loc = 'GET /orders › param.query.limit';
        $change = new Change('parameter_type_changed', 'R05', Severity::Compatible, $loc, $loc, null, null);
        $matrix = (new ImpactCalculator)->calculate([$change], [9 => ['GET /orders'], 2 => ['POST /orders', 'GET /orders'], 5 => []]);

        $this->assertSame([2, 9], $matrix->affectedConsumers(0));
        $this->assertSame([], $matrix->changesFor(5));
        $this->assertSame([0 => [2, 9]], $matrix->toArray());
    }
}
