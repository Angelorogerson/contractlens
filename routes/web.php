<?php

use App\Http\Controllers\ApiController;
use App\Http\Controllers\ApiTreeController;
use App\Http\Controllers\CarriedAcceptanceController;
use App\Http\Controllers\ChangeAcceptanceController;
use App\Http\Controllers\ChangelogController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\ComparisonRetryController;
use App\Http\Controllers\ConsumerController;
use App\Http\Controllers\ConsumerUsageListController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoLoginController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\ImpactController;
use App\Http\Controllers\MigrationNoteController;
use App\Http\Controllers\SystemStatusController;
use App\Http\Controllers\VersionController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', fn () => Inertia::render('welcome', [
    'demoLoginEnabled' => DemoLoginController::enabled(),
    'canRegister' => Features::enabled(Features::registration()),
    // Die Landingpage zeigt nur Zusatzmodule, die auch eingeschaltet sind
    'features' => [
        'ci' => (bool) config('contractlens.features.ci'),
        'changelog' => (bool) config('contractlens.features.changelog'),
        'accept' => (bool) config('contractlens.features.accept'),
        'aiNotes' => (bool) config('contractlens.features.ai_notes'),
    ],
]))->name('home');

// F11: Regeln, Urteilslogik und Begriffe – öffentlich, damit auch Gäste den Zweck verstehen
Route::get('regeln', fn () => Inertia::render('rules'))->name('rules');

// Anbieterkennzeichnung und Datenschutz; Angaben kommen aus CONTRACTLENS_LEGAL_*, nie aus dem Repository
foreach (['impressum' => 'imprint', 'datenschutz' => 'privacy'] as $path => $page) {
    Route::get($path, fn () => Inertia::render('legal', ['page' => $page, 'operator' => config('contractlens.legal')]))->name("legal.{$page}");
}

Route::get('health', HealthController::class)
    ->withoutMiddleware('web')
    ->middleware('throttle:30,1,health')
    ->name('health');

Route::post('demo-login', DemoLoginController::class)
    ->middleware(['guest', 'throttle:demo-login'])
    ->name('demo.login');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

