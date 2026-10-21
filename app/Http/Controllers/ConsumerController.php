<?php

namespace App\Http\Controllers;

use App\Models\Api;
use App\Models\Consumer;
use Inertia\Inertia;
use Inertia\Response;

class ConsumerController extends Controller
{
    public function store(Api $api): never
    {
        abort(501);
    }

    public function edit(Api $api, Consumer $consumer): Response
    {
        return Inertia::render('consumers/edit');
    }

    public function update(Api $api, Consumer $consumer): never
    {
        abort(501);
    }

    public function destroy(Api $api, Consumer $consumer): never
    {
        abort(501);
    }
}
