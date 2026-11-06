<?php

namespace App\Http\Requests;

use App\Services\UsageListService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * F8: Textliste zum Auflösen – höchstens `consumer.max_prefixes` belegte Zeilen.
 */
class ResolveUsageListRequest extends FormRequest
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
        $max = (int) config('contractlens.consumer.max_prefixes', 500);

        return [
            // 512 Zeichen je Location plus Zeilenumbruch und etwas Luft für Leerzeilen
            'text' => ['bail', 'required', 'string', 'max:'.($max * 520), function (string $attribute, mixed $value, Closure $fail) use ($max): void {
                if (count(UsageListService::lines((string) $value)) > $max) {
                    $fail(__('contractlens.usage.too_many_lines', ['max' => $max]));
                }
            }],
        ];
    }
}
