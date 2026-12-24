<?php

namespace Tests\Feature\Stability;

use App\Domain\Spec\Parsing\SpecFormat;
use App\Enums\VersionStatus;
use App\Models\Api;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\AccountQuota;
use App\Services\ApiTreeService;
use App\Services\SpecStore;
use App\Services\SpecUploadService;
use App\Services\UploadedSpec;
use App\Support\ClientAddress;
use Illuminate\Cache\RateLimiter;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

/**
 * Befunde aus dem unabhängigen Review vor der öffentlichen Demo (docs/audit/AUDIT-2026-12.md).
 */
class ReviewFindingsTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    public function test_ipv6_neighbours_share_one_rate_limit_key(): void
    {
        $this->assertSame(ClientAddress::normalize('2001:db8:1:2::1'), ClientAddress::normalize('2001:db8:1:2:ffff:1:2:3'));
        $this->assertNotSame(ClientAddress::normalize('2001:db8:1:2::1'), ClientAddress::normalize('2001:db8:1:3::1'));
        $this->assertSame('192.0.2.1', ClientAddress::normalize('192.0.2.1'));
        $this->assertSame('192.0.2.1', ClientAddress::normalize('::ffff:192.0.2.1'));
    }

    public function test_health_is_rate_limited_and_survives_a_broken_limiter(): void
    {
        foreach (range(1, 30) as $i) {
            $this->getJson('/health')->assertOk();
        }
        $this->getJson('/health')->assertStatus(429);

        // Der Zähler liegt im Betrieb in derselben Datenbank, deren Ausfall gemeldet werden soll
        config(['cache.stores.database.connection' => 'kaputt', 'cache.default' => 'database', 'cache.limiter' => 'database']);
        Cache::forgetDriver('database');
        $this->app->forgetInstance(RateLimiter::class);
        \Illuminate\Support\Facades\RateLimiter::clearResolvedInstances();
        $this->getJson('/health')->assertStatus(503)->assertJsonPath('database', 'error');
    }

    public function test_housekeeping_removes_only_expired_cache_rows(): void
    {
        config(['cache.default' => 'database']);
        DB::table('cache')->insert([
            ['key' => 'alt', 'value' => 'x', 'expiration' => now()->subMinute()->getTimestamp()],
            ['key' => 'neu', 'value' => 'x', 'expiration' => now()->addMinute()->getTimestamp()],
        ]);

        $this->artisan('contractlens:housekeeping')->assertSuccessful();

        $this->assertSame(['neu'], DB::table('cache')->pluck('key')->all());
    }

    public function test_revoked_tokens_free_the_quota(): void
    {
        config(['contractlens.quota.user.tokens' => 1]);
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $token = $api->ciTokens()->create(['name' => 'a', 'token_hash' => hash('sha256', 'a')]);
        $quota = app(AccountQuota::class);

        $this->assertNotNull($quota->exceeded($user, 'tokens'));
        $token->forceFill(['revoked_at' => now()])->save();
        $this->assertNull($quota->exceeded($user, 'tokens'));
    }

    public function test_a_failed_version_can_be_replaced_at_the_quota(): void
    {
        Storage::fake('local');
        config(['contractlens.quota.user.versions' => 1]);
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $api->versions()->create(['label' => 'v1', 'spec_hash' => 'x', 'storage_path' => 'specs/x.yaml', 'status' => VersionStatus::Failed]);
        $upload = fn (string $label) => $this->actingAs($user)->post(route('apis.versions.store', $api), [
            'label' => $label,
            'spec_file' => UploadedFile::fake()->createWithContent('a.yaml', (string) file_get_contents(database_path('seeders/demo/order-service-v1.yaml'))),
        ]);

        $upload('v2')->assertSessionHasErrors('spec');
        $upload('v1')->assertSessionHasNoErrors();
        $this->assertSame(1, $api->versions()->count());
    }

    public function test_deleting_an_account_removes_the_tree_index(): void
    {
        Storage::fake('local');
        config(['contractlens.tree.cache_store' => 'array']);
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);
        $version = $api->versions()->sole();
        app(ApiTreeService::class)->warm($version);
        $entries = fn (): int => count((fn (): array => $this->storage)->call(Cache::store('array')->getStore()));
        $before = $entries();
        $this->assertGreaterThanOrEqual(2, $before);

        app(AccountDeletionService::class)->delete($user);

        $this->assertSame($before - 2, $entries());
    }

    public function test_a_failed_insert_leaves_no_file_behind(): void
    {
        Storage::fake('local');
        $orphan = (new Api)->forceFill(['id' => 999_999, 'name' => 'weg']);
        $orphan->exists = true;

        try {
            app(SpecUploadService::class)->store($orphan, new UploadedSpec('{}', SpecFormat::Json, hash('sha256', '{}')), 'v1');
            $this->fail('Fremdschlüssel hätte greifen müssen.');
        } catch (QueryException) {
            $this->assertSame([], Storage::disk('local')->allFiles('specs'));
        }
        $this->assertInstanceOf(SpecStore::class, app(SpecStore::class));
    }
}
