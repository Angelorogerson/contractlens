<?php

namespace App\Http\Requests;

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
        ];
    }
}
