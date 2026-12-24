<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\VersionStatus;
use App\Jobs\AnalyzeVersionJob;
use App\Models\Api;
use App\Models\ApiVersion;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class SpecUploadService
{
    public function __construct(private readonly SpecStore $files) {}

    /**
     * Speichert die Datei privat unter einem Zufallsnamen, legt die Version an und startet die Analyse.
     * Eine fehlgeschlagene Version mit gleichem Label oder gleichem Inhalt wird ersetzt: Sie hat nie ein
     * Ergebnis geliefert und würde den erneuten Upload sonst dauerhaft sperren.
     */
    public function store(Api $api, UploadedSpec $spec, string $label): ApiVersion
    {
        $path = 'specs/'.Str::uuid().'.'.$spec->format->extension();
        $this->files->put($path, $spec->raw);

        try {
            [$version, $replaced] = DB::transaction(function () use ($api, $spec, $label, $path): array {
                $failed = $api->versions()
                    ->where('status', VersionStatus::Failed)
                    ->where(fn ($q) => $q->where('label', $label)->orWhere('spec_hash', $spec->hash));
                $replaced = array_values($failed->pluck('storage_path')->map(fn (mixed $p): string => (string) $p)->all());
                $failed->delete();

                return [$api->versions()->create([
                    'label' => $label,
                    'spec_hash' => $spec->hash,
                    'storage_path' => $path,
                ]), $replaced];
            });
        } catch (UniqueConstraintViolationException $e) {
            // gleichzeitige identische Uploads: der Unique-Index lässt nur einen durch
            $this->files->delete([$path]);
            $existing = $api->versions()->where('spec_hash', $spec->hash)->value('label');

            throw ValidationException::withMessages($existing !== null
                ? ['spec' => __('spec.upload.duplicate', ['label' => $existing])]
                : ['label' => __('validation.custom.label.unique')]);
        } catch (Throwable $e) {
            // z. B. Konto während des Uploads gelöscht: keine Datei ohne Besitzer zurücklassen
            $this->files->delete([$path]);

            throw $e;
        }

        $this->files->delete($replaced);
        AnalyzeVersionJob::dispatch($version);

        return $version;
    }
}
