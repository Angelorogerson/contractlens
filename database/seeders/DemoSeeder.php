<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\DemoAccountService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo aus 12.5: Order Service v1 → v2 mit Web-Shop und Mobile-App. Idempotent.
 * Das Passwort ist zufällig und wird nirgends ausgegeben; die Anmeldung läuft nur über den Demo-Login (E-39).
 */
class DemoSeeder extends Seeder
{
    public function run(DemoAccountService $demo, AccountDeletionService $deletion): void
    {
        $email = (string) config('contractlens.demo.email');
        $existing = User::query()->where('email', $email)->first();

        if ($existing !== null) {
            $deletion->delete($existing);
        }

        $user = User::query()->create(['name' => 'Demo', 'email' => $email, 'password' => Str::random(32)]);
        $demo->populate($user);
    }
}
