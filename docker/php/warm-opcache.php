<?php

declare(strict_types=1);

/*
 * Läuft nur beim Bauen des Images: spielt die Demo gegen eine Wegwerf-Datenbank (SQLite) durch, damit der
 * übersetzte Bytecode aller dabei geladenen Dateien im Image liegt. Ohne ihn übersetzt PHP bei jedem Start
 * alles neu – auf einem Host mit 0,1 CPU dauert das Minuten.
 */

use App\Services\DemoAccountService;
use App\Services\SystemStatusService;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

require '/app/vendor/autoload.php';

/** @var Application $app */
$app = require '/app/bootstrap/app.php';
$console = $app->make(ConsoleKernel::class);
$console->bootstrap();

foreach (['migrate', 'contractlens:reap-stale', 'contractlens:purge-demo', 'schedule:run', 'contractlens:preflight'] as $command) {
    $console->call($command, $command === 'migrate' ? ['--force' => true] : []);
}
$console->call('queue:work', ['--once' => true, '--sleep' => 0]);
$app->make(SystemStatusService::class)->snapshot();

$user = $app->make(DemoAccountService::class)->createVisitor();
$api = $user->apis()->firstOrFail();
$comparison = $api->comparisons()->firstOrFail();
$http = $app->make(HttpKernel::class);
$request = function (string $uri) use ($http): void {
    $status = $http->handle(Request::create($uri))->getStatusCode();
    fwrite(STDERR, "{$status} {$uri}\n");

    if ($status >= 500) {
        exit(1);
    }
};

foreach (['/', '/up', '/health', '/regeln', '/impressum', '/login', '/gibt-es-nicht'] as $uri) {
    $request($uri);
}

Auth::login($user);

foreach ([
    route('dashboard', absolute: false),
    route('apis.show', $api, false),
    route('apis.comparisons.show', [$api, $comparison], false),
    route('apis.comparisons.impact', [$api, $comparison], false),
    route('status', absolute: false),
    route('settings.tokens', absolute: false),
] as $uri) {
    $request($uri);
}

// Restliche eigene Klassen, die der Ablauf nicht berührt
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator('/app/app', FilesystemIterator::SKIP_DOTS)) as $file) {
    if ($file->getExtension() === 'php' && ! opcache_is_script_cached($file->getPathname())) {
        @opcache_compile_file($file->getPathname());
    }
}
