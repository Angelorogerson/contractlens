<?php

namespace App\Providers;

use App\Domain\Ai\FakeMigrationNoteGenerator;
use App\Domain\Ai\MigrationNoteGenerator;
use App\Domain\Ai\OllamaMigrationNoteGenerator;
use App\Domain\Spec\Diff\DefaultRules;
use App\Domain\Spec\Diff\DiffEngine;
use App\Domain\Spec\Limits;
use App\Services\SystemHeartbeat;
use App\Support\ClientAddress;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Limits::class, fn (): Limits => Limits::fromArray((array) config('contractlens.limits')));
        $this->app->singleton(DiffEngine::class, fn (): DiffEngine => new DiffEngine(DefaultRules::all()));
        // Funktion 10: Singleton, damit die Drosselung des Worker-Lebenszeichens im Prozess gilt
        $this->app->singleton(SystemHeartbeat::class);

        // O-05/O-06: Standard ist der Fake ohne Netzwerk; ollama nur per CONTRACTLENS_AI_DRIVER
        $this->app->bind(MigrationNoteGenerator::class, fn (): MigrationNoteGenerator => match (config('contractlens.ai.driver')) {
            'fake' => new FakeMigrationNoteGenerator,
            'ollama' => new OllamaMigrationNoteGenerator(
                $this->app->make(HttpFactory::class),
                (string) config('contractlens.ai.ollama.base_url'),
                self::ollamaModel(),
                (int) config('contractlens.ai.ollama.timeout', 60),
                (array) json_decode((string) file_get_contents(resource_path('schemas/migration-note.schema.json')), true),
            ),
            default => throw new \InvalidArgumentException('Unbekannter KI-Treiber: '.(is_scalar(config('contractlens.ai.driver')) ? config('contractlens.ai.driver') : '?')),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();
        $this->configureHeartbeats();

        // O-06: ohne Modellnamen bricht der Boot mit klarer Meldung ab
        if (config('contractlens.ai.driver') === 'ollama') {
            self::ollamaModel();
        }
    }

    public static function ollamaModel(): string
    {
        $model = config('contractlens.ai.ollama.model');

        if (! is_string($model) || trim($model) === '') {
            throw new \RuntimeException('CONTRACTLENS_AI_DRIVER=ollama, aber OLLAMA_MODEL ist leer. Bitte OLLAMA_MODEL in .env setzen oder CONTRACTLENS_AI_DRIVER=fake verwenden.');
        }

        return $model;
    }

    /**
     * Funktion 10: Lebenszeichen des Queue-Workers. `looping` läuft bei jedem Schleifendurchlauf
     * (auch ohne Jobs), `before` zusätzlich vor jedem Job; geschrieben wird gedrosselt (30 s).
     */
    protected function configureHeartbeats(): void
    {
        Queue::looping(fn () => $this->app->make(SystemHeartbeat::class)->workerBeat());
        Queue::before(fn () => $this->app->make(SystemHeartbeat::class)->workerBeat());
    }

    /**
     * Rate Limiter aus 9.1 (FACT §12).
     */
    protected function configureRateLimiting(): void
    {
        // 30/min je Token-Hash, ohne Token je IP (6.3.5)
        // je Token und zusätzlich je IP: wechselnde (ungültige) Tokens öffnen sonst jedes Mal ein neues Kontingent
        RateLimiter::for('ci', fn (Request $request): array => [
            Limit::perMinute(30)->by('ci:'.hash('sha256', (string) ($request->bearerToken() ?? ClientAddress::key($request)))),
            Limit::perMinute(60)->by('ci-ip:'.ClientAddress::key($request)),
        ]);
        RateLimiter::for('ai-notes', fn (Request $request): Limit => Limit::perDay((int) config('contractlens.ai.daily_limit', 20))->by('ai:'.$request->user()?->id));
        // Funktion 11: Rotieren von CI-Tokens, 10/min je Benutzer
        RateLimiter::for('token-rotate', fn (Request $request): Limit => Limit::perMinute(10)->by('token-rotate:'.$request->user()?->id));
        // alle übrigen Schreibzugriffe auf APIs, Consumer, Akzeptanzen und Tokens
        RateLimiter::for('writes', fn (Request $request): Limit => Limit::perMinute(60)->by('writes:'.$request->user()?->id));
        RateLimiter::for('demo-login', fn (Request $request): array => [
            Limit::perMinute(10)->by('demo:'.ClientAddress::key($request)),
            Limit::perDay((int) config('contractlens.demo.daily_per_ip', 20))->by('demo-day:'.ClientAddress::key($request)),
        ]);
        RateLimiter::for('uploads', fn (Request $request): Limit => Limit::perMinute(10)->by('uploads:'.$request->user()?->id));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
