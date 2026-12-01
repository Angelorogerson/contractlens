<?php

namespace Tests\Feature\Demo;

use App\Models\Api;
use App\Models\User;
use App\Services\DemoAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PurgeDemoAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_demo_accounts_are_deleted_with_their_files(): void
    {
        Storage::fake('local');
        $service = app(DemoAccountService::class);

        $expired = $service->createVisitor();
        $expired->forceFill(['demo_expires_at' => now()->subMinute()])->save();
        $active = $service->createVisitor();
        $regular = User::factory()->create();

        $this->assertCount(4, Storage::disk('local')->allFiles('specs'));

        $this->artisan('contractlens:purge-demo')->assertSuccessful();

        $this->assertNull(User::query()->find($expired->id));
        $this->assertNotNull(User::query()->find($active->id));
        $this->assertNotNull(User::query()->find($regular->id));
        $this->assertSame(0, Api::query()->where('user_id', $expired->id)->count());
        $this->assertCount(2, Storage::disk('local')->allFiles('specs'), 'Dateien des abgelaufenen Kontos entfernt');
    }

    public function test_purge_is_scheduled(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('contractlens:purge-demo')->assertSuccessful();
    }
}
