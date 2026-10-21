<?php

namespace Tests\Feature\Versions;

use App\Enums\VersionStatus;
use App\Jobs\AnalyzeVersionJob;
use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class UploadVersionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Api $api;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Queue::fake();
        $this->user = User::factory()->create();
        $this->api = Api::factory()->for($this->user)->create();
    }

    private function fixture(string $path): string
    {
        return (string) file_get_contents(base_path($path));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return TestResponse<Response>
     */
    private function upload(array $data): TestResponse
    {
        return $this->actingAs($this->user)
            ->from(route('apis.versions.create', $this->api))
            ->post(route('apis.versions.store', $this->api), $data + ['label' => 'v1']);
    }

    private function assertNothingStored(): void
    {
        $this->assertSame(0, ApiVersion::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('specs'));
    }

    public function test_valid_yaml_file_creates_pending_version(): void
    {
        $file = UploadedFile::fake()->createWithContent('order-service.yaml', $this->fixture('database/seeders/demo/order-service-v1.yaml'));

        $this->upload(['spec_file' => $file])
            ->assertStatus(303)
            ->assertRedirect(route('apis.show', $this->api))
            ->assertInertiaFlash('toast.type', 'success');

        $version = ApiVersion::query()->sole();
        $this->assertSame(VersionStatus::Pending, $version->status);
        $this->assertSame('v1', $version->label);
        $this->assertMatchesRegularExpression('#^specs/[0-9a-f-]{36}\.yaml$#', $version->storage_path);
        Storage::disk('local')->assertExists($version->storage_path);
        $this->assertSame(hash('sha256', $this->fixture('database/seeders/demo/order-service-v1.yaml')), $version->spec_hash);
    }

    public function test_valid_json_file_creates_pending_version(): void
    {
        $file = UploadedFile::fake()->createWithContent('spec.json', $this->fixture('tests/Fixtures/specs/_engine/json_vs_yaml/old.json'));

        $this->upload(['spec_file' => $file])->assertStatus(303);

        $this->assertStringEndsWith('.json', ApiVersion::query()->sole()->storage_path);
    }

    public function test_pasted_text_is_stored_as_yaml_or_json(): void
    {
        $this->upload(['spec_text' => $this->fixture('database/seeders/demo/order-service-v1.yaml')])->assertStatus(303);
        $this->upload(['spec_text' => $this->fixture('tests/Fixtures/specs/_engine/json_vs_yaml/old.json'), 'label' => 'v2'])->assertStatus(303);

        $paths = ApiVersion::query()->orderBy('id')->pluck('storage_path')->all();
        $this->assertStringEndsWith('.yaml', $paths[0]);
        $this->assertStringEndsWith('.json', $paths[1]);
    }

    public function test_invalid_yaml_shows_line_number(): void
    {
        $file = UploadedFile::fake()->createWithContent('broken.yaml', $this->fixture('tests/Fixtures/invalid/broken.yaml'));

        $this->upload(['spec_file' => $file])
            ->assertRedirect(route('apis.versions.create', $this->api))
            ->assertSessionHasErrors(['spec' => 'Zeile 4: YAML-Syntaxfehler.']);
        $this->assertNothingStored();
    }

    public function test_swagger2_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('swagger2.yaml', $this->fixture('tests/Fixtures/invalid/swagger2.yaml'));

        $this->upload(['spec_file' => $file])->assertSessionHasErrors([
            'spec' => 'swagger: Swagger/OpenAPI 2.0 wird nicht unterstützt. Bitte nach OpenAPI 3.0 oder 3.1 konvertieren.',
        ]);
        $this->assertNothingStored();
    }

    public function test_external_ref_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('external.yaml', $this->fixture('tests/Fixtures/invalid/external_ref.yaml'));

        $this->upload(['spec_file' => $file])->assertSessionHasErrors([
            'spec' => 'paths./x.get.responses.200.content.application/json.schema: Externe Referenz wird nicht unterstützt (nur `#/…`).',
        ]);
        $this->assertNothingStored();
    }

    public function test_empty_paths_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('empty.yaml', $this->fixture('tests/Fixtures/invalid/empty_paths.yaml'));

        $this->upload(['spec_file' => $file])->assertSessionHasErrors(['spec' => 'paths: `paths` enthält keine Pfade.']);
        $this->assertNothingStored();
    }

    public function test_file_over_2mb_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('big.yaml', 'openapi: 3.0.3'."\n".str_repeat('#', 2 * 1024 * 1024));

        $this->upload(['spec_file' => $file])->assertSessionHasErrors(['spec_file' => 'Die Datei ist größer als 2 MB.']);
        $this->assertNothingStored();
    }

    public function test_wrong_extension_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('spec.txt', $this->fixture('database/seeders/demo/order-service-v1.yaml'));

        $this->upload(['spec_file' => $file])->assertSessionHasErrors(['spec_file' => 'Erlaubt sind .json, .yaml und .yml.']);
        $this->assertNothingStored();
    }

    public function test_binary_content_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('bin.yaml', "openapi: 3.0.3\n\0\x01\x02");

        $this->upload(['spec_file' => $file])->assertSessionHasErrors(['spec' => 'Die Datei ist keine Textdatei (UTF-8).']);
        $this->assertNothingStored();
    }

    public function test_duplicate_spec_is_rejected(): void
    {
        $raw = $this->fixture('database/seeders/demo/order-service-v1.yaml');

        $this->upload(['spec_text' => $raw])->assertStatus(303);
        $this->upload(['spec_text' => $raw, 'label' => 'v2'])
            ->assertSessionHasErrors(['spec' => 'Diese Spezifikation wurde bereits als Version v1 hochgeladen.']);

        $this->assertSame(1, ApiVersion::query()->count());
        $this->assertCount(1, Storage::disk('local')->allFiles('specs'));
    }

    public function test_duplicate_label_is_rejected(): void
    {
        $this->upload(['spec_text' => $this->fixture('database/seeders/demo/order-service-v1.yaml')])->assertStatus(303);
        $this->upload(['spec_text' => $this->fixture('database/seeders/demo/order-service-v2.yaml')])
            ->assertSessionHasErrors(['label' => 'Diese API hat bereits eine Version mit diesem Label.']);

        $this->assertSame(1, ApiVersion::query()->count());
    }

    public function test_create_page_props(): void
    {
        $this->actingAs($this->user)->get(route('apis.versions.create', $this->api))
            ->assertOk()
            ->assertInertia(fn ($p) => $p->component('versions/create')
                ->where('api.slug', $this->api->slug)
                ->where('limits.maxKb', 2048)
                ->where('suggestedLabel', 'v1'));
    }

    public function test_all_spec_issues_are_shared_as_list(): void
    {
        $raw = "openapi: 3.0.3\ninfo: { title: T, version: \"1\" }\npaths:\n  a: { get: { responses: { \"200\": { description: ok } } } }\n  b: { get: { responses: { \"200\": { description: ok } } } }\n";

        $this->upload(['spec_text' => $raw]);
        $this->actingAs($this->user)->get(route('apis.versions.create', $this->api))
            ->assertInertia(fn ($p) => $p->where('errors.spec', "paths.a: Pfad muss mit `/` beginnen.\npaths.b: Pfad muss mit `/` beginnen."));
    }

    public function test_job_is_dispatched(): void
    {
        $this->upload(['spec_text' => $this->fixture('database/seeders/demo/order-service-v1.yaml')])->assertStatus(303);

        Queue::assertPushed(AnalyzeVersionJob::class, fn (AnalyzeVersionJob $job): bool => $job->version->is(ApiVersion::query()->sole()));
    }
}
