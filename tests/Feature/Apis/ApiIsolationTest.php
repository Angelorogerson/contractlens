<?php

namespace Tests\Feature\Apis;

use App\Models\Api;
use App\Models\Comparison;
use App\Models\Consumer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * OWASP A01: Jede Route unter /apis/{api} ist nur für den Besitzer erreichbar (A-018, A-055).
 * Fehlt eine neue Route im Datenprovider, fällt das beim Review des Providers auf.
 */
class ApiIsolationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function apiRoutes(): iterable
    {
        yield 'show' => ['get', 'apis.show'];
        yield 'versions.create' => ['get', 'apis.versions.create'];
        yield 'versions.store' => ['post', 'apis.versions.store'];
        yield 'comparisons.show' => ['get', 'apis.comparisons.show'];
        yield 'comparisons.impact' => ['get', 'apis.comparisons.impact'];
        yield 'comparisons.changelog' => ['get', 'apis.comparisons.changelog'];
        yield 'consumers.store' => ['post', 'apis.consumers.store'];
        yield 'consumers.edit' => ['get', 'apis.consumers.edit'];
        yield 'consumers.update' => ['put', 'apis.consumers.update'];
        yield 'consumers.destroy' => ['delete', 'apis.consumers.destroy'];
        yield 'tree' => ['get', 'apis.tree'];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function childRoutes(): iterable
    {
        yield 'comparisons.show' => ['get', 'apis.comparisons.show'];
        yield 'comparisons.impact' => ['get', 'apis.comparisons.impact'];
        yield 'comparisons.changelog' => ['get', 'apis.comparisons.changelog'];
        yield 'consumers.edit' => ['get', 'apis.consumers.edit'];
        yield 'consumers.update' => ['put', 'apis.consumers.update'];
        yield 'consumers.destroy' => ['delete', 'apis.consumers.destroy'];
    }

    /**
     * @return array{Api, Comparison, Consumer}
     */
    private function apiWithChildren(?User $owner = null): array
    {
        $api = Api::factory()->for($owner ?? User::factory()->create())->create();
        $comparison = Comparison::factory()->create(['api_id' => $api->id]);
        $consumer = Consumer::factory()->create(['api_id' => $api->id]);

        return [$api, $comparison, $consumer];
    }

    /**
     * @return array<string, mixed>
     */
    private function params(string $route, Api $api, Comparison $comparison, Consumer $consumer): array
    {
        $params = ['api' => $api->slug];

        if (str_starts_with($route, 'apis.comparisons.')) {
            $params['comparison'] = $comparison->id;
        }

        if (in_array($route, ['apis.consumers.edit', 'apis.consumers.update', 'apis.consumers.destroy'], true)) {
            $params['consumer'] = $consumer->id;
        }

        return $params;
    }

    #[DataProvider('apiRoutes')]
    public function test_guest_is_redirected_to_login(string $method, string $route): void
    {
        [$api, $comparison, $consumer] = $this->apiWithChildren();

        $this->{$method}(route($route, $this->params($route, $api, $comparison, $consumer)))
            ->assertRedirect(route('login'));
    }

    public function test_guest_is_redirected_on_create_routes(): void
    {
        $this->get(route('apis.create'))->assertRedirect(route('login'));
        $this->post(route('apis.store'))->assertRedirect(route('login'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_token_routes_are_isolated(): void
    {
        [$api] = $this->apiWithChildren();
        $token = $api->ciTokens()->create(['name' => 'CI', 'token_hash' => hash('sha256', 'iso')]);

        $this->get(route('settings.tokens'))->assertRedirect(route('login'));
        $this->post(route('settings.tokens.store'))->assertRedirect(route('login'));
        $this->delete(route('settings.tokens.destroy', $token))->assertRedirect(route('login'));

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->delete(route('settings.tokens.destroy', $token))->assertNotFound();
        $this->actingAs($stranger)->post(route('settings.tokens.store'), ['api_id' => $api->id, 'name' => 'X'])
            ->assertSessionHasErrors('api_id');
    }

    #[DataProvider('apiRoutes')]
    public function test_foreign_api_routes_return_404(string $method, string $route): void
    {
        [$api, $comparison, $consumer] = $this->apiWithChildren();

        $this->actingAs(User::factory()->create())
            ->{$method}(route($route, $this->params($route, $api, $comparison, $consumer)))
            ->assertNotFound();
    }

    #[DataProvider('childRoutes')]
    public function test_child_of_foreign_api_under_own_api_returns_404(string $method, string $route): void
    {
        $me = User::factory()->create();
        [$ownApi] = $this->apiWithChildren($me);
        [, $foreignComparison, $foreignConsumer] = $this->apiWithChildren();

        $this->actingAs($me)
            ->{$method}(route($route, $this->params($route, $ownApi, $foreignComparison, $foreignConsumer)))
            ->assertNotFound();
    }
}
