<?php

namespace Tests\Feature\Apis;

use App\Models\ApiVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

class ApiShowTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_props_contain_versions_with_comparison(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->demoConsumers($api);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);

        $this->actingAs($user)->get(route('apis.show', $api))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('apis/show')
                ->where('api.name', 'Order Service')
                ->where('api.description', 'Bestellungen und Positionen')
                ->has('versions', 2)
                ->where('versions.0.label', 'v2')
                ->where('versions.0.status', 'parsed')
                ->where('versions.0.operation_count', 3)
                ->where('versions.0.comparison.status', 'done')
                ->where('versions.0.comparison.verdict', 'block')
                ->where('versions.0.comparison.breaking_count', 3)
                ->where('versions.1.label', 'v1')
                ->where('versions.1.comparison', null)
                ->has('consumers', 2)
                ->where('consumers.0.name', 'Mobile-App')
                ->where('consumers.0.usage_count', 2)
                ->where('latestComparison.base_label', 'v1')
                ->where('latestComparison.target_label', 'v2')
                ->where('latestComparison.verdict', 'block')
                ->where('pendingSince', null));
    }

    public function test_worker_hint_after_30_seconds(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $version = $this->uploadDemoVersion($api, 1);

        $this->travel(31)->seconds();

        $this->actingAs($user)->get(route('apis.show', $api))
            ->assertInertia(fn (Assert $p) => $p
                ->where('versions.0.status', 'pending')
                ->where('pendingSince', $version->created_at?->toIso8601String()));

        $this->assertGreaterThan(30, now()->diffInSeconds($version->created_at, true));
    }

    public function test_fingerprints_are_not_in_props(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);
        $this->assertNotNull(ApiVersion::query()->sole()->fingerprints);

        $response = $this->actingAs($user)->get(route('apis.show', $api));

        $this->assertStringNotContainsString('fingerprints', (string) $response->getContent());
        $this->assertStringNotContainsString('"entries"', (string) $response->getContent());
    }
}
