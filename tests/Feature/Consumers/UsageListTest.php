<?php

namespace Tests\Feature\Consumers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

/**
 * F8: Nutzung als Liste auflösen (nichts speichern) und im Anzeigeformat exportieren.
 */
class UsageListTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_resolve_separates_known_unknown_and_invalid_lines(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);
        $consumer = $this->demoConsumer($api, 'Mobile-App', 'Team Mobile', []);

        $text = implode("\n", [
            'GET /orders/{orderId} > response.200.items[].price',   // 1: Anzeigeformat mit >
            '',                                                    // 2: leer, zählt nicht
            '# Kommentar',                                         // 3: Kommentar
            'GET /orders/{id} › response.200.id',                  // 4: anderer Platzhaltername
            'GET /orders/{orderId} › response.200.gibtsnicht',     // 5: unbekannt
            'kein Ort',                                            // 6: ungültig
            'post /orders',                                        // 7: Methode klein
            'GET /orders/{} › response.200.items[]',               // 8: deckt Zeile 1 ab
            'GET /orders/{orderId} › param.path.orderId',          // 9: Pfadparameter mit Namen
        ]);

        $this->actingAs($user)->postJson(route('apis.consumers.usage.resolve', [$api, $consumer]), ['text' => $text])
            ->assertOk()
            ->assertJsonPath('version.label', 'v1')
            ->assertJsonPath('resolved', [
                'GET /orders/{} › response.200.id',
                'POST /orders',
                'GET /orders/{} › response.200.items[]',
                'GET /orders/{} › param.path.#1',
            ])
            ->assertJsonPath('unknown', [['line' => 5, 'text' => 'GET /orders/{orderId} › response.200.gibtsnicht']])
            ->assertJsonPath('invalid', [['line' => 6, 'text' => 'kein Ort']]);

        // Auflösen speichert nichts
        $this->assertSame(0, $consumer->usages()->count());
        $this->assertNull($consumer->refresh()->usage_confirmed_at);
    }

    public function test_resolve_without_parsed_version_is_rejected(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $consumer = $this->demoConsumer($api, 'Web-Shop', 'Team Frontend', []);

        $this->actingAs($user)->postJson(route('apis.consumers.usage.resolve', [$api, $consumer]), ['text' => 'GET /orders'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('contractlens.usage.no_version'));
    }

    public function test_resolve_validates_text_and_line_limit(): void
    {
        config(['contractlens.consumer.max_prefixes' => 3]);
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);
        $consumer = $this->demoConsumer($api, 'Web-Shop', 'Team Frontend', []);
        $url = route('apis.consumers.usage.resolve', [$api, $consumer]);

        $this->actingAs($user)->postJson($url, ['text' => ''])->assertJsonValidationErrors('text');
        $this->actingAs($user)->postJson($url, ['text' => ['GET /orders']])->assertJsonValidationErrors('text');
        $this->actingAs($user)->postJson($url, ['text' => "GET /orders\nPOST /orders\nGET /orders/{}\nGET /orders"])
            ->assertJsonValidationErrors(['text' => __('contractlens.usage.too_many_lines', ['max' => 3])]);
        // Leerzeilen und Kommentare zählen nicht gegen das Limit
        $this->actingAs($user)->postJson($url, ['text' => "GET /orders\n\n# x\n\nPOST /orders\nGET /orders/{}"])->assertOk();
    }

    public function test_foreign_user_gets_404_everywhere(): void
    {
        $owner = User::factory()->create();
        $api = $this->demoApi($owner);
        $this->uploadDemoVersion($api, 1);
        $consumer = $this->demoConsumer($api, 'Web-Shop', 'Team Frontend', ['GET /orders']);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->postJson(route('apis.consumers.usage.resolve', [$api, $consumer]), ['text' => 'GET /orders'])->assertNotFound();
        $this->actingAs($stranger)->get(route('apis.consumers.usage.download', [$api, $consumer]))->assertNotFound();
        $this->actingAs($stranger)->post(route('apis.consumers.usage.confirm', [$api, $consumer]))->assertNotFound();
        $this->assertNull($consumer->refresh()->usage_confirmed_at);
    }

    public function test_consumer_of_other_api_is_not_reachable_via_scoped_binding(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $other = $this->demoApi($user);
        $consumer = $this->demoConsumer($other, 'Web-Shop', 'Team Frontend', ['GET /orders']);

        $this->actingAs($user)->get(route('apis.consumers.usage.download', [$api, $consumer]))->assertNotFound();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $api = $this->demoApi();
        $consumer = $this->demoConsumer($api, 'Web-Shop', 'Team Frontend', []);

        $this->post(route('apis.consumers.usage.resolve', [$api, $consumer]), ['text' => 'GET /orders'])->assertRedirect(route('login'));
    }

    public function test_resolve_is_rate_limited(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $consumer = $this->demoConsumer($api, 'Web-Shop', 'Team Frontend', []);
        $url = route('apis.consumers.usage.resolve', [$api, $consumer]);

        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($user)->postJson($url, ['text' => ''])->assertStatus(422);
        }

        $this->actingAs($user)->postJson($url, ['text' => ''])->assertStatus(429);
    }

    public function test_export_uses_display_format_and_round_trips(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);
        $consumer = $this->demoConsumer($api, 'Mobile App', 'Team Mobile', [
            'GET /orders/{} › response.200.items[].price',
            'GET /orders/{} › param.path.#1',
            'POST /orders',
            'GET /removed',
        ]);
        $expected = implode("\n", [
            'GET /orders/{orderId} › response.200.items[].price',
            'GET /orders/{orderId} › param.path.orderId',
            'POST /orders',
            'GET /removed',
        ]);

        $this->actingAs($user)->get(route('apis.consumers.edit', [$api, $consumer]))
            ->assertInertia(fn (Assert $p) => $p->where('usageExport', $expected));

        $response = $this->actingAs($user)->get(route('apis.consumers.usage.download', [$api, $consumer]))->assertOk();
        $this->assertStringStartsWith('text/plain', (string) $response->headers->get('Content-Type'));
        $this->assertSame('attachment; filename="nutzung-mobile-app.txt"', $response->headers->get('Content-Disposition'));
        $this->assertSame($expected."\n", $response->getContent());

        // Der Export lässt sich wieder importieren; nur der entfernte Ort bleibt unbekannt.
        $this->actingAs($user)->postJson(route('apis.consumers.usage.resolve', [$api, $consumer]), ['text' => $expected])
            ->assertOk()
            ->assertJsonPath('resolved', [
                'GET /orders/{} › response.200.items[].price',
                'GET /orders/{} › param.path.#1',
                'POST /orders',
            ])
            ->assertJsonPath('unknown', [['line' => 4, 'text' => 'GET /removed']]);
    }

    public function test_export_is_empty_without_usage(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $consumer = $this->demoConsumer($api, 'Web-Shop', 'Team Frontend', []);

        $this->actingAs($user)->get(route('apis.consumers.usage.download', [$api, $consumer]))
            ->assertOk()
            ->assertContent('');
    }
}
