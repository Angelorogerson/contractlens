<?php

namespace App\Http\Requests;

use App\Models\Change;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Begründung für eine akzeptierte Änderung (8.9). TrimStrings trimmt `reason` vorher.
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
        ];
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
