<?php

namespace App\Http\Controllers;

use App\Models\Api;
use App\Services\ApiTreeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Baum-Knoten zum Nachladen und Suchen (9.6).
 */
class ApiTreeController extends Controller
{
    public function __invoke(Request $request, Api $api, ApiTreeService $tree): JsonResponse
    {
        $input = $request->validate([
            'parent' => ['nullable', 'string', 'max:512'],
            'q' => ['nullable', 'string', 'min:2', 'max:100'],
        ]);

        $version = $tree->latestParsed($api);

        if ($version === null) {
            return response()->json(['version' => null, 'nodes' => []]);
        }

        $result = match (true) {
            isset($input['q']) => $tree->search($version, (string) $input['q'], (int) config('contractlens.tree.search_limit', 50)),
            isset($input['parent']) => ['nodes' => $tree->children($version, (string) $input['parent']), 'truncated' => false],
            default => ['nodes' => $tree->roots($version), 'truncated' => false],
        };

        return response()->json(['version' => ['id' => $version->id, 'label' => $version->label], ...$result]);
    }
}
