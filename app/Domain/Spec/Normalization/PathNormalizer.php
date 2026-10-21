<?php

declare(strict_types=1);

namespace App\Domain\Spec\Normalization;

/**
 * Pfad-Normalisierung (8.5): Platzhalter → {}, damit /{id} und /{orderId} dieselbe Route sind.
 */
final class PathNormalizer
{
    public static function normalize(string $path): string
    {
        $path = trim($path);

        if (! str_starts_with($path, '/')) {
            $path = '/'.$path;
        }

        $path = (string) preg_replace('#/{2,}#', '/', $path);

        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        // Groß-/Kleinschreibung bleibt erhalten (Pfade sind case-sensitiv).
        return (string) preg_replace('/\{[^}\/]+\}/', '{}', $path);
    }
}
