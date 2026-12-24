<?php

namespace Tests\Feature\Stability;

use App\Domain\Spec\Parsing\SpecFormat;
use App\Enums\ComparisonStatus;
use App\Enums\VersionStatus;
use App\Jobs\AnalyzeVersionJob;
use App\Jobs\CompareVersionsJob;
use App\Jobs\GenerateMigrationNoteJob;
use App\Models\AiNote;
use App\Models\Comparison;
use App\Models\User;
use App\Services\MigrationNoteService;
use App\Services\SpecAnalysisService;
use App\Services\SpecStore;
use App\Services\SpecUploadService;
use App\Services\UploadedSpec;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

/**
 * Absicherungen aus der Stabilisierungsrunde: Job-Zustände, KI-Fallback, Feature-Schalter, Header.
 */
class StabilityHardeningTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_out_of_order_analysis_still_compares_neighbouring_versions(): void
    {
        $api = $this->demoApi();
        Queue::fake([AnalyzeVersionJob::class]);
        $v1 = $this->uploadDemoVersion($api, 1);
        $v2 = $this->uploadDemoVersion($api, 2);

        // v2 wird vor v1 fertig (zwei Worker, kurz hintereinander hochgeladen)
        (new AnalyzeVersionJob($v2))->handle(app(SpecAnalysisService::class), app(SpecStore::class));
        $this->assertSame(0, Comparison::query()->count());

        (new AnalyzeVersionJob($v1))->handle(app(SpecAnalysisService::class), app(SpecStore::class));

        $comparison = Comparison::query()->sole();
        $this->assertSame([$v1->id, $v2->id], [$comparison->base_version_id, $comparison->target_version_id]);
        $this->assertSame(ComparisonStatus::Done, $comparison->status);
    }

    public function test_timeline_shows_newest_comparison_per_version_after_catch_up(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        Queue::fake([AnalyzeVersionJob::class]);
        $v1 = $this->uploadDemoVersion($api, 1);
        $v2 = $this->uploadDemoVersion($api, 2);
        $raw = str_replace('version: "1.0.0"', 'version: "3.0.0"', (string) file_get_contents(base_path('database/seeders/demo/order-service-v1.yaml')));
        $v3 = app(SpecUploadService::class)->store($api, new UploadedSpec($raw, SpecFormat::Yaml, hash('sha256', $raw)), 'v3');

        $analysis = app(SpecAnalysisService::class);
        (new AnalyzeVersionJob($v1))->handle($analysis, app(SpecStore::class));
        (new AnalyzeVersionJob($v3))->handle($analysis, app(SpecStore::class));   // v3 vor v2 fertig: v1 → v3
        (new AnalyzeVersionJob($v2))->handle($analysis, app(SpecStore::class));   // holt v2 → v3 nach

        $newest = Comparison::query()->where('target_version_id', $v3->id)->orderByDesc('id')->firstOrFail();
        $this->assertSame($v2->id, $newest->base_version_id);

        $this->actingAs($user)->get(route('apis.show', $api))
            ->assertInertia(fn (Assert $page) => $page
                ->where('versions.0.comparison.id', $newest->id)
                ->where('latestComparison.id', $newest->id));
    }

    public function test_reanalysing_does_not_dispatch_duplicate_comparisons(): void
    {
        $api = $this->demoApi();
        $this->uploadDemoVersion($api, 1);
        $v2 = $this->uploadDemoVersion($api, 2);

        Queue::fake();
        $v2->update(['status' => VersionStatus::Pending]);
        (new AnalyzeVersionJob($v2))->handle(app(SpecAnalysisService::class), app(SpecStore::class));

        Queue::assertNotPushed(CompareVersionsJob::class);
        $this->assertSame(1, Comparison::query()->count());
    }

    public function test_failed_hook_never_overwrites_a_finished_comparison(): void
    {
        $api = $this->demoApi();
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);
        $comparison = Comparison::query()->sole();

        (new CompareVersionsJob($comparison))->failed(new RuntimeException('late duplicate'));

        $this->assertSame(ComparisonStatus::Done, $comparison->refresh()->status);
    }

    public function test_second_run_of_same_comparison_job_is_a_no_op(): void
    {
        $api = $this->demoApi();
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);
        $comparison = Comparison::query()->sole();
        $comparison->update(['status' => ComparisonStatus::Running]);

        CompareVersionsJob::dispatchSync($comparison);

        $this->assertSame(ComparisonStatus::Running, $comparison->refresh()->status);
    }

    public function test_aborted_migration_note_job_stores_fallback_note(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        [, $mobile] = $this->demoConsumers($api);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);
        $comparison = Comparison::query()->sole();
        $input = app(MigrationNoteService::class)->input($comparison, $mobile);

        (new GenerateMigrationNoteJob($comparison->id, $mobile->id, $input))->failed(new RuntimeException('timeout'));

        $note = AiNote::query()->sole();
        $this->assertSame(AiNote::FALLBACK_MODEL, $note->model);
        $this->assertCount(2, $note->content['steps']);
    }

    public function test_disabled_features_are_not_reachable(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);
        $comparison = Comparison::query()->sole();
        $change = $comparison->changes()->firstOrFail();

        config(['contractlens.features' => ['accept' => false, 'changelog' => false, 'ai_notes' => false, 'ci' => false]]);

        $this->actingAs($user)->get(route('apis.comparisons.changelog', [$api, $comparison]))->assertNotFound();
        $this->actingAs($user)->post(route('apis.changes.accept', [$api, $comparison, $change]), ['reason' => 'egal'])->assertNotFound();
        $this->actingAs($user)->patch(route('apis.ai-opt-in', $api), ['ai_opt_in' => true])->assertNotFound();
        $this->postJson(route('ci.check', $api))->assertNotFound();
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_account_deletion_removes_other_sessions(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        DB::table('sessions')->insert(['id' => 'other-device', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password']);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
    }
}
