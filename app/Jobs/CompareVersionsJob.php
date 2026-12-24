<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ComparisonStatus;
use App\Exceptions\FingerprintsUnavailableException;
use App\Models\Comparison;
use App\Services\ComparisonService;
use App\Services\ComparisonVerdictService;
use App\Services\SpecLog;
use App\Support\StoredMessage;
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
        // Atomar beanspruchen: Läuft derselbe Job doppelt (z. B. nach retry_after), gewinnt nur einer.
        $claimed = Comparison::query()
            ->whereKey($this->comparison->id)
            ->where('status', ComparisonStatus::Pending)
            ->update(['status' => ComparisonStatus::Running]);

        if ($claimed === 0) {
            return;
        }

        $comparison = $this->comparison->refresh();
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

        // Ein bereits abgeschlossenes Ergebnis nie nachträglich als fehlgeschlagen markieren.
        if (! in_array($comparison->status, [ComparisonStatus::Pending, ComparisonStatus::Running], true)) {
            return;
        }

        // Veraltete Fingerprints ohne lesbare Rohdatei: konkret sagen, welche Version neu hochzuladen ist.
        $unavailable = $exception instanceof FingerprintsUnavailableException ? $exception : null;

        $comparison->update([
            'status' => ComparisonStatus::Failed,
            'error_message' => StoredMessage::encode([$unavailable === null
                ? ['key' => 'contractlens.comparison.unexpected']
                : ['key' => $unavailable->messageKey(), 'params' => ['label' => $unavailable->label]]]),
        ]);

        SpecLog::event('comparison.failed', [
            'api_id' => $comparison->api_id,
            'comparison_id' => $comparison->id,
            'error_key' => $unavailable?->messageKey() ?? 'contractlens.comparison.unexpected',
            'outcome' => 'failed',
        ]);
    }
}
