<?php

namespace Tests\Feature\Security;

use App\Enums\ComparisonStatus;
use App\Enums\VersionStatus;
use App\Jobs\AnalyzeVersionJob;
use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\Comparison;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * 11.9: Spezifikationsinhalte landen weder im Log noch in failed_jobs.
 */
class SpecLoggingTest extends TestCase
{
    use RefreshDatabase;

    private const MARKER = 'CLMARKER-7f3a';

    private string $logDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logDir = storage_path('framework/testing/logs-'.Str::uuid());
        File::ensureDirectoryExists($this->logDir);
        config([
            'logging.channels.spec.path' => $this->logDir.'/spec.log',
            'logging.channels.single.path' => $this->logDir.'/laravel.log',
            'logging.default' => 'single',
            'queue.default' => 'database',
        ]);
        app('log')->forgetChannel('spec');
        app('log')->forgetChannel('single');
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->logDir);

        parent::tearDown();
    }

    private function work(): void
    {
        // --memory: im kompletten Lauf liegt der Testprozess über dem Standard (128 MB); der Worker
        // würde sonst nach dem ersten Job anhalten und Folgejobs (Vergleich) liegen lassen.
        Artisan::call('queue:work', ['--stop-when-empty' => true, '--memory' => 2048]);
    }

    public function test_marker_never_in_logs_or_failed_jobs(): void
    {
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create();
        $marker = (string) file_get_contents(base_path('tests/Fixtures/invalid/marker.yaml'));

        // 1. gültige Version mit Marker in Beschreibung, Pfad und Feld
        $this->actingAs($user)->post(route('apis.versions.store', $api), [
            'label' => 'v1',
            'spec_file' => UploadedFile::fake()->createWithContent('marker.yaml', $marker),
        ])->assertStatus(303);
        $this->work();

        // 2. zweite gültige Version: Pfad mit Marker entfällt → Vergleich mit Änderung an der Marker-Location
        $v2 = (string) preg_replace('/^  \/CLMARKER-7f3a:\n(    .*\n|      .*\n)*/m', '', $marker);
        $this->assertStringNotContainsString('/CLMARKER-7f3a:', $v2);
        $this->actingAs($user)->post(route('apis.versions.store', $api), ['label' => 'v2', 'spec_text' => $v2])->assertStatus(303);
        $this->work();

        $comparison = Comparison::query()->sole();
        $this->assertSame(ComparisonStatus::Done, $comparison->status);
        $this->assertGreaterThan(0, $comparison->changes()->count());

        // 3. kaputte Datei mit Marker in der fehlerhaften Zeile, Fehlerpfad im Job
        $path = 'specs/'.Str::uuid().'.yaml';
        Storage::disk('local')->put($path, (string) file_get_contents(base_path('tests/Fixtures/invalid/marker_broken.yaml')));
        $broken = ApiVersion::factory()->create(['api_id' => $api->id, 'label' => 'v3', 'storage_path' => $path]);
        AnalyzeVersionJob::dispatch($broken);
        $this->work();

        $this->assertSame(VersionStatus::Failed, $broken->refresh()->status);
        $this->assertSame(1, DB::table('failed_jobs')->count());

        // Prüfen: Logs geschrieben, aber ohne Marker
        $logs = collect(File::allFiles($this->logDir))->map(fn ($f): string => (string) file_get_contents($f->getPathname()))->implode("\n");
        $this->assertStringContainsString('version.parsed', $logs);
        $this->assertStringContainsString('comparison.done', $logs);
        $this->assertStringContainsString('version.failed', $logs);
        $this->assertStringNotContainsString(self::MARKER, $logs);

        foreach (DB::table('failed_jobs')->pluck('exception') as $exception) {
            $this->assertStringNotContainsString(self::MARKER, (string) $exception);
        }
    }
}
