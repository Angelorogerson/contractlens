<?php

namespace Tests\Feature\Account;

use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_deletes_rows_and_files(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->demoConsumers($api);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);
        $other = $this->demoApi();
        $otherVersion = $this->uploadDemoVersion($other, 1);
        $this->assertCount(3, Storage::disk('local')->allFiles('specs'));

        $this->actingAs($user)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
        $this->assertSame(1, DB::table('apis')->count());
        $this->assertSame(1, DB::table('api_versions')->count());
        $this->assertSame(0, DB::table('consumers')->count());
        $this->assertSame(0, DB::table('consumer_usages')->count());
        $this->assertSame(0, DB::table('comparisons')->count());
        $this->assertSame(0, DB::table('changes')->count());
        $this->assertSame([$otherVersion->storage_path], Storage::disk('local')->allFiles('specs'));
    }

    public function test_files_survive_if_transaction_fails(): void
    {
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);

        // Die Transaktion scheitert beim Löschen des Nutzers
        User::deleting(fn (): bool => throw new \RuntimeException('Löschen fehlgeschlagen'));

        try {
            app(AccountDeletionService::class)->delete($user);
            $this->fail('RuntimeException erwartet');
        } catch (\RuntimeException $e) {
            $this->assertSame('Löschen fehlgeschlagen', $e->getMessage());
        }

        $this->assertNotNull($user->fresh());
        $this->assertSame(1, DB::table('api_versions')->count());
        $this->assertCount(1, Storage::disk('local')->allFiles('specs'));
    }
}
