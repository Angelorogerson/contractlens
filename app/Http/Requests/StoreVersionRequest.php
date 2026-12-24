<?php

namespace App\Http\Requests;

use App\Domain\Spec\Parsing\SpecFormat;
use App\Domain\Spec\SpecException;
use App\Enums\VersionStatus;
use App\Models\Api;
use App\Models\User;
use App\Services\AccountQuota;
use App\Services\SpecAnalysisService;
use App\Services\UploadedSpec;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Upload mit synchroner Syntax- und Minimalprüfung (E-06, 9.2). Die teure Normalisierung läuft im Job.
 */
class StoreVersionRequest extends FormRequest
{
    private ?UploadedSpec $uploadedSpec = null;

    public function authorize(): bool
    {
        return true;   // Besitz prüft die Route (can:update,api)
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:50', 'regex:/^[\w.\-]+$/u', Rule::unique('api_versions', 'label')->where('api_id', $this->api()->id)->whereNot('status', VersionStatus::Failed->value)],
            'spec_file' => ['nullable', 'required_without:spec_text', 'file', 'max:2048', 'extensions:json,yaml,yml'],
            'spec_text' => ['nullable', 'required_without:spec_file', 'string', 'max:2097152'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'spec_file.extensions' => __('spec.upload.file_extension'),
            'spec_file.max' => __('spec.upload.too_large'),
            'spec_text.max' => __('spec.upload.too_large'),
        ];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['spec_file', 'spec_text'])) {
                return;
            }

            // vor der teuren Prüfung der Datei
            $user = $this->user();
            // Ersetzt eine fehlgeschlagene Version: Die Zahl bleibt gleich
            $replaces = $this->api()->versions()->where('status', VersionStatus::Failed)->where('label', (string) $this->input('label'))->exists();
            $quota = $user instanceof User && ! $replaces ? app(AccountQuota::class)->exceeded($user, 'versions') : null;

            if ($quota !== null) {
                $validator->errors()->add('spec', $quota);

                return;
            }

            $file = $this->file('spec_file');
            $raw = $file instanceof UploadedFile ? (string) $file->get() : (string) $this->input('spec_text', '');

            // E-51: Signaturprüfung für Textdateien statt MIME-Prüfung
            if (! mb_check_encoding($raw, 'UTF-8') || str_contains($raw, "\0")) {
                $validator->errors()->add('spec', __('spec.upload.binary'));

                return;
            }

            $format = $file instanceof UploadedFile ? SpecFormat::fromFilename($file->getClientOriginalName()) : SpecFormat::detect($raw);

            try {
                app(SpecAnalysisService::class)->validateOnly($raw, $format);
            } catch (SpecException $e) {
                foreach (SpecAnalysisService::messages($e) as $message) {
                    $validator->errors()->add('spec', $message);
                }

                return;
            }

            $hash = hash('sha256', $raw);
            $existing = $this->api()->versions()->where('spec_hash', $hash)->whereNot('status', VersionStatus::Failed)->value('label');

            if ($existing !== null) {
                $validator->errors()->add('spec', __('spec.upload.duplicate', ['label' => $existing]));

                return;
            }

            $this->uploadedSpec = new UploadedSpec($raw, $format, $hash);
        }];
    }

    public function validatedSpec(): UploadedSpec
    {
        return $this->uploadedSpec ?? throw new \LogicException('Spezifikation wurde nicht validiert.');
    }

    private function api(): Api
    {
        $api = $this->route('api');

        return $api instanceof Api ? $api : throw new \LogicException('Route ohne {api}.');
    }
}
