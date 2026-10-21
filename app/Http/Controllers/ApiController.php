<?php

namespace App\Http\Controllers;

use App\Models\Api;
use Inertia\Inertia;
use Inertia\Response;

class ApiController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('apis/create');
    }

    public function store(): never
    {
        abort(501);
    }

    public function show(Api $api): Response
    {
        return Inertia::render('apis/show');
    }
}
