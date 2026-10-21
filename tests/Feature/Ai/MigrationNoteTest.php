<?php

namespace Tests\Feature\Ai;

use App\Domain\Ai\MigrationNoteGenerator;
use App\Domain\Ai\MigrationNoteInput;
use App\Domain\Ai\MigrationNoteValidator;
use App\Enums\ComparisonStatus;
use App\Models\AiNote;
use App\Models\Api;
use App\Models\Change;
use App\Models\Comparison;
use App\Models\Consumer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

/**
 * Zählt Aufrufe und merkt sich die Eingabe; liefert eine gültige Note.
 */
class SpyGenerator implements MigrationNoteGenerator
{
    public int $calls = 0;

    /** @var list<MigrationNoteInput> */
    public array $inputs = [];

    public function generate(MigrationNoteInput $input): array
    {
        $this->calls++;
        $this->inputs[] = $input;

        return [
            'summary' => 'Spy',
            'steps' => array_map(fn (array $c): array => ['change_id' => $c['change_id'], 'action' => 'Anpassen', 'example' => null], $input->changes),
        ];
    }

    public function model(): string
    {
        return 'spy';
    }
}

/**
 * Liefert immer eine ungültige Note (unbekannte change_id).
 */
class InvalidOutputGenerator implements MigrationNoteGenerator
{
    public int $calls = 0;

    public function generate(MigrationNoteInput $input): array
    {
        $this->calls++;

        return ['summary' => 'Falsch', 'steps' => [['change_id' => 999999, 'action' => 'x', 'example' => null]]];
    }

    public function model(): string
    {
        return 'invalid';
    }
}

class MigrationNoteTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    private User $user;

    private Api $api;

    private Comparison $comparison;

    private Consumer $mobile;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->user = User::factory()->create();
        $this->api = $this->demoApi($this->user);
        [, $this->mobile] = $this->demoConsumers($this->api);
        $this->uploadDemoVersion($this->api, 1);
        $this->uploadDemoVersion($this->api, 2);
        $this->comparison = Comparison::query()->sole();
        $this->api->update(['ai_opt_in' => true]);
    }

    private function requestNote(?Consumer $consumer = null): TestResponse
    {
        return $this->actingAs($this->user)
            ->from(route('apis.comparisons.impact', [$this->api, $this->comparison]))
            ->post(route('apis.migration-notes.store', [$this->api, $this->comparison, $consumer ?? $this->mobile]));
    }

    public function test_requires_opt_in(): void
    {
        $this->api->update(['ai_opt_in' => false]);

        $this->requestNote()->assertForbidden();
        $this->assertSame(0, AiNote::query()->count());
    }

    public function test_note_is_created_with_fake_generator(): void
    {
        $this->requestNote()->assertStatus(303);

        $note = AiNote::query()->sole();
        $this->assertSame('fake', $note->model);
        $this->assertSame('2 Änderungen betreffen diesen Consumer.', $note->content['summary']);
        $this->assertCount(2, $note->content['steps']);
        $this->assertTrue(MigrationNoteValidator::validate($note->content, array_column($note->content['steps'], 'change_id')));
    }

    public function test_input_contains_only_structured_changes(): void
    {
        $spy = new SpyGenerator;
        $this->app->instance(MigrationNoteGenerator::class, $spy);

        $this->requestNote()->assertStatus(303);

        $this->assertSame(1, $spy->calls);
        $changes = $spy->inputs[0]->changes;
        $this->assertCount(2, $changes);

        foreach ($changes as $change) {
            $this->assertSame(['change_id', 'code', 'rule', 'location', 'before', 'after'], array_keys($change));
        }

        $json = $spy->inputs[0]->toJson();
        $this->assertStringNotContainsString('Mobile-App', $json);
        $this->assertStringNotContainsString('Team Mobile', $json);
        $this->assertStringNotContainsString('Bestellungen', $json);   // API-Beschreibung
        $this->assertStringNotContainsString('display_location', $json);
    }

    public function test_cache_hit_does_not_call_generator_again(): void
    {
        $spy = new SpyGenerator;
        $this->app->instance(MigrationNoteGenerator::class, $spy);

        $this->requestNote()->assertStatus(303);
        $this->requestNote()->assertStatus(303);

        $this->assertSame(1, $spy->calls);
        $this->assertSame(1, AiNote::query()->count());
    }

    public function test_invalid_json_retries_once_then_falls_back(): void
    {
        $invalid = new InvalidOutputGenerator;
        $this->app->instance(MigrationNoteGenerator::class, $invalid);

        $this->requestNote()->assertStatus(303);

        $this->assertSame(2, $invalid->calls);
        $note = AiNote::query()->sole();
        $this->assertSame(AiNote::FALLBACK_MODEL, $note->model);
        $this->assertCount(2, $note->content['steps']);
    }

    public function test_unknown_change_id_is_invalid(): void
    {
        $this->assertFalse(MigrationNoteValidator::validate(
            ['summary' => 'x', 'steps' => [['change_id' => 7, 'action' => 'a', 'example' => null]]],
            [1, 2],
        ));
    }

    public function test_max_30_changes(): void
    {
        $comparison = Comparison::factory()->create(['api_id' => $this->api->id, 'status' => ComparisonStatus::Done]);

        for ($i = 0; $i < 35; $i++) {
            Change::factory()->create([
                'comparison_id' => $comparison->id,
                'location' => "GET /orders/{} › response.200.f{$i}",
                'display_location' => "GET /orders/{id} › response.200.f{$i}",
            ]);
        }

        $spy = new SpyGenerator;
        $this->app->instance(MigrationNoteGenerator::class, $spy);

        $this->actingAs($this->user)
            ->post(route('apis.migration-notes.store', [$this->api, $comparison, $this->demoConsumer($this->api, 'Alles', 'Team', ['GET /orders/{}'])]))
            ->assertStatus(303);

        $this->assertCount(30, $spy->inputs[0]->changes);
    }

    public function test_daily_limit_21st_request_is_429(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->requestNote()->assertStatus(303);
        }

        $this->requestNote()->assertTooManyRequests();
    }

    public function test_no_http_request_with_fake_driver(): void
    {
        Http::preventStrayRequests();

        $this->requestNote()->assertStatus(303)->assertSessionHasNoErrors();

        $this->assertSame('fake', AiNote::query()->sole()->model);
    }

    public function test_accepted_changes_are_not_in_input(): void
    {
        $this->comparison->changes()->where('code', 'R03')->update(['accepted_at' => now(), 'accepted_reason' => 'abgestimmt']);
        $spy = new SpyGenerator;
        $this->app->instance(MigrationNoteGenerator::class, $spy);

        $this->requestNote()->assertStatus(303);

        $this->assertSame(['R08'], array_column($spy->inputs[0]->changes, 'code'));
    }

    public function test_consumer_of_other_api_returns_404(): void
    {
        $foreign = $this->demoConsumer($this->demoApi(), 'Fremd', 'x', ['GET /orders']);

        $this->requestNote($foreign)->assertNotFound();
    }

    public function test_foreign_user_gets_404(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('apis.migration-notes.store', [$this->api, $this->comparison, $this->mobile]))
            ->assertNotFound();
    }

    public function test_impact_page_shows_note_for_current_input(): void
    {
        $this->requestNote();

        $this->actingAs($this->user)->get(route('apis.comparisons.impact', [$this->api, $this->comparison]))
            ->assertInertia(fn (Assert $p) => $p->where('aiOptIn', true)
                ->where("notes.{$this->mobile->id}.model", 'fake')
                ->has("notes.{$this->mobile->id}.content.steps", 2)
                ->has('notes', 2));
    }

    public function test_opt_in_can_be_toggled_by_owner_only(): void
    {
        $this->actingAs($this->user)->patch(route('apis.ai-opt-in', $this->api), ['ai_opt_in' => false])->assertStatus(303);
        $this->assertFalse($this->api->refresh()->ai_opt_in);

        $this->actingAs($this->user)->patch(route('apis.ai-opt-in', $this->api), ['ai_opt_in' => 'kaputt'])->assertSessionHasErrors('ai_opt_in');

        $this->actingAs(User::factory()->create())->patch(route('apis.ai-opt-in', $this->api), ['ai_opt_in' => true])->assertNotFound();
        $this->assertFalse($this->api->refresh()->ai_opt_in);
    }

    public function test_ollama_driver_is_not_available_before_o06(): void
    {
        config(['contractlens.ai.driver' => 'ollama']);

        $this->expectException(\InvalidArgumentException::class);
        app(MigrationNoteGenerator::class);
    }
}
