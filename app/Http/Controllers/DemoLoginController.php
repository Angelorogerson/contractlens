<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Optionaler Demo-Login ohne Passwort (E-39): nur mit CONTRACTLENS_DEMO_LOGIN=true und APP_ENV local oder e2e.
 */
class DemoLoginController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(self::enabled(), 404);

        $user = User::query()->where('email', (string) config('contractlens.demo.email'))->first();
        abort_if($user === null, 404);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard', status: 303);
    }

    public static function enabled(): bool
    {
        return (bool) config('contractlens.demo.login_enabled') && app()->environment(['local', 'e2e']);
    }
}
