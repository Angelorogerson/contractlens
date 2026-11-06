<?php

declare(strict_types=1);

namespace App\Domain\Spec\Model;

/**
 * Zahlengrenze als [Wert, exklusiv] (R14). Normalizer und Regel vergleichen damit gleich.
 */
final class Bound
{
    /**
     * Ist Grenze a enger als Grenze b? Obergrenze: kleinerer Wert, Untergrenze: größerer Wert.
     * Bei gleichem Wert ist die exklusive Grenze enger.
     *
     * @param  array{int|float, bool}  $a
     * @param  array{int|float, bool}  $b
     */
    public static function tighter(array $a, array $b, bool $upper): bool
    {
        if ($a[0] != $b[0]) {
            return $upper ? $a[0] < $b[0] : $a[0] > $b[0];
        }

        return $a[1] && ! $b[1];
    }
}
