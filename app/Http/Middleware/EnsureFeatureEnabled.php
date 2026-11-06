<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Setzt die Schalter aus config/contractlens.php → features auch serverseitig durch.
 * Ein abgeschaltetes Zusatzmodul ist dann nicht nur unsichtbar, sondern nicht erreichbar (404).
 */
final class EnsureFeatureEnabled
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless((bool) config("contractlens.features.{$feature}"), 404);

        return $next($request);
    }
}
