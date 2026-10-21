<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVersionRequest;
use App\Models\Api;
use App\Services\SpecUploadService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class VersionController extends Controller
{
    public function create(Api $api): Response
    {
        return Inertia::render('versions/create', [
            'api' => ['name' => $api->name, 'slug' => $api->slug],
            'limits' => ['maxKb' => (int) (config('contractlens.limits.max_bytes') / 1024)],
            'suggestedLabel' => 'v'.($api->versions()->count() + 1),
        ]);
    }

    public function store(StoreVersionRequest $request, Api $api, SpecUploadService $uploads): RedirectResponse
    {
        $uploads->store($api, $request->validatedSpec(), (string) $request->validated('label'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.version.uploaded')]);

        return to_route('apis.show', $api, 303);
    }
}
