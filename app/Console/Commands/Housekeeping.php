<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Laravel löscht abgelaufene Zeilen des Datenbank-Caches nur, wenn derselbe Schlüssel wieder gelesen wird.
 * Drosseln legen aber für jede Adresse neue an: Ohne Aufräumen wächst die Tabelle immer weiter.
 */
#[Signature('contractlens:housekeeping')]
#[Description('Löscht abgelaufene Cache-Zeilen und alte Einträge fehlgeschlagener Jobs')]
class Housekeeping extends Command
{
    public function handle(): int
    {
        if (config('cache.default') === 'database') {
            foreach (['table' => 'cache', 'lock_table' => 'cache_locks'] as $key => $default) {
                DB::connection(config('cache.stores.database.connection'))
                    ->table((string) (config("cache.stores.database.{$key}") ?? $default))
                    ->where('expiration', '<=', now()->getTimestamp())
                    ->delete();
            }
        }

        return $this->call('queue:prune-failed', ['--hours' => 72]);
    }
}