// Alle Routen unter /apis/{api:slug}: Besitzprüfung über ApiPolicy (404 für Fremde, E-08) und
// gescopte Bindings, damit Kind-Ressourcen nur über ihre API gefunden werden (9.1).
Route::middleware('auth')->scopeBindings()->group(function () {
    Route::get('apis/create', [ApiController::class, 'create'])->name('apis.create');
    Route::post('apis', [ApiController::class, 'store'])->name('apis.store')->middleware('throttle:writes');
    Route::get('apis/{api:slug}', [ApiController::class, 'show'])->name('apis.show')->middleware('can:view,api');

    Route::get('apis/{api:slug}/versions/create', [VersionController::class, 'create'])
        ->name('apis.versions.create')->middleware('can:update,api');
    Route::post('apis/{api:slug}/versions', [VersionController::class, 'store'])
        ->name('apis.versions.store')->middleware(['can:update,api', 'throttle:uploads']);

    Route::get('apis/{api:slug}/comparisons/{comparison}', [ComparisonController::class, 'show'])
        ->name('apis.comparisons.show')->middleware('can:view,api');
    Route::post('apis/{api:slug}/comparisons/{comparison}/retry', ComparisonRetryController::class)
        ->name('apis.comparisons.retry')->middleware(['can:update,api', 'throttle:10,1,comparison-retry']);
    Route::get('apis/{api:slug}/comparisons/{comparison}/impact', [ImpactController::class, 'show'])
        ->name('apis.comparisons.impact')->middleware('can:view,api');
    Route::get('apis/{api:slug}/comparisons/{comparison}/changelog', ChangelogController::class)
        ->name('apis.comparisons.changelog')->middleware(['feature:changelog', 'can:view,api']);
    Route::post('apis/{api:slug}/comparisons/{comparison}/changes/{change}/accept', [ChangeAcceptanceController::class, 'store'])
        ->name('apis.changes.accept')->middleware(['feature:accept', 'can:update,api', 'throttle:writes']);
    Route::delete('apis/{api:slug}/comparisons/{comparison}/changes/{change}/accept', [ChangeAcceptanceController::class, 'destroy'])
        ->name('apis.changes.unaccept')->middleware(['feature:accept', 'can:update,api', 'throttle:writes']);

    Route::post('apis/{api:slug}/comparisons/{comparison}/consumers/{consumer}/migration-note', [MigrationNoteController::class, 'store'])
        ->name('apis.migration-notes.store')->middleware(['feature:ai_notes', 'can:update,api', 'throttle:ai-notes']);
    Route::patch('apis/{api:slug}/ai-opt-in', [ApiController::class, 'updateAiOptIn'])
        ->name('apis.ai-opt-in')->middleware(['feature:ai_notes', 'can:update,api', 'throttle:writes']);

    Route::post('apis/{api:slug}/consumers', [ConsumerController::class, 'store'])
        ->name('apis.consumers.store')->middleware(['can:update,api', 'throttle:writes']);
    Route::get('apis/{api:slug}/consumers/{consumer}/edit', [ConsumerController::class, 'edit'])
        ->name('apis.consumers.edit')->middleware('can:update,api');
    Route::put('apis/{api:slug}/consumers/{consumer}', [ConsumerController::class, 'update'])
        ->name('apis.consumers.update')->middleware(['can:update,api', 'throttle:writes']);
    Route::delete('apis/{api:slug}/consumers/{consumer}', [ConsumerController::class, 'destroy'])
        ->name('apis.consumers.destroy')->middleware(['can:update,api', 'throttle:writes']);

    Route::get('apis/{api:slug}/tree', ApiTreeController::class)
        ->name('apis.tree')->middleware(['can:view,api', 'throttle:120,1,tree']);

    // F8/F9: Nutzung als Liste auflösen/exportieren und unverändert bestätigen (nur Besitzer, gescopt über die API)
    Route::post('apis/{api:slug}/consumers/{consumer}/usage/resolve', [ConsumerUsageListController::class, 'resolve'])
        ->name('apis.consumers.usage.resolve')->middleware(['can:update,api', 'throttle:30,1,usage-resolve']);
    Route::get('apis/{api:slug}/consumers/{consumer}/usage/export', [ConsumerUsageListController::class, 'download'])
        ->name('apis.consumers.usage.download')->middleware(['can:update,api', 'throttle:60,1,usage-download']);
    Route::post('apis/{api:slug}/consumers/{consumer}/usage/confirm', [ConsumerUsageListController::class, 'confirm'])
        ->name('apis.consumers.usage.confirm')->middleware(['can:update,api', 'throttle:30,1,usage-confirm']);
    // K16 / Funktion 7: Akzeptanzen in Folgevergleiche und CI übernehmen (Opt-in je API, Modul `accept`).
    // {acceptance} ist über Api::acceptances() gescopt – fremde oder unbekannte IDs ergeben 404.
    Route::patch('apis/{api:slug}/carry-acceptances', [CarriedAcceptanceController::class, 'update'])
        ->name('apis.carry-acceptances')->middleware(['feature:accept', 'can:update,api', 'throttle:writes']);
    Route::delete('apis/{api:slug}/acceptances/{acceptance}', [CarriedAcceptanceController::class, 'destroy'])
        ->name('apis.acceptances.destroy')->middleware(['feature:accept', 'can:update,api', 'throttle:writes']);
});

// Funktion 10: Systemstatus (Worker, Scheduler, Warteschlange) als Seite und als JSON-Healthcheck.
// Nur für angemeldete Benutzer; enthält nur Zeitpunkte und Zahlen, keine Payloads.
Route::middleware('auth')->group(function () {
    Route::get('status', [SystemStatusController::class, 'show'])->name('status');
    Route::get('status.json', [SystemStatusController::class, 'json'])
        ->middleware('throttle:60,1,status')
        ->name('status.json');
});

require __DIR__.'/settings.php';
