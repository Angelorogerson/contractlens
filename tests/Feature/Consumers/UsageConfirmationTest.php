<?php

namespace Tests\Feature\Consumers;

use App\Models\Comparison;
use App\Models\Consumer;
use App\Models\User;
use App\Services\AccountExportService;
use App\Services\UsageFreshness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

/**
 * F9: Nutzung bestätigen und Verfall erkennen – nur Hinweis, das Urteil bleibt unberührt.
 */
class UsageConfirmationTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_saving_usage_sets_confirmation(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);
        $consumer = $this->demoConsumer($api, 'Web-Shop', 'Team Frontend', []);

        $this->actingAs($user)->put(route('apis.consumers.update', [$api, $consumer]), [
            'name' => 'Web-Shop', 'contact_note' => null, 'prefixes' => ['GET /orders'],
        ])->assertStatus(303);

        $this->assertSame(now()->toIso8601String(), $consumer->refresh()->usage_confirmed_at?->toIso8601String());
    }

    public function test_invalid_save_does_not_confirm(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $consumer = $this->demoConsumer($api, 'Web-Shop', 'Team Frontend', []);

        $this->actingAs($user)->put(route('apis.consumers.update', [$api, $consumer]), [
            'name' => 'Web-Shop', 'prefixes' => ['kein Ort'],
        ])->assertSessionHasErrors('prefixes.0');

        $this->assertNull($consumer->refresh()->usage_confirmed_at);
    }

    public function test_confirm_only_touches_timestamp(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);
        [, $mobile] = $this->demoConsumers($api);
        $comparison = Comparison::query()->sole();
        $verdict = $comparison->refresh()->verdict;
        $updatedAt = $comparison->updated_at;

        $this->travel(5)->minutes();
        $this->actingAs($user)->from(route('apis.consumers.edit', [$api, $mobile]))
            ->post(route('apis.consumers.usage.confirm', [$api, $mobile]))
            ->assertStatus(303)
            ->assertRedirect(route('apis.consumers.edit', [$api, $mobile]))
            ->assertInertiaFlash('toast.message', __('contractlens.usage.confirmed'));

        $mobile->refresh();
        $this->assertSame(now()->toIso8601String(), $mobile->usage_confirmed_at?->toIso8601String());
        $this->assertSame(2, $mobile->usages()->count());
        $comparison->refresh();
        $this->assertSame($verdict, $comparison->verdict);
        $this->assertEquals($updatedAt, $comparison->updated_at);
    }

    public function test_stale_calculation_including_never(): void
    {
        config(['contractlens.consumer.usage_stale_days' => 90]);
        $this->freezeTime();
        $api = $this->demoApi();
        $never = $this->demoConsumer($api, 'Nie', 'x', ['GET /orders']);
        $fresh = $this->demoConsumer($api, 'Frisch', 'x', ['GET /orders']);
        $edge = $this->demoConsumer($api, 'Grenze', 'x', ['GET /orders']);
        $old = $this->demoConsumer($api, 'Alt', 'x', ['GET /orders']);
        $unused = $this->demoConsumer($api, 'Ohne Nutzung', 'x', []);
        $fresh->forceFill(['usage_confirmed_at' => now()->subDays(89)])->save();
        $edge->forceFill(['usage_confirmed_at' => now()->subDays(90)])->save();
        $old->forceFill(['usage_confirmed_at' => now()->subDays(200)->subHours(5)])->save();

        $this->assertNull($never->usageAgeDays());
        $this->assertTrue($never->isUsageStale());
        $this->assertSame(89, $fresh->usageAgeDays());
        $this->assertFalse($fresh->isUsageStale());
        $this->assertSame(90, $edge->usageAgeDays());
        $this->assertTrue($edge->isUsageStale());
        $this->assertSame(200, $old->usageAgeDays());
        $this->assertSame(['confirmed_at' => null, 'age_days' => null, 'stale' => true], UsageFreshness::of($never));

        // Consumer ohne Nutzung meldet schon der F5-Hinweis; alphabetisch sortiert
        $this->assertSame([
            'stale_days' => 90,
            'consumers' => [
                ['id' => $old->id, 'name' => 'Alt', 'age_days' => 200],
                ['id' => $edge->id, 'name' => 'Grenze', 'age_days' => 90],
                ['id' => $never->id, 'name' => 'Nie', 'age_days' => null],
            ],
        ], UsageFreshness::staleConsumers($api));
        $this->assertNotContains($unused->id, array_column(UsageFreshness::staleConsumers($api)['consumers'], 'id'));

        config(['contractlens.consumer.usage_stale_days' => 365]);
        $this->assertSame([$never->id], array_column(UsageFreshness::staleConsumers($api)['consumers'], 'id'));
    }

    public function test_pages_expose_confirmation_state(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);
        [$web, $mobile] = $this->demoConsumers($api);
        $web->forceFill(['usage_confirmed_at' => now()->subDays(3)])->save();
        $comparison = Comparison::query()->sole();

        $this->actingAs($user)->get(route('apis.show', $api))
            ->assertInertia(fn (Assert $p) => $p
                ->where('consumers.0.name', 'Mobile-App')
                ->where('consumers.0.usage_confirmation', ['confirmed_at' => null, 'age_days' => null, 'stale' => true])
                ->where('consumers.1.usage_confirmation.age_days', 3)
                ->where('consumers.1.usage_confirmation.stale', false));

        $this->actingAs($user)->get(route('apis.consumers.edit', [$api, $web]))
            ->assertInertia(fn (Assert $p) => $p->where('usageConfirmation.age_days', 3));

        foreach (['apis.comparisons.show', 'apis.comparisons.impact'] as $route) {
            $this->actingAs($user)->get(route($route, [$api, $comparison]))
                ->assertInertia(fn (Assert $p) => $p
                    ->where('staleUsage.stale_days', 90)
                    ->where('staleUsage.consumers', [['id' => $mobile->id, 'name' => 'Mobile-App', 'age_days' => null]]));
        }

        // Nur Hinweis: das Urteil ist unabhängig vom Bestätigungsstand
        $verdict = $comparison->refresh()->verdict;
        Consumer::query()->update(['usage_confirmed_at' => null]);
        $this->actingAs($user)->get(route('apis.comparisons.show', [$api, $comparison]))
            ->assertInertia(fn (Assert $p) => $p->where('comparison.verdict', $verdict?->value));
    }

    public function test_account_export_contains_confirmation(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $confirmed = $this->demoConsumer($api, 'A', 'x', ['GET /orders']);
        $this->demoConsumer($api, 'B', 'x', []);
        $confirmed->forceFill(['usage_confirmed_at' => now()])->save();

        $data = app(AccountExportService::class)->export($user);
        $consumers = collect($data['apis'][0]['consumers'])->keyBy('name');

        $this->assertSame(now()->toIso8601String(), $consumers['A']['usage_confirmed_at']);
        $this->assertNull($consumers['B']['usage_confirmed_at']);
    }

    public function test_migration_is_reversible(): void
    {
        $migration = require database_path('migrations/2026_11_07_200000_add_usage_confirmed_at_to_consumers_table.php');

        $migration->down();
        $this->assertFalse(Schema::hasColumn('consumers', 'usage_confirmed_at'));

        $migration->up();
        $this->assertTrue(Schema::hasColumn('consumers', 'usage_confirmed_at'));
    }
}
