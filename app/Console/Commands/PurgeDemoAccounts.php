<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Öffentliche Demo: löscht abgelaufene Besucher-Demo-Konten mit allen APIs, Versionen, Dateien und Sitzungen
 * (über die normale Kontolöschung). Alle zehn Minuten geplant (routes/console.php), außerdem beim Start des Containers.
 */
#[Signature('contractlens:purge-demo')]
#[Description('Löscht abgelaufene Besucher-Demo-Konten')]
class PurgeDemoAccounts extends Command
{
    public function handle(AccountDeletionService $deletion): int
    {
        $count = 0;

        User::query()
            ->whereNotNull('demo_expires_at')
            ->where('demo_expires_at', '<=', now())
            ->eachById(function (User $user) use ($deletion, &$count): void {
                $deletion->delete($user);
                $count++;
            });

        $this->info("{$count} abgelaufene Demo-Konten gelöscht.");

        return self::SUCCESS;
    }
}
