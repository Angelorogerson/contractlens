<?php

namespace App\Http\Requests;

use App\Models\CiToken;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCiTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // nur eigene APIs (O-01)
            'api_id' => ['required', 'integer', Rule::exists('apis', 'id')->where('user_id', $this->user()?->id)],
            'name' => ['required', 'string', 'max:100'],
            // Funktion 11: Laufzeit in Tagen oder „never“; fehlt sie, gilt der Standard (90 Tage)
            'expires_in' => ['nullable', Rule::in([...array_map('strval', CiToken::LIFETIMES), 'never'])],
        ];
    }

    /**
     * Gewählte Laufzeit in Tagen; null = ohne Ablauf.
     */
    public function lifetimeDays(): ?int
    {
        $value = $this->validated('expires_in');

        return match (true) {
            $value === 'never' => null,
            $value === null || $value === '' => CiToken::DEFAULT_LIFETIME,
            default => (int) $value,
        };
    }
}
