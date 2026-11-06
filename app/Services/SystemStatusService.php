<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Queue\Failed\CountableFailedJobProvider;
use Illuminate\Queue\Failed\FailedJobProviderInterface;
use Illuminate\Support\Facades\DB;

/**
 * Funktion 10: Betriebszustand für die Seite „Systemstatus“ und den JSON-Healthcheck.
 *
 * Liefert nur Zeitpunkte und Zahlen. Payloads, Queue-Namen, Exception-Texte oder Benutzerdaten
 * verlassen diesen Dienst nie – fehlgeschlagene Jobs werden ausschließlich gezählt.
 *
 * Ampel je Bereich: `ok` (grün), `warning` (gelb), `error` (rot).
 */
class SystemStatusService
{
    /** Worker/Scheduler gelten bis zu diesem Alter des Lebenszeichens als aktiv. */
    public const ALIVE_SECONDS = 120;

    /** Ältester wartender Job: ab hier gelb … */
    public const PENDING_WARN_SECONDS = 60;

    /** … und ab hier rot. */
    public const PENDING_ERROR_SECONDS = 300;

    public function __construct(
        private readonly SystemHeartbeat $heartbeat,
        private readonly FailedJobProviderInterface $failer,
    ) {}

    /**
     * @return array{
     *     status: string,
     *     checked_at: string,
     *     queue_driver: string,
     *     worker: array{status: string, last_seen_at: string|null, age_seconds: int|null},
     *     scheduler: array{status: string, last_seen_at: string|null, age_seconds: int|null},
     *     pending: array{status: string, count: int, oldest_age_seconds: int|null},
     *     failed: array{status: string, count: int|null}
     * }
     */
    public function snapshot(): array
    {
        $now = CarbonImmutable::now();
        $driver = $this->queueDriver();
        [$pendingCount, $oldestAge] = $this->pendingJobs($now, $driver);

        $workerSeen = $this->heartbeat->workerLastSeen();
        $workerAge = $this->age($workerSeen, $now);
        $schedulerSeen = $this->heartbeat->schedulerLastSeen();
        $schedulerAge = $this->age($schedulerSeen, $now);
        $failedCount = $this->failedCount();

        $parts = [
            'worker' => [
                'status' => $this->workerStatus($driver, $workerAge, $pendingCount),
                'last_seen_at' => $workerSeen?->toIso8601String(),
                'age_seconds' => $workerAge,
            ],
            // Der Scheduler räumt nur hängende Vergleiche auf: fehlt er, ist das eine Warnung, kein Ausfall.
            'scheduler' => [
                'status' => $schedulerAge !== null && $schedulerAge <= self::ALIVE_SECONDS ? 'ok' : 'warning',
                'last_seen_at' => $schedulerSeen?->toIso8601String(),
                'age_seconds' => $schedulerAge,
            ],
            'pending' => [
                'status' => match (true) {
                    $oldestAge === null || $oldestAge <= self::PENDING_WARN_SECONDS => 'ok',
                    $oldestAge <= self::PENDING_ERROR_SECONDS => 'warning',
                    default => 'error',
                },
                'count' => $pendingCount,
                'oldest_age_seconds' => $oldestAge,
            ],
            'failed' => [
                'status' => $failedCount === null || $failedCount === 0 ? 'ok' : 'warning',
                'count' => $failedCount,
            ],
        ];

        $statuses = array_column($parts, 'status');

        return [
            'status' => in_array('error', $statuses, true) ? 'error' : (in_array('warning', $statuses, true) ? 'warning' : 'ok'),
            'checked_at' => $now->toIso8601String(),
            'queue_driver' => $driver,
            ...$parts,
        ];
    }

    /**
     * Für den dezenten Hinweis im Layout: Jobs warten, aber seit über 2 Minuten kein Worker.
     */
    public function workerMissing(): bool
    {
        $driver = $this->queueDriver();

        if ($driver !== 'database') {
            return false;
        }

        $age = $this->age($this->heartbeat->workerLastSeen(), CarbonImmutable::now());

        if ($age !== null && $age <= self::ALIVE_SECONDS) {
            return false;
        }

        return DB::connection($this->queueConnection())->table($this->queueTable())
            ->whereNull('reserved_at')
            ->where('available_at', '<=', CarbonImmutable::now()->getTimestamp())
            ->exists();
    }

    private function workerStatus(string $driver, ?int $age, int $pending): string
    {
        // sync (z. B. E2E): Jobs laufen im Request, ein Worker ist nicht nötig
        if ($driver !== 'database') {
            return 'ok';
        }

        if ($age !== null && $age <= self::ALIVE_SECONDS) {
            return 'ok';
        }

        return $pending > 0 ? 'error' : 'warning';
    }

    /**
     * @return array{int, int|null}
     */
    private function pendingJobs(CarbonImmutable $now, string $driver): array
    {
        if ($driver !== 'database') {
            return [0, null];
        }

        // wartend = noch nicht von einem Worker reserviert und bereits fällig (verzögerte Jobs zählen nicht)
        $row = DB::connection($this->queueConnection())->table($this->queueTable())
            ->whereNull('reserved_at')
            ->where('available_at', '<=', $now->getTimestamp())
            ->selectRaw('COUNT(*) AS total, MIN(available_at) AS oldest')
            ->first();

        $total = (int) ($row->total ?? 0);
        $oldest = isset($row->oldest) ? (int) $row->oldest : null;

        return [$total, $oldest === null ? null : max(0, $now->getTimestamp() - $oldest)];
    }

    private function failedCount(): ?int
    {
        return $this->failer instanceof CountableFailedJobProvider ? $this->failer->count() : null;
    }

    private function age(?CarbonImmutable $seen, CarbonImmutable $now): ?int
    {
        return $seen === null ? null : max(0, $now->getTimestamp() - $seen->getTimestamp());
    }

    private function queueDriver(): string
    {
        $default = (string) config('queue.default');

        return (string) config("queue.connections.{$default}.driver", $default);
    }

    private function queueConnection(): ?string
    {
        $default = (string) config('queue.default');
        $connection = config("queue.connections.{$default}.connection");

        return is_string($connection) && $connection !== '' ? $connection : null;
    }

    private function queueTable(): string
    {
        $default = (string) config('queue.default');

        return (string) config("queue.connections.{$default}.table", 'jobs');
    }
}
