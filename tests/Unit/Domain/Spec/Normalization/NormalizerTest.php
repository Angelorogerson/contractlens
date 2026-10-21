<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Spec\Normalization;

use App\Domain\Spec\Limits;
use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Normalization\Normalizer;
use App\Domain\Spec\Parsing\SpecFormat;
use App\Domain\Spec\Parsing\SpecLimitException;
use App\Domain\Spec\Parsing\SpecParser;
use App\Domain\Spec\Validation\SpecValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NormalizerTest extends TestCase
{
    private const DIR = __DIR__.'/../../../../Fixtures/normalizer';

    /**
     * @return iterable<string, array{string}>
     */
    public static function fixtures(): iterable
    {
        $files = glob(self::DIR.'/*.yaml') ?: [];
        sort($files);

        foreach ($files as $file) {
            yield basename($file, '.yaml') => [$file];
        }
    }

    private function normalize(string $raw, ?Limits $limits = null): Fingerprints
    {
        $limits ??= Limits::defaults();
        $doc = (new SpecParser($limits))->parse($raw, SpecFormat::Yaml);

        return (new Normalizer($limits))->normalize((new SpecValidator($limits))->validate($doc));
    }

    /**
     * @return list<string>
     */
    private function lines(Fingerprints $fps): array
    {
        $lines = [];
        foreach ($fps->all() as $location => $fp) {
            $lines[] = $fp->toLine($location);
        }

        return $lines;
    }

    #[DataProvider('fixtures')]
    public function test_fixture(string $file): void
    {
        $expected = file(substr($file, 0, -5).'.expected.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        $this->assertSame($expected, $this->lines($this->normalize((string) file_get_contents($file))));
    }

    public function test_allof_is_merged(): void
    {
        $lines = $this->lines($this->normalize((string) file_get_contents(self::DIR.'/n04_allof.yaml')));

        $this->assertContains('GET /order › response.200.id: string, required', $lines);
        $this->assertContains('GET /order › response.200.total: number, required', $lines);
    }

    public function test_oneof_is_unknown(): void
    {
        $lines = $this->lines($this->normalize((string) file_get_contents(self::DIR.'/n05_oneof.yaml')));

        $this->assertContains('GET /pet › response.200.pet: unknown (composite)', $lines);
        $this->assertCount(0, array_filter($lines, static fn (string $l): bool => str_contains($l, 'pet.')));
    }

    public function test_round_trip_through_storage_format(): void
    {
        $fps = $this->normalize((string) file_get_contents(self::DIR.'/n01_basic.yaml'));
        $back = Fingerprints::fromArray(json_decode((string) json_encode($fps->toArray()), true));

        $this->assertSame($this->lines($fps), $this->lines($back));
        $this->assertSame('3.0.3', $back->openapi());
    }

    public function test_fingerprint_limit(): void
    {
        $limits = Limits::fromArray(['max_fingerprints' => 3]);

        $this->expectExceptionObject(new SpecLimitException('spec.limit.fingerprints'));
        $this->normalize((string) file_get_contents(self::DIR.'/n01_basic.yaml'), $limits);
    }

    public function test_demo_spec_is_fast(): void
    {
        $raw = (string) file_get_contents(__DIR__.'/../../../../../database/seeders/demo/order-service-v2.yaml');
        $start = hrtime(true);
        $fps = $this->normalize($raw);
        $ms = (hrtime(true) - $start) / 1e6;

        $this->assertGreaterThan(0, $fps->count());

        // nur Warnung, kein harter Fehler (S-10)
        if ($ms >= 200) {
            fwrite(STDERR, sprintf("\nWarnung: Demo-Spec in %.1f ms normalisiert (Ziel < 200 ms)\n", $ms));
        }
    }
}
