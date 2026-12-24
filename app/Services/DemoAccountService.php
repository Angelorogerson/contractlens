<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Spec\Parsing\SpecFormat;
use App\Models\Api;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Demo aus 12.5: Order Service v1 → v2 mit Web-Shop und Mobile-App.
 * Wird vom DemoSeeder (festes Demo-Konto) und vom Besucher-Demo-Login (ein Konto je Besucher) genutzt.
 */
final class DemoAccountService
{
    public function __construct(
        private readonly SpecUploadService $uploads,
        private readonly ConsumerUsageService $usages,
        private readonly AccountDeletionService $deletion,
    ) {}

    /**
     * Legt ein eigenes Konto für einen Besucher an, befüllt es mit den Demo-Daten und lässt es nach
     * contractlens.demo.lifetime_hours ablaufen (gelöscht von contractlens:purge-demo).
     * Das Passwort ist zufällig und wird nirgends ausgegeben – angemeldet wird nur über den Demo-Login.
     */
    public function createVisitor(): User
    {
        // Der Scheduler schläft auf manchen Hosts mit; deshalb räumt auch jeder neue Besuch etwas auf.
        User::query()->whereNotNull('demo_expires_at')->where('demo_expires_at', '<=', now())->limit(5)->get()
            ->each(fn (User $expired) => $this->deletion->delete($expired));

        $open = User::query()->whereNotNull('demo_expires_at')->count();

        if ($open >= (int) config('contractlens.demo.max_visitors') && ! $this->evictOldestIdle()) {
            throw ValidationException::withMessages(['demo' => __('contractlens.demo.full')]);
        }

        $user = User::query()->create([
            'name' => 'Demo',
            'email' => 'demo-'.Str::lower(Str::random(20)).'@contractlens.test',
            // 40 zufällige Zeichen, mit denen sich nie jemand anmeldet: Der niedrigste Aufwand reicht und spart
            // auf kleinen Hosts (0,1 CPU) rund 10 s Wartezeit beim Demo-Login
            'password' => Hash::make(Str::random(40), ['rounds' => 4]),
        ]);
        $user->forceFill(['demo_expires_at' => now()->addHours((int) config('contractlens.demo.lifetime_hours'))])->save();

        try {
            $this->populate($user);
        } catch (Throwable $e) {
            // kein halbes Demo-Konto zurücklassen
            $this->deletion->delete($user);

            throw $e;
        }

        return $user;
    }

    /**
     * Volles Kontingent: das älteste Konto ohne Aktivität weicht, damit einzelne Besucher die Demo nicht sperren.
     */
    private function evictOldestIdle(): bool
    {
        $idleSince = now()->subMinutes((int) config('contractlens.demo.evict_idle_minutes'));

        $user = User::query()
            ->whereNotNull('demo_expires_at')
            ->where('created_at', '<', $idleSince)
            ->whereNotIn('id', DB::table('sessions')->whereNotNull('user_id')
                ->where('last_activity', '>=', $idleSince->getTimestamp())->select('user_id'))
            ->orderBy('id')
            ->first();

        if ($user === null) {
            return false;
        }

        $this->deletion->delete($user);

        return true;
    }

    /**
     * Order Service mit v1, v2 und zwei Consumern. Analyse und Vergleich laufen sofort (sync),
     * damit der Besucher direkt ein fertiges Urteil sieht.
     */
    public function populate(User $user): void
    {
        $queue = config('queue.default');
        config(['queue.default' => 'sync']);

        try {
            /** @var Api $api */
            $api = $user->apis()->create(['name' => 'Order Service', 'description' => __('contractlens.demo.api_description')]);

            foreach ([1, 2] as $number) {
                $raw = (string) file_get_contents(database_path("seeders/demo/order-service-v{$number}.yaml"));
                $this->uploads->store($api, new UploadedSpec($raw, SpecFormat::Yaml, hash('sha256', $raw)), 'v'.$number);
            }

            $consumers = [
                ['Web-Shop', 'Team Frontend', ['GET /orders', 'POST /orders']],
                ['Mobile-App', 'Team Mobile', ['GET /orders/{} › response.200.id', 'GET /orders/{} › response.200.items[].price']],
            ];

            foreach ($consumers as [$name, $contact, $prefixes]) {
                $consumer = $api->consumers()->create(['name' => $name, 'contact_note' => $contact]);
                $this->usages->sync($consumer, $prefixes);
                // die Demo-Nutzung ist gerade festgelegt worden, also bestätigt
                $consumer->forceFill(['usage_confirmed_at' => now()])->save();
            }
        } finally {
            config(['queue.default' => $queue]);
        }
    }
}
