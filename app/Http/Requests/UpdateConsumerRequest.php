<?php

namespace App\Http\Requests;

use App\Domain\Spec\Model\InvalidLocationException;
use App\Domain\Spec\Model\Location;
use App\Models\Consumer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateConsumerRequest extends StoreConsumerRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $consumer = $this->route('consumer');
        $consumerId = $consumer instanceof Consumer ? $consumer->id : null;

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('consumers', 'name')->where('api_id', $this->api()->id)->ignore($consumerId)],
            'contact_note' => ['nullable', 'string', 'max:500'],
            'prefixes' => ['present', 'array', 'max:'.(int) config('contractlens.consumer.max_prefixes', 500)],
            'prefixes.*' => ['string', 'max:512', function (string $attribute, mixed $value, Closure $fail): void {
                try {
                    Location::normalizeInput((string) $value);
                } catch (InvalidLocationException) {
                    $fail(__('spec.location.invalid'));
                }
            }],
        ];
    }
}
