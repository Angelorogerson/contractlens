<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ApiVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Kontolöschung (11.12): Pfade vorher sammeln, in der Transaktion löschen (Kaskade), Dateien erst nach dem Commit.
 * Dateisysteme sind nicht transaktional – ein Rollback brächte gelöschte Dateien nicht zurück.
 */
final class AccountDeletionService
{
    public function __construct(private readonly SpecStore $files) {}

    public function delete(User $user): void
    {
        $paths = ApiVersion::query()->whereIn('api_id', $user->apis()->pluck('id'))->pluck('storage_path');

        DB::transaction(function () use ($user): void {
            // Sitzungen auf anderen Geräten haben keinen Fremdschlüssel und würden sonst liegen bleiben.
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        $this->files->delete(array_values($paths->map(fn (mixed $p): string => (string) $p)->all()));
        // bewusst kein SpecLog-Ereignis: die Nutzer-ID gehört nicht ins Log
    }
}
