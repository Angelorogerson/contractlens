<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Parsing\SpecFormat;
use App\Domain\Spec\SpecException;
use App\Enums\VersionStatus;
use App\Exceptions\FingerprintsUnavailableException;
use App\Models\ApiVersion;
use Illuminate\Support\Facades\Storage;

/**
 * Hält gespeicherte Fingerprints auf dem aktuellen Format (Fingerprints::FORMAT).
 *
 * Ältere Formate kennen neue Angaben (z. B. Security) nicht. Würden sie direkt verglichen, entstünden
 * Scheinänderungen („Security neu“). Deshalb wird eine veraltete Version aus der privat gespeicherten
 * Rohdatei neu normalisiert und das Ergebnis gespeichert – beim ersten Zugriff oder per
 * `php artisan contractlens:refingerprint`.
 */
final class FingerprintRefresher
{
    public function __construct(private readonly SpecAnalysisService $analysis) {}

    public function isOutdated(ApiVersion $version): bool
    {
        return $version->status === VersionStatus::Parsed && Fingerprints::isOutdated($version->fingerprints);
    }

    /**
     * Neu normalisieren, falls veraltet. Liefert true, wenn neu erzeugt wurde.
     *
     * @throws FingerprintsUnavailableException
     */
    public function ensureCurrent(ApiVersion $version): bool
    {
        if (! $this->isOutdated($version)) {
            return false;
        }

        $this->refresh($version);

        return true;
    }

    /**
     * Fingerprints aus der Rohdatei neu erzeugen und speichern (auch bei aktuellem Format).
     *
     * @throws FingerprintsUnavailableException
     */
    public function refresh(ApiVersion $version): void
    {
        $disk = Storage::disk('local');
        $raw = $disk->exists($version->storage_path) ? $disk->get($version->storage_path) : null;

        if ($raw === null) {
            SpecLog::event('version.refingerprint_failed', ['api_id' => $version->api_id, 'version_id' => $version->id, 'error_key' => 'source_missing', 'outcome' => 'failed']);

            throw new FingerprintsUnavailableException('source_missing', $version->id, $version->label);
        }

        $format = str_ends_with($version->storage_path, '.json') ? SpecFormat::Json : SpecFormat::Yaml;

        try {
            $result = $this->analysis->analyze($raw, $format);
        } catch (SpecException $e) {
            SpecLog::event('version.refingerprint_failed', ['api_id' => $version->api_id, 'version_id' => $version->id, 'error_key' => $e->getMessageKey(), 'outcome' => 'failed']);

            throw new FingerprintsUnavailableException('source_invalid', $version->id, $version->label, $e);
        }

        $version->forceFill([
            'fingerprints' => $result->fingerprints->toArray(),
            'operation_count' => $result->operationCount,
        ])->save();

        SpecLog::event('version.refingerprinted', [
            'api_id' => $version->api_id,
            'version_id' => $version->id,
            'fingerprint_count' => $result->fingerprints->count(),
            'outcome' => 'ok',
        ]);
    }
}
