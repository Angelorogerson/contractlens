<?php

namespace Database\Factories;

use App\Models\Api;
use App\Models\Consumer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consumer>
 */
class ConsumerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'api_id' => Api::factory(),
            'name' => fake()->unique()->company(),
            'contact_note' => fake()->name(),
        ];
    }
}
