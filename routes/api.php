<?php

use App\Http\Controllers\Api\CiCheckController;
use App\Http\Middleware\AuthenticateCiToken;
use Illuminate\Support\Facades\Route;

// 9.3: zustandslos, ohne Session/CSRF. Das Limit greift auch bei ungültigen Tokens.
Route::post('ci/{api:slug}/check', CiCheckController::class)
    ->middleware(['feature:ci', 'throttle:ci', AuthenticateCiToken::class])
    ->name('ci.check');
