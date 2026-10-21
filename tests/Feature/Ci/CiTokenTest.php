<?php

namespace Tests\Feature\Ci;

use App\Models\Api;
use App\Models\CiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CiTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_plaintext_is_shown_once_and_hash_stored(): void
    {
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create();

        $response = $this->actingAs($user)->from(route('settings.tokens'))
            ->post(route('settings.tokens.store'), ['api_id' => $api->id, 'name' => 'GitHub Actions'])
            ->assertStatus(303)
            ->assertRedirect(route('settings.tokens'));

        $plain = (string) session('inertia.flash_data')['newToken'];
        $this->assertMatchesRegularExpression('/^clt_[A-Za-z0-9]{40}$/', $plain);
        $response->assertInertiaFlash('newToken', $plain);

        $row = DB::table('ci_tokens')->sole();
        $this->assertSame(hash('sha256', $plain), $row->token_hash);
        $this->assertSame(64, strlen($row->token_hash));
        $this->assertStringNotContainsString($plain, (string) json_encode(DB::table('ci_tokens')->get()));

        // Seite unmittelbar nach dem Redirect zeigt den Klartext einmal, der nächste Aufruf nicht mehr
        $this->actingAs($user)->get(route('settings.tokens'))
            ->assertInertia(fn (Assert $p) => $p->component('settings/tokens')->has('tokens', 1)->hasFlash('newToken'));
        $this->actingAs($user)->get(route('settings.tokens'))
            ->assertInertia(fn (Assert $p) => $p->missingFlash('newToken')
                ->where('tokens.0.name', 'GitHub Actions')
                ->missing('tokens.0.token_hash'));
    }

    public function test_foreign_api_id_is_rejected(): void
    {
        $user = User::factory()->create();
        $foreign = Api::factory()->create();

        $this->actingAs($user)->post(route('settings.tokens.store'), ['api_id' => $foreign->id, 'name' => 'X'])
            ->assertSessionHasErrors('api_id');
        $this->assertSame(0, CiToken::query()->count());
    }

    public function test_revoke_sets_revoked_at(): void
    {
        $user = User::factory()->create();
        $token = Api::factory()->for($user)->create()->ciTokens()->create(['name' => 'CI', 'token_hash' => hash('sha256', 'x')]);

        $this->actingAs($user)->delete(route('settings.tokens.destroy', $token))->assertStatus(303);

        $this->assertNotNull($token->refresh()->revoked_at);
        $this->assertSame(1, CiToken::query()->count(), 'Datensatz bleibt erhalten');
    }

    public function test_foreign_token_revoke_returns_404(): void
    {
        $token = Api::factory()->create()->ciTokens()->create(['name' => 'CI', 'token_hash' => hash('sha256', 'y')]);

        $this->actingAs(User::factory()->create())
            ->delete(route('settings.tokens.destroy', $token))
            ->assertNotFound();
        $this->assertNull($token->refresh()->revoked_at);
    }

    public function test_index_lists_only_own_tokens(): void
    {
        $user = User::factory()->create();
        Api::factory()->for($user)->create()->ciTokens()->create(['name' => 'Eigen', 'token_hash' => hash('sha256', 'a')]);
        Api::factory()->create()->ciTokens()->create(['name' => 'Fremd', 'token_hash' => hash('sha256', 'b')]);

        $this->actingAs($user)->get(route('settings.tokens'))
            ->assertInertia(fn (Assert $p) => $p->has('tokens', 1)->where('tokens.0.name', 'Eigen')->has('apis', 1));
    }
}
