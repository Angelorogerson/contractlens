<?php

namespace App\Console\Commands;

use App\Enums\ComparisonStatus;
use App\Enums\VersionStatus;
use App\Models\ApiVersion;
use App\Models\Comparison;
use App\Support\StoredMessage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * F2: Analysen und Vergleiche, die nach einem Worker-Abbruch in `pending`/`running` hängen, auf `failed` setzen,
 * damit die Oberfläche einen Fehler mit „Erneut starten“ zeigt statt endlos zu warten.
 * Die Schwelle liegt weit über retry_after (180 s), damit kein laufender Job betroffen ist.
 */
#[Signature('contractlens:reap-stale {--minutes=15 : Mindestalter in Minuten}')]
#[Description('Setzt hängende Analysen und Vergleiche auf „fehlgeschlagen“')]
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
                'error_message' => StoredMessage::encode([['key' => 'contractlens.comparison.stale']]),
            ]);

        // Fehlgeschlagene Versionen lassen sich durch erneutes Hochladen ersetzen
        $versions = ApiVersion::query()
            ->where('status', VersionStatus::Pending)
            ->where('updated_at', '<', now()->subMinutes($minutes))
            ->update([
                'status' => VersionStatus::Failed,
                'error_message' => StoredMessage::encode([['key' => 'spec.analysis.stale']]),
            ]);

        $this->info("{$count} hängende Vergleiche als fehlgeschlagen markiert.");
        $this->info("{$versions} hängende Analysen als fehlgeschlagen markiert.");

        return self::SUCCESS;
    }
}
