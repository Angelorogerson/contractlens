<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Einziger Zugang zum Logkanal "spec" (6.4.4). Lässt nur Kennzahlen und IDs durch –
 * nie Spec-Inhalte, Dateinamen, Fehlerparameter, Tokens oder E-Mail-Adressen (11.9).
 */
final class SpecLog
{
    private const ALLOWED = [
        'api_id', 'version_id', 'comparison_id', 'consumer_id', 'duration_ms', 'operation_count',
        'fingerprint_count', 'change_count', 'breaking_count', 'potential_count', 'verdict', 'error_key', 'outcome',
    ];

    /**
     * @param  array<string, mixed>  $context
     */
    public static function event(string $event, array $context): void
    {
        $filtered = array_intersect_key($context, array_flip(self::ALLOWED));

        Log::channel('spec')->info($event, array_filter($filtered, static fn (mixed $v): bool => is_scalar($v) || $v === null));
    }
}
