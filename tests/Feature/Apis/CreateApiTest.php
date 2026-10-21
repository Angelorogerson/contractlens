<?php

namespace Tests\Feature\Apis;

use App\Models\Api;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_api_with_unique_slug(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('apis.store'), [
            'name' => 'Order Service',
            'description' => 'Bestellungen und Positionen',
        ]);

        $api = Api::query()->sole();
        $response->assertStatus(303)->assertRedirect(route('apis.show', $api));
        $response->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'API angelegt.']);
        $this->assertSame($user->id, $api->user_id);
        $this->assertMatchesRegularExpression('/^[a-z0-9-]+-[a-z0-9]{6}$/', $api->slug);
        $this->assertStringStartsWith('order-service-', $api->slug);
    }

    public function test_validation_errors(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('apis.store'), ['name' => 'x', 'description' => str_repeat('a', 1001)])
            ->assertSessionHasErrors(['name', 'description']);
        $this->actingAs($user)->post(route('apis.store'), [])
            ->assertSessionHasErrors(['name']);

        $this->assertSame(0, Api::query()->count());
    }

    public function test_two_users_same_name_get_different_slugs(): void
    {
        foreach ([User::factory()->create(), User::factory()->create()] as $user) {
            $this->actingAs($user)->post(route('apis.store'), ['name' => 'Order Service'])->assertStatus(303);
        }

        $slugs = Api::query()->pluck('slug');
        $this->assertCount(2, $slugs->unique());
    }

    public function test_create_page_renders(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('apis.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('apis/create'));
    }
}
