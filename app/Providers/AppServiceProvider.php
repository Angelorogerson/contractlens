<?php

namespace App\Providers;

use App\Domain\Ai\FakeMigrationNoteGenerator;
use App\Domain\Ai\MigrationNoteGenerator;
use App\Domain\Ai\OllamaMigrationNoteGenerator;
use App\Domain\Spec\Diff\DefaultRules;
use App\Domain\Spec\Diff\DiffEngine;
use App\Domain\Spec\Limits;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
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

        // O-05/O-06: Standard ist der Fake ohne Netzwerk; ollama nur per CONTRACTLENS_AI_DRIVER
        $this->app->bind(MigrationNoteGenerator::class, fn (): MigrationNoteGenerator => match (config('contractlens.ai.driver')) {
            'fake' => new FakeMigrationNoteGenerator,
            'ollama' => new OllamaMigrationNoteGenerator(
                $this->app->make(HttpFactory::class),
                (string) config('contractlens.ai.ollama.base_url'),
                self::ollamaModel(),
                (int) config('contractlens.ai.ollama.timeout', 60),
                (array) json_decode((string) file_get_contents(base_path('docs/schemas/migration-note.schema.json')), true),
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
     * Rate Limiter aus 9.1 (FACT §12).
     */
    protected function configureRateLimiting(): void
    {
        // 30/min je Token-Hash, ohne Token je IP (6.3.5)
        // je Token und zusätzlich je IP: wechselnde (ungültige) Tokens öffnen sonst jedes Mal ein neues Kontingent
        RateLimiter::for('ci', fn (Request $request): array => [
            Limit::perMinute(30)->by('ci:'.hash('sha256', (string) ($request->bearerToken() ?? $request->ip()))),
            Limit::perMinute(60)->by('ci-ip:'.$request->ip()),
        ]);
        RateLimiter::for('ai-notes', fn (Request $request): Limit => Limit::perDay((int) config('contractlens.ai.daily_limit', 20))->by('ai:'.$request->user()?->id));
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
