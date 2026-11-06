<?php

namespace Tests\Feature\Ci;

use App\Models\Api;
use App\Models\CiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\Response;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

/**
 * Funktion 11: Ablauf und Rotation von CI-Tokens.
 */
class CiTokenExpiryTest extends TestCase
{
    use CreatesDemoData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    /**
     * @return TestResponse<Response>
     */
    private function check(Api $api, string $plain): TestResponse
    {
        $file = UploadedFile::fake()->createWithContent('openapi.yaml', (string) file_get_contents(database_path('seeders/demo/order-service-v2.yaml')));

        return $this->withHeaders(['Accept' => 'application/json', 'Authorization' => 'Bearer '.$plain])
            ->post(route('ci.check', $api->slug), ['spec' => $file]);
    }

    /**
     * @return array{Api, string, CiToken}
     */
    private function tokenFor(?Api $api = null, mixed $expiresAt = null): array
    {
        $api ??= Api::factory()->create();
        $plain = 'clt_'.Str::random(40);
        $token = $api->ciTokens()->create(['name' => 'CI', 'token_hash' => hash('sha256', $plain), 'expires_at' => $expiresAt]);

        return [$api, $plain, $token];
    }

    private function newPlain(): string
    {
        return (string) session('inertia.flash_data')['newToken'];
    }

    public function test_migration_adds_and_removes_expires_at(): void
    {
        $this->assertTrue(Schema::hasColumn('ci_tokens', 'expires_at'));

        $migration = require database_path('migrations/2026_11_07_300000_add_expires_at_to_ci_tokens_table.php');
        $migration->down();
        $this->assertFalse(Schema::hasColumn('ci_tokens', 'expires_at'));

        $migration->up();
        $this->assertTrue(Schema::hasColumn('ci_tokens', 'expires_at'));
    }

    public function test_default_lifetime_is_90_days(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create();

        $this->actingAs($user)->post(route('settings.tokens.store'), ['api_id' => $api->id, 'name' => 'CI'])->assertStatus(303);

        $this->assertTrue(CiToken::query()->sole()->expires_at?->equalTo(now()->addDays(90)));
    }

    public function test_lifetime_can_be_chosen_or_disabled(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create();

        $this->actingAs($user)->post(route('settings.tokens.store'), ['api_id' => $api->id, 'name' => 'A', 'expires_in' => '30']);
        $this->actingAs($user)->post(route('settings.tokens.store'), ['api_id' => $api->id, 'name' => 'B', 'expires_in' => '180']);
        $this->actingAs($user)->post(route('settings.tokens.store'), ['api_id' => $api->id, 'name' => 'C', 'expires_in' => 'never']);

        $tokens = CiToken::query()->orderBy('name')->get();
        $this->assertTrue($tokens[0]->expires_at?->equalTo(now()->addDays(30)));
        $this->assertTrue($tokens[1]->expires_at?->equalTo(now()->addDays(180)));
        $this->assertNull($tokens[2]->expires_at);
    }

    public function test_invalid_lifetime_is_rejected(): void
    {
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create();

        $this->actingAs($user)->post(route('settings.tokens.store'), ['api_id' => $api->id, 'name' => 'X', 'expires_in' => '3650'])
            ->assertSessionHasErrors('expires_in');
        $this->assertSame(0, CiToken::query()->count());
    }

    public function test_expired_token_gets_same_401_as_unknown_token(): void
    {
        $api = $this->demoApi();
        $this->uploadDemoVersion($api, 1);
        [, $plain, $token] = $this->tokenFor($api, now()->subMinute());

        $expired = $this->check($api, $plain)->assertUnauthorized()->assertJsonPath('error.code', 'invalid_token');
        $unknown = $this->check($api, 'clt_'.Str::random(40))->assertUnauthorized();

        $this->assertSame($unknown->json(), $expired->json());
        $this->assertNull($token->refresh()->last_used_at);
    }

    public function test_unlimited_and_future_tokens_still_work(): void
    {
        $api = $this->demoApi();
        $this->uploadDemoVersion($api, 1);
        [, $unlimited] = $this->tokenFor($api);
        [, $future] = $this->tokenFor($api, now()->addDay());

        $this->check($api, $unlimited)->assertOk()->assertJsonStructure(['verdict']);
        $this->check($api, $future)->assertOk()->assertJsonStructure(['verdict']);
    }

