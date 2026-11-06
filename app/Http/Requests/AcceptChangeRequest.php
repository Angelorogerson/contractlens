<?php

namespace App\Http\Requests;

use App\Models\Change;
use App\Services\CarriedAcceptanceService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Begründung für eine akzeptierte Änderung (8.9). TrimStrings trimmt `reason` vorher.
 * K16: optional `expiry` (30 | 90 | never, Standard 90) – wirkt nur mit Opt-in der API.
 */
class AcceptChangeRequest extends FormRequest
{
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
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'expiry' => ['nullable', 'string', Rule::in(array_map('strval', array_keys(CarriedAcceptanceService::EXPIRY_OPTIONS)))],
        ];
    }

    /**
     * Gewählte Gültigkeit der Signatur-Akzeptanz (Schlüssel aus EXPIRY_OPTIONS).
     */
    public function expiry(): string
    {
        $expiry = $this->input('expiry');

        return is_string($expiry) && $expiry !== '' ? $expiry : CarriedAcceptanceService::DEFAULT_EXPIRY;
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $change = $this->route('change');

            if ($change instanceof Change && $change->accepted_at !== null) {
                $validator->errors()->add('reason', __('contractlens.change.already_accepted'));
            }
        }];
    }
}
