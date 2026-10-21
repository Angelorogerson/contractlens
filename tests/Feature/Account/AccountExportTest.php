<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

class AccountExportTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    /**
     * @return array<string, mixed>
     */
    private function download(User $user): array
    {
        $response = $this->actingAs($user)->get(route('settings.export'));
        $response->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertDownload('contractlens-export-'.now()->format('Y-m-d').'.json');

        return json_decode((string) $response->streamedContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_export_contains_only_own_data(): void
    {
        $user = User::factory()->create(['name' => 'Ich']);
        $api = $this->demoApi($user);
        $this->demoConsumers($api);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);
        $foreign = $this->demoApi();
        $foreign->update(['name' => 'Fremde API']);

        $data = $this->download($user);
        $json = (string) json_encode($data);

        $this->assertSame('Ich', $data['user']['name']);
        $this->assertCount(1, $data['apis']);
        $this->assertSame('Order Service', $data['apis'][0]['name']);
        $this->assertCount(2, $data['apis'][0]['versions']);
        $this->assertCount(2, $data['apis'][0]['consumers']);
        $this->assertSame('block', $data['apis'][0]['comparisons'][0]['verdict']);
        $this->assertCount(6, $data['apis'][0]['comparisons'][0]['changes']);
        $this->assertStringNotContainsString('Fremde API', $json);
        $this->assertStringNotContainsString($foreign->slug, $json);

        foreach (['password', 'remember_token', 'two_factor', 'passkey', 'token_hash', 'input_hash', 'fingerprints'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $json, $forbidden);
        }
    }

    public function test_export_contains_spec_raw_text(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $version = $this->uploadDemoVersion($api, 1);
        Storage::disk('local')->delete($version->storage_path);
        $this->uploadDemoVersion($api, 2);

        $data = $this->download($user);

        $this->assertNull($data['apis'][0]['versions'][0]['spec_raw'], 'fehlende Datei → null, kein Abbruch');
        $this->assertSame(
            file_get_contents(base_path('database/seeders/demo/order-service-v2.yaml')),
            $data['apis'][0]['versions'][1]['spec_raw'],
        );
    }

    public function test_export_requires_login(): void
    {
        $this->get(route('settings.export'))->assertRedirect(route('login'));
    }
}
