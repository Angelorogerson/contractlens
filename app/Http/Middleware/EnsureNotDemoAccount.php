<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Besucher-Demo-Konten dürfen Kontodaten, Passwort und Anmeldeverfahren nicht ändern:
 * Das Konto gehört niemandem dauerhaft und wird nach Ablauf gelöscht.
 */
final class EnsureNotDemoAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_if($user instanceof User && $user->isDemo(), 403, __('contractlens.demo.locked'));

        return $next($request);
    }
}
