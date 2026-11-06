<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Spec\Diff;

use App\Domain\Spec\Diff\Change;
use App\Domain\Spec\Diff\DefaultRules;
use App\Domain\Spec\Diff\DiffEngine;
use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Limits;
use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Normalization\Normalizer;
use App\Domain\Spec\Parsing\SpecFormat;
use App\Domain\Spec\Parsing\SpecParser;
use App\Domain\Spec\Validation\SpecValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Ausführbare Spezifikation der 18 Regeln (12.3). Vergleicht alle Änderungen der gesamten Engine,
 * nicht nur die der Zielregel, und erkennt damit auch Fehlalarme anderer Regeln.
 */
class DiffEngineFixtureTest extends TestCase
{
    /**
     * Jede Regel hat genau drei Fälle (a positiv, b negativ, c Randfall), dazu drei Engine-Fälle.
     */
    public function test_every_rule_has_three_fixtures(): void
    {
        $codes = array_map(static fn (Rule $r): string => $r->code(), DefaultRules::all());
        $this->assertSame(array_map(static fn (int $n): string => sprintf('R%02d', $n), range(1, 18)), $codes);

        foreach ($codes as $code) {
            $dirs = glob(__DIR__.'/../../../../Fixtures/specs/r'.substr($code, 1).'_*/*', GLOB_ONLYDIR) ?: [];
            $this->assertCount(3, $dirs, $code);
        }

        $this->assertCount(18 * 3 + 3, iterator_to_array(self::fixtures()));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function fixtures(): iterable
    {
        $dirs = glob(__DIR__.'/../../../../Fixtures/specs/*/*', GLOB_ONLYDIR) ?: [];
        sort($dirs);

        foreach ($dirs as $dir) {
            $rule = basename(dirname($dir));

            if ($rule === '_deferred') {
                continue;
            }

            yield $rule.'/'.basename($dir) => [$dir];
        }
    }

    #[DataProvider('fixtures')]
    public function test_fixture(string $dir): void
    {
        $strict = getenv('CONTRACTLENS_FIXTURES_STRICT') === 'true';
        /** @var list<array<string, mixed>> $expected */
        $expected = json_decode((string) file_get_contents($dir.'/expected.json'), true, flags: JSON_THROW_ON_ERROR);

        if (! $strict) {
            $implemented = array_map(static fn (Rule $r): string => $r->code(), DefaultRules::all());
            $needed = array_map(static fn (array $e): string => (string) $e['code'], $expected);

            if (preg_match('/^r(\d{2})_/', basename(dirname($dir)), $m) === 1) {
                $needed[] = 'R'.$m[1];
            }

            foreach (array_unique($needed) as $code) {
                if (! in_array($code, $implemented, true)) {
                    $this->markTestIncomplete($code.' noch nicht implementiert');
                }
            }
        }

        try {
            $old = $this->fingerprints($this->file($dir, 'old'));
            $new = $this->fingerprints($this->file($dir, 'new'));
            $changes = (new DiffEngine(DefaultRules::all()))->compare($old, $new);
        } catch (\LogicException $e) {
            if (! $strict && $e->getMessage() === 'not implemented') {
                $this->markTestIncomplete('Pipeline noch nicht implementiert');
            }

            throw $e;
        }

        $actual = [];

        foreach ($changes as $i => $change) {
            $actual[] = $this->reduce($change, $expected[$i] ?? []);
        }

        $this->assertSame($expected, $actual);
    }

    /**
     * @param  array<string, mixed>  $expectedEntry
     * @return array<string, mixed>
     */
    private function reduce(Change $change, array $expectedEntry): array
    {
        $row = [
            'code' => $change->code,
            'rule' => $change->rule,
            'severity' => $change->severity->value,
            'location' => $change->location,
        ];

        // after.removed wird nur verglichen, wenn expected.json den Schlüssel enthält (12.3.1).
        if (is_array($expectedEntry['after'] ?? null) && array_key_exists('removed', $expectedEntry['after'])) {
            $row['after'] = ['removed' => $change->after['removed'] ?? null];
        }

        return $row;
    }

    private function file(string $dir, string $name): string
    {
        foreach (['yaml', 'json'] as $ext) {
            if (is_file("$dir/$name.$ext")) {
                return "$dir/$name.$ext";
            }
        }

        $this->fail("$name.yaml|json fehlt in $dir");
    }

    private function fingerprints(string $file): Fingerprints
    {
        $limits = Limits::defaults();
        // SpecParser::parse ruft SpecLimits::assertWithinLimits selbst auf (S-07).
        $doc = (new SpecParser($limits))->parse((string) file_get_contents($file), SpecFormat::fromFilename($file));
        $spec = (new SpecValidator($limits))->validate($doc);

        return (new Normalizer($limits))->normalize($spec);
    }
}
