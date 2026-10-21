<?php

namespace App\Http\Requests;

use App\Exceptions\CiCheckException;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Upload der CI-API (9.3). Fehler kommen als JSON 422 `invalid_spec` mit `issues`.
 */
class CiCheckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // Token prüft AuthenticateCiToken
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'spec' => ['required', 'file', 'max:2048', 'extensions:json,yaml,yml'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'spec.extensions' => __('spec.upload.file_extension'),
            'spec.max' => __('spec.upload.too_large'),
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $issues = [];

        // ohne Platzhalter im Schlüssel liefert get() nur Strings
        foreach ($validator->errors()->get('spec') as $message) {
            if (is_string($message)) {
                $issues[] = ['path' => 'spec', 'line' => null, 'message' => $message];
            }
        }

        throw new CiCheckException(422, 'invalid_spec', $issues);
    }
}
