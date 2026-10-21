<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Spec\Parsing\SpecFormat;

/**
 * Ergebnis der synchronen Upload-Prüfung, damit der Controller die Datei nicht erneut liest.
 */
final readonly class UploadedSpec
{
    public function __construct(
        public string $raw,
        public SpecFormat $format,
        public string $hash,
    ) {}
}
