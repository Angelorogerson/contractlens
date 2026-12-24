<?php

namespace Tests\Feature\Versions;

use App\Domain\Spec\Diff\DefaultRules;
use App\Domain\Spec\Diff\DiffEngine;
use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Parsing\SpecFormat;
use App\Domain\Spec\Verdict\Verdict;
use App\Enums\ComparisonStatus;
use App\Exceptions\FingerprintsUnavailableException;
use App\Jobs\CompareVersionsJob;
use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\Comparison;
use App\Services\ApiTreeService;
use App\Services\SpecUploadService;
use App\Services\UploadedSpec;
use App\Support\StoredMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

/**
 * Gespeicherte Fingerprints aus Format 1 kennen Security, deprecated usw. nicht. Sie werden beim
 * Zugriff aus der Rohdatei neu erzeugt, damit keine Scheinänderungen („Security neu“) entstehen.
 */
class FingerprintFormatMigrationTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    private const SPEC = <<<'Y'
openapi: 3.0.3
info: { title: Secured, version: ':v' }
security:
  - apiKey: []
paths:
  /orders:
    get:
      deprecated: true
      parameters:
        - { name: q, in: query, schema: { type: string, maxLength: 20, enum: [a, b] } }
      responses:
        '200':
          description: ok
          content:
            application/json:
              schema: { type: object, properties: { id: { type: string } } }
components:
  securitySchemes:
    apiKey: { type: apiKey, in: header, name: X-Api-Key }
