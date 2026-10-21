<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Comparison;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;

/**
 * Vergleich zweier Versionen (S-19 füllt den Job).
 */
#[Tries(1)]
#[Timeout(120)]
class CompareVersionsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public Comparison $comparison) {}

    public function handle(): void {}
}
