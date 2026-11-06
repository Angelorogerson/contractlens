<?php

namespace App\Console\Commands;

use App\Enums\ComparisonStatus;
use App\Models\Comparison;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * F2: Vergleiche, die nach einem Worker-Abbruch in `pending`/`running` hängen, auf `failed` setzen,
 * damit die Oberfläche einen Fehler mit „Erneut starten“ zeigt statt endlos zu warten.
 * Die Schwelle liegt weit über retry_after (180 s), damit kein laufender Job betroffen ist.
 */
#[Signature('contractlens:reap-stale {--minutes=15 : Mindestalter in Minuten}')]
#[Description('Setzt hängende Vergleiche auf „fehlgeschlagen“')]
class ReapStaleComparisons extends Command
{
    public function handle(): int
    {
        $minutes = max(5, (int) $this->option('minutes'));

        $count = Comparison::query()
            ->whereIn('status', [ComparisonStatus::Pending, ComparisonStatus::Running])
            ->where('updated_at', '<', now()->subMinutes($minutes))
            ->update([
                'status' => ComparisonStatus::Failed,
                'error_message' => __('contractlens.comparison.stale'),
            ]);

        $this->info("{$count} hängende Vergleiche als fehlgeschlagen markiert.");

        return self::SUCCESS;
    }
}
