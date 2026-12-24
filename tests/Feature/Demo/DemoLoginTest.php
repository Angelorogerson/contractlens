<?php

namespace Tests\Feature\Demo;

use App\Models\Api;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoLoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Außerhalb von "testing" prüft Laravel wieder CSRF; hier geht es nur um die Umgebung (E-39).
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

    private function visitorMode(): void
    {
        Storage::fake('local');
        config(['contractlens.demo.login_enabled' => true, 'contractlens.demo.mode' => 'visitor']);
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

    public function test_enabled_flag_also_works_in_production(): void
    {
        $user = $this->demoUser();
        config(['contractlens.demo.login_enabled' => true]);
        $this->inEnvironment('production');

        $this->post(route('demo.login'))->assertStatus(303);
        $this->assertAuthenticatedAs($user);
    }

    public function test_missing_demo_user_returns_404(): void
    {
        config(['contractlens.demo.login_enabled' => true]);
        $this->inEnvironment('e2e');

        $this->post(route('demo.login'))->assertNotFound();
    }

    public function test_visitor_mode_creates_an_own_account_with_the_demo_data(): void
    {
        $this->freezeTime();
        $this->visitorMode();
        $this->inEnvironment('production');

        $this->post(route('demo.login'))->assertStatus(303)->assertRedirect(route('dashboard'));

        $user = User::query()->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->isDemo());
        $this->assertStringStartsWith('demo-', $user->email);
        $this->assertNotSame('demo@contractlens.test', $user->email);
        $this->assertEqualsWithDelta(now()->addHours(24)->timestamp, $user->demo_expires_at?->timestamp, 5);

        $api = Api::query()->sole();
        $this->assertSame($user->id, $api->user_id);
        $this->assertSame(['v1', 'v2'], $api->versions()->orderBy('id')->pluck('label')->all());
        $this->assertSame(2, $api->consumers()->count());
        $this->assertSame(1, $api->comparisons()->count());

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_two_visitors_get_separate_accounts_and_cannot_see_each_other(): void
    {
        $this->visitorMode();

        $this->post(route('demo.login'));
        $first = User::query()->latest('id')->firstOrFail();
        $firstApi = $first->apis()->sole();
        $this->post(route('logout'));

        $this->post(route('demo.login'));
        $second = User::query()->latest('id')->firstOrFail();

        $this->assertNotSame($first->id, $second->id);
        $this->assertAuthenticatedAs($second);
        $this->get(route('apis.show', $firstApi))->assertNotFound();
    }

    public function test_visitor_mode_stops_at_the_limit(): void
    {
        $this->visitorMode();
        config(['contractlens.demo.max_visitors' => 1]);

        $this->post(route('demo.login'));
        $this->post(route('logout'));

        $this->from(route('home'))->post(route('demo.login'))
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('demo');
        $this->assertGuest();
        $this->assertSame(1, User::query()->count());
    }

    public function test_demo_accounts_cannot_change_account_data(): void
    {
        $this->visitorMode();
        $this->post(route('demo.login'));

        $this->patch(route('profile.update'), ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
        $this->put(route('user-password.update'), [
            'current_password' => 'egal', 'password' => 'neues-Passwort-1', 'password_confirmation' => 'neues-Passwort-1',
        ])->assertForbidden();
        $this->get(route('security.edit'))->assertForbidden();
        $this->get(route('profile.edit'))->assertOk();
    }

    public function test_normal_accounts_can_still_change_their_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), ['name' => 'Neu', 'email' => $user->email])
            ->assertSessionHasNoErrors();
        $this->assertSame('Neu', $user->fresh()?->name);
    }
}
