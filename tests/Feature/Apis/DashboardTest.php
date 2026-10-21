<?php

namespace Tests\Feature\Apis;

use App\Domain\Spec\Verdict\Verdict;
use App\Enums\ComparisonStatus;
use App\Models\Api;
use App\Models\Comparison;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_only_own_apis_with_latest_verdict(): void
    {
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create(['name' => 'Order Service']);
        Comparison::factory()->create([
            'api_id' => $api->id,
            'status' => ComparisonStatus::Done,
            'verdict' => Verdict::Block,
            'breaking_count' => 3,
        ]);
        Api::factory()->create(['name' => 'Fremde API']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('dashboard')
                ->has('apis', 1)
                ->where('apis.0.name', 'Order Service')
                ->where('apis.0.slug', $api->slug)
                ->where('apis.0.latestComparison.verdict', 'block')
                ->where('apis.0.latestComparison.status', 'done')
                ->where('apis.0.latestComparison.breaking_count', 3)
                ->where('apis.0.latestVersion.status', 'parsed')
                ->has('apis.0.latestVersion.label')
                ->has('apis.0.latestVersion.created_at'));
    }

    public function test_sidebar_apis_are_shared(): void
    {
        $user = User::factory()->create();
        Api::factory()->for($user)->count(21)->create();
        Api::factory()->create(['name' => 'Fremde API']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $p) => $p
                ->has('sidebarApis', 20)
                ->has('sidebarApis.0', fn (Assert $api) => $api->hasAll(['name', 'slug'])->etc())
                ->where('sidebarApisMore', true)
                ->where('sidebarApis', fn ($apis): bool => collect($apis)->every(
                    fn (array $api): bool => $api['name'] !== 'Fremde API' && array_keys($api) === ['name', 'slug'],
                )));
    }

    public function test_empty_state_props(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('dashboard')->where('apis', []));
    }
}
