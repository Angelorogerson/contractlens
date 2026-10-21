<?php

namespace App\Http\Controllers;

use App\Models\Api;
use Inertia\Inertia;
use Inertia\Response;

class VersionController extends Controller
{
    public function create(Api $api): Response
    {
        return Inertia::render('versions/create');
    }

    public function store(Api $api): never
    {
        abort(501);
    }
}
