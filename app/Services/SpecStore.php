<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Einziger Zugang zu den hochgeladenen Rohdateien (ADR 0003).
 *
 * `disk` (Standard) legt sie privat auf der Platte ab. `database` ist für Hosts ohne dauerhafte
 * Platte gedacht (Render Free): komprimiert in der Tabelle `spec_files`, damit sie Neustarts überstehen.
 */
final class SpecStore
{
    private const TABLE = 'spec_files';

    public function put(string $path, string $raw): void
    {
        if (! $this->usesDatabase()) {
            if (! Storage::disk('local')->put($path, $raw)) {
                throw new \RuntimeException('spec.store.write_failed');
            }

            return;
        }

        DB::table(self::TABLE)->insert([
            'path' => $path,
            // base64: Textspalte statt BLOB/BYTEA, damit MariaDB und Postgres gleich behandelt werden
            'content' => base64_encode((string) gzencode($raw, 6)),
            'created_at' => now(),
        ]);
    }

    public function get(string $path): ?string
    {
        if (! $this->usesDatabase()) {
            return Storage::disk('local')->exists($path) ? Storage::disk('local')->get($path) : null;
        }

        $content = DB::table(self::TABLE)->where('path', $path)->value('content');

        if (! is_string($content)) {
            return null;
        }

        $raw = gzdecode((string) base64_decode($content, true));

        return $raw === false ? null : $raw;
    }

    /**
     * @param  list<string>  $paths
     */
    public function delete(array $paths): void
    {
        if (! $this->usesDatabase()) {
            Storage::disk('local')->delete($paths);

            return;
        }

        foreach (array_chunk($paths, 500) as $chunk) {
            DB::table(self::TABLE)->whereIn('path', $chunk)->delete();
        }
    }

    private function usesDatabase(): bool
    {
        return config('contractlens.spec_store') === 'database';
    }
}
