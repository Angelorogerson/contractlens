<?php

namespace Tests\Feature\Demo;

use App\Domain\Spec\Verdict\Verdict;
use App\Enums\VersionStatus;
use App\Models\Api;
use App\Models\Comparison;
use App\Models\Consumer;
use App\Models\User;
use App\Services\ComparisonVerdictService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_demo_with_block_verdict(): void
    {
        Storage::fake('local');

        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);   // idempotent

        $user = User::query()->sole();
        $this->assertSame('demo@contractlens.test', $user->email);
        $this->assertSame('Demo', $user->name);

        $api = Api::query()->sole();
        $this->assertSame('Order Service', $api->name);
        $this->assertSame('Bestellungen und Positionen', $api->description);
        $this->assertSame(['v1', 'v2'], $api->versions()->orderBy('id')->pluck('label')->all());
        $this->assertSame([VersionStatus::Parsed, VersionStatus::Parsed], $api->versions()->get()->pluck('status')->all());
        $this->assertCount(2, Storage::disk('local')->allFiles('specs'), 'alte Dateien entfernt');

        $comparison = Comparison::query()->sole();
        $this->assertSame(Verdict::Block, $comparison->verdict);
        $this->assertSame(3, $comparison->breaking_count);
        $this->assertSame(2, $comparison->potential_count);
        $this->assertSame(6, $comparison->changes()->count());

        $mobile = Consumer::query()->where('name', 'Mobile-App')->sole();
        $this->assertSame('Team Mobile', $mobile->contact_note);
        ['matrix' => $matrix, 'changes' => $changes] = app(ComparisonVerdictService::class)->impactFor($comparison);
        $codes = array_map(fn (int $i): string => $changes[$i]->code, $matrix->changesFor($mobile->id));
        $this->assertSame(['R03', 'R08'], $codes);
    }

    public function test_fixture_copies_are_identical(): void
    {
        foreach ([1 => 'old', 2 => 'new'] as $number => $name) {
            $this->assertSame(
                hash_file('sha256', database_path("seeders/demo/order-service-v{$number}.yaml")),
                hash_file('sha256', base_path("tests/Fixtures/specs/_engine/demo_order_service/{$name}.yaml")),
            );
        }
    }
}
