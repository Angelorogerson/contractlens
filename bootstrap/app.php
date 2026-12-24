<?php

use App\Exceptions\CiCheckException;
use App\Http\Middleware\ClientIpFromHeader;
use App\Http\Middleware\EndExpiredDemoSession;
use App\Http\Middleware\EnsureFeatureEnabled;
use App\Http\Middleware\EnsureNotDemoAccount;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state', SetLocale::COOKIE]);
        $middleware->append([SecurityHeaders::class, SetLocale::class]);
        $middleware->prepend(ClientIpFromHeader::class);
        // bewusst ohne X-Forwarded-Host und -Prefix: Links entstehen aus APP_URL, nicht aus Anfrage-Headern
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        $middleware->alias(['feature' => EnsureFeatureEnabled::class, 'not-demo' => EnsureNotDemoAccount::class]);

        $middleware->web(append: [
            EndExpiredDemoSession::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // bis zu 2 MB Vertragstext gehören bei Eingabefehlern nicht in die Sitzung
        $exceptions->dontFlash(['spec_text']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Fehlerformat der CI-API (9.3)
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => $request->is('api/*')
            ? CiCheckException::response(404, 'not_found') : null);
        $exceptions->render(fn (ThrottleRequestsException $e, Request $request) => $request->is('api/*')
            ? CiCheckException::response(429, 'rate_limited')->withHeaders($e->getHeaders()) : null);
    })->create();
