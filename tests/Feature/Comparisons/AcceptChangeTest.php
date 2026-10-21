<?php

namespace Tests\Feature\Comparisons;

use App\Domain\Spec\Verdict\Verdict;
use App\Models\Api;
use App\Models\Change;
use App\Models\Comparison;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

class AcceptChangeTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    private User $user;

    private Api $api;

    private Comparison $comparison;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->user = User::factory()->create();
        $this->api = $this->demoApi($this->user);
        $this->demoConsumers($this->api);
        $this->uploadDemoVersion($this->api, 1);
        $this->uploadDemoVersion($this->api, 2);
        $this->comparison = Comparison::query()->sole();
    }

    private function change(string $code): Change
    {
        return $this->comparison->changes()->where('code', $code)->sole();
    }

    private function accept(Change $change, string $reason = 'Mit Team Mobile abgestimmt'): void
    {
        $this->actingAs($this->user)
            ->from(route('apis.comparisons.show', [$this->api, $this->comparison]))
            ->post(route('apis.changes.accept', [$this->api, $this->comparison, $change]), ['reason' => $reason])
            ->assertStatus(303)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('apis.comparisons.show', [$this->api, $this->comparison]));
    }

    public function test_accepting_both_affecting_breaking_changes_turns_demo_from_block_to_review(): void
    {
        $this->assertSame(Verdict::Block, $this->comparison->verdict);

        $this->accept($this->change('R03'));
        $this->accept($this->change('R08'));

        $this->comparison->refresh();
        $this->assertSame(Verdict::Review, $this->comparison->verdict, 'R07 bleibt offen');
        $this->assertSame(1, $this->comparison->breaking_count);
        $this->assertSame('Mit Team Mobile abgestimmt', $this->change('R03')->accepted_reason);
        $this->assertNotNull($this->change('R03')->accepted_at);
    }

    public function test_accepting_all_open_breaking_and_potential_affecting_changes_gives_pass(): void
    {
        foreach (['R03', 'R08', 'R07', 'R11'] as $code) {
            $this->accept($this->change($code));
        }

        $this->assertSame(Verdict::Pass, $this->comparison->refresh()->verdict);
    }

    public function test_reason_required_min_3(): void
    {
        $url = route('apis.changes.accept', [$this->api, $this->comparison, $this->change('R03')]);

        $this->actingAs($this->user)->post($url, ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($this->user)->post($url, ['reason' => '  ab  '])->assertSessionHasErrors('reason');
        $this->actingAs($this->user)->post($url, ['reason' => str_repeat('x', 501)])->assertSessionHasErrors('reason');

        $this->assertNull($this->change('R03')->accepted_at);
    }

    public function test_already_accepted_is_validation_error(): void
    {
        $change = $this->change('R03');
        $this->accept($change, 'Erste Begründung');

        $this->actingAs($this->user)
            ->post(route('apis.changes.accept', [$this->api, $this->comparison, $change]), ['reason' => 'Zweite Begründung'])
            ->assertSessionHasErrors(['reason' => __('contractlens.change.already_accepted')]);

        $this->assertSame('Erste Begründung', $change->refresh()->accepted_reason);
    }

    public function test_unaccept_restores_block(): void
    {
        $change = $this->change('R03');
        $this->accept($change);
        $this->accept($this->change('R08'));

        $this->actingAs($this->user)
            ->delete(route('apis.changes.unaccept', [$this->api, $this->comparison, $change]))
            ->assertStatus(303);

        $this->assertSame(Verdict::Block, $this->comparison->refresh()->verdict);
        $change->refresh();
        $this->assertNull($change->accepted_at);
        $this->assertNull($change->accepted_reason);
    }

    public function test_unaccept_on_open_change_does_nothing(): void
    {
        $this->actingAs($this->user)
            ->delete(route('apis.changes.unaccept', [$this->api, $this->comparison, $this->change('R03')]))
            ->assertStatus(303);

        $this->assertSame(Verdict::Block, $this->comparison->refresh()->verdict);
    }

    public function test_change_of_other_comparison_returns_404(): void
    {
        $other = $this->demoApi($this->user);
        $this->uploadDemoVersion($other, 1);
        $this->uploadDemoVersion($other, 2);
        $foreignChange = Comparison::query()->where('api_id', $other->id)->sole()->changes()->firstOrFail();

        $this->actingAs($this->user)
            ->post(route('apis.changes.accept', [$this->api, $this->comparison, $foreignChange]), ['reason' => 'abgestimmt'])
            ->assertNotFound();
        $this->actingAs($this->user)
            ->delete(route('apis.changes.unaccept', [$this->api, $this->comparison, $foreignChange]))
            ->assertNotFound();
    }

    public function test_foreign_user_gets_404(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('apis.changes.accept', [$this->api, $this->comparison, $this->change('R03')]), ['reason' => 'abgestimmt'])
            ->assertNotFound();
    }

    public function test_comparison_not_done_is_409(): void
    {
        $this->comparison->update(['status' => 'running']);

        $this->actingAs($this->user)
            ->post(route('apis.changes.accept', [$this->api, $this->comparison, $this->change('R03')]), ['reason' => 'abgestimmt'])
            ->assertStatus(409);
    }
}
