<?php

namespace App\Http\Controllers;

use App\Models\Api;
use App\Services\ApiTreeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Baum-Knoten zum Nachladen und Suchen (9.6).
 *
 * Wurzeln und Kinder kommen seitenweise (OP-5): `offset` (Standard 0) und `limit` (Standard
 * `contractlens.tree.page_size`, höchstens 500); die Antwort ergänzt `next`, `has_more` und `total`.
 */
class ApiTreeController extends Controller
{
    public function __invoke(Request $request, Api $api, ApiTreeService $tree): JsonResponse
    {
        $input = $request->validate([
            'parent' => ['nullable', 'string', 'max:512'],
            'q' => ['nullable', 'string', 'min:2', 'max:100'],
            'offset' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $version = $tree->latestParsedHead($api);

        if ($version === null) {
            return response()->json(['version' => null, 'nodes' => []]);
        }

        $result = isset($input['q'])
            ? $tree->search($version, (string) $input['q'], (int) config('contractlens.tree.search_limit', 50))
            : [...$tree->page(
                $version,
                isset($input['parent']) ? (string) $input['parent'] : null,
                (int) ($input['offset'] ?? 0),
                isset($input['limit']) ? (int) $input['limit'] : null,
            ), 'truncated' => false];

        return response()->json(['version' => ['id' => $version->id, 'label' => $version->label], ...$result]);
    }
}
