<?php

declare(strict_types=1);

namespace App\Domain\Spec\Verdict;

enum Verdict: string
{
    case Pass = 'pass';
    case Review = 'review';
    case Block = 'block';
}
