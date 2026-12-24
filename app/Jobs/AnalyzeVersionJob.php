<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Spec\Parsing\SpecFormat;
use App\Domain\Spec\SpecException;
use App\Enums\ComparisonStatus;
use App\Enums\VersionStatus;
use App\Models\ApiVersion;
use App\Models\Comparison;
use App\Services\ApiTreeService;
use App\Services\SpecAnalysisService;
use App\Services\SpecLog;
use App\Services\SpecStore;
use App\Support\StoredMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Throwable;

/**
 * Asynchrone Analyse einer hochgeladenen Version (6.3.2). Kein Retry (7.3): bei einem Fehler wird neu hochgeladen.
 */
#[Tries(1)]
#[Timeout(120)]
class AnalyzeVersionJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public ApiVersion $version) {}

    public function handle(SpecAnalysisService $analysis, SpecStore $files): void
    {
        $version = $this->version->refresh();

        if ($version->status !== VersionStatus::Pending) {
            return;   // idempotent
        }

        $start = hrtime(true);
        $raw = $files->get($version->storage_path);

        if ($raw === null) {
            throw new \RuntimeException('spec.analysis.file_missing');
        }

        $format = str_ends_with($version->storage_path, '.json') ? SpecFormat::Json : SpecFormat::Yaml;

        try {
            $result = $analysis->analyze($raw, $format);
        } catch (SpecException $e) {
            $version->update([
                'status' => VersionStatus::Failed,
                'error_message' => SpecAnalysisService::storedMessage($e),
            ]);
            SpecLog::event('version.failed', [
                'api_id' => $version->api_id,
                'version_id' => $version->id,
                'error_key' => $e->getMessageKey(),
                'outcome' => 'failed',
            ]);

            // E-47: sichtbar in der UI und in failed_jobs
            $this->fail($e);

            return;
        }

        $version->update([
            'status' => VersionStatus::Parsed,
            'openapi_version' => $result->openapiVersion,
            'fingerprints' => $result->fingerprints->toArray(),
            'operation_count' => $result->operationCount,
        ]);

        SpecLog::event('version.parsed', [
            'api_id' => $version->api_id,
            'version_id' => $version->id,
            'duration_ms' => (int) round((hrtime(true) - $start) / 1e6),
            'operation_count' => $result->operationCount,
            'fingerprint_count' => $result->fingerprints->count(),
            'outcome' => 'ok',
        ]);

        // OP-5: Baum-Index gleich vorwärmen, damit schon der erste Aufruf von consumers.edit schnell ist
        rescue(fn () => app(ApiTreeService::class)->warm($version));

        $this->compareWithNeighbours($version);
    }

    private function compareWithNeighbours(ApiVersion $version): void
    {
        // E-48: Basis ist die neueste vorherige geparste Version derselben API
        $base = ApiVersion::query()
            ->where('api_id', $version->api_id)
            ->where('status', VersionStatus::Parsed)
            ->where('id', '<', $version->id)
            ->orderByDesc('id')
            ->first();

        if ($base !== null) {
            $this->compare($base, $version);
        }

        // Wurde eine neuere Version vor dieser fertig (z. B. zwei Uploads kurz nacheinander), fehlt ihr
        // Vergleich gegen diese Version. Dann jetzt nachholen, damit das Paar vN → vN+1 nie verloren geht.
        $next = ApiVersion::query()
            ->where('api_id', $version->api_id)
            ->where('status', VersionStatus::Parsed)
            ->where('id', '>', $version->id)
            ->orderBy('id')
            ->first();

        if ($next !== null) {
            $hasCloserBase = Comparison::query()
                ->where('target_version_id', $next->id)
                ->where('base_version_id', '>=', $version->id)
                ->exists();

            if (! $hasCloserBase) {
                $this->compare($version, $next);
            }
        }
    }

    private function compare(ApiVersion $base, ApiVersion $target): void
    {
        $comparison = Comparison::query()->firstOrCreate(
            ['base_version_id' => $base->id, 'target_version_id' => $target->id],
            ['api_id' => $target->api_id, 'status' => ComparisonStatus::Pending],
        );

        if ($comparison->wasRecentlyCreated) {
            CompareVersionsJob::dispatch($comparison);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $version = $this->version->refresh();

        // Die Analyse selbst war fertig, erst danach ging etwas schief: Ergebnis behalten und einen
        // eventuell fehlenden Vergleich nachholen (firstOrCreate, also höchstens einmal).
        if ($version->status === VersionStatus::Parsed) {
            rescue(fn () => $this->compareWithNeighbours($version));

            return;
        }

        // Ein Fachfehler hat Status und Meldung bereits gesetzt (E-47); sonst allgemeine Meldung.
        if ($version->status === VersionStatus::Failed) {
            return;
        }

        $version->update([
            'status' => VersionStatus::Failed,
            'error_message' => StoredMessage::encode([['key' => 'spec.analysis.unexpected']]),
        ]);
        SpecLog::event('version.failed', [
            'api_id' => $version->api_id,
            'version_id' => $version->id,
            'error_key' => 'spec.analysis.unexpected',
            'outcome' => 'failed',
        ]);
    }
}
