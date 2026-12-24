<?php

namespace Tests\Feature\Comparisons;

use App\Domain\Spec\Verdict\Verdict;
use App\Enums\ComparisonStatus;
use App\Jobs\CompareVersionsJob;
use App\Models\Comparison;
use App\Support\StoredMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

class CompareVersionsJobTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_demo_versions_produce_expected_changes_and_block_verdict(): void
    {
        $api = $this->demoApi();
        $this->demoConsumers($api);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);

        $comparison = Comparison::query()->sole();
        $this->assertSame(ComparisonStatus::Done, $comparison->status);
        $this->assertSame(Verdict::Block, $comparison->verdict);
        $this->assertSame(3, $comparison->breaking_count);
        $this->assertSame(2, $comparison->potential_count);
        $this->assertSame(
            ['R03', 'R08', 'R07', 'R11', 'R12', 'R05'],
            $comparison->changes()->orderBy('id')->pluck('code')->all(),
        );
        $this->assertSame(
            'GET /orders/{id} › response.200.items[].price',
            $comparison->changes()->where('code', 'R08')->value('display_location'),
        );
    }

    public function test_unexpected_error_marks_failed(): void
    {
        $api = $this->demoApi();
        $this->uploadDemoVersion($api, 1);
        $v2 = $this->uploadDemoVersion($api, 2);
        $comparison = Comparison::query()->sole();

        // kaputtes Speicherformat der Basis → unerwarteter Fehler im Job
        $comparison->base->forceFill(['fingerprints' => ['format' => 99]])->save();
        $comparison->update(['status' => ComparisonStatus::Pending]);

        try {
            CompareVersionsJob::dispatchSync($comparison);
        } catch (\UnexpectedValueException) {
            // sync: Ausnahme wird weitergereicht, failed() hat den Status gesetzt
        }

        $comparison->refresh();
        $this->assertSame(ComparisonStatus::Failed, $comparison->status);
        $this->assertSame('Der Vergleich ist unerwartet fehlgeschlagen. Starte ihn erneut oder lade die Version noch einmal hoch.', StoredMessage::render($comparison->error_message));
        $this->assertSame($v2->id, $comparison->target_version_id);
    }

    public function test_rerun_replaces_changes(): void
    {
        $api = $this->demoApi();
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);
        $comparison = Comparison::query()->sole();
        $this->assertSame(6, $comparison->changes()->count());

        $comparison->update(['status' => ComparisonStatus::Pending]);
        CompareVersionsJob::dispatchSync($comparison);

        $this->assertSame(6, $comparison->changes()->count());
        $this->assertSame(ComparisonStatus::Done, $comparison->refresh()->status);
    }

    public function test_without_consumers_the_demo_blocks(): void
    {
        $api = $this->demoApi();
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);

        // E-30: ohne Consumer gibt es keine Entlastung
        $this->assertSame(Verdict::Block, Comparison::query()->sole()->verdict);
    }
}
