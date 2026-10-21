<?php

namespace Tests\Feature\Concerns;

use App\Domain\Spec\Parsing\SpecFormat;
use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\Consumer;
use App\Models\User;
use App\Services\SpecUploadService;
use App\Services\UploadedSpec;

/**
 * Demo-Daten aus 12.5 für Feature-Tests (Queue sync laut phpunit.xml, Storage::fake vorher setzen).
 */
trait CreatesDemoData
{
    protected function demoApi(?User $owner = null): Api
    {
        return Api::factory()->for($owner ?? User::factory()->create())->create([
            'name' => 'Order Service',
            'description' => 'Bestellungen und Positionen',
        ]);
    }

    protected function uploadDemoVersion(Api $api, int $number): ApiVersion
    {
        $raw = (string) file_get_contents(base_path("database/seeders/demo/order-service-v{$number}.yaml"));

        return app(SpecUploadService::class)->store($api, new UploadedSpec($raw, SpecFormat::Yaml, hash('sha256', $raw)), 'v'.$number)->refresh();
    }

    /**
     * @param  list<string>  $prefixes
     */
    protected function demoConsumer(Api $api, string $name, string $contact, array $prefixes): Consumer
    {
        $consumer = $api->consumers()->create(['name' => $name, 'contact_note' => $contact]);

        foreach ($prefixes as $prefix) {
            $consumer->usages()->create(['location_prefix' => $prefix]);
        }

        return $consumer;
    }

    /**
     * @return array{Consumer, Consumer}
     */
    protected function demoConsumers(Api $api): array
    {
        return [
            $this->demoConsumer($api, 'Web-Shop', 'Team Frontend', ['GET /orders', 'POST /orders']),
            $this->demoConsumer($api, 'Mobile-App', 'Team Mobile', [
                'GET /orders/{} › response.200.id',
                'GET /orders/{} › response.200.items[].price',
            ]),
        ];
    }
}
