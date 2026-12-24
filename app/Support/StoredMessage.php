<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Fehlermeldungen in der Datenbank als Schlüssel und Parameter statt als fertigen Text: Der Worker kennt
 * die Sprache der Person nicht, übersetzt wird erst bei der Anzeige. Ältere Klartexte bleiben lesbar.
 *
 * @phpstan-type Line array{key: string, params?: array<string, scalar|null>, prefix?: string}
 */
final class StoredMessage
{
    private const MAX_LINES = 20;

    private const MAX_VALUE = 200;

    /**
     * @param  list<Line>  $lines
     */
    public static function encode(array $lines): string
    {
        $lines = array_map(static function (array $line): array {
            $line['params'] = array_map(
                static fn (mixed $v): mixed => is_string($v) ? mb_substr($v, 0, self::MAX_VALUE) : $v,
                $line['params'] ?? [],
            );

            if (isset($line['prefix'])) {
                $line['prefix'] = mb_substr($line['prefix'], 0, self::MAX_VALUE);
            }

            return $line;
        }, array_slice($lines, 0, self::MAX_LINES));

        return (string) json_encode(['messages' => $lines], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public static function render(?string $stored): ?string
    {
        if ($stored === null || ! str_starts_with($stored, '{"messages":')) {
            return $stored;
        }

        $data = json_decode($stored, true);
        $lines = is_array($data) && is_array($data['messages'] ?? null) ? $data['messages'] : [];

        return implode("\n", array_map(static function (mixed $line): string {
            $line = is_array($line) ? $line : [];
            $key = is_string($line['key'] ?? null) ? $line['key'] : '';
            $prefix = is_string($line['prefix'] ?? null) ? $line['prefix'] : '';

            return $prefix.__($key, is_array($line['params'] ?? null) ? $line['params'] : []);
        }, $lines));
    }
}
