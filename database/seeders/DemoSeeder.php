<?php

namespace Database\Seeders;

use App\Domain\Spec\Parsing\SpecFormat;
use App\Models\Api;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\ConsumerUsageService;
use App\Services\SpecUploadService;
use App\Services\UploadedSpec;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo aus 12.5: Order Service v1 → v2 mit Web-Shop und Mobile-App. Idempotent.
 * Das Passwort ist zufällig und wird nirgends ausgegeben; die Anmeldung läuft nur über den Demo-Login (E-39).
 */
class DemoSeeder extends Seeder
{
    public function run(SpecUploadService $uploads, ConsumerUsageService $usages, AccountDeletionService $deletion): void
    {
        $queue = config('queue.default');
        config(['queue.default' => 'sync']);   // Analyse und Vergleich laufen sofort

        try {
            $email = (string) config('contractlens.demo.email');
            $existing = User::query()->where('email', $email)->first();

            if ($existing !== null) {
                $deletion->delete($existing);
            }

            $user = User::query()->create(['name' => 'Demo', 'email' => $email, 'password' => Str::random(32)]);

            /** @var Api $api */
            $api = $user->apis()->create(['name' => 'Order Service', 'description' => 'Bestellungen und Positionen']);

            foreach ([1, 2] as $number) {
                $raw = (string) file_get_contents(database_path("seeders/demo/order-service-v{$number}.yaml"));
                $uploads->store($api, new UploadedSpec($raw, SpecFormat::Yaml, hash('sha256', $raw)), 'v'.$number);
            }

            $consumers = [
                ['Web-Shop', 'Team Frontend', ['GET /orders', 'POST /orders']],
                ['Mobile-App', 'Team Mobile', ['GET /orders/{} › response.200.id', 'GET /orders/{} › response.200.items[].price']],
            ];

            foreach ($consumers as [$name, $contact, $prefixes]) {
                $consumer = $api->consumers()->create(['name' => $name, 'contact_note' => $contact]);
                $usages->sync($consumer, $prefixes);
            }
        } finally {
            config(['queue.default' => $queue]);
        }
    }
}
