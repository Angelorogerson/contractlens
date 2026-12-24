<?php

namespace Tests\Feature\Versions;

use App\Domain\Spec\Model\Fingerprints;
use App\Enums\ComparisonStatus;
use App\Enums\VersionStatus;
use App\Jobs\AnalyzeVersionJob;
use App\Jobs\CompareVersionsJob;
use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\Comparison;
use App\Support\StoredMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnalyzeVersionJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function versionWith(Api $api, string $fixture, string $label): ApiVersion
    {
        $raw = (string) file_get_contents(base_path($fixture));
        $path = 'specs/'.Str::uuid().'.yaml';
        Storage::disk('local')->put($path, $raw);

        return ApiVersion::factory()->create([
            'api_id' => $api->id,
            'label' => $label,
            'spec_hash' => hash('sha256', $raw),
            'storage_path' => $path,
        ]);
    }

    public function test_parses_and_stores_fingerprints(): void
    {
        $version = $this->versionWith(Api::factory()->create(), 'database/seeders/demo/order-service-v1.yaml', 'v1');

        AnalyzeVersionJob::dispatchSync($version);

        $version->refresh();
        $this->assertSame(VersionStatus::Parsed, $version->status);
        $this->assertSame('3.0.3', $version->openapi_version);
        $this->assertSame(3, $version->operation_count);
        $this->assertSame(Fingerprints::FORMAT, $version->fingerprints['format'] ?? null);
        $this->assertArrayHasKey('GET /orders/{}', $version->fingerprintsObject()->all());
        $this->assertSame(0, Comparison::query()->count());
    }

    public function test_second_version_dispatches_comparison(): void
    {
        $api = Api::factory()->create();
        AnalyzeVersionJob::dispatchSync($this->versionWith($api, 'database/seeders/demo/order-service-v1.yaml', 'v1'));
        $v2 = $this->versionWith($api, 'database/seeders/demo/order-service-v2.yaml', 'v2');

        Queue::fake([CompareVersionsJob::class]);
        AnalyzeVersionJob::dispatchSync($v2);

        $comparison = Comparison::query()->sole();
        $this->assertSame($v2->id, $comparison->target_version_id);
        $this->assertSame(ComparisonStatus::Pending, $comparison->status);
        Queue::assertPushed(CompareVersionsJob::class, fn (CompareVersionsJob $job): bool => $job->comparison->is($comparison));
    }

    public function test_invalid_spec_marks_failed_and_lands_in_failed_jobs(): void
    {
        config(['queue.default' => 'database']);
        $version = $this->versionWith(Api::factory()->create(), 'tests/Fixtures/invalid/swagger2.yaml', 'v1');

        AnalyzeVersionJob::dispatch($version);
        Artisan::call('queue:work', ['--once' => true, '--stop-when-empty' => true]);

        $version->refresh();
        $this->assertSame(VersionStatus::Failed, $version->status);
        $this->assertStringContainsString('Swagger/OpenAPI 2.0 wird nicht unterstützt', (string) StoredMessage::render($version->error_message));

        $failed = DB::table('failed_jobs')->get();
        $this->assertCount(1, $failed);
        $this->assertStringContainsString('SpecValidationException', (string) $failed->first()?->exception);
    }

    public function test_is_idempotent_when_not_pending(): void
    {
        $version = $this->versionWith(Api::factory()->create(), 'database/seeders/demo/order-service-v1.yaml', 'v1');
        $version->update(['status' => VersionStatus::Parsed]);

        AnalyzeVersionJob::dispatchSync($version);

        $this->assertNull($version->refresh()->fingerprints);
    }

    public function test_unexpected_error_sets_general_message(): void
    {
        $version = ApiVersion::factory()->create(['storage_path' => 'specs/missing.yaml']);

        try {
            AnalyzeVersionJob::dispatchSync($version);
        } catch (\RuntimeException) {
            // sync: die Ausnahme wird weitergereicht, failed() hat den Status gesetzt
        }

        $version->refresh();
        $this->assertSame(VersionStatus::Failed, $version->status);
        $this->assertSame('Die Analyse ist unerwartet fehlgeschlagen. Bitte lade die Datei erneut hoch.', StoredMessage::render($version->error_message));
    }
}
