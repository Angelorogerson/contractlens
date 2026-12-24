<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Setzt den Ablauf eines Demo-Kontos sofort durch. Die Löschung selbst läuft zeitversetzt und kann
 * ausbleiben, solange der Host schläft.
 */
final class EndExpiredDemoSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->demo_expires_at === null || $user->demo_expires_at->isFuture()) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login', status: 303)->with('status', __('contractlens.demo.expired'));
    }
}
