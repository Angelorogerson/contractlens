<?php

namespace Database\Factories;

use App\Models\Consumer;
use App\Models\ConsumerUsage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConsumerUsage>
 */
class ConsumerUsageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'consumer_id' => Consumer::factory(),
            'location_prefix' => 'GET /orders',
        ];
    }
}
