<?php

namespace Tests\Feature\Features;

use App\Domain\Ai\FallbackTemplates;
use App\Domain\Ai\MigrationNoteInput;
use App\Models\User;
use App\Services\ChangelogRenderer;
use App\Services\ComparisonVerdictService;
use App\Services\SystemStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

/**
 * Sprache, Fehlerseiten, Link-Vorschau, Rechtsseiten, Vorabprüfung und Bereitschafts-Check der öffentlichen Demo.
 */
class PublicPagesTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    // ------------------------------------------------------------ Sprache

    public function test_language_follows_link_then_cookie_then_browser(): void
    {
        $this->get('/')->assertSee('<html lang="de"', false)->assertHeader('Content-Language', 'de');
        $this->get('/', ['Accept-Language' => 'en-US,en;q=0.9'])->assertSee('<html lang="en"', false);
        $this->get('/', ['Accept-Language' => 'fr-FR'])->assertSee('<html lang="en"', false);
        $this->withUnencryptedCookie('locale', 'en')->get('/')->assertSee('<html lang="en"', false);
        $this->withUnencryptedCookie('locale', 'xx')->get('/')->assertSee('<html lang="de"', false);
        $this->get('/?lang=en')->assertSee('<html lang="en"', false)->assertPlainCookie('locale', 'en');
    }

    public function test_german_and_english_files_have_the_same_keys_and_placeholders(): void
    {
        foreach (['contractlens', 'spec', 'changelog', 'errors', 'meta'] as $file) {
            $de = Arr::dot(require lang_path("de/{$file}.php"));
            $en = Arr::dot(require lang_path("en/{$file}.php"));

            $this->assertSame([], array_merge(array_diff(array_keys($de), array_keys($en)), array_diff(array_keys($en), array_keys($de))), $file);

            foreach ($de as $key => $text) {
                $this->assertSame(self::placeholders($text), self::placeholders($en[$key]), "{$file}.{$key}");
            }
        }
    }

    /**
     * @return list<string>
     */
    private static function placeholders(string $text): array
    {
        preg_match_all('/(?<!\w):([a-z]+)/', $text, $matches);
        $names = array_values(array_unique($matches[1]));
        sort($names);

        return $names;
    }

    public function test_stored_failures_tree_changelog_and_notes_follow_the_reader(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $api = $this->demoApi($user);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);
        [, $mobile] = $this->demoConsumers($api);
        $comparison = $api->comparisons()->sole();
        $result = app(ComparisonVerdictService::class)->evaluate($comparison)['result'];
        $this->actingAs($user);

        app()->setLocale('en');
        $markdown = app(ChangelogRenderer::class)->render($comparison, $result);
        $this->assertStringContainsString('**Verdict:** Block – 2 breaking changes affect 1 consumer', $markdown);
        $this->assertDoesNotMatchRegularExpression('/[äöüß]|\{\w+\|/u', $markdown);

        $english = ['Accept-Language' => 'en'];
        $tree = fn (array $headers) => $this->getJson(route('apis.tree', [$api, 'parent' => 'GET /orders']), $headers)->json('nodes.*.label');
        $this->assertSame(['Parameters', 'Responses'], $tree($english));
        $this->assertSame(['Parameter', 'Responses'], $tree([]));   // gleicher Cache, andere Sprache

        $change = ['change_id' => 1, 'code' => 'R07', 'rule' => 'x', 'location' => 'GET /a', 'before' => null, 'after' => null];
        $this->assertSame('1 change affects this consumer.', FallbackTemplates::note(new MigrationNoteInput([$change], 'en'))['summary']);
        $this->assertSame('1 Änderung betrifft diesen Consumer.', FallbackTemplates::note(new MigrationNoteInput([$change]))['summary']);
        $this->assertNotSame((new MigrationNoteInput([$change], 'en'))->hash(), (new MigrationNoteInput([$change]))->hash());
        $this->assertNotNull($mobile->id);
    }

    // ------------------------------------------------------------ Fehlerseiten

    public function test_error_pages_are_branded_bilingual_and_reveal_nothing(): void
    {
        config(['app.debug' => false]);
        Route::get('/_fehler/{code}', fn (int $code) => $code === 500 ? throw new \RuntimeException('geheime Interna') : abort($code, 'geheime Interna'));

        foreach ([403, 404, 419, 429, 500, 503] as $code) {
            $this->get("/_fehler/{$code}")->assertStatus($code)
                ->assertSee(__("errors.{$code}.title", locale: 'de'))->assertDontSee('geheime Interna')->assertSee('noindex', false);
            $this->get("/_fehler/{$code}", ['Accept-Language' => 'en'])->assertStatus($code)->assertSee(__("errors.{$code}.title", locale: 'en'));
        }

        $this->get('/gibt-es-nicht')->assertNotFound()->assertSee('Seite nicht gefunden');
    }

    // ------------------------------------------------------------ Link-Vorschau

    public function test_public_pages_have_a_preview_and_app_pages_stay_out_of_search(): void
    {
        config(['app.url' => 'https://demo.example']);

        foreach (['home' => 'welcome', 'rules' => 'rules', 'legal.imprint' => 'legal'] as $route => $key) {
            $this->get(route($route))->assertOk()
                ->assertSee('<meta property="og:title" content="'.e(__("meta.{$key}.title")).'">', false)
                ->assertSee('content="https://demo.example/images/og.png"', false)
                ->assertSee('<link rel="canonical" href="https://demo.example/', false)
                ->assertDontSee('noindex', false);
        }

        $this->assertSame([1200, 630], array_slice((array) getimagesize(public_path('images/og.png')), 0, 2));
        $this->get(route('login'))->assertSee('<meta name="robots" content="noindex">', false);
    }

    // ------------------------------------------------------------ Rechtsseiten

    public function test_legal_pages_take_the_operator_from_the_environment(): void
    {
        config(['contractlens.legal.name' => 'Muster GmbH']);

        foreach (['impressum' => 'imprint', 'datenschutz' => 'privacy'] as $path => $page) {
            $this->get("/{$path}")->assertOk()->assertInertia(fn (Assert $inertia) => $inertia
                ->component('legal')->where('page', $page)->where('operator.name', 'Muster GmbH'));
        }
    }

    // ------------------------------------------------------------ Vorabprüfung

    public function test_preflight_reports_gaps_without_printing_values(): void
    {
        config(['app.key' => 'base64:geheimer-schluessel', 'app.debug' => true]);

        $this->artisan('contractlens:preflight')
            ->expectsOutputToContain('APP_DEBUG')
            ->expectsOutputToContain('CONTRACTLENS_LEGAL_NAME')
            ->doesntExpectOutputToContain('geheimer-schluessel')
            ->assertFailed();
    }

    public function test_preflight_passes_for_a_complete_configuration(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.debug' => false, 'app.url' => 'https://demo.example', 'session.secure' => true,
            'contractlens.demo.login_enabled' => true, 'contractlens.demo.mode' => 'visitor',
            'contractlens.legal' => ['name' => 'a', 'street' => 'b', 'city' => 'c', 'email' => 'd@example.org'],
        ]);

        if (! is_file(public_path('build/manifest.json'))) {
            $this->markTestSkipped('Frontend ist nicht gebaut.');
        }

        $this->artisan('contractlens:preflight')->expectsOutputToContain('bestanden')->assertSuccessful();
    }

    // ------------------------------------------------------------ Bereitschafts-Check

    public function test_health_shows_three_words_and_fails_without_a_database(): void
    {
        $this->getJson('/health')->assertOk()->assertExactJsonStructure(['status', 'database', 'worker'])->assertCookieMissing(config('session.cookie'));

        $this->mock(SystemStatusService::class)->shouldReceive('snapshot')->andThrow(new \RuntimeException('Host db.intern nicht erreichbar'));
        $this->getJson('/health')->assertStatus(503)->assertExactJson(['status' => 'error', 'database' => 'error', 'worker' => 'unknown']);
    }
}
