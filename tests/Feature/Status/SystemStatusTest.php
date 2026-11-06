<?php

namespace Tests\Feature\Status;

use App\Models\User;
use App\Services\SystemHeartbeat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Funktion 10: Heartbeats von Worker und Scheduler, Seite „Systemstatus“ und JSON-Healthcheck.
 */
class SystemStatusTest extends TestCase
{
    use RefreshDatabase;

    private function useDatabaseQueue(): void
    {
        config(['queue.default' => 'database']);
    }

    private function pushJob(int $ageSeconds, string $payload = '{"secret":"geheimer-payload"}'): void
    {
        $at = now()->subSeconds($ageSeconds)->getTimestamp();

        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => $payload,
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => $at,
            'created_at' => $at,
        ]);
    }

    private function failJob(): void
    {
        DB::table('failed_jobs')->insert([
            'uuid' => (string) str()->uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => '{"secret":"geheimer-payload"}',
            'exception' => 'RuntimeException: geheime-exception-nachricht',
            'failed_at' => now(),
        ]);
    }

    public function test_worker_heartbeat_is_written_on_looping_and_throttled(): void
    {
        $this->freezeSecond();
        $this->assertNull(Cache::get(SystemHeartbeat::WORKER_KEY));

        Event::dispatch(new Looping('database', 'default'));
        $first = Cache::get(SystemHeartbeat::WORKER_KEY);
        $this->assertSame(now()->getTimestamp(), $first);

        // innerhalb von 30 s kein weiterer Schreibvorgang
        $this->travel(20)->seconds();
        Event::dispatch(new Looping('database', 'default'));
        $this->assertSame($first, Cache::get(SystemHeartbeat::WORKER_KEY));

        // danach wieder
        $this->travel(15)->seconds();
        Event::dispatch(new Looping('database', 'default'));
        $this->assertSame(now()->getTimestamp(), Cache::get(SystemHeartbeat::WORKER_KEY));
    }

    public function test_scheduler_heartbeat_runs_every_minute_and_reaper_entry_stays(): void
    {
        $this->travelTo(now()->setTime(10, 7));

        $this->artisan('schedule:run')->assertSuccessful();

        $this->assertSame(now()->getTimestamp(), Cache::get(SystemHeartbeat::SCHEDULER_KEY));

        $this->artisan('schedule:list')
            ->expectsOutputToContain('contractlens:reap-stale')
            ->assertSuccessful();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('status'))->assertRedirect(route('login'));
        $this->getJson(route('status.json'))->assertUnauthorized();
    }

    public function test_page_shows_counts_without_payloads(): void
    {
        $this->useDatabaseQueue();
        $this->pushJob(400);
        $this->pushJob(10);
        $this->failJob();
        $this->failJob();

        $response = $this->actingAs(User::factory()->create())->get(route('status'))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('status')
                ->where('system.status', 'error')
                ->where('system.queue_driver', 'database')
                ->where('system.pending.count', 2)
                ->where('system.pending.oldest_age_seconds', fn (int $age) => $age >= 400)
                ->where('system.pending.status', 'error')
                ->where('system.failed.count', 2)
                ->where('system.failed.status', 'warning')
                ->where('system.worker.status', 'error')
                ->where('system.worker.last_seen_at', null)
                ->where('system.scheduler.status', 'warning'));

        $content = (string) $response->getContent();
        $this->assertStringNotContainsString('geheimer-payload', $content);
        $this->assertStringNotContainsString('geheime-exception-nachricht', $content);
    }

    public function test_recent_heartbeats_are_ok(): void
    {
        $this->useDatabaseQueue();
        $this->freezeSecond();
        Cache::forever(SystemHeartbeat::WORKER_KEY, now()->subSeconds(40)->getTimestamp());
        Cache::forever(SystemHeartbeat::SCHEDULER_KEY, now()->subSeconds(50)->getTimestamp());

        $this->actingAs(User::factory()->create())->getJson(route('status.json'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('worker.status', 'ok')
            ->assertJsonPath('worker.age_seconds', 40)
            ->assertJsonPath('scheduler.status', 'ok')
            ->assertJsonPath('scheduler.age_seconds', 50)
            ->assertJsonPath('pending.count', 0)
            ->assertJsonPath('failed.count', 0);
    }

    public function test_stale_worker_without_jobs_is_only_a_warning(): void
    {
        $this->useDatabaseQueue();
        Cache::forever(SystemHeartbeat::WORKER_KEY, now()->subMinutes(5)->getTimestamp());

        $this->actingAs(User::factory()->create())->getJson(route('status.json'))
            ->assertOk()
            ->assertJsonPath('worker.status', 'warning');
    }

    public function test_json_returns_503_on_error_without_payloads(): void
    {
        $this->useDatabaseQueue();
        $this->pushJob(600);
        $this->failJob();

        $response = $this->actingAs(User::factory()->create())->getJson(route('status.json'))
            ->assertStatus(503)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('failed.count', 1)
            ->assertJsonStructure([
                'status', 'checked_at', 'queue_driver',
                'worker' => ['status', 'last_seen_at', 'age_seconds'],
                'scheduler' => ['status', 'last_seen_at', 'age_seconds'],
                'pending' => ['status', 'count', 'oldest_age_seconds'],
                'failed' => ['status', 'count'],
            ]);

        $this->assertStringNotContainsString('geheim', (string) $response->getContent());
        $this->assertSame(['count', 'status'], collect($response->json('failed'))->keys()->sort()->values()->all());
    }

    public function test_reserved_and_delayed_jobs_are_not_counted_as_waiting(): void
    {
        $this->useDatabaseQueue();
        $now = now()->getTimestamp();
        DB::table('jobs')->insert([
            ['queue' => 'default', 'payload' => '{}', 'attempts' => 1, 'reserved_at' => $now, 'available_at' => $now - 100, 'created_at' => $now - 100],
            ['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'reserved_at' => null, 'available_at' => $now + 600, 'created_at' => $now],
        ]);

        $this->actingAs(User::factory()->create())->getJson(route('status.json'))
            ->assertJsonPath('pending.count', 0)
            ->assertJsonPath('pending.oldest_age_seconds', null);
    }

    public function test_sync_queue_needs_no_worker(): void
    {
        config(['queue.default' => 'sync']);

        $this->actingAs(User::factory()->create())->getJson(route('status.json'))
            ->assertJsonPath('queue_driver', 'sync')
            ->assertJsonPath('worker.status', 'ok')
            ->assertJsonPath('pending.count', 0);
    }

    public function test_worker_missing_hint_is_shared_once(): void
    {
        $this->useDatabaseQueue();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $p) => $p->where('workerMissing', false));

        $this->pushJob(10);
        $this->actingAs($user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $p) => $p->where('workerMissing', true));

        Event::dispatch(new Looping('database', 'default'));
        $this->actingAs($user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $p) => $p->where('workerMissing', false));
    }

    public function test_worker_missing_is_false_for_guests(): void
    {
        $this->useDatabaseQueue();
        $this->pushJob(10);

        $this->get(route('login'))
            ->assertInertia(fn (Assert $p) => $p->where('workerMissing', false));
    }
}
