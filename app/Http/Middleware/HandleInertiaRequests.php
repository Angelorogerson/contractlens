<?php

namespace App\Http\Middleware;

use App\Models\Api;
use App\Models\User;
use App\Services\SystemStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Middleware;
use Inertia\OnceProp;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'sourceUrl' => config('contractlens.source_url'),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            // UI-1: eigene APIs in der Sidebar, max. 20, danach „Alle anzeigen“ → Dashboard
            'sidebarApis' => fn (): array => $this->sidebarApis($request)->take(20)->values()->all(),
            'sidebarApisMore' => fn (): bool => $this->sidebarApis($request)->count() > 20,
        ];
    }

    /**
     * Funktion 10: Hinweis „Jobs warten, aber kein Worker“. Als once-Prop wird er nur beim ersten
     * Seitenaufruf und danach höchstens einmal je Minute berechnet, nicht bei jeder Navigation.
     *
     * @return array<string, callable|OnceProp>
     */
    public function shareOnce(Request $request): array
    {
        return [
            ...parent::shareOnce($request),
            'workerMissing' => Inertia::once(fn (): bool => $request->user() instanceof User
                && app(SystemStatusService::class)->workerMissing())->until(60),
        ];
    }

    /**
     * Wie im Adapter (erste Meldung je Feld), aber `spec` enthält alle Issues, zeilengetrennt (9.2: ein Text je Issue).
     */
    public function resolveValidationErrors(Request $request)
    {
        $errors = parent::resolveValidationErrors($request);

        if ($request->hasSession() && $request->session()->has('errors')) {
            $spec = $request->session()->get('errors')->getBag('default')->get('spec');

            if ($spec !== [] && property_exists($errors, 'spec')) {
                $errors->spec = implode('
', $spec);
            }
        }

        return $errors;
    }

    /**
     * @return Collection<int, array{name: string, slug: string}>
     */
    private function sidebarApis(Request $request): Collection
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return collect();
        }

        return $user->apis()->orderBy('name')->limit(21)->get(['name', 'slug'])
            ->map(fn (Api $api): array => ['name' => $api->name, 'slug' => $api->slug]);
    }
}
