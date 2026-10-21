<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ComparisonStatus;
use App\Models\Comparison;
use App\Services\ComparisonService;
use App\Services\ComparisonVerdictService;
use App\Services\SpecLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Throwable;

/**
 * Asynchroner Vergleich zweier Versionen (6.3.3).
 */
#[Tries(1)]
#[Timeout(120)]
class CompareVersionsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public Comparison $comparison) {}

    public function handle(ComparisonService $comparisons, ComparisonVerdictService $verdicts): void
    {
        $comparison = $this->comparison->refresh();

        if ($comparison->status !== ComparisonStatus::Pending) {
            return;
        }

        $comparison->update(['status' => ComparisonStatus::Running]);
        $start = hrtime(true);

        $changes = $comparisons->run($comparison);
        $result = $verdicts->refresh($comparison);

        $comparison->update(['status' => ComparisonStatus::Done, 'error_message' => null]);

        SpecLog::event('comparison.done', [
            'api_id' => $comparison->api_id,
            'comparison_id' => $comparison->id,
            'duration_ms' => (int) round((hrtime(true) - $start) / 1e6),
            'change_count' => count($changes),
            'breaking_count' => $result->breakingOpen,
            'potential_count' => $result->potentialOpen,
            'verdict' => $result->verdict->value,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $comparison = $this->comparison->refresh();
        $comparison->update([
            'status' => ComparisonStatus::Failed,
            'error_message' => __('contractlens.comparison.unexpected'),
        ]);

        SpecLog::event('comparison.failed', [
            'api_id' => $comparison->api_id,
            'comparison_id' => $comparison->id,
            'error_key' => 'contractlens.comparison.unexpected',
            'outcome' => 'failed',
        ]);
    }
}
