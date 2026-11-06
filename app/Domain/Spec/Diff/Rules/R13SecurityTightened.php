<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Fingerprints;

/**
 * R13: Authentifizierung einer weiterhin existierenden Operation verschärft.
 *
 * Effektive Security = Operation-`security`, sonst globales `security`; leer oder `{}` = offen.
 * Eine alte Alternative A bleibt erfüllbar, wenn eine neue Alternative B ⊆ A existiert
 * (Schemata und Scopes). breaking, wenn die Operation bisher offen war oder keine alte
 * Alternative erfüllbar bleibt; potenziell, wenn nur ein Teil der alten Alternativen wegfällt
 * (wer genau diese nutzt, bricht – welche Alternative ein Consumer nutzt, ist unbekannt).
 */
final class R13SecurityTightened implements Rule
{
    public function id(): string
    {
        return 'security_tightened';
    }

    public function code(): string
    {
        return 'R13';
    }

    public function apply(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($old->operations() as $opKey) {
            $before = $old->get($opKey);
            $after = $new->get($opKey);

            if ($before === null || $after === null || $after->security === null) {
                continue;
            }

            if ($before->security === null) {
                $severity = Severity::Breaking;
            } else {
                $kept = array_filter($before->security, static fn (array $a): bool => self::satisfiable($a, (array) $after->security));

                if (count($kept) === count($before->security)) {
                    continue;
                }

                $severity = $kept === [] ? Severity::Breaking : Severity::Potential;
            }

            $changes[] = RuleHelpers::change($this, $severity, $opKey, $old, $new,
                ['security' => self::labels($before->security ?? [])],
                ['security' => self::labels($after->security)],
            );
        }

        return $changes;
    }

    /**
     * Kann ein Client mit den Nachweisen der alten Alternative eine der neuen erfüllen?
     *
     * @param  list<string>  $oldAlternative
     * @param  list<list<string>>  $newAlternatives
     */
    private static function satisfiable(array $oldAlternative, array $newAlternatives): bool
    {
        foreach ($newAlternatives as $alternative) {
            if (array_diff($alternative, $oldAlternative) === []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Lesbare Form je Alternative, z. B. „apiKey + oauth (read, write)“.
     *
     * @param  list<list<string>>  $alternatives
     * @return list<string>
     */
    private static function labels(array $alternatives): array
    {
        return array_map(static function (array $tokens): string {
            $schemes = [];

            foreach ($tokens as $token) {
                [$scheme, $scope] = array_pad(explode(':', $token, 2), 2, null);
                $schemes[$scheme] ??= [];

                if ($scope !== null) {
                    $schemes[$scheme][] = $scope;
                }
            }

            $parts = [];

            foreach ($schemes as $scheme => $scopes) {
                $parts[] = $scopes === [] ? (string) $scheme : $scheme.' ('.implode(', ', $scopes).')';
            }

            return implode(' + ', $parts);
        }, $alternatives);
    }
}
