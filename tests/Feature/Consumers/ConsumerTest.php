<?php

namespace Tests\Feature\Consumers;

use App\Domain\Spec\Verdict\Verdict;
use App\Models\Comparison;
use App\Models\Consumer;
use App\Models\ConsumerUsage;
use App\Models\User;
use App\Services\ConsumerUsageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

class ConsumerTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_create_update_delete(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);

        $this->actingAs($user)->post(route('apis.consumers.store', $api), ['name' => 'Mobile-App', 'contact_note' => 'Team Mobile'])
            ->assertStatus(303)
            ->assertRedirect(route('apis.consumers.edit', [$api, Consumer::query()->sole()]))
            ->assertInertiaFlash('toast.type', 'success');
        $consumer = Consumer::query()->sole();

        $this->actingAs($user)->get(route('apis.consumers.edit', [$api, $consumer]))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('consumers/edit')
                ->where('consumer.name', 'Mobile-App')
                ->where('prefixes', [])
                ->where('version.label', 'v1')
                ->has('roots', 3));

        $this->actingAs($user)->from(route('apis.consumers.edit', [$api, $consumer]))
            ->put(route('apis.consumers.update', [$api, $consumer]), [
                'name' => 'Mobile App',
                'contact_note' => null,
                'prefixes' => ['GET /orders/{orderId} > response.200.items[].price'],
            ])
            ->assertStatus(303)
            ->assertRedirect(route('apis.consumers.edit', [$api, $consumer]));

        $consumer->refresh();
        $this->assertSame('Mobile App', $consumer->name);
        $this->assertNull($consumer->contact_note);
        $this->assertSame(['GET /orders/{} › response.200.items[].price'], $consumer->usages()->pluck('location_prefix')->all());

        $this->actingAs($user)->delete(route('apis.consumers.destroy', [$api, $consumer]))
            ->assertStatus(303)
            ->assertRedirect(route('apis.show', $api));
        $this->assertSame(0, Consumer::query()->count());
        $this->assertSame(0, ConsumerUsage::query()->count());
    }

    public function test_prefixes_are_minimized(): void
    {
        $this->assertSame(
            ['GET /orders/{}', 'POST /orders › request.sku'],
            ConsumerUsageService::minimize([
                'GET /orders/{}',
                'GET /orders/{} › response.200.items[].price',
                'POST /orders › request.sku',
                'GET /orders/{} › param',
                'GET /orders/{}',
            ]),
        );

        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $consumer = $this->demoConsumer($api, 'Web-Shop', 'Team Frontend', []);

        $this->actingAs($user)->put(route('apis.consumers.update', [$api, $consumer]), [
            'name' => 'Web-Shop',
            'prefixes' => ['GET /orders › response.200[].status', 'GET /orders', 'get /orders/{id}'],
        ])->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(['GET /orders', 'GET /orders/{}'], $consumer->usages()->pluck('location_prefix')->all());
    }

    public function test_saving_usage_refreshes_verdicts(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->demoConsumer($api, 'Web-Shop', 'Team Frontend', ['GET /orders', 'POST /orders']);
        $mobile = $this->demoConsumer($api, 'Mobile-App', 'Team Mobile', []);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);

        // Ohne Mobile-Nutzung: Breaking Changes ohne Betroffenen, R11 trifft Web-Shop → prüfen
        $this->assertSame(Verdict::Review, Comparison::query()->sole()->verdict);

        $this->actingAs($user)->put(route('apis.consumers.update', [$api, $mobile]), [
            'name' => 'Mobile-App',
            'contact_note' => 'Team Mobile',
            'prefixes' => ['GET /orders/{} › response.200.items[].price'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(Verdict::Block, Comparison::query()->sole()->verdict);
    }

    public function test_invalid_prefix_is_rejected(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $consumer = $this->demoConsumer($api, 'Web-Shop', 'Team Frontend', ['GET /orders']);

        $this->actingAs($user)->put(route('apis.consumers.update', [$api, $consumer]), [
            'name' => 'Web-Shop',
            'prefixes' => ['GET /orders', 'irgendwas'],
        ])->assertSessionHasErrors(['prefixes.1']);

        $this->assertSame(['GET /orders'], $consumer->usages()->pluck('location_prefix')->all());
    }

    public function test_max_500_prefixes(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $consumer = $this->demoConsumer($api, 'Web-Shop', 'Team Frontend', []);
        $prefixes = array_map(fn (int $i): string => "GET /items/$i", range(1, 501));

        $this->actingAs($user)->put(route('apis.consumers.update', [$api, $consumer]), ['name' => 'Web-Shop', 'prefixes' => $prefixes])
            ->assertSessionHasErrors(['prefixes']);

        $this->actingAs($user)->put(route('apis.consumers.update', [$api, $consumer]), ['name' => 'Web-Shop', 'prefixes' => array_slice($prefixes, 0, 500)])
            ->assertSessionHasNoErrors();
        $this->assertSame(500, $consumer->usages()->count());
    }

    public function test_consumer_name_is_unique_per_api(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->demoConsumer($api, 'Web-Shop', 'Team Frontend', []);

        $this->actingAs($user)->post(route('apis.consumers.store', $api), ['name' => 'Web-Shop'])
            ->assertSessionHasErrors(['name']);
    }
}
