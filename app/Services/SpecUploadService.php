<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\AnalyzeVersionJob;
use App\Models\Api;
use App\Models\ApiVersion;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SpecUploadService
{
    /**
     * Speichert die Datei privat unter einem Zufallsnamen, legt die Version an und startet die Analyse.
     */
    public function store(Api $api, UploadedSpec $spec, string $label): ApiVersion
    {
        $path = 'specs/'.Str::uuid().'.'.$spec->format->extension();
        Storage::disk('local')->put($path, $spec->raw);

        try {
            $version = $api->versions()->create([
                'label' => $label,
                'spec_hash' => $spec->hash,
                'storage_path' => $path,
            ]);
        } catch (UniqueConstraintViolationException $e) {
            // gleichzeitige identische Uploads: der Unique-Index lässt nur einen durch
            Storage::disk('local')->delete($path);
            $existing = $api->versions()->where('spec_hash', $spec->hash)->value('label');

            throw ValidationException::withMessages($existing !== null
                ? ['spec' => __('spec.upload.duplicate', ['label' => $existing])]
                : ['label' => __('validation.custom.label.unique')]);
        }

        AnalyzeVersionJob::dispatch($version);

        return $version;
    }
}
