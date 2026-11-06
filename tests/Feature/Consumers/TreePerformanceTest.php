<?php

namespace Tests\Feature\Consumers;

use App\Domain\Spec\Parsing\SpecFormat;
use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\User;
use App\Services\ApiTreeService;
use App\Services\SpecUploadService;
use App\Services\UploadedSpec;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\LargeSpecGenerator;
use Tests\TestCase;

/**
 * OP-5 / U-06: Baum bei 2 000 Operationen. Messwerte mit `CONTRACTLENS_PERF_REPORT=1` auf STDERR;
 * die Grenzwerte hier sind bewusst großzügig (langsame CI), die Zielwerte stehen in PROGRESS.md.
 */
#[Group('performance')]
class TreePerformanceTest extends TestCase
{
    use RefreshDatabase;

    private const OPERATIONS = 2000;

    /** @var array<string, string> */
    private array $report = [];

    /** @var array<string, float> */
    private array $ms = [];

    public function test_large_api_tree_and_edit_page(): void
    {
        Storage::fake('local');
        $this->withoutVite();
        // wie im Betrieb: Baum-Index im Datei-Cache (in phpunit.xml sonst „array“)
        config(['contractlens.tree.cache_store' => 'file']);

        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create(['name' => 'Large']);
        $raw = (string) file_get_contents(LargeSpecGenerator::file(self::OPERATIONS));
        $version = $this->measure('Upload + Analyse (sync)', fn () => app(SpecUploadService::class)->store($api, new UploadedSpec($raw, SpecFormat::Yaml, hash('sha256', $raw)), 'v1')->refresh());
        $this->assertSame(self::OPERATIONS, $version->operation_count);
        $consumer = $api->consumers()->create(['name' => 'Web-Shop']);
        $consumer->usages()->create(['location_prefix' => 'GET /res0001/{}']);
        $consumer->usages()->create(['location_prefix' => 'GET /gone']);

        $this->report['Spec'] = number_format(strlen($raw) / 1024, 1).' KB, '.count((array) $version->fingerprints['entries']).' Fingerprints';
        $this->measure('Version laden + fingerprintsObject()', fn () => $this->fresh($version)->fingerprintsObject());

        // Kalter Start: den nach der Analyse vorgewärmten Index verwerfen
        $this->forgetIndex($version);

        // Service: jeweils frische Instanz und frisch geladene Version (ohne Fingerprint-JSON) wie in einem neuen Request
        $roots = $this->measure('service roots alle (kalt)', fn () => $this->service()->roots($this->latestHead($api)));
        $this->measure('service roots alle', fn () => $this->service()->roots($this->latestHead($api)), 5);
        $this->measure('service page (Wurzeln, 200)', fn () => $this->service()->page($this->latestHead($api), null), 5);
        $this->measure('service children', fn () => $this->service()->children($this->latestHead($api), 'GET /res0500/{} › response.200'), 5);
        $this->measure('service search "price"', fn () => $this->service()->search($this->latestHead($api), 'price', 50), 5);
        $this->measure('service search ohne Treffer', fn () => $this->service()->search($this->latestHead($api), 'zzz-nichts', 50), 5);
        $this->report['roots (Anzahl)'] = (string) count($roots);

        $this->actingAs($user);
        $this->forgetIndex($version);
        $this->measure('GET apis.tree (Wurzeln, kalt)', fn () => $this->getJson(route('apis.tree', $api))->assertOk());
        $this->measure('GET apis.tree (Wurzeln)', fn () => $this->getJson(route('apis.tree', $api))->assertOk(), 5);
        $this->measure('GET apis.tree (Kinder)', fn () => $this->getJson(route('apis.tree', ['api' => $api, 'parent' => 'GET /res0500/{} › response.200']))->assertOk(), 5);
        $this->measure('GET apis.tree (Suche)', fn () => $this->getJson(route('apis.tree', ['api' => $api, 'q' => 'price']))->assertOk(), 5);

        $this->forgetIndex($version);
        $this->measure('GET consumers.edit (kalt)', fn () => $this->get(route('apis.consumers.edit', [$api, $consumer]))->assertOk());
        $response = $this->measure('GET consumers.edit (warm)', fn () => $this->get(route('apis.consumers.edit', [$api, $consumer]))->assertOk(), 5);
        /** @var array{props: array<string, mixed>} $page */
        $page = $response->viewData('page');
        $props = (string) json_encode($page['props']);
        $this->report['consumers.edit Props'] = number_format(strlen($props) / 1024, 1).' KB';
        $this->report['consumers.edit roots'] = (string) count((array) $page['props']['roots']);

        if (getenv('CONTRACTLENS_PERF_REPORT')) {
            fwrite(STDERR, "\n".implode("\n", array_map(fn (string $k, string $v): string => str_pad($k, 36).$v, array_keys($this->report), $this->report))."\n");
        }

        $this->forgetIndex($version);

        $this->assertSame(['GET /gone'], $page['props']['orphanedPrefixes']);
        $this->assertCount(ApiTreeService::pageSize(), (array) $page['props']['roots']);
        $this->assertLessThan(150 * 1024, strlen($props));
        $this->assertLessThan(5.0, $this->seconds('GET consumers.edit (warm)'));
    }

    private function forgetIndex(ApiVersion $version): void
    {
        $key = ApiTreeService::cacheKey($this->fresh($version));
        Cache::store('file')->forget($key.':tree');
        Cache::store('file')->forget($key.':search');
    }

    private function service(): ApiTreeService
    {
        return app(ApiTreeService::class);
    }

    private function latestHead(Api $api): ApiVersion
    {
        return $this->service()->latestParsedHead($api) ?? throw new \RuntimeException('keine Version');
    }

    private function fresh(ApiVersion $version): ApiVersion
    {
        return ApiVersion::query()->findOrFail($version->id);
    }

    /**
     * Misst `$runs` Läufe und meldet den Median (bei mehreren Läufen auch das Minimum).
     *
     * @template T
     *
     * @param  callable(): T  $fn
     * @return T
     */
    private function measure(string $label, callable $fn, int $runs = 1): mixed
    {
        $times = [];

        for ($i = 0; $i < $runs; $i++) {
            $start = hrtime(true);
            $result = $fn();
            $times[] = (hrtime(true) - $start) / 1e6;
        }

        sort($times);
        $this->ms[$label] = $times[intdiv(count($times), 2)];
        $this->report[$label] = number_format($this->ms[$label], 1, ',', '.').' ms'
            .($runs > 1 ? sprintf(' (Median aus %d, min %s ms)', $runs, number_format($times[0], 1, ',', '.')) : '');

        return $result;
    }

    private function seconds(string $label): float
    {
        return $this->ms[$label] / 1000;
    }
}
