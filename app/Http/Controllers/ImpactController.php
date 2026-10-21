<?php

namespace App\Http\Controllers;

use App\Models\Api;
use App\Models\Comparison;
use Inertia\Inertia;
use Inertia\Response;

class ImpactController extends Controller
{
    public function show(Api $api, Comparison $comparison): Response
    {
        return Inertia::render('comparisons/impact');
    }
}
