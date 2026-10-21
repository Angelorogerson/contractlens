<?php

namespace Tests\Feature\Comparisons;

use App\Models\Comparison;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

class ChangelogExportTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_download_headers(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->demoConsumers($api);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);

        $response = $this->actingAs($user)
            ->get(route('apis.comparisons.changelog', [$api, Comparison::query()->sole()]))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
            ->assertHeader('Content-Disposition', 'attachment; filename="changelog-v1-v2.md"');

        $body = (string) $response->getContent();
        $this->assertStringStartsWith('# Changelog Order Service: v1 → v2', $body);
        $this->assertStringNotContainsString("\u{FEFF}", $body);
    }

    public function test_foreign_comparison_404(): void
    {
        $api = $this->demoApi();
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);

        $this->actingAs(User::factory()->create())
            ->get(route('apis.comparisons.changelog', [$api, Comparison::query()->sole()]))
            ->assertNotFound();
    }

    public function test_comparison_of_other_api_under_own_api_404(): void
    {
        $user = User::factory()->create();
        $own = $this->demoApi($user);
        $foreign = $this->demoApi();
        $this->uploadDemoVersion($foreign, 1);
        $this->uploadDemoVersion($foreign, 2);

        $this->actingAs($user)
            ->get(route('apis.comparisons.changelog', [$own, Comparison::query()->sole()]))
            ->assertNotFound();
    }
}
