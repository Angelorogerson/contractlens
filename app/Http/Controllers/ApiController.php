<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreApiRequest;
use App\Models\Api;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ApiController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('apis/create');
    }

    public function store(StoreApiRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $api = $user->apis()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('contractlens.api.created')]);

        return to_route('apis.show', $api, 303);
    }

    public function show(Api $api): Response
    {
        return Inertia::render('apis/show');
    }
}
