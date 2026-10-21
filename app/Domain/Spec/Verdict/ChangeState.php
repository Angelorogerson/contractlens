<?php

declare(strict_types=1);

namespace App\Domain\Spec\Verdict;

use App\Domain\Spec\Diff\Change;

final readonly class ChangeState
{
    public function __construct(public Change $change, public bool $accepted) {}
}
