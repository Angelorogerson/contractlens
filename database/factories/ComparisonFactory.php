<?php

namespace Database\Factories;

use App\Enums\ComparisonStatus;
use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\Comparison;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comparison>
 */
class ComparisonFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'api_id' => Api::factory(),
            'base_version_id' => fn (array $attributes) => ApiVersion::factory()->parsed()->create(['api_id' => $attributes['api_id']])->id,
            'target_version_id' => fn (array $attributes) => ApiVersion::factory()->parsed()->create(['api_id' => $attributes['api_id']])->id,
            'status' => ComparisonStatus::Pending,
        ];
    }
}
