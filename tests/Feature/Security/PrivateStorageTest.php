<?php

namespace Tests\Feature\Security;

use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * 11.10: echte Disk "local" (storage/app/private), Zufallsnamen, kein öffentlicher Link.
 */
class PrivateStorageTest extends TestCase
{
    use RefreshDatabase;

    private ?string $stored = null;

    protected function tearDown(): void
    {
        if ($this->stored !== null) {
            Storage::disk('local')->delete($this->stored);
        }

        parent::tearDown();
    }

    public function test_spec_file_is_private_with_random_name(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $api = Api::factory()->for($user)->create();

        $this->actingAs($user)->post(route('apis.versions.store', $api), [
            'label' => 'v1',
            'spec_text' => (string) file_get_contents(base_path('database/seeders/demo/order-service-v1.yaml')),
        ])->assertStatus(303);

        $this->stored = ApiVersion::query()->sole()->storage_path;
        $name = basename($this->stored);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.yaml$/', $name);
        $this->assertFileExists(storage_path('app/private/specs/'.$name));
        $this->assertSame(storage_path('app/private'), config('filesystems.disks.local.root'));
        $this->assertFalse((bool) config('filesystems.disks.local.serve'));

        $this->actingAs($user)->get('/storage/specs/'.$name)->assertNotFound();
        $this->get('/storage/specs/'.$name)->assertNotFound();
    }
}
