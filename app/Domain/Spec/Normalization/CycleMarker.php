<?php

declare(strict_types=1);

namespace App\Domain\Spec\Normalization;

/**
 * Ergebnis einer Auflösung, deren Referenz bereits im aktiven Pfad steht ($ref-Zyklus).
 */
final readonly class CycleMarker
{
    public function __construct(public string $ref) {}
}
