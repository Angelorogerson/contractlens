<?php

namespace Tests\Feature\Security;

use App\Models\Api;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_eleventh_upload_in_a_minute_is_429(): void
    {
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create();

        for ($i = 1; $i <= 10; $i++) {
            // ungültige Eingabe genügt: der Limiter zählt jede Anfrage
            $this->actingAs($user)->post(route('apis.versions.store', $api), [])->assertStatus(302);
        }

        $this->actingAs($user)->post(route('apis.versions.store', $api), [])->assertStatus(429);
    }

    public function test_limit_is_per_user(): void
    {
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create();
        $other = User::factory()->create();
        $otherApi = Api::factory()->for($other)->create();

        for ($i = 1; $i <= 11; $i++) {
            $this->actingAs($user)->post(route('apis.versions.store', $api), []);
        }

        $this->actingAs($other)->post(route('apis.versions.store', $otherApi), [])->assertStatus(302);
    }
}
