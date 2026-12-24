<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Startschritte für den Betrieb in einem Container (Rolle „all“) in einem einzigen PHP-Prozess: Auf
 * Hosts mit wenig CPU kostet jeder weitere Prozess mehrere Sekunden Aufwachzeit.
 */
#[Signature('contractlens:boot')]
#[Description('Migriert, räumt nach einem Schlaf des Hosts auf und meldet Lücken in der Konfiguration')]
class Boot extends Command
{
    public function handle(): int
    {
        $code = $this->call('migrate', ['--force' => true]);

        if ($code !== self::SUCCESS) {
            return $code;
        }

        // Aufräumen und Vorabprüfung dürfen den Start nicht verhindern
        foreach (['contractlens:reap-stale', 'contractlens:purge-demo', 'contractlens:housekeeping', 'contractlens:preflight'] as $command) {
            try {
                $this->call($command);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return self::SUCCESS;
    }
}
