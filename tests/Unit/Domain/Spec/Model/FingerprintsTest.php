<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Spec\Model;

use App\Domain\Spec\Diff\Change;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Fingerprint;
use App\Domain\Spec\Model\Fingerprints;
use PHPUnit\Framework\TestCase;

class FingerprintsTest extends TestCase
{
    private function sample(): Fingerprints
    {
        return new Fingerprints([
            'GET /orders/{}' => new Fingerprint('operation', null, 'GET /orders/{id}', null, true, null, []),
            'GET /orders/{} › response.200' => new Fingerprint('response', 'response', '200', 'object', true, null, []),
            'GET /orders/{} › response.200.status' => new Fingerprint('field', 'response', 'status', 'string', false, ['open', 'paid'], []),
            'GET /orders/{} › response.200.child' => new Fingerprint('field', 'response', 'child', 'object', false, null, ['truncated', 'cycle']),
        ], '3.0.3');
    }

    public function test_round_trip_to_array_and_back(): void
    {
        $fps = $this->sample();
        $array = $fps->toArray();

        $this->assertSame(Fingerprints::FORMAT, $array['format']);
        $this->assertSame('3.0.3', $array['openapi']);
        $this->assertSame(array_keys($fps->all()), array_keys($array['entries']));

        $back = Fingerprints::fromArray(json_decode((string) json_encode($array), true));

        $this->assertEquals($fps, $back);
        $this->assertSame(4, $back->count());
        $this->assertSame('3.0.3', $back->openapi());
    }

    public function test_from_array_rejects_other_format(): void
    {
        $this->expectException(\UnexpectedValueException::class);
        Fingerprints::fromArray(['format' => Fingerprints::FORMAT + 1, 'openapi' => '3.0.3', 'entries' => []]);
    }

    public function test_get_has_and_operations(): void
    {
        $fps = $this->sample();

        $this->assertTrue($fps->has('GET /orders/{}'));
        $this->assertFalse($fps->has('GET /nope'));
        $this->assertNull($fps->get('GET /nope'));
        $this->assertSame('status', $fps->get('GET /orders/{} › response.200.status')?->display);
        $this->assertSame(['GET /orders/{}'], $fps->operations());
    }

    public function test_to_line_format(): void
    {
        $fps = $this->sample();
        $lines = [];
        foreach ($fps->all() as $location => $fp) {
            $lines[] = $fp->toLine($location);
        }

        $this->assertSame([
            'GET /orders/{}: operation',
            'GET /orders/{} › response.200: object, required',
            'GET /orders/{} › response.200.status: string, enum="open"|"paid"',
            'GET /orders/{} › response.200.child: object (cycle, truncated)',
        ], $lines);
    }

    public function test_to_line_with_null_type_shows_kind(): void
    {
        $fp = new Fingerprint('response', 'response', '204', null, true, null, []);

        $this->assertSame('DELETE /x › response.204: response, required', $fp->toLine('DELETE /x › response.204'));
    }

    public function test_severity_rank_and_change_to_array(): void
    {
        $this->assertSame(0, Severity::Breaking->rank());
        $this->assertSame(1, Severity::Potential->rank());
        $this->assertSame(2, Severity::Compatible->rank());

        $change = new Change('operation_removed', 'R01', Severity::Breaking, 'GET /orders/{}', 'GET /orders/{id}', ['method' => 'GET', 'path' => '/orders/{id}'], null);

        $this->assertSame([
            'code' => 'R01',
            'rule' => 'operation_removed',
            'severity' => 'breaking',
            'location' => 'GET /orders/{}',
            'display_location' => 'GET /orders/{id}',
            'before' => ['method' => 'GET', 'path' => '/orders/{id}'],
            'after' => null,
        ], $change->toArray());
    }
}
