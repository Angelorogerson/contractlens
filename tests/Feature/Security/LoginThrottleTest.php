<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 11.5: Fortify-Limit „login“ – 5 Versuche pro Minute je E-Mail und IP.
 */
class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_sixth_attempt_is_throttled(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'falsch'])
                ->assertSessionHasErrors('email');
        }

        // Kit-Verhalten (Fortify, Middleware throttle:login): 429
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'falsch'])->assertStatus(429);
        $this->assertGuest();
    }
}