Y;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function upload(Api $api, string $version): ApiVersion
    {
        $raw = str_replace(':v', $version, self::SPEC);

        return app(SpecUploadService::class)->store($api, new UploadedSpec($raw, SpecFormat::Yaml, hash('sha256', $raw)), 'v'.$version)->refresh();
    }

    /**
     * Simuliert eine vor Format 2 gespeicherte Version: nur die Angaben aus Format 1.
     */
    private function downgrade(ApiVersion $version): void
    {
        $data = (array) $version->fingerprints;
        $data['format'] = 1;
        $entries = [];

        foreach ((array) $data['entries'] as $location => $entry) {
            $entries[$location] = array_intersect_key((array) $entry, array_flip(['kind', 'side', 'display', 'type', 'required', 'enum', 'flags']));
        }

        $data['entries'] = $entries;
        $version->forceFill(['fingerprints' => $data])->save();
    }

    /**
     * @return array{Api, ApiVersion, ApiVersion, Comparison}
     */
    private function twoVersions(): array
    {
        $api = $this->demoApi();
        $v1 = $this->upload($api, '1');
        $v2 = $this->upload($api, '2');

        return [$api, $v1, $v2, Comparison::query()->sole()];
    }

    public function test_outdated_base_would_produce_phantom_changes_without_refresh(): void
    {
        [, $v1, $v2] = $this->twoVersions();
        $this->downgrade($v1);

        $stale = Fingerprints::fromArray((array) $v1->refresh()->fingerprints, allowOutdated: true);
        $codes = array_map(static fn ($c): string => $c->code, (new DiffEngine(DefaultRules::all()))->compare($stale, $v2->fingerprintsObject()));

        // genau die Scheinänderungen, die die Neuerzeugung verhindern muss
        $this->assertContains('R13', $codes);
        $this->assertContains('R14', $codes);
        $this->assertContains('R17', $codes);
    }

    public function test_comparison_refreshes_outdated_base_without_phantom_changes(): void
    {
        [, $v1, , $comparison] = $this->twoVersions();
        $this->downgrade($v1);
        $comparison->update(['status' => ComparisonStatus::Pending]);

        CompareVersionsJob::dispatchSync($comparison);

        $comparison->refresh();
        $this->assertSame(ComparisonStatus::Done, $comparison->status);
        $this->assertSame(0, $comparison->changes()->count());
        $this->assertSame(Verdict::Pass, $comparison->verdict);
        $this->assertSame(Fingerprints::FORMAT, $v1->refresh()->fingerprints['format'] ?? null);
        $this->assertSame([['apiKey']], $v1->fingerprintsObject()->get('GET /orders')?->security);
    }

    public function test_missing_source_file_fails_comparison_with_clear_message(): void
    {
        [, $v1, , $comparison] = $this->twoVersions();
        $this->downgrade($v1);
        Storage::disk('local')->delete($v1->storage_path);
        $comparison->update(['status' => ComparisonStatus::Pending]);

        try {
            CompareVersionsJob::dispatchSync($comparison);
            $this->fail('FingerprintsUnavailableException erwartet');
        } catch (FingerprintsUnavailableException $e) {
            $this->assertSame('source_missing', $e->reason);
        }

        $comparison->refresh();
        $this->assertSame(ComparisonStatus::Failed, $comparison->status);
        $this->assertSame(
            'Version „v1“ muss für die neuen Regeln neu analysiert werden, ihre Spezifikationsdatei fehlt aber. Lade die Version erneut hoch.',
            StoredMessage::render($comparison->error_message),
        );
        $this->assertSame(1, $v1->refresh()->fingerprints['format'] ?? null, 'nichts überschrieben');
    }

    public function test_unparseable_source_file_is_reported_as_invalid(): void
    {
        [, $v1] = $this->twoVersions();
        $this->downgrade($v1);
        Storage::disk('local')->put($v1->storage_path, "openapi: 3.0.3\ninfo: [kaputt\n");

        $this->expectException(FingerprintsUnavailableException::class);
        $this->expectExceptionMessage('contractlens.fingerprints.source_invalid');

        $v1->refresh()->fingerprintsObject();
    }

    public function test_ci_check_refreshes_base_and_reports_missing_file(): void
    {
        [$api, $v1, $v2] = $this->twoVersions();
        $plain = 'clt_'.Str::random(40);
        $api->ciTokens()->create(['name' => 'CI', 'token_hash' => hash('sha256', $plain)]);
        $send = fn () => $this->withHeaders(['Accept' => 'application/json', 'Authorization' => 'Bearer '.$plain])
            ->post(route('ci.check', $api->slug), ['spec' => UploadedFile::fake()->createWithContent('openapi.yaml', str_replace(':v', '3', self::SPEC))]);

        $this->downgrade($v2);
        $send()->assertOk()->assertJsonPath('verdict', 'pass')->assertJsonPath('counts.compatible', 0);
        $this->assertSame(Fingerprints::FORMAT, $v2->refresh()->fingerprints['format'] ?? null);

        $this->downgrade($v2);
        Storage::disk('local')->delete($v2->storage_path);
        $send()->assertStatus(409)->assertJsonPath('error.code', 'base_unavailable');
        $this->assertNotNull($v1);
    }

    public function test_usage_tree_falls_back_to_stored_data_when_file_is_missing(): void
    {
        [, , $v2] = $this->twoVersions();
        $this->downgrade($v2);
        Storage::disk('local')->delete($v2->storage_path);

        $roots = app(ApiTreeService::class)->roots($v2->refresh());

        $this->assertSame(['GET /orders'], array_column($roots, 'location'));
        $this->assertSame(1, $v2->refresh()->fingerprints['format'] ?? null);
    }

    /**
     * Integration A × B × E: Consumer-Seite, Listen-Import und -Export funktionieren mit der Kopf-Version ohne
     * Fingerprint-Spalte und auch dann, wenn eine alte Version nicht mehr neu normalisiert werden kann.
     */
    public function test_consumer_page_and_usage_list_work_with_outdated_version_and_missing_file(): void
    {
        [$api, , $v2] = $this->twoVersions();
        $consumer = $this->demoConsumer($api, 'Mobile-App', 'Team Mobile', ['GET /orders']);
        $user = $api->user;

        $this->actingAs($user)->get(route('apis.consumers.edit', [$api, $consumer]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('usageExport', 'GET /orders'));

        $this->downgrade($v2);
        Storage::disk('local')->delete($v2->storage_path);

        $this->actingAs($user)->get(route('apis.consumers.edit', [$api, $consumer]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('usageExport', 'GET /orders'));
        $this->actingAs($user)->postJson(route('apis.consumers.usage.resolve', [$api, $consumer]), ['text' => "GET /orders\nGET /gibt-es-nicht"])
            ->assertOk()
            ->assertJsonPath('resolved', ['GET /orders']);
        $this->actingAs($user)->get(route('apis.consumers.usage.download', [$api, $consumer]))->assertOk();
    }

    public function test_refingerprint_command_updates_outdated_versions_and_reports_missing_files(): void
    {
        [, $v1, $v2] = $this->twoVersions();
        $this->downgrade($v1);
        $this->downgrade($v2);
        Storage::disk('local')->delete($v2->storage_path);

        $this->artisan('contractlens:refingerprint')
            ->expectsOutputToContain('Version #'.$v2->id.': Version „v2“ muss für die neuen Regeln neu analysiert werden')
            ->expectsOutputToContain('1 Versionen neu erzeugt, 0 bereits aktuell (Format '.Fingerprints::FORMAT.'), 1 fehlgeschlagen.')
            ->assertExitCode(1);

        $this->assertSame(Fingerprints::FORMAT, $v1->refresh()->fingerprints['format'] ?? null);
        $this->assertSame(1, $v2->refresh()->fingerprints['format'] ?? null);
    }

    public function test_refingerprint_command_skips_current_versions_unless_all(): void
    {
        $this->twoVersions();

        $this->artisan('contractlens:refingerprint')
            ->expectsOutputToContain('0 Versionen neu erzeugt, 2 bereits aktuell')
            ->assertExitCode(0);

        $this->artisan('contractlens:refingerprint', ['--all' => true])
            ->expectsOutputToContain('2 Versionen neu erzeugt, 0 bereits aktuell')
            ->assertExitCode(0);
    }

    public function test_future_format_is_still_an_error(): void
    {
        [, $v1] = $this->twoVersions();
        $v1->forceFill(['fingerprints' => ['format' => Fingerprints::FORMAT + 1, 'openapi' => '3.0.3', 'entries' => []]])->save();

        $this->expectException(\UnexpectedValueException::class);
        $v1->refresh()->fingerprintsObject();
    }
}
