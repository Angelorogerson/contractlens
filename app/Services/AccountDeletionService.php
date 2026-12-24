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
    public function __construct(private readonly SpecStore $files, private readonly ApiTreeService $trees) {}

    public function delete(User $user): void
    {
        $versions = ApiVersion::query()->whereIn('api_id', $user->apis()->pluck('id'))->get(['id', 'api_id', 'spec_hash', 'storage_path', 'updated_at']);

        DB::transaction(function () use ($user): void {
            // Sitzungen auf anderen Geräten haben keinen Fremdschlüssel und würden sonst liegen bleiben.
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        $this->files->delete(array_values($versions->map(fn (ApiVersion $v): string => (string) $v->storage_path)->all()));
        $versions->each(fn (ApiVersion $v) => $this->trees->forget($v));
        // bewusst kein SpecLog-Ereignis: die Nutzer-ID gehört nicht ins Log
    }
}
