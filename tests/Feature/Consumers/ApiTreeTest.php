<?php

namespace Tests\Feature\Consumers;

use App\Domain\Spec\Parsing\SpecFormat;
use App\Models\User;
use App\Services\SpecUploadService;
use App\Services\UploadedSpec;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

class ApiTreeTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_roots_are_operations(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);
        $v2 = $this->uploadDemoVersion($api, 2);

        $this->actingAs($user)->getJson(route('apis.tree', $api))
            ->assertOk()
            ->assertJsonPath('version', ['id' => $v2->id, 'label' => 'v2'])
            ->assertJsonPath('truncated', false)
            ->assertJsonPath('nodes.*.location', ['GET /orders', 'POST /orders', 'GET /orders/{}'])
            ->assertJsonPath('nodes.*.label', ['GET /orders', 'POST /orders', 'GET /orders/{id}'])
            ->assertJsonPath('nodes.0.kind', 'operation')
            ->assertJsonPath('nodes.0.has_children', true)
            ->assertJsonPath('nodes.0.path', []);
    }

    public function test_children_of_operation_include_virtual_groups(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);

        $this->actingAs($user)->getJson(route('apis.tree', ['api' => $api, 'parent' => 'GET /orders/{}']))
            ->assertJsonPath('nodes.*.location', ['GET /orders/{} › param', 'GET /orders/{} › response'])
            ->assertJsonPath('nodes.*.label', ['Parameter', 'Responses'])
            ->assertJsonPath('nodes.*.kind', ['group', 'group'])
            ->assertJsonPath('nodes.1.path', ['GET /orders/{orderId}']);

        $this->actingAs($user)->getJson(route('apis.tree', ['api' => $api, 'parent' => 'POST /orders']))
            ->assertJsonPath('nodes.*.label', ['Request-Body', 'Responses']);

        $this->actingAs($user)->getJson(route('apis.tree', ['api' => $api, 'parent' => 'GET /orders/{} › response']))
            ->assertJsonPath('nodes.*.label', ['200', '404']);

        $this->actingAs($user)->getJson(route('apis.tree', ['api' => $api, 'parent' => 'GET /orders/{} › response.200.items']))
            ->assertJsonPath('nodes.*.label', ['[] Elemente'])
            ->assertJsonPath('nodes.0.location', 'GET /orders/{} › response.200.items[]');

        $this->actingAs($user)->getJson(route('apis.tree', ['api' => $api, 'parent' => 'GET /orders/{} › response.200.items[]']))
            ->assertJsonPath('nodes.*.label', ['price', 'sku'])
            ->assertJsonPath('nodes.0.type', 'number')
            ->assertJsonPath('nodes.0.required', true)
            ->assertJsonPath('nodes.0.has_children', false)
            ->assertJsonPath('nodes.0.path', ['GET /orders/{orderId}', 'Responses', '200', 'items', '[] Elemente']);
    }

    public function test_search_returns_max_50(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $paths = '';
        for ($i = 1; $i <= 60; $i++) {
            $paths .= "  /items{$i}:\n    get:\n      responses:\n        \"200\": { description: ok }\n";
        }
        $raw = "openapi: 3.0.3\ninfo: { title: Viele, version: \"1\" }\npaths:\n".$paths;
        app(SpecUploadService::class)->store($api, new UploadedSpec($raw, SpecFormat::Yaml, hash('sha256', $raw)), 'v1');

        $this->actingAs($user)->getJson(route('apis.tree', ['api' => $api, 'q' => 'ITEMS']))
            ->assertJsonCount(50, 'nodes')
            ->assertJsonPath('truncated', true);

        $this->actingAs($user)->getJson(route('apis.tree', ['api' => $api, 'q' => 'items7']))
            ->assertJsonPath('truncated', false)
            ->assertJsonPath('nodes.*.location', ['GET /items7', 'GET /items7 › response.200'])
            ->assertJsonPath('nodes.1.path', ['GET /items7', 'Responses']);

        $this->actingAs($user)->getJson(route('apis.tree', ['api' => $api, 'q' => 'x']))
            ->assertStatus(422);
    }

    public function test_no_parsed_version_returns_empty(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);

        $this->actingAs($user)->getJson(route('apis.tree', $api))
            ->assertOk()
            ->assertExactJson(['version' => null, 'nodes' => []]);
    }
}
