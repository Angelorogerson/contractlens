<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Model\InvalidLocationException;
use App\Domain\Spec\Model\Location;
use App\Models\ApiVersion;
use App\Models\Consumer;

/**
 * F8: Nutzungsregister als Textliste – eine Location pro Zeile.
 * Import löst Zeilen gegen die Baum-Version auf (nichts wird gespeichert), Export liefert das Anzeigeformat.
 */
final class UsageListService
{
    public function __construct(private readonly ApiTreeService $tree) {}

    /**
     * Leere Zeilen und Kommentare (#) zählen nicht.
     *
     * @return array<int, string> Zeilennummer (ab 1) → getrimmter Inhalt
     */
    public static function lines(string $text): array
    {
        $lines = [];

        foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $i => $line) {
            $line = trim($line);

            if ($line !== '' && ! str_starts_with($line, '#')) {
                $lines[$i + 1] = $line;
            }
        }

        return $lines;
    }

    /**
     * @return array{resolved: list<string>, unknown: list<array{line: int, text: string}>, invalid: list<array{line: int, text: string}>}
     */
    public function resolve(ApiVersion $version, string $text): array
    {
        $fps = self::displayFingerprints($version);
        $candidates = [];
        $invalid = [];
        $lines = self::lines($text);

        foreach ($lines as $number => $line) {
            try {
                $candidates[$number] = self::withPathParamIds($fps, Location::normalizeInput($line));
            } catch (InvalidLocationException) {
                $invalid[] = ['line' => $number, 'text' => $line];
            }
        }

        // Ein Aufruf für alle Zeilen, damit die Fingerprints nur einmal indiziert werden.
        $orphaned = array_flip($this->tree->orphanedPrefixes($version, array_values(array_unique($candidates))));
        $resolved = [];
        $unknown = [];

        foreach ($candidates as $number => $location) {
            if (isset($orphaned[$location])) {
                $unknown[] = ['line' => $number, 'text' => $lines[$number]];
            } else {
                $resolved[] = $location;
            }
        }

        return [
            'resolved' => ConsumerUsageService::minimize($resolved),
            'unknown' => $unknown,
            'invalid' => $invalid,
        ];
    }

    /**
     * Gespeicherte Präfixe im Anzeigeformat (Originalnamen der Platzhalter), eine Zeile je Präfix.
     */
    public function export(Consumer $consumer, ?ApiVersion $version): string
    {
        $prefixes = $consumer->usages()->orderBy('id')->pluck('location_prefix');

        // Ohne Nutzung kein Grund, das (große) Fingerprint-JSON zu laden (OP-5)
        if ($prefixes->isEmpty()) {
            return '';
        }

        $fps = $version === null ? null : self::displayFingerprints($version);

        return $prefixes
            ->map(fn (mixed $p): string => $fps === null ? (string) $p : RuleHelpers::displayLocation((string) $p, $fps, $fps))
            ->implode("\n");
    }

    /**
     * Fingerprints für Anzeige und Auflösung. `latestParsedHead()` lädt die Spalte bewusst nicht mit (OP-5),
     * dann gezielt nachladen. Fehlt bei einem alten Format die Rohdatei, gelten die gespeicherten Orte weiter.
     */
    private static function displayFingerprints(ApiVersion $version): Fingerprints
    {
        $source = array_key_exists('fingerprints', $version->getAttributes())
            ? $version
            : ApiVersion::query()->findOrFail($version->id);

        return $source->fingerprintsForDisplay();
    }

    /**
     * Pfadparameter stehen intern als #n, im Anzeigeformat mit ihrem Namen (param.path.orderId).
     */
    private static function withPathParamIds(Fingerprints $fps, string $location): string
    {
        $opKey = Location::opKey($location);
        $prefix = $opKey.Location::SEP.'param.path.';

        if (! str_starts_with($location, $prefix) || str_starts_with(substr($location, strlen($prefix)), '#')) {
            return $location;
        }

        $name = substr($location, strlen($prefix));

        foreach ($fps->all() as $loc => $fp) {
            if (str_starts_with((string) $loc, $prefix.'#') && Location::escape($fp->display) === $name) {
                return (string) $loc;
            }
        }

        return $location;
    }
}
