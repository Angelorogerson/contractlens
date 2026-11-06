<?php

use Illuminate\Support\Facades\Schedule;

// F2: hängende Vergleiche nach Worker-Abbrüchen auflösen (`php artisan schedule:work` lokal)
Schedule::command('contractlens:reap-stale')->hourly()->withoutOverlapping();
