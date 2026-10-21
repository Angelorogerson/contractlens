<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Spec\Model\Fingerprints;

final readonly class AnalysisResult
{
    public function __construct(
        public string $openapiVersion,
        public Fingerprints $fingerprints,
        public int $operationCount,
    ) {}
}
