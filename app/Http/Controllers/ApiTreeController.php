<?php

namespace App\Http\Controllers;

use App\Models\Api;
use Illuminate\Http\JsonResponse;

class ApiTreeController extends Controller
{
    public function __invoke(Api $api): JsonResponse
    {
        return response()->json(['nodes' => []]);
    }
}
