<?php

namespace Tests\Feature\Stability;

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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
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
        (new AnalyzeVersionJob($v2))->handle(app(SpecAnalysisService::class));
        $this->assertSame(0, Comparison::query()->count());

        (new AnalyzeVersionJob($v1))->handle(app(SpecAnalysisService::class));

        $comparison = Comparison::query()->sole();
        $this->assertSame([$v1->id, $v2->id], [$comparison->base_version_id, $comparison->target_version_id]);
        $this->assertSame(ComparisonStatus::Done, $comparison->status);
    }

    public function test_reanalysing_does_not_dispatch_duplicate_comparisons(): void
    {
        $api = $this->demoApi();
        $this->uploadDemoVersion($api, 1);
        $v2 = $this->uploadDemoVersion($api, 2);

        Queue::fake();
        $v2->update(['status' => VersionStatus::Pending]);
        (new AnalyzeVersionJob($v2))->handle(app(SpecAnalysisService::class));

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
