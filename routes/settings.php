<?php

use App\Http\Controllers\Settings\AccountExportController;
use App\Http\Controllers\Settings\CiTokenController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])
        ->middleware(['not-demo', 'throttle:writes'])
        ->name('profile.update');

    Route::get('settings/export', AccountExportController::class)
        ->middleware('throttle:5,1,export')
        ->name('settings.export');

    // O-01: CI-Tokens
    Route::get('settings/tokens', [CiTokenController::class, 'index'])->name('settings.tokens');
    Route::post('settings/tokens', [CiTokenController::class, 'store'])
        ->middleware('throttle:10,1,token-store')
        ->name('settings.tokens.store');
    Route::delete('settings/tokens/{ciToken}', [CiTokenController::class, 'destroy'])
        ->middleware(['can:delete,ciToken', 'throttle:writes'])
        ->name('settings.tokens.destroy');

    // Funktion 11: CI-Token rotieren (neues Token, altes gilt noch 24 h); nur Besitzer, 10/min
    Route::post('settings/tokens/{ciToken}/rotate', [CiTokenController::class, 'rotate'])
        ->middleware(['can:rotate,ciToken', 'throttle:token-rotate'])
        ->name('settings.tokens.rotate');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])
        ->middleware('throttle:6,1,account-delete')
        ->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(['not-demo', RequirePassword::class])
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware(['not-demo', 'throttle:6,1,password'])
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