    public function test_index_marks_expired_and_expiring_tokens(): void
    {
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create();
        $api->ciTokens()->create(['name' => 'abgelaufen', 'token_hash' => hash('sha256', '1'), 'expires_at' => now()->subDay()]);
        $api->ciTokens()->create(['name' => 'bald', 'token_hash' => hash('sha256', '2'), 'expires_at' => now()->addDays(10)]);
        $api->ciTokens()->create(['name' => 'lang', 'token_hash' => hash('sha256', '3'), 'expires_at' => now()->addDays(60)]);
        $api->ciTokens()->create(['name' => 'nie', 'token_hash' => hash('sha256', '4')]);

        $this->actingAs($user)->get(route('settings.tokens'))
            ->assertInertia(fn (Assert $p) => $p
                ->where('tokens.3.name', 'abgelaufen')->where('tokens.3.expired', true)->where('tokens.3.expiring_soon', false)
                ->where('tokens.2.name', 'bald')->where('tokens.2.expired', false)->where('tokens.2.expiring_soon', true)
                ->where('tokens.1.name', 'lang')->where('tokens.1.expiring_soon', false)
                ->where('tokens.0.name', 'nie')->where('tokens.0.expires_at', null)->where('tokens.0.expired', false));
    }

    public function test_rotation_creates_new_token_and_old_one_expires_after_grace_period(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);
        [, $oldPlain, $old] = $this->tokenFor($api);

        $this->actingAs($user)->from(route('settings.tokens'))
            ->post(route('settings.tokens.rotate', $old))
            ->assertStatus(303)
            ->assertRedirect(route('settings.tokens'));

        $newPlain = $this->newPlain();
        $this->assertMatchesRegularExpression('/^clt_[A-Za-z0-9]{40}$/', $newPlain);
        $this->assertNotSame($oldPlain, $newPlain);

        $new = CiToken::query()->where('token_hash', hash('sha256', $newPlain))->sole();
        $this->assertSame($api->id, $new->api_id);
        $this->assertSame('CI', $new->name);
        $this->assertNull($new->expires_at, 'unbefristetes Token bleibt nach der Rotation unbefristet');
        $this->assertTrue($old->refresh()->expires_at?->equalTo(now()->addHours(24)));
        $this->assertNull($old->revoked_at);

        // Übergangszeit: beide gelten
        $this->check($api, $oldPlain)->assertOk();
        $this->check($api, $newPlain)->assertOk();

        // danach nur noch das neue
        $this->travel(24)->hours();
        $this->travel(1)->seconds();
        $this->check($api, $oldPlain)->assertUnauthorized()->assertJsonPath('error.code', 'invalid_token');
        $this->check($api, $newPlain)->assertOk();
    }

    public function test_rotation_keeps_earlier_expiry_and_lifetime(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create();
        [, , $old] = $this->tokenFor($api, now()->addHours(3));
        // erzeugt vor 30 Tagen mit 30 Tagen Laufzeit → nur noch 3 h gültig
        $old->forceFill(['created_at' => now()->subDays(30)->addHours(3)])->save();

        $this->actingAs($user)->post(route('settings.tokens.rotate', $old))->assertStatus(303);

        $this->assertTrue($old->refresh()->expires_at?->equalTo(now()->addHours(3)), 'früheres Ablaufdatum bleibt');
        $new = CiToken::query()->where('token_hash', hash('sha256', $this->newPlain()))->sole();
        $this->assertTrue($new->expires_at?->equalTo(now()->addDays(30)));
    }

    public function test_foreign_token_rotation_returns_404(): void
    {
        [, , $token] = $this->tokenFor();

        $this->actingAs(User::factory()->create())
            ->post(route('settings.tokens.rotate', $token))
            ->assertNotFound();

        $this->assertSame(1, CiToken::query()->count());
        $this->assertNull($token->refresh()->expires_at);
    }

    public function test_guest_cannot_rotate(): void
    {
        [, , $token] = $this->tokenFor();

        $this->post(route('settings.tokens.rotate', $token))->assertRedirect(route('login'));
        $this->assertSame(1, CiToken::query()->count());
    }

    public function test_revoked_or_expired_token_cannot_be_rotated(): void
    {
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create();
        [, , $revoked] = $this->tokenFor($api);
        $revoked->update(['revoked_at' => now()]);
        [, , $expired] = $this->tokenFor($api, now()->subDay());

        $this->actingAs($user)->post(route('settings.tokens.rotate', $revoked))->assertStatus(303)
            ->assertInertiaFlash('toast.type', 'error');
        $this->actingAs($user)->post(route('settings.tokens.rotate', $expired))->assertStatus(303);

        $this->assertSame(2, CiToken::query()->count());
    }

    public function test_rotation_is_rate_limited(): void
    {
        $user = User::factory()->create();
        [, , $token] = $this->tokenFor(Api::factory()->for($user)->create());

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)->post(route('settings.tokens.rotate', $token))->assertStatus(303);
        }

        $this->actingAs($user)->post(route('settings.tokens.rotate', $token))->assertStatus(429);
    }
}
