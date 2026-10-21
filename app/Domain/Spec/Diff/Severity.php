<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff;

enum Severity: string
{
    case Breaking = 'breaking';
    case Potential = 'potential';
    case Compatible = 'compatible';

    public function rank(): int
    {
        return match ($this) {
            self::Breaking => 0,
            self::Potential => 1,
            self::Compatible => 2,
        };
    }
}
