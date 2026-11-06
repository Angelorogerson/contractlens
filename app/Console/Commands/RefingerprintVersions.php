<?php

namespace App\Console\Commands;

use App\Domain\Spec\Model\Fingerprints;
use App\Enums\VersionStatus;
use App\Exceptions\FingerprintsUnavailableException;
use App\Models\ApiVersion;
use App\Services\FingerprintRefresher;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Bringt gespeicherte Fingerprints aller geparsten Versionen auf das aktuelle Format
 * (Fingerprints::FORMAT), indem die privat gespeicherte Rohdatei neu normalisiert wird.
 * Dasselbe passiert sonst beim ersten Zugriff; der Befehl erledigt es vorab und zeigt Versionen,
 * deren Datei fehlt. Bestehende Vergleiche bleiben unverändert („Erneut starten“ rechnet neu).
 */
#[Signature('contractlens:refingerprint {--all : Auch Versionen im aktuellen Format neu erzeugen}')]
#[Description('Erzeugt veraltete Fingerprints aus den gespeicherten Spezifikationen neu')]
class RefingerprintVersions extends Command
{
    public function handle(FingerprintRefresher $refresher): int
    {
        $all = (bool) $this->option('all');
        $refreshed = 0;
        $current = 0;
        $failed = 0;

        ApiVersion::query()
            ->where('status', VersionStatus::Parsed)
            ->orderBy('id')
            ->chunkById(50, function ($versions) use ($refresher, $all, &$refreshed, &$current, &$failed): void {
                /** @var ApiVersion $version */
                foreach ($versions as $version) {
                    if (! $all && ! $refresher->isOutdated($version)) {
                        $current++;

                        continue;
                    }

                    try {
                        $refresher->refresh($version);
                        $refreshed++;
                    } catch (FingerprintsUnavailableException $e) {
                        $failed++;
                        $this->warn("Version #{$version->id}: ".$e->userMessage());
                    }
                }
            });

        $this->info("{$refreshed} Versionen neu erzeugt, {$current} bereits aktuell (Format ".Fingerprints::FORMAT."), {$failed} fehlgeschlagen.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
