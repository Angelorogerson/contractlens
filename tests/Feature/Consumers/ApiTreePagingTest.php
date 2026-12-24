<?php

namespace Tests\Feature\Consumers;

use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Parsing\SpecFormat;
use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\User;
use App\Services\ApiTreeService;
use App\Services\SpecUploadService;
use App\Services\UploadedSpec;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\LargeSpecGenerator;
use Tests\TestCase;

/**
 * OP-5: seitenweise Wurzeln/Kinder, vorbereiteter Suchindex und Cache des Baum-Index je Version.
 */
class ApiTreePagingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Api $api;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['contractlens.tree.page_size' => 2]);
        $this->user = User::factory()->create();
        $this->api = Api::factory()->for($this->user)->create(['name' => 'Paging']);
    }

    private function upload(int $operations, string $label = 'v1'): ApiVersion
    {
        $raw = LargeSpecGenerator::yaml($operations);

        return app(SpecUploadService::class)->store($this->api, new UploadedSpec($raw, SpecFormat::Yaml, hash('sha256', $raw.$label)), $label)->refresh();
    }

    public function test_roots_are_paged_with_next_and_has_more(): void
    {
        $this->upload(5);
        $this->actingAs($this->user);

        $this->getJson(route('apis.tree', $this->api))
            ->assertOk()
            ->assertJsonPath('nodes.*.location', ['GET /res0001/{}', 'DELETE /res0001/{}'])
            ->assertJsonPath('next', 2)
            ->assertJsonPath('has_more', true)
            ->assertJsonPath('total', 5)
            ->assertJsonPath('truncated', false);

        $this->getJson(route('apis.tree', ['api' => $this->api, 'offset' => 2]))
            ->assertJsonPath('nodes.*.location', ['GET /res0002/{}', 'DELETE /res0002/{}'])
            ->assertJsonPath('next', 4);

        // letzte Seite
        $this->getJson(route('apis.tree', ['api' => $this->api, 'offset' => 4]))
            ->assertJsonPath('nodes.*.location', ['GET /res0003/{}'])
            ->assertJsonPath('next', null)
            ->assertJsonPath('has_more', false);

        // hinter dem Ende: leer, aber gültig
        $this->getJson(route('apis.tree', ['api' => $this->api, 'offset' => 50]))
            ->assertOk()
            ->assertJsonPath('nodes', [])
            ->assertJsonPath('has_more', false)
            ->assertJsonPath('total', 5);

        // eigenes limit
        $this->getJson(route('apis.tree', ['api' => $this->api, 'offset' => 1, 'limit' => 3]))
            ->assertJsonPath('nodes.*.location', ['DELETE /res0001/{}', 'GET /res0002/{}', 'DELETE /res0002/{}'])
            ->assertJsonPath('next', 4);
    }

    public function test_exact_page_boundary(): void
    {
        $this->upload(4);

        $this->actingAs($this->user)->getJson(route('apis.tree', ['api' => $this->api, 'offset' => 2]))
            ->assertJsonCount(2, 'nodes')
            ->assertJsonPath('next', null)
            ->assertJsonPath('has_more', false);
    }

    public function test_children_are_paged(): void
    {
        $this->upload(1);
        $parent = 'GET /res0001/{} › response.200';
        $this->actingAs($this->user);

        $this->getJson(route('apis.tree', ['api' => $this->api, 'parent' => $parent]))
            ->assertJsonPath('nodes.*.label', ['id', 'items'])
            ->assertJsonPath('has_more', false)
            ->assertJsonPath('total', 2);

        $this->getJson(route('apis.tree', ['api' => $this->api, 'parent' => $parent.'.items[]', 'limit' => 1]))
            ->assertJsonPath('nodes.*.label', ['price'])
            ->assertJsonPath('nodes.0.path', ['GET /res0001/{id}', 'Responses', '200', 'items', '[] Elemente'])
            ->assertJsonPath('next', 1)
            ->assertJsonPath('has_more', true);

        $this->getJson(route('apis.tree', ['api' => $this->api, 'parent' => 'GET /gibt-es-nicht']))
            ->assertOk()
            ->assertJsonPath('nodes', [])
            ->assertJsonPath('total', 0)
            ->assertJsonPath('has_more', false);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidPaging(): iterable
    {
        yield 'limit 0' => [['limit' => 0]];
        yield 'limit zu groß' => [['limit' => 501]];
        yield 'offset negativ' => [['offset' => -1]];
        yield 'offset kein int' => [['offset' => 'abc']];
    }

    /**
     * @param  array<string, mixed>  $query
     */
    #[DataProvider('invalidPaging')]
    public function test_invalid_paging_is_rejected(array $query): void
    {
        $this->upload(1);

        $this->actingAs($this->user)->getJson(route('apis.tree', ['api' => $this->api, ...$query]))->assertStatus(422);
    }

    public function test_empty_tree_without_parsed_version(): void
    {
        $this->actingAs($this->user)->getJson(route('apis.tree', ['api' => $this->api, 'offset' => 2]))
            ->assertOk()
            ->assertExactJson(['version' => null, 'nodes' => []]);
    }

    public function test_edit_page_gets_only_the_first_root_page(): void
    {
        $this->upload(5);
        $consumer = $this->api->consumers()->create(['name' => 'Web-Shop']);
        $consumer->usages()->create(['location_prefix' => 'GET /res0003/{}']);
        $consumer->usages()->create(['location_prefix' => 'GET /weg']);

        $this->actingAs($this->user)->get(route('apis.consumers.edit', [$this->api, $consumer]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('roots', 2)
                ->where('roots.0.location', 'GET /res0001/{}')
                // verwaiste Präfixe werden weiter gegen alle Wurzeln geprüft, nicht nur gegen die erste Seite
                ->where('orphanedPrefixes', ['GET /weg']));
    }

    public function test_search_uses_lowercase_index_on_location_and_label(): void
    {
        $this->upload(3);
        $this->actingAs($this->user);

        $this->getJson(route('apis.tree', ['api' => $this->api, 'q' => 'RES0002/{} › RESPONSE.200.ITEMS[].PRICE']))
            ->assertJsonPath('nodes.*.location', ['GET /res0002/{} › response.200.items[].price']);

        // Anzeige-Label (Pfad mit Parametername) wird ebenfalls durchsucht, Gruppen nicht
        $this->getJson(route('apis.tree', ['api' => $this->api, 'q' => '{ID}']))
            ->assertJsonPath('nodes.0.label', 'GET /res0001/{id}');
        $this->getJson(route('apis.tree', ['api' => $this->api, 'q' => 'Responses']))
            ->assertJsonPath('nodes', []);
    }

    public function test_index_is_cached_per_version_and_reused(): void
    {
        $version = $this->upload(2);
        $this->actingAs($this->user)->getJson(route('apis.tree', $this->api))->assertJsonPath('total', 2);
        $this->assertTrue(Cache::store('array')->has(ApiTreeService::cacheKey($version).':tree'));
        $this->assertTrue(Cache::store('array')->has(ApiTreeService::cacheKey($version).':search'));

        // Ohne Cache wäre das kaputte JSON nicht lesbar: der zweite Request liest nur den Index
        DB::table('api_versions')->where('id', $version->id)->update(['fingerprints' => '{"format": 0}']);

        $this->getJson(route('apis.tree', ['api' => $this->api, 'q' => 'price']))->assertOk()->assertJsonCount(2, 'nodes');
        $this->getJson(route('apis.tree', ['api' => $this->api, 'parent' => 'GET /res0001/{}']))->assertOk()->assertJsonCount(2, 'nodes');
    }

    public function test_new_version_gets_its_own_index(): void
    {
        $this->upload(2);
        $this->actingAs($this->user)->getJson(route('apis.tree', $this->api))->assertJsonPath('total', 2);

        $v2 = $this->upload(3, 'v2');

        $this->getJson(route('apis.tree', $this->api))
            ->assertJsonPath('version.id', $v2->id)
            ->assertJsonPath('total', 3);
    }

    public function test_cache_key_follows_format_revision_and_renormalized_fingerprints(): void
    {
        $version = $this->upload(2);
        $key = ApiTreeService::cacheKey($version);

        $this->assertStringContainsString('f'.Fingerprints::FORMAT.':', $key);
        $this->assertStringContainsString('r'.ApiTreeService::INDEX_REVISION.':', $key);
        $this->assertStringContainsString('v'.$version->id.':', $key);

        $this->actingAs($this->user)->getJson(route('apis.tree', $this->api))->assertJsonPath('total', 2);

        // Neu normalisierte Fingerprints (anderes updated_at) → neuer Schlüssel, neuer Index
        $this->travel(5)->seconds();
        $data = $version->fingerprints ?? [];
        unset($data['entries']['DELETE /res0001/{}']);
        $version->update(['fingerprints' => $data]);

        $this->assertNotSame($key, ApiTreeService::cacheKey($version->refresh()));
        $this->getJson(route('apis.tree', $this->api))
            ->assertJsonPath('total', 1)
            ->assertJsonPath('nodes.*.location', ['GET /res0001/{}']);
    }

    public function test_stranger_gets_404_for_every_paging_variant(): void
    {
        $this->upload(3);
        $stranger = User::factory()->create();

        foreach ([[], ['offset' => 2], ['parent' => 'GET /res0001/{}', 'limit' => 1], ['q' => 'price']] as $query) {
            $this->actingAs($stranger)->getJson(route('apis.tree', ['api' => $this->api, ...$query]))->assertNotFound();
        }
    }

    public function test_rate_limit_is_unchanged(): void
    {
        $route = Route::getRoutes()->getByName('apis.tree');

        $this->assertNotNull($route);
        $this->assertContains('throttle:120,1,tree', $route->gatherMiddleware());
    }
}
