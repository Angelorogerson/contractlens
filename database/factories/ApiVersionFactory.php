<?php

namespace Database\Factories;

use App\Enums\VersionStatus;
use App\Models\Api;
use App\Models\ApiVersion;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Setzt nur einen Default-storage_path; Dateien schreiben die Tests selbst (Storage::fake).
 *
 * @extends Factory<ApiVersion>
 */
class ApiVersionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'api_id' => Api::factory(),
            'label' => 'v'.fake()->unique()->numberBetween(1, 1_000_000),
            'spec_hash' => hash('sha256', Str::random(40)),
            'storage_path' => 'specs/'.Str::uuid().'.yaml',
            'status' => VersionStatus::Pending,
            'operation_count' => 0,
        ];
    }

    public function parsed(): static
    {
        return $this->state(fn (): array => ['status' => VersionStatus::Parsed, 'openapi_version' => '3.0.3']);
    }
}
