<?php

namespace Tests\Feature\Demo;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoLoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Außerhalb von "testing" prüft Laravel wieder CSRF; hier geht es nur um die Umgebungsbedingung (E-39).
     */
    private function inEnvironment(string $env): void
    {
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->app->instance('env', $env);
    }

    private function demoUser(): User
    {
        return User::factory()->create(['email' => 'demo@contractlens.test', 'name' => 'Demo']);
    }

    public function test_disabled_by_default_returns_404(): void
    {
        $this->demoUser();

        $this->assertFalse((bool) config('contractlens.demo.login_enabled'));
        $this->post(route('demo.login'))->assertNotFound();
        $this->assertGuest();
    }

    public function test_enabled_logs_in_demo_user(): void
    {
        $user = $this->demoUser();
        config(['contractlens.demo.login_enabled' => true]);
        $this->inEnvironment('local');

        $this->post(route('demo.login'))
            ->assertStatus(303)
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_enabled_flag_alone_is_not_enough_outside_local_and_e2e(): void
    {
        $this->demoUser();
        config(['contractlens.demo.login_enabled' => true]);
        $this->inEnvironment('production');

        $this->post(route('demo.login'))->assertNotFound();
    }

    public function test_missing_demo_user_returns_404(): void
    {
        config(['contractlens.demo.login_enabled' => true]);
        $this->inEnvironment('e2e');

        $this->post(route('demo.login'))->assertNotFound();
    }
}
