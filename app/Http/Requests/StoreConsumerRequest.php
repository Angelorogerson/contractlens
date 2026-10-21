<?php

namespace App\Http\Requests;

use App\Models\Api;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConsumerRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100', Rule::unique('consumers', 'name')->where('api_id', $this->api()->id)],
            'contact_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function api(): Api
    {
        $api = $this->route('api');

        return $api instanceof Api ? $api : throw new \LogicException('Route ohne {api}.');
    }
}
