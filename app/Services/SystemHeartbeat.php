<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Funktion 10: Lebenszeichen von Queue-Worker und Scheduler im Cache.
 *
 * Der Worker meldet sich aus `Queue::looping`/`Queue::before`, also bei jedem Schleifendurchlauf.
 * Damit der Cache (Store `database`) nicht alle drei Sekunden beschrieben wird, schreibt dieselbe
 * Prozess-Instanz höchstens einmal je {@see self::WORKER_THROTTLE_SECONDS}. Die Instanz ist ein
 * Singleton und lebt im Worker-Prozess, die Drosselung kostet also keinen Cache-Lesezugriff.
 */
class SystemHeartbeat
{
    public const WORKER_KEY = 'contractlens:heartbeat:worker';

    public const SCHEDULER_KEY = 'contractlens:heartbeat:scheduler';

    public const WORKER_THROTTLE_SECONDS = 30;

    private ?int $lastWorkerWrite = null;

    public function workerBeat(): void
    {
        $now = CarbonImmutable::now()->getTimestamp();

        if ($this->lastWorkerWrite !== null && $now - $this->lastWorkerWrite < self::WORKER_THROTTLE_SECONDS) {
            return;
        }

        $this->lastWorkerWrite = $now;
        Cache::forever(self::WORKER_KEY, $now);
    }

    public function schedulerBeat(): void
    {
        Cache::forever(self::SCHEDULER_KEY, CarbonImmutable::now()->getTimestamp());
    }

    public function workerLastSeen(): ?CarbonImmutable
    {
        return $this->read(self::WORKER_KEY);
    }

    public function schedulerLastSeen(): ?CarbonImmutable
    {
        return $this->read(self::SCHEDULER_KEY);
    }

    private function read(string $key): ?CarbonImmutable
    {
        $value = Cache::get($key);

        return is_int($value) ? CarbonImmutable::createFromTimestamp($value) : null;
    }
}
