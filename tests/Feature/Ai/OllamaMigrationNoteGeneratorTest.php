<?php

namespace Tests\Feature\Ai;

use App\Domain\Ai\MigrationNoteGenerator;
use App\Domain\Ai\OllamaMigrationNoteGenerator;
use App\Models\AiNote;
use App\Models\Api;
use App\Models\Comparison;
use App\Models\Consumer;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

/**
 * O-06: nur mit Http::fake, kein echter Netzwerkzugriff.
 */
class OllamaMigrationNoteGeneratorTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    private const URL = 'http://ollama.test:11434/api/chat';

    private User $user;

    private Api $api;

    private Comparison $comparison;

    private Consumer $mobile;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Http::preventStrayRequests();
        config([
            'contractlens.ai.driver' => 'ollama',
            'contractlens.ai.ollama.base_url' => 'http://ollama.test:11434',
            'contractlens.ai.ollama.model' => 'llama3.2:3b',
        ]);

        $this->user = User::factory()->create();
        $this->api = $this->demoApi($this->user);
        [, $this->mobile] = $this->demoConsumers($this->api);
        $this->uploadDemoVersion($this->api, 1);
        $this->uploadDemoVersion($this->api, 2);
        $this->comparison = Comparison::query()->sole();
        $this->api->update(['ai_opt_in' => true]);
    }

    private function requestNote(): void
    {
        $this->actingAs($this->user)
            ->post(route('apis.migration-notes.store', [$this->api, $this->comparison, $this->mobile]))
            ->assertStatus(303);
    }

    /**
     * @return list<int>
     */
    private function mobileChangeIds(): array
    {
        return array_values($this->comparison->changes()->whereIn('code', ['R03', 'R08'])->orderBy('id')->pluck('id')->map(fn (mixed $id): int => (int) $id)->all());
    }

    public function test_driver_binding_uses_ollama_generator(): void
    {
        $generator = app(MigrationNoteGenerator::class);

        $this->assertInstanceOf(OllamaMigrationNoteGenerator::class, $generator);
        $this->assertSame('llama3.2:3b', $generator->model());
    }

    public function test_valid_response_is_used(): void
    {
        $steps = array_map(fn (int $id): array => ['change_id' => $id, 'action' => 'Anpassen', 'example' => null], $this->mobileChangeIds());
        Http::fake([self::URL => Http::response(['message' => ['role' => 'assistant', 'content' => json_encode(['summary' => 'Zwei Punkte.', 'steps' => $steps])]])]);

        $this->requestNote();

        $note = AiNote::query()->sole();
        $this->assertSame('llama3.2:3b', $note->model);
        $this->assertSame('Zwei Punkte.', $note->content['summary']);
        Http::assertSentCount(1);
    }

    public function test_invalid_content_falls_back(): void
    {
        Http::fake([self::URL => Http::response(['message' => ['role' => 'assistant', 'content' => 'kein JSON']])]);

        $this->requestNote();

        $this->assertSame(AiNote::FALLBACK_MODEL, AiNote::query()->sole()->model);
        Http::assertSentCount(2);   // ein weiterer Versuch, dann Standardtexte
    }

    public function test_unknown_change_id_in_response_falls_back(): void
    {
        Http::fake([self::URL => Http::response(['message' => ['content' => json_encode(['summary' => 'x', 'steps' => [['change_id' => 999999, 'action' => 'x', 'example' => null]]])]])]);

        $this->requestNote();

        $this->assertSame(AiNote::FALLBACK_MODEL, AiNote::query()->sole()->model);
    }

    public function test_http_500_falls_back(): void
    {
        Http::fake([self::URL => Http::response('Fehler', 500)]);

        $this->requestNote();

        $this->assertSame(AiNote::FALLBACK_MODEL, AiNote::query()->sole()->model);
        Http::assertSentCount(2);
    }

    public function test_request_body_contains_schema_and_no_extra_data(): void
    {
        Http::fake([self::URL => Http::response(['message' => ['content' => 'x']])]);

        $this->requestNote();

        Http::assertSent(function (Request $request): bool {
            $body = $request->data();
            $user = json_decode((string) $body['messages'][1]['content'], true);

            return $request->url() === self::URL
                && $body['model'] === 'llama3.2:3b'
                && $body['stream'] === false
                && ($body['format']['title'] ?? null) === 'ContractLensMigrationNote'
                && $body['messages'][0] === ['role' => 'system', 'content' => OllamaMigrationNoteGenerator::SYSTEM_PROMPT]
                && array_keys($user) === ['changes']
                && array_column($user['changes'], 'change_id') === $this->mobileChangeIds()
                && array_keys($user['changes'][0]) === ['change_id', 'code', 'rule', 'location', 'before', 'after']
                && ! str_contains((string) $body['messages'][1]['content'], 'Mobile-App');
        });
    }

    public function test_missing_model_fails_with_clear_message(): void
    {
        config(['contractlens.ai.ollama.model' => '']);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('OLLAMA_MODEL ist leer');
        AppServiceProvider::ollamaModel();
    }
}
