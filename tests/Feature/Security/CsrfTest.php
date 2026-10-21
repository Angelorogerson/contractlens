<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 11.7: Web-POST ohne CSRF-Token → 419. In Tests ist die Prüfung sonst automatisch aus.
 */
class CsrfTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_without_token_is_rejected(): void
    {
        $this->withMiddleware(PreventRequestForgery::class);
        $this->app->instance('env', 'local');   // Tests überspringen die Prüfung nur im Kontext "testing"

        $this->actingAs(User::factory()->create())
            ->post(route('apis.store'), ['name' => 'Ohne Token'])
            ->assertStatus(419);
    }
}
