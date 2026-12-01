<?php

use App\Services\SystemHeartbeat;
use Illuminate\Support\Facades\Schedule;

// F2: hängende Vergleiche nach Worker-Abbrüchen auflösen (`php artisan schedule:work` lokal)
Schedule::command('contractlens:reap-stale')->hourly()->withoutOverlapping();

// Öffentliche Demo: abgelaufene Besucher-Konten samt Dateien löschen
Schedule::command('contractlens:purge-demo')->hourly()->withoutOverlapping();

// Funktion 10: Lebenszeichen des Schedulers für die Seite „Systemstatus“ (/status)
Schedule::call(fn () => app(SystemHeartbeat::class)->schedulerBeat())
    ->everyMinute()
    ->name('contractlens:heartbeat');
