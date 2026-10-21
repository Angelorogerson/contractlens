<?php

namespace Tests\Feature\Comparisons;

use App\Models\Comparison;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

class ComparisonPageTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_show_props(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        [$web, $mobile] = $this->demoConsumers($api);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);
        $comparison = Comparison::query()->sole();

        $this->actingAs($user)->get(route('apis.comparisons.show', [$api, $comparison]))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('comparisons/show')
                ->where('api.slug', $api->slug)
                ->where('comparison.status', 'done')
                ->where('comparison.verdict', 'block')
                ->where('comparison.base.label', 'v1')
                ->where('comparison.target.label', 'v2')
                ->has('changes', 6)
                ->where('changes.0.code', 'R03')
                ->where('changes.0.severity', 'breaking')
                ->where('changes.0.display_location', 'GET /orders/{id} › param.header.x-tenant')
                ->where('changes.0.affected_consumer_ids', [$mobile->id])
                ->where('changes.3.code', 'R11')
                ->where('changes.3.affected_consumer_ids', [$web->id])
                ->where('changes.2.affected_consumer_ids', [])
                ->has('consumers', 2)
                ->where('banner', ['breaking' => 2, 'consumers' => 1, 'potential' => 2])
                ->where('features', ['accept' => false, 'changelog' => false, 'aiNotes' => false]));
    }

    public function test_impact_props_matrix(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        [$web, $mobile] = $this->demoConsumers($api);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);
        $comparison = Comparison::query()->sole();
        $ids = $comparison->changes()->pluck('id', 'code');

        $this->actingAs($user)->get(route('apis.comparisons.impact', [$api, $comparison]))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('comparisons/impact')
                ->where('matrix.'.$mobile->id, [$ids['R03'], $ids['R08']])
                ->where('matrix.'.$web->id, [$ids['R11'], $ids['R05']])
                ->has('changes', 6));
    }

    public function test_pending_comparison_props(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $comparison = Comparison::factory()->create(['api_id' => $api->id]);

        $this->actingAs($user)->get(route('apis.comparisons.show', [$api, $comparison]))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('comparisons/show')
                ->where('comparison.status', 'pending')
                ->where('changes', [])
                ->where('banner', null));
    }
}
