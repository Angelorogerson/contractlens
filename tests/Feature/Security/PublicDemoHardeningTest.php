<?php

namespace Tests\Feature\Security;

use App\Enums\ComparisonStatus;
use App\Enums\VersionStatus;
use App\Jobs\AnalyzeVersionJob;
use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\Comparison;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\AccountExportService;
use App\Services\ApiTreeService;
use App\Services\SpecStore;
use App\Support\StoredMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

/**
 * Schutz der öffentlichen Demo: Mengenlimits, Demo-Plätze, Client-IP, CSP, Spec-Ablage in der Datenbank.
 */
class PublicDemoHardeningTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private static function spec(string $title = 'x'): string
    {
        return "openapi: 3.0.3\ninfo: {title: {$title}, version: '1'}\npaths:\n  /a:\n    get:\n      responses:\n        '200': {description: ok}\n";
    }

    private function visitorMode(): void
    {
        config(['contractlens.demo.login_enabled' => true, 'contractlens.demo.mode' => 'visitor']);
    }

    private function demoUser(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['demo_expires_at' => now()->addDay()])->save();

        return $user;
    }

    // ------------------------------------------------------------ Mengenlimits

    public function test_demo_account_cannot_create_more_apis_than_allowed(): void
    {
        config(['contractlens.quota.demo.apis' => 1]);
        $user = $this->demoUser();
        Api::factory()->for($user)->create();

        $this->actingAs($user)->post(route('apis.store'), ['name' => 'Zweite'])
            ->assertSessionHasErrors(['name' => 'Die Obergrenze von 1 APIs je Konto ist erreicht.']);
        $this->assertSame(1, $user->apis()->count());

        // normale Konten haben eine eigene, höhere Grenze
        $normal = User::factory()->create();
        Api::factory()->for($normal)->create();
        $this->actingAs($normal)->post(route('apis.store'), ['name' => 'Zweite'])->assertSessionHasNoErrors();
    }

    public function test_versions_consumers_and_tokens_are_limited(): void
    {
        config(['contractlens.quota.demo' => ['apis' => 5, 'versions' => 1, 'consumers' => 1, 'tokens' => 1]]);
        $user = $this->demoUser();
        $api = Api::factory()->for($user)->create();
        ApiVersion::factory()->for($api)->create();
        $api->consumers()->create(['name' => 'Web-Shop']);
        $token = $api->ciTokens()->create(['name' => 'ci', 'token_hash' => hash('sha256', 'clt_a')]);
        $this->actingAs($user);

        $this->post(route('apis.versions.store', $api), ['label' => 'v9', 'spec_text' => self::spec()])->assertSessionHasErrors('spec');
        $this->post(route('apis.consumers.store', $api), ['name' => 'Zweiter'])->assertSessionHasErrors('name');
        $this->post(route('settings.tokens.store'), ['api_id' => $api->id, 'name' => 'ci'])->assertSessionHasErrors('name');
        $this->post(route('settings.tokens.rotate', $token));

        $this->assertSame([1, 1, 1], [$api->versions()->count(), $api->consumers()->count(), $api->ciTokens()->count()]);
    }

    public function test_every_write_route_is_throttled(): void
    {
        $unthrottled = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']) !== [])
            ->reject(fn ($route) => collect($route->gatherMiddleware())->contains(fn ($m) => is_string($m) && (str_starts_with($m, 'throttle:') || str_contains($m, 'ThrottleRequests'))))
            ->map(fn ($route) => $route->getName() ?? $route->uri())
            ->values()->all();

        // Fortify: nur mit Anmeldung und bestätigtem Passwort erreichbar bzw. Abmelden ohne Aufwand
        $allowed = ['logout', 'two-factor.enable', 'two-factor.confirm', 'two-factor.disable', 'two-factor.regenerate-recovery-codes', 'passkey.destroy',
            'settings'];   // reine Weiterleitung

        $this->assertSame([], array_values(array_diff($unthrottled, $allowed)));
    }

    // ------------------------------------------------------------ Demo-Plätze und Ablauf

    public function test_one_address_gets_a_limited_number_of_demo_accounts_per_day(): void
    {
        $this->visitorMode();
        config(['contractlens.demo.daily_per_ip' => 2]);

        foreach ([303, 303, 429] as $status) {
            $this->post(route('demo.login'))->assertStatus($status);
            $this->post(route('logout'));
        }
        $this->assertSame(2, User::query()->count());

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->post(route('demo.login'))->assertStatus(303);
    }

    public function test_full_demo_evicts_the_oldest_idle_account_but_never_an_active_one(): void
    {
        $this->visitorMode();
        config(['contractlens.demo.max_visitors' => 2]);
        $active = $this->demoUser();
        $active->forceFill(['created_at' => now()->subHours(3)])->save();
        DB::table('sessions')->insert(['id' => 's1', 'user_id' => $active->id, 'payload' => '', 'last_activity' => now()->subMinutes(5)->getTimestamp()]);
        $idle = $this->demoUser();
        $idle->forceFill(['created_at' => now()->subHours(2)])->save();

        $this->post(route('demo.login'))->assertStatus(303)->assertSessionHasNoErrors();

        $this->assertModelExists($active);
        $this->assertModelMissing($idle);
    }

    public function test_new_visit_cleans_up_expired_accounts(): void
    {
        $this->visitorMode();
        $expired = $this->demoUser();
        $expired->forceFill(['demo_expires_at' => now()->subMinute()])->save();

        $this->post(route('demo.login'))->assertStatus(303);

        $this->assertModelMissing($expired);
    }

    public function test_expired_demo_account_is_signed_out_on_the_next_request(): void
    {
        $user = $this->demoUser();
        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->travel(25)->hours();

        $this->get(route('dashboard'))->assertRedirect(route('login'))->assertSessionHas('status');
        $this->assertGuest();
    }

    public function test_ci_tokens_end_with_the_demo_account(): void
    {
        $user = $this->demoUser();
        $api = Api::factory()->for($user)->create();
        $api->ciTokens()->create(['name' => 'ci', 'token_hash' => hash('sha256', 'clt_x')]);
        $user->forceFill(['demo_expires_at' => now()->subMinute()])->save();

        $this->postJson(route('ci.check', $api), [], ['Authorization' => 'Bearer clt_x'])->assertUnauthorized();
    }

    public function test_demo_starts_with_confirmed_usage(): void
    {
        $this->visitorMode();
        $this->post(route('demo.login'));

        $this->assertSame(0, Api::query()->sole()->consumers()->whereNull('usage_confirmed_at')->count());
    }

    // ------------------------------------------------------------ Client-IP

    public function test_spoofed_forwarded_header_does_not_change_the_client_ip(): void
    {
        Route::get('/_ip', fn () => request()->ip());
        config(['trustedproxy.proxies' => '*', 'contractlens.client_ip_header' => 'CF-Connecting-IP']);

        $this->get('/_ip', ['X-Forwarded-For' => '1.1.1.1, 2.2.2.2', 'CF-Connecting-IP' => '198.51.100.7'])->assertContent('198.51.100.7');
        $this->get('/_ip', ['X-Forwarded-For' => '1.1.1.1', 'CF-Connecting-IP' => 'unsinn'])->assertContent('127.0.0.1');
    }

    public function test_without_trusted_proxy_forwarded_headers_are_ignored(): void
    {
        Route::get('/_ip', fn () => request()->ip().' '.request()->getHost());

        $this->get('/_ip', ['X-Forwarded-For' => '1.1.1.1', 'X-Forwarded-Host' => 'evil.test'])->assertDontSee('1.1.1.1')->assertDontSee('evil.test');

        config(['trustedproxy.proxies' => '*']);
        $this->get('/_ip', ['X-Forwarded-For' => '1.1.1.1', 'X-Forwarded-Host' => 'evil.test'])->assertSee('1.1.1.1')->assertDontSee('evil.test');
    }

    // ------------------------------------------------------------ CSP und Sitzung

    public function test_content_security_policy_uses_a_fresh_nonce_without_unsafe_inline_scripts(): void
    {
        $first = $this->get(route('home'))->assertOk();
        $policy = (string) $first->headers->get('Content-Security-Policy');

        $this->assertSame(1, preg_match("/script-src 'self' 'nonce-([^']+)';/", $policy, $match));
        $this->assertStringContainsString("frame-ancestors 'none'", $policy);
        // jedes ausführbare Skript im HTML trägt die Nonce
        preg_match_all('/<script(?![^>]*application\/json)[^>]*>/', (string) $first->getContent(), $scripts);
        $this->assertNotEmpty($scripts[0]);
        foreach ($scripts[0] as $tag) {
            $this->assertStringContainsString('nonce="'.$match[1].'"', $tag);
        }

        $this->assertStringNotContainsString($match[1], (string) $this->get(route('home'))->headers->get('Content-Security-Policy'));
    }

    public function test_appearance_cookie_only_accepts_known_values(): void
    {
        $this->withUnencryptedCookie('appearance', "x');alert(1);('")->get(route('home'))->assertOk()->assertDontSee('alert(1)', false);
    }

    public function test_spec_text_is_not_flashed_into_the_session(): void
    {
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create();

        $this->actingAs($user)->post(route('apis.versions.store', $api), ['label' => 'v1', 'spec_text' => 'geheimer: [Vertrag'])->assertSessionHasErrors('spec');

        $this->assertSame('v1', session()->getOldInput('label'));
        $this->assertNull(session()->getOldInput('spec_text'));
    }

    public function test_password_reset_does_not_reveal_whether_an_account_exists(): void
    {
        User::factory()->create(['email' => 'da@contractlens.test']);

        $known = $this->post(route('password.email'), ['email' => 'da@contractlens.test']);
        $known->assertSessionHasNoErrors();
        $status = session('status');
        $this->flushSession();
        $this->post(route('password.email'), ['email' => 'weg@contractlens.test'])->assertSessionHasNoErrors();

        $this->assertNotNull($status);
        $this->assertSame($status, session('status'));
    }

    // ------------------------------------------------------------ Versionen

    public function test_failed_version_can_be_uploaded_again_with_same_label_and_content(): void
    {
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create();
        $raw = self::spec();
        $failed = ApiVersion::factory()->for($api)->create(['label' => 'v1', 'spec_hash' => hash('sha256', $raw), 'status' => VersionStatus::Failed, 'storage_path' => 'specs/alt.yaml']);
        Storage::disk('local')->put('specs/alt.yaml', $raw);

        $this->actingAs($user)->post(route('apis.versions.store', $api), ['label' => 'v1', 'spec_text' => $raw])->assertSessionHasNoErrors();

        $this->assertModelMissing($failed);
        $this->assertSame(VersionStatus::Parsed, $api->versions()->sole()->status);
        Storage::disk('local')->assertMissing('specs/alt.yaml');
    }

    public function test_finished_analysis_is_never_marked_as_failed_and_the_comparison_is_made_up(): void
    {
        $api = Api::factory()->create();
        $fingerprints = ['format' => 0];
        $base = ApiVersion::factory()->for($api)->create(['label' => 'v1', 'status' => VersionStatus::Parsed, 'fingerprints' => $fingerprints]);
        $target = ApiVersion::factory()->for($api)->create(['label' => 'v2', 'status' => VersionStatus::Parsed, 'fingerprints' => $fingerprints]);

        (new AnalyzeVersionJob($target))->failed(new \RuntimeException('nach der Analyse'));

        $this->assertSame(VersionStatus::Parsed, $target->refresh()->status);
        $this->assertSame(1, Comparison::query()->where(['base_version_id' => $base->id, 'target_version_id' => $target->id])->count());
    }

    public function test_reaper_resolves_stuck_analyses(): void
    {
        $version = ApiVersion::factory()->create(['status' => VersionStatus::Pending]);
        ApiVersion::query()->whereKey($version->id)->update(['updated_at' => now()->subHour()]);

        $this->artisan('contractlens:reap-stale')->assertSuccessful();

        $version->refresh();
        $this->assertSame(VersionStatus::Failed, $version->status);
        $this->assertStringContainsString('nicht abgeschlossen', (string) StoredMessage::render($version->error_message));
    }

    public function test_pages_never_load_the_fingerprint_json(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);
        $this->demoConsumers($api);
        app(ApiTreeService::class)->warm($api->versions()->latest('id')->firstOrFail());
        $comparison = $api->comparisons()->where('status', ComparisonStatus::Done)->firstOrFail();
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            if (preg_match('/^select \* from .api_versions./i', $query->sql) === 1 || str_contains($query->sql, 'fingerprints')) {
                $queries[] = $query->sql;
            }
        });

        $this->actingAs($user);
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('apis.show', $api))->assertOk();
        $this->get(route('apis.comparisons.show', [$api, $comparison]))->assertOk();
        $this->get(route('settings.export'))->assertOk();

        $this->assertSame([], $queries);
    }

    // ------------------------------------------------------------ Ablage in der Datenbank

    public function test_specs_survive_without_a_persistent_disk(): void
    {
        config(['contractlens.spec_store' => 'database']);
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create();
        $raw = trim(self::spec('Größe › ü'));

        $this->actingAs($user)->post(route('apis.versions.store', $api), ['label' => 'v1', 'spec_text' => $raw])->assertSessionHasNoErrors();

        $version = $api->versions()->sole();
        $this->assertSame(VersionStatus::Parsed, $version->status);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame($raw, app(SpecStore::class)->get($version->storage_path));
        $this->assertSame($raw, app(AccountExportService::class)->export($user)['apis'][0]['versions'][0]['spec_raw']);

        app(AccountDeletionService::class)->delete($user);
        $this->assertSame(0, DB::table('spec_files')->count());
    }
}
