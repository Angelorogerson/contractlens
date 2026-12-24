<?php

use App\Services\SystemHeartbeat;
use Illuminate\Support\Facades\Schedule;

// F2: hängende Vergleiche nach Worker-Abbrüchen auflösen (`php artisan schedule:work` lokal)
Schedule::command('contractlens:reap-stale')->everyTenMinutes()->withoutOverlapping(10);

// Öffentliche Demo: abgelaufene Besucher-Konten samt Dateien löschen
Schedule::command('contractlens:purge-demo')->everyTenMinutes()->withoutOverlapping(10);

// Abgelaufene Cache-Zeilen (Drosseln) und alte fehlgeschlagene Jobs
Schedule::command('contractlens:housekeeping')->hourly()->withoutOverlapping(10);

// Funktion 10: Lebenszeichen des Schedulers für die Seite „Systemstatus“ (/status)
Schedule::call(fn () => app(SystemHeartbeat::class)->schedulerBeat())
    ->everyMinute()
    ->name('contractlens:heartbeat');
