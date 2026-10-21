<?php

namespace App\Http\Controllers;

use App\Models\Api;
use App\Models\Comparison;
use App\Services\ChangelogRenderer;
use App\Services\ComparisonVerdictService;
use Illuminate\Http\Response;

class ChangelogController extends Controller
{
    public function __invoke(Api $api, Comparison $comparison, ComparisonVerdictService $verdicts, ChangelogRenderer $renderer): Response
    {
        $comparison->loadMissing(['base', 'target']);
        $markdown = $renderer->render($comparison, $verdicts->evaluate($comparison)['result']);
        $filename = 'changelog-'.$comparison->base->label.'-'.$comparison->target->label.'.md';

        return new Response($markdown, 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
