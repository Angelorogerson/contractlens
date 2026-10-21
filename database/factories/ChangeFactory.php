<?php

namespace Database\Factories;

use App\Domain\Spec\Diff\Severity;
use App\Models\Change;
use App\Models\Comparison;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Change>
 */
class ChangeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'comparison_id' => Comparison::factory(),
            'rule' => 'response_field_removed',
            'code' => 'R07',
            'severity' => Severity::Breaking,
            'location' => 'GET /orders/{} › response.200.note',
            'display_location' => 'GET /orders/{id} › response.200.note',
            'before' => ['type' => 'string', 'required' => false],
            'after' => null,
        ];
    }
}
