<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff;

/**
 * Typ-Abdeckung für R05/R08 (8.4.4) auf den |-getrennten kanonischen Typmengen.
 */
final class TypeCoverage
{
    /**
     * Wahr, wenn jedes t ∈ B in A enthalten ist oder t = integer und number ∈ A.
     */
    public static function covers(string $a, string $b): bool
    {
        $setA = explode('|', $a);

        foreach (explode('|', $b) as $t) {
            if (! in_array($t, $setA, true) && ! ($t === 'integer' && in_array('number', $setA, true))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Typpaare mit any/unknown oder ohne Typ werden nicht verglichen (keine Fehlalarme).
     */
    public static function comparable(?string $a, ?string $b): bool
    {
        foreach ([$a, $b] as $type) {
            if ($type === null || array_intersect(explode('|', $type), ['any', 'unknown']) !== []) {
                return false;
            }
        }

        return true;
    }
}
