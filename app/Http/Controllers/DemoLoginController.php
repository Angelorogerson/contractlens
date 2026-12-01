<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DemoAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Demo-Login ohne Passwort (E-39), nur mit CONTRACTLENS_DEMO_LOGIN=true.
 * Modus „shared“: meldet beim festen Demo-Konto aus dem DemoSeeder an (lokal, e2e).
 * Modus „visitor“: legt für jeden Besucher ein eigenes, befristetes Konto mit den Demo-Daten an (öffentliche Demo).
 */
class DemoLoginController extends Controller
{
    public function __invoke(Request $request, DemoAccountService $demo): RedirectResponse
    {
        abort_unless(self::enabled(), 404);

        $user = config('contractlens.demo.mode') === 'visitor'
            ? $demo->createVisitor()
            : User::query()->where('email', (string) config('contractlens.demo.email'))->first();

        abort_if($user === null, 404);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard', status: 303);
    }

    public static function enabled(): bool
    {
        return (bool) config('contractlens.demo.login_enabled');
    }
}
