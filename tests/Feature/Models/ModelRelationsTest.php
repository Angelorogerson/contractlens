<?php

namespace Tests\Feature\Models;

use App\Domain\Spec\Model\Fingerprints;
use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\Change;
use App\Models\Comparison;
use App\Models\Consumer;
use App\Models\ConsumerUsage;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ModelRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_slug_is_generated_and_unique(): void
    {
        $a = Api::factory()->create(['name' => 'Order Service']);
        $b = Api::factory()->create(['name' => 'Order Service']);

        $this->assertMatchesRegularExpression('/^[a-z0-9-]+-[a-z0-9]{6}$/', $a->slug);
        $this->assertStringStartsWith('order-service-', $a->slug);
        $this->assertNotSame($a->slug, $b->slug);
        $this->assertSame('slug', $a->getRouteKeyName());
    }

    public function test_unique_spec_hash_per_api(): void
    {
        $version = ApiVersion::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);
        ApiVersion::factory()->create(['api_id' => $version->api_id, 'spec_hash' => $version->spec_hash]);
    }

    public function test_cascade_on_user_delete(): void
    {
        $comparison = Comparison::factory()->create();
        Change::factory()->create(['comparison_id' => $comparison->id]);
        $consumer = Consumer::factory()->create(['api_id' => $comparison->api_id]);
        ConsumerUsage::factory()->create(['consumer_id' => $consumer->id]);

        $comparison->api->user->delete();

        foreach (['apis', 'api_versions', 'comparisons', 'changes', 'consumers', 'consumer_usages'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), $table);
        }
    }

    public function test_fingerprints_hidden_in_array(): void
    {
        $version = ApiVersion::factory()->create(['fingerprints' => ['format' => Fingerprints::FORMAT, 'openapi' => '3.0.3', 'entries' => []]]);

        $this->assertArrayNotHasKey('fingerprints', $version->toArray());
        $this->assertSame(0, $version->fingerprintsObject()->count());
    }

    public function test_relations(): void
    {
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create();
        $comparison = Comparison::factory()->create(['api_id' => $api->id]);

        $this->assertTrue($user->apis->first()?->is($api));
        $this->assertSame($api->id, $comparison->base->api_id);
        $this->assertSame($api->id, $comparison->target->api_id);
        $this->assertTrue($api->latestComparison?->is($comparison));
        $this->assertSame($comparison->target_version_id, $api->latestVersion?->id);
    }
}
