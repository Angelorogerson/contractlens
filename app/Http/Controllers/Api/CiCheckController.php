<?php

namespace App\Http\Controllers\Api;

use App\Domain\Spec\Parsing\SpecFormat;
use App\Http\Controllers\Controller;
use App\Http\Requests\CiCheckRequest;
use App\Models\Api;
use App\Services\CiCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;

class CiCheckController extends Controller
{
    /**
     * 200 auch bei „block“: Die Anfrage war erfolgreich, das Urteil ist Inhalt (O-02).
     */
    public function __invoke(CiCheckRequest $request, Api $api, CiCheckService $service): JsonResponse
    {
        $file = $request->file('spec');
        assert($file instanceof UploadedFile);

        return new JsonResponse($service->check($api, (string) $file->get(), SpecFormat::fromFilename($file->getClientOriginalName())));
    }
}
