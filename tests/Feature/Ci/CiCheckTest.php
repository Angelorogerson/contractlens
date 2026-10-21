<?php

namespace Tests\Feature\Ci;

use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\CiToken;
use App\Models\Comparison;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

class CiCheckTest extends TestCase
{
    use CreatesDemoData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    /**
     * @return array{Api, string, CiToken}
     */
    private function apiWithToken(bool $withBase = true): array
    {
        $api = $this->demoApi();

        if ($withBase) {
            $this->uploadDemoVersion($api, 1);
            $this->demoConsumers($api);
        }

        $plain = 'clt_'.Str::random(40);
        $token = $api->ciTokens()->create(['name' => 'CI', 'token_hash' => hash('sha256', $plain)]);

        return [$api, $plain, $token];
    }

    /**
     * @return TestResponse<Response>
     */
    private function check(Api $api, ?string $token, ?UploadedFile $file = null): TestResponse
    {
        $headers = ['Accept' => 'application/json'];

        if ($token !== null) {
            $headers['Authorization'] = 'Bearer '.$token;
        }

        $file ??= UploadedFile::fake()->createWithContent('openapi.yaml', (string) file_get_contents(database_path('seeders/demo/order-service-v2.yaml')));

        return $this->withHeaders($headers)->post(route('ci.check', $api->slug), ['spec' => $file]);
    }

    public function test_valid_token_returns_verdict_json(): void
    {
        [$api, $plain] = $this->apiWithToken();

        $response = $this->check($api, $plain)->assertOk()
            ->assertJsonPath('verdict', 'block')
            ->assertJsonPath('api.slug', $api->slug)
            ->assertJsonPath('api.name', 'Order Service')
            ->assertJsonPath('base_version.label', 'v1');

        $json = $response->json();
        $this->assertIsString($json['base_version']['openapi_version']);

        foreach (['breaking', 'potential', 'compatible', 'breaking_affecting'] as $key) {
            $this->assertIsInt($json['counts'][$key]);
        }

        $this->assertGreaterThan(0, $json['counts']['breaking_affecting']);
        $this->assertNotEmpty($json['changes']);

        foreach ($json['changes'] as $change) {
            $this->assertMatchesRegularExpression('/^R(0[1-9]|1[0-2])$/', $change['code']);
            $this->assertContains($change['severity'], ['breaking', 'potential', 'compatible']);
            $this->assertIsString($change['rule']);
            $this->assertIsString($change['location']);
            $this->assertIsString($change['display_location']);
            $this->assertArrayHasKey('before', $change);
            $this->assertArrayHasKey('after', $change);
            $this->assertIsArray($change['affected_consumers']);
            $this->assertContainsOnly('string', $change['affected_consumers']);
        }

        $this->assertNotEmpty($json['affected_consumers']);

        foreach ($json['affected_consumers'] as $consumer) {
            $this->assertIsString($consumer['name']);
            $this->assertIsInt($consumer['breaking']);
            $this->assertIsInt($consumer['potential']);
        }
    }

    public function test_missing_token_is_401(): void
    {
        [$api] = $this->apiWithToken();

        $this->check($api, null)->assertUnauthorized()->assertJsonPath('error.code', 'invalid_token');
    }

    public function test_unknown_token_is_401(): void
    {
        [$api] = $this->apiWithToken();

        $this->check($api, 'clt_'.Str::random(40))->assertUnauthorized()->assertJsonPath('error.code', 'invalid_token');
    }

    public function test_revoked_token_is_401(): void
    {
        [$api, $plain, $token] = $this->apiWithToken();
        $token->update(['revoked_at' => now()]);

        $this->check($api, $plain)->assertUnauthorized()->assertJsonPath('error.code', 'invalid_token');
    }

    public function test_token_of_other_api_is_401(): void
    {
        [, $plain] = $this->apiWithToken();
        [$other] = $this->apiWithToken();

        $this->check($other, $plain)->assertUnauthorized()->assertJsonPath('error.code', 'invalid_token');
    }

    public function test_unknown_slug_is_404_json(): void
    {
        $this->withHeaders(['Accept' => 'application/json'])->post('/api/ci/gibt-es-nicht/check')
            ->assertNotFound()->assertJsonPath('error.code', 'not_found');
    }

    public function test_no_base_version_is_409(): void
    {
        [$api, $plain] = $this->apiWithToken(withBase: false);

        $this->check($api, $plain)->assertStatus(409)->assertJsonPath('error.code', 'no_base_version');
    }

    public function test_invalid_spec_is_422_with_issues(): void
    {
        [$api, $plain] = $this->apiWithToken();
        $broken = UploadedFile::fake()->createWithContent('openapi.yaml', "openapi: 3.0.3\ninfo:\n  title: [kaputt\n");

        $response = $this->check($api, $plain, $broken)->assertUnprocessable()->assertJsonPath('error.code', 'invalid_spec');
        $this->assertIsInt($response->json('issues.0.line'));
        $this->assertIsString($response->json('issues.0.message'));
    }

    public function test_wrong_extension_is_422_with_issues(): void
    {
        [$api, $plain] = $this->apiWithToken();

        $this->check($api, $plain, UploadedFile::fake()->createWithContent('openapi.txt', 'x'))
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'invalid_spec')
            ->assertJsonPath('issues.0.path', 'spec');
    }

    public function test_31st_request_is_429(): void
    {
        [$api, $plain] = $this->apiWithToken(withBase: false);

        for ($i = 0; $i < 30; $i++) {
            $this->check($api, $plain)->assertStatus(409);
        }

        $this->check($api, $plain)->assertTooManyRequests()->assertJsonPath('error.code', 'rate_limited');
    }

    public function test_nothing_is_persisted(): void
    {
        [$api, $plain] = $this->apiWithToken();
        $versions = ApiVersion::query()->count();
        $comparisons = Comparison::query()->count();

        $this->check($api, $plain)->assertOk();

        $this->assertSame($versions, ApiVersion::query()->count());
        $this->assertSame($comparisons, Comparison::query()->count());
    }

    public function test_no_session_cookie(): void
    {
        [$api, $plain] = $this->apiWithToken();

        $cookies = $this->check($api, $plain)->assertOk()->headers->getCookies();

        $this->assertSame([], array_filter($cookies, fn ($c): bool => $c->getName() === config('session.cookie') || $c->getName() === 'XSRF-TOKEN'));
    }

    public function test_last_used_at_is_updated(): void
    {
        [$api, $plain, $token] = $this->apiWithToken();
        $updatedAt = $token->updated_at;
        $this->travel(5)->minutes();

        $this->check($api, $plain)->assertOk();

        $token->refresh();
        $this->assertNotNull($token->last_used_at);
        $this->assertEquals($updatedAt, $token->updated_at);
    }
}
