<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff;

use App\Domain\Spec\Model\Fingerprint;
use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Model\Location;

final class RuleHelpers
{
    /**
     * Location mit Originalnamen (8.6.0): opKey-Anzeige und Pfadparameter #n durch ihren Namen ersetzt.
     * Grundlage ist die neue Version, wo die Operation noch existiert, sonst die alte (8.5).
     */
    public static function displayLocation(string $loc, Fingerprints $old, Fingerprints $new): string
    {
        $opKey = Location::opKey($loc);
        $source = $new->has($opKey) ? $new : $old;
        $display = $source->get($opKey)->display ?? $opKey;
        $section = substr($loc, strlen($opKey));

        if (preg_match('/^ › param\.path\.(#\d+)$/u', $section, $m) === 1) {
            $param = $source->get($opKey.Location::SEP.'param.path.'.$m[1]);
            $section = ' › param.path.'.($param !== null ? Location::escape($param->display) : $m[1]);
        }

        return $display.$section;
    }

    /**
     * @return list<string>
     */
    public static function opKeysOfPath(Fingerprints $fps, string $normPath): array
    {
        return array_values(array_filter(
            $fps->operations(),
            static fn (string $opKey): bool => self::pathOf($opKey) === $normPath,
        ));
    }

    public static function pathOf(string $opKey): string
    {
        return substr($opKey, (int) strpos($opKey, ' ') + 1);
    }

    public static function methodOf(string $opKey): string
    {
        return substr($opKey, 0, (int) strpos($opKey, ' '));
    }

    /** Request-Seite: parameter, request_body und field mit side=request (8.6.0). */
    public static function isRequestSide(Fingerprint $fp): bool
    {
        return in_array($fp->kind, ['parameter', 'request_body', 'field'], true) && $fp->side === 'request';
    }

    /** Response-Seite: response und field mit side=response (8.6.0). */
    public static function isResponseSide(Fingerprint $fp): bool
    {
        return in_array($fp->kind, ['response', 'field'], true) && $fp->side === 'response';
    }

    public static function isArrayEntry(string $loc): bool
    {
        return str_ends_with($loc, '[]');
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function change(Rule $rule, Severity $severity, string $loc, Fingerprints $old, Fingerprints $new, ?array $before, ?array $after): Change
    {
        return new Change($rule->id(), $rule->code(), $severity, $loc, self::displayLocation($loc, $old, $new), $before, $after);
    }
}
