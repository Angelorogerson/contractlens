<?php

namespace Tests\Feature\Features;

use App\Enums\ComparisonStatus;
use App\Jobs\CompareVersionsJob;
use App\Models\Api;
use App\Models\CiToken;
use App\Models\Comparison;
use App\Models\Consumer;
use App\Models\User;
use App\Support\StoredMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

/**
 * Feature-Runde November 2026 (docs/features-2026-11.md): F1–F13, je Funktion die Akzeptanzkriterien.
 */
class FeatureRoundTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    private User $user;

    private Api $api;

    private Comparison $comparison;

    /** @var array{Consumer, Consumer} */
    private array $consumers;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->user = User::factory()->create();
        $this->api = $this->demoApi($this->user);
        $this->consumers = $this->demoConsumers($this->api);
        $this->uploadDemoVersion($this->api, 1);
        $this->uploadDemoVersion($this->api, 2);
        $this->comparison = Comparison::query()->sole();
    }

    // F1 – Vergleich erneut starten

    public function test_failed_comparison_can_be_retried_by_owner(): void
    {
        $this->comparison->update(['status' => ComparisonStatus::Failed, 'error_message' => 'kaputt']);

        $this->actingAs($this->user)
            ->post(route('apis.comparisons.retry', [$this->api, $this->comparison]))
            ->assertStatus(303);

        $this->comparison->refresh();
        $this->assertSame(ComparisonStatus::Done, $this->comparison->status);   // sync-Queue: Job lief sofort
        $this->assertNull($this->comparison->error_message);
        $this->assertSame(6, $this->comparison->changes()->count());
    }

    public function test_only_failed_comparisons_are_retried(): void
    {
        Queue::fake();

        $this->actingAs($this->user)
            ->post(route('apis.comparisons.retry', [$this->api, $this->comparison]))
            ->assertStatus(303)
            ->assertInertiaFlash('toast.type', 'info');

        Queue::assertNotPushed(CompareVersionsJob::class);
        $this->assertSame(ComparisonStatus::Done, $this->comparison->refresh()->status);
    }

    public function test_foreign_user_cannot_retry(): void
    {
        $this->comparison->update(['status' => ComparisonStatus::Failed]);

        $this->actingAs(User::factory()->create())
            ->post(route('apis.comparisons.retry', [$this->api, $this->comparison]))
            ->assertNotFound();

        $this->assertSame(ComparisonStatus::Failed, $this->comparison->refresh()->status);
    }

    // F2 – hängende Vergleiche bereinigen

    public function test_reaper_fails_only_stale_unfinished_comparisons(): void
    {
        $this->comparison->update(['status' => ComparisonStatus::Running]);
        DB::table('comparisons')->where('id', $this->comparison->id)->update(['updated_at' => now()->subMinutes(30)]);

        $fresh = Comparison::factory()->for($this->api)->create([
            'base_version_id' => $this->comparison->base_version_id,
            'target_version_id' => $this->comparison->base_version_id,
            'status' => ComparisonStatus::Pending,
        ]);

        Artisan::call('contractlens:reap-stale', ['--minutes' => 15]);

        $this->assertSame(ComparisonStatus::Failed, $this->comparison->refresh()->status);
        $this->assertStringContainsString('erneut', (string) StoredMessage::render($this->comparison->error_message));
        $this->assertSame(ComparisonStatus::Pending, $fresh->refresh()->status);
    }

    public function test_reaper_is_scheduled(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('contractlens:reap-stale')->assertSuccessful();
    }

    // F5 – Consumer ohne Nutzung, F4/F8 – Props der Diff-Seite

    public function test_comparison_page_exposes_usage_counts_and_lazy_changelog(): void
    {
        $empty = $this->api->consumers()->create(['name' => 'Ohne Nutzung']);

        $this->actingAs($this->user)
            ->get(route('apis.comparisons.show', [$this->api, $this->comparison]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('comparisons/show')
                ->missing('changelogMarkdown')   // F8: nicht im ersten Laden
                ->where('consumers', fn ($consumers) => collect($consumers)->firstWhere('id', $empty->id)['usage_count'] === 0
                    && collect($consumers)->firstWhere('id', $this->consumers[0]->id)['usage_count'] === 2)
                ->reloadOnly('changelogMarkdown', fn (Assert $reload) => $reload
                    ->where('changelogMarkdown', fn (string $md) => str_contains($md, 'Order Service') && str_contains($md, 'v1'))));
    }

    public function test_changelog_preview_is_empty_when_feature_is_off(): void
    {
        config(['contractlens.features.changelog' => false]);

        $this->actingAs($this->user)
            ->get(route('apis.comparisons.show', [$this->api, $this->comparison]))
            ->assertInertia(fn (Assert $page) => $page
                ->reloadOnly('changelogMarkdown', fn (Assert $reload) => $reload->where('changelogMarkdown', null)));
    }

    // F6/F7 – verwaiste Nutzung und Nutzung übernehmen

    public function test_consumer_edit_lists_orphaned_prefixes_and_other_consumers(): void
    {
        [$web, $mobile] = $this->consumers;
        $mobile->usages()->create(['location_prefix' => 'DELETE /gibt-es-nicht']);

        $this->actingAs($this->user)
            ->get(route('apis.consumers.edit', [$this->api, $mobile]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('orphanedPrefixes', ['DELETE /gibt-es-nicht'])
                ->where('otherConsumers.0.id', $web->id)
                ->where('otherConsumers.0.prefixes', ['GET /orders', 'POST /orders'])
                ->count('otherConsumers', 1));
    }

    public function test_valid_prefixes_and_parent_nodes_are_not_orphaned(): void
    {
        [$web] = $this->consumers;   // GET /orders, POST /orders existieren in v2

        $this->actingAs($this->user)
            ->get(route('apis.consumers.edit', [$this->api, $web]))
            ->assertInertia(fn (Assert $page) => $page->where('orphanedPrefixes', []));
    }

    // F10 – CI-Snippet ohne Token

    public function test_ci_url_is_shown_without_any_token(): void
    {
        $this->api->ciTokens()->create(['name' => 'pipeline', 'token_hash' => hash('sha256', 'clt_secret')]);
        $expected = route('ci.check', $this->api);

        $this->actingAs($this->user)
            ->get(route('apis.show', $this->api))
            ->assertInertia(fn (Assert $page) => $page->where('ciUrl', $expected));

        $this->actingAs($this->user)
            ->get(route('settings.tokens'))
            ->assertDontSee('clt_secret')
            ->assertInertia(fn (Assert $page) => $page->where('tokens.0.ci_url', $expected));

        $this->assertSame(1, CiToken::query()->count());
    }

    public function test_ci_url_is_hidden_when_ci_feature_is_off(): void
    {
        config(['contractlens.features.ci' => false]);

        $this->actingAs($this->user)
            ->get(route('apis.show', $this->api))
            ->assertInertia(fn (Assert $page) => $page->where('ciUrl', null));
    }

    // F11 – Regeln & Begriffe

    public function test_rules_page_is_public(): void
    {
        $this->get(route('rules'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('rules'));
        $this->actingAs($this->user)->get(route('rules'))->assertOk();
    }

    // F13 – betroffene Consumer im Dashboard

    public function test_affected_consumer_count_is_stored_and_shown(): void
    {
        $this->assertSame(2, $this->comparison->refresh()->affected_consumer_count);

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('apis.0.latestComparison.affected_consumer_count', 2));
    }

    public function test_dashboard_backfills_missing_affected_consumer_count_once(): void
    {
        $this->comparison->forceFill(['affected_consumer_count' => null])->saveQuietly();

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('apis.0.latestComparison.affected_consumer_count', 2));

        $this->assertSame(2, $this->comparison->refresh()->affected_consumer_count);
    }

    public function test_affected_consumer_count_follows_consumer_changes(): void
    {
        [$web, $mobile] = $this->consumers;

        $this->actingAs($this->user)->delete(route('apis.consumers.destroy', [$this->api, $mobile]));

        $this->assertSame(1, $this->comparison->refresh()->affected_consumer_count);
        $this->assertNotNull($web->refresh());
    }

    public function test_affected_consumer_count_migration_is_reversible(): void
    {
        $migration = require database_path('migrations/2026_11_06_100000_add_affected_consumer_count_to_comparisons_table.php');

        $migration->down();
        $this->assertFalse(Schema::hasColumn('comparisons', 'affected_consumer_count'));

        $migration->up();
        $this->assertTrue(Schema::hasColumn('comparisons', 'affected_consumer_count'));
    }
}
