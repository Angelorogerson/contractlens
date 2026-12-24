<?php

namespace Tests\Unit\Domain\Spec\Normalization;

use App\Domain\Spec\Diff\CascadeFilter;
use App\Domain\Spec\Diff\Change;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Limits;
use App\Domain\Spec\Parsing\SpecFormat;
use App\Domain\Spec\Parsing\SpecLimitException;
use App\Services\SpecAnalysisService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Kleine Dateien dürfen keine unverhältnismäßige Arbeit, Datenmenge oder überlange Orte erzeugen.
 */
class ResourceLimitsTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function bombs(): iterable
    {
        // allOf: [S2, S2] über 40 Ebenen: ohne Budget 2^40 Schritte aus rund 4 KB
        $schemas = [];
        for ($i = 1; $i < 40; $i++) {
            $ref = ['$ref' => '#/components/schemas/S'.($i + 1)];
            $schemas["S$i"] = ['allOf' => [$ref, $ref]];
        }
        $schemas['S40'] = ['type' => 'object', 'properties' => ['a' => ['type' => 'string']]];
        yield 'verschachtelte allOf' => [$schemas, 'spec.limit.schema_work'];

        // dieselbe Bombe mit wechselnden Namen, damit ein Zwischenspeicher je $ref nicht genügen würde
        $schemas = [];
        for ($i = 1; $i < 24; $i++) {
            $next = $i + 1;
            $schemas["S$i"] = ['allOf' => [['$ref' => "#/components/schemas/A$i"], ['$ref' => "#/components/schemas/B$i"]]];
            $schemas["A$i"] = ['$ref' => "#/components/schemas/S$next"];
            $schemas["B$i"] = ['$ref' => "#/components/schemas/S$next"];
        }
        $schemas['S24'] = ['type' => 'object'];
        yield 'allOf über Umwege' => [$schemas, 'spec.limit.schema_work'];

        // ein großer Enum hinter vielen Verweisen
        $properties = [];
        for ($i = 0; $i < 5000; $i++) {
            $properties["f$i"] = ['$ref' => '#/components/schemas/Big'];
        }
        yield 'großer Enum, viele Verweise' => [[
            'S1' => ['type' => 'object', 'properties' => $properties],
            'Big' => ['type' => 'string', 'enum' => [str_repeat('x', 20_000)]],
        ], 'spec.limit.fingerprint_bytes'];

        yield 'überlanger Feldname' => [[
            'S1' => ['type' => 'object', 'properties' => [str_repeat('n', 2000) => ['type' => 'string']]],
        ], 'spec.limit.location'];

        yield 'NUL im Feldnamen' => [[
            'S1' => ['type' => 'object', 'properties' => ["a\0b" => ['type' => 'string']]],
        ], 'spec.limit.nul'];
    }

    /**
     * @param  array<string, mixed>  $schemas
     */
    #[DataProvider('bombs')]
    public function test_expensive_specs_are_rejected_quickly(array $schemas, string $key): void
    {
        $started = hrtime(true);

        try {
            (new SpecAnalysisService(Limits::defaults()))->analyze(self::spec($schemas), SpecFormat::Json);
            $this->fail('SpecLimitException erwartet');
        } catch (SpecLimitException $e) {
            $this->assertSame($key, $e->getMessageKey());
        }

        // großzügig für langsame CI-Maschinen; ohne Budget liefe der Test minutenlang
        $this->assertLessThan(10.0, (hrtime(true) - $started) / 1e9);
    }

    public function test_large_but_ordinary_spec_stays_within_the_budget(): void
    {
        $schemas = ['Base' => ['type' => 'object', 'properties' => ['id' => ['type' => 'string'], 'createdAt' => ['type' => 'string']]]];
        $properties = [];
        for ($i = 0; $i < 60; $i++) {
            $properties["field$i"] = ['type' => 'string'];
        }
        for ($i = 0; $i < 150; $i++) {
            $schemas["Model$i"] = ['allOf' => [['$ref' => '#/components/schemas/Base'], ['type' => 'object', 'properties' => $properties]]];
        }
        $schemas['S1'] = ['type' => 'object', 'properties' => array_combine(
            array_map(static fn (int $i): string => "m$i", range(0, 149)),
            array_map(static fn (int $i): array => ['$ref' => "#/components/schemas/Model$i"], range(0, 149)),
        )];

        $result = (new SpecAnalysisService(Limits::defaults()))->analyze(self::spec($schemas), SpecFormat::Json);

        $this->assertGreaterThan(9000, $result->fingerprints->count());
    }

    public function test_cascade_filter_handles_many_causes_in_linear_time(): void
    {
        $changes = [];
        for ($i = 0; $i < 10_000; $i++) {
            $changes[] = self::change('R05', "GET /a › response.200.f$i");
            $changes[] = self::change('R08', "GET /a › response.200.f$i.child");
        }

        $started = hrtime(true);
        $kept = (new CascadeFilter)->filter($changes);

        $this->assertCount(10_000, $kept);
        $this->assertLessThan(10.0, (hrtime(true) - $started) / 1e9);
    }

    private static function change(string $code, string $location): Change
    {
        return new Change($code, $code, Severity::Breaking, $location, $location, null, null);
    }

    /**
     * @param  array<string, mixed>  $schemas
     */
    private static function spec(array $schemas): string
    {
        return (string) json_encode([
            'openapi' => '3.0.3',
            'info' => ['title' => 'x', 'version' => '1'],
            'paths' => ['/a' => ['get' => ['responses' => ['200' => ['description' => 'ok', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/S1']]]]]]]],
            'components' => ['schemas' => $schemas],
        ]);
    }
}
