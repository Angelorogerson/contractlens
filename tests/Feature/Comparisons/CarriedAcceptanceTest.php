<?php

namespace Tests\Feature\Comparisons;

use App\Domain\Spec\Parsing\SpecFormat;
use App\Domain\Spec\Verdict\Verdict;
use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\Change;
use App\Models\ChangeAcceptance;
use App\Models\Comparison;
use App\Models\User;
use App\Services\AccountExportService;
use App\Services\SpecUploadService;
use App\Services\UploadedSpec;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\Response;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

/**
 * K16 / Funktion 7: Akzeptanzen per Opt-in in Folgevergleiche und den CI-Check übernehmen.
 *
 * Folgevergleich mit denselben Änderungen: v1 → v2 (Demo), dann v3 = v1 (Rücknahme) und v4 = v2
 * (erneut ausgeliefert). Der Vergleich v3 → v4 enthält exakt die Änderungen von v1 → v2.
 */
class CarriedAcceptanceTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    private User $user;

    private Api $api;

    private Comparison $first;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->user = User::factory()->create();
        $this->api = $this->demoApi($this->user);
        $this->demoConsumers($this->api);
        $this->uploadDemoVersion($this->api, 1);
        $this->uploadDemoVersion($this->api, 2);
        $this->first = Comparison::query()->sole();
    }

    private function enableCarry(bool $enabled = true): void
    {
        $this->actingAs($this->user)
            ->patch(route('apis.carry-acceptances', $this->api), ['carry_acceptances' => $enabled])
            ->assertStatus(303)
            ->assertSessionHasNoErrors();
        $this->api->refresh();
    }

    private function change(Comparison $comparison, string $code): Change
    {
        return $comparison->changes()->where('code', $code)->sole();
    }

    /**
     * @param  array<string, string>  $extra
     */
    private function accept(Comparison $comparison, string $code, array $extra = []): void
    {
        $this->actingAs($this->user)
            ->post(route('apis.changes.accept', [$this->api, $comparison, $this->change($comparison, $code)]), ['reason' => 'Mit Team Mobile abgestimmt', ...$extra])
            ->assertStatus(303)
            ->assertSessionHasNoErrors();
    }

    /**
     * v3 = v1 und v4 = v2 (mit Kommentar, damit der Hash neu ist); liefert den Vergleich v3 → v4.
     */
    private function reapply(): Comparison
    {
        $this->uploadVariant(1, 'v3');
        $version = $this->uploadVariant(2, 'v4');

        return Comparison::query()->where('target_version_id', $version->id)->sole();
    }

    private function uploadVariant(int $demo, string $label): ApiVersion
    {
        $raw = (string) file_get_contents(base_path("database/seeders/demo/order-service-v{$demo}.yaml"))."\n# {$label}\n";

        return app(SpecUploadService::class)->store($this->api, new UploadedSpec($raw, SpecFormat::Yaml, hash('sha256', $raw)), $label)->refresh();
    }

    /**
     * @return TestResponse<Response>
     */
    private function ciCheck(): TestResponse
    {
        $plain = 'clt_'.Str::random(40);
        $this->api->ciTokens()->create(['name' => 'CI', 'token_hash' => hash('sha256', $plain)]);
        $file = UploadedFile::fake()->createWithContent('openapi.yaml', (string) file_get_contents(database_path('seeders/demo/order-service-v2.yaml')));

        return $this->withHeaders(['Accept' => 'application/json', 'Authorization' => 'Bearer '.$plain])
            ->post(route('ci.check', $this->api->slug), ['spec' => $file]);
    }

    // --- Opt-in aus: exakt wie bisher -------------------------------------------------------

    public function test_opt_in_is_off_by_default(): void
    {
        $this->assertFalse($this->api->refresh()->carry_acceptances);

        $this->actingAs($this->user)->get(route('apis.show', $this->api))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('api.carry_acceptances', false)
                ->where('features.accept', true)
                ->where('carriedAcceptances', []));
    }

    public function test_without_opt_in_acceptance_stays_in_its_comparison(): void
    {
        $this->accept($this->first, 'R03');
        $this->accept($this->first, 'R08');

        $this->assertSame(0, ChangeAcceptance::query()->count(), 'ohne Opt-in keine Signatur-Akzeptanz');

        $follow = $this->reapply();
        $this->assertSame(Verdict::Block, $follow->verdict);
        $this->assertSame(0, $follow->changes()->whereNotNull('accepted_at')->count());
        $this->assertSame(Verdict::Review, $this->first->refresh()->verdict);
    }

    public function test_without_opt_in_ci_counts_every_change_as_open(): void
    {
        $this->accept($this->first, 'R03');
        $this->accept($this->first, 'R08');
        $this->uploadVariant(1, 'v3');   // Basis für den CI-Check wieder auf Stand v1

        $json = $this->ciCheck()->assertOk()->assertJsonPath('verdict', 'block')->json();

        $this->assertSame(0, $json['counts']['accepted']);

        foreach ($json['changes'] as $change) {
            $this->assertFalse($change['accepted']);
        }
    }

    // --- Opt-in an -----------------------------------------------------------------------

    public function test_accept_with_opt_in_creates_signature_acceptance_with_default_90_days(): void
    {
        $this->enableCarry();
        $this->freezeSecond();
        $this->accept($this->first, 'R03');

        $acceptance = ChangeAcceptance::query()->sole();
        $change = $this->change($this->first, 'R03');

        $this->assertSame($this->api->id, $acceptance->api_id);
        $this->assertSame('R03', $acceptance->code);
        $this->assertSame($change->id, $acceptance->source_change_id);
        $this->assertSame('Mit Team Mobile abgestimmt', $acceptance->reason);
        $this->assertNotNull($acceptance->expires_at);
        $this->assertTrue($acceptance->expires_at->equalTo(now()->addDays(90)));
        $this->assertNull($change->carried_acceptance_id, 'die Quelle ist eine direkte Akzeptanz');
    }

    public function test_expiry_options_30_and_never(): void
    {
        $this->enableCarry();
        $this->freezeSecond();
        $this->accept($this->first, 'R03', ['expiry' => '30']);
        $this->accept($this->first, 'R08', ['expiry' => 'never']);

        $this->assertTrue(ChangeAcceptance::query()->where('code', 'R03')->sole()->expires_at?->equalTo(now()->addDays(30)));
        $this->assertNull(ChangeAcceptance::query()->where('code', 'R08')->sole()->expires_at);
    }

    public function test_invalid_expiry_is_validation_error(): void
    {
        $this->enableCarry();

        $this->actingAs($this->user)
            ->post(route('apis.changes.accept', [$this->api, $this->first, $this->change($this->first, 'R03')]), ['reason' => 'abgestimmt', 'expiry' => '7'])
            ->assertSessionHasErrors('expiry');

        $this->assertNull($this->change($this->first, 'R03')->accepted_at);
    }

    public function test_acceptance_is_carried_into_follow_up_comparison(): void
    {
        $this->enableCarry();
        $this->accept($this->first, 'R03');
        $this->accept($this->first, 'R08');

        $follow = $this->reapply();

        $this->assertSame(Verdict::Review, $follow->verdict, 'wie im ersten Vergleich: R07 bleibt offen');
        $this->assertSame(1, $follow->breaking_count);

        foreach (['R03', 'R08'] as $code) {
            $carried = $this->change($follow, $code);
            $this->assertNotNull($carried->accepted_at);
            $this->assertNotNull($carried->carried_acceptance_id);
            $this->assertStringStartsWith('[übernommen]', (string) $carried->displayReason());
            $this->assertStringContainsString('Mit Team Mobile abgestimmt', (string) $carried->accepted_reason);
        }

        $this->assertNull($this->change($follow, 'R07')->accepted_at);

        // Diff-Ansicht kennzeichnet übernommene Akzeptanzen
        $this->actingAs($this->user)->get(route('apis.comparisons.show', [$this->api, $follow]))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('carryAcceptances', true)
                ->where('changes', fn ($changes) => collect($changes)->where('code', 'R03')->first()['accepted_carried'] === true
                    && collect($changes)->where('code', 'R07')->first()['accepted_carried'] === false));
    }

    public function test_changelog_marks_carried_acceptances(): void
    {
        $this->enableCarry();
        $this->accept($this->first, 'R03');
        $follow = $this->reapply();

        $markdown = (string) $this->actingAs($this->user)->get(route('apis.comparisons.changelog', [$this->api, $follow]))->assertOk()->getContent();

        $this->assertStringContainsString('übernommen aus früherem Vergleich', $markdown);
        $this->assertStringContainsString('Begründung: Mit Team Mobile abgestimmt', $markdown);
        $this->assertStringNotContainsString('[übernommen]', $markdown);
    }

    public function test_direct_acceptance_in_follow_up_is_never_overwritten(): void
    {
        $follow = $this->reapply();
        $this->accept($follow, 'R03', ['reason' => 'Eigene Begründung']);   // direkt, noch ohne Opt-in
        $own = $this->change($follow, 'R03');
        $this->enableCarry();

        // Akzeptanz derselben Änderung im ersten Vergleich: aktualisiert die Signatur, nicht den Folgevergleich
        $this->accept($this->first, 'R03', ['reason' => 'Andere Begründung']);

        $own->refresh();
        $this->assertSame('Eigene Begründung', $own->accepted_reason);
        $this->assertNull($own->carried_acceptance_id);
    }

    public function test_enabling_opt_in_applies_existing_acceptances_and_disabling_reopens(): void
    {
        $this->enableCarry();
        $this->accept($this->first, 'R03');
        $this->accept($this->first, 'R08');
        $follow = $this->reapply();
        $this->assertSame(Verdict::Review, $follow->refresh()->verdict);

        $this->enableCarry(false);
        $this->assertSame(Verdict::Block, $follow->refresh()->verdict);
        $this->assertSame(0, $follow->changes()->whereNotNull('accepted_at')->count());
        $this->assertSame(Verdict::Review, $this->first->refresh()->verdict, 'direkte Akzeptanzen bleiben');

        $this->enableCarry();
        $this->assertSame(Verdict::Review, $follow->refresh()->verdict);
    }

    public function test_expired_acceptance_is_no_longer_carried(): void
    {
        $this->enableCarry();
        $this->accept($this->first, 'R03', ['expiry' => '30']);
        $this->accept($this->first, 'R08', ['expiry' => '30']);
        $follow = $this->reapply();
        $this->assertSame(Verdict::Review, $follow->refresh()->verdict);

        $this->travel(31)->days();

        // Ablauf ohne Scheduler: beim nächsten Seitenaufruf der API nachgezogen
        $this->actingAs($this->user)->get(route('apis.show', $this->api))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('carriedAcceptances', []));

        $this->assertSame(Verdict::Block, $follow->refresh()->verdict);
        $this->assertNull($this->change($follow, 'R03')->accepted_at);
        $this->assertNotNull($this->change($this->first, 'R03')->accepted_at, 'direkte Akzeptanz läuft nicht ab');

        // auch neue Vergleiche und der CI-Check übernehmen sie nicht mehr
        $this->uploadVariant(1, 'v5');
        $this->ciCheck()->assertOk()->assertJsonPath('verdict', 'block')->assertJsonPath('counts.accepted', 0);
    }

    public function test_acceptance_without_expiry_stays_active(): void
    {
        $this->enableCarry();
        $this->accept($this->first, 'R03', ['expiry' => 'never']);
        $this->travel(400)->days();

        $follow = $this->reapply();

        $this->assertNotNull($this->change($follow, 'R03')->carried_acceptance_id);
    }

    public function test_revoke_on_api_page_reopens_carried_acceptances(): void
    {
        $this->enableCarry();
        $this->accept($this->first, 'R03');
        $this->accept($this->first, 'R08');
        $follow = $this->reapply();
        $acceptance = ChangeAcceptance::query()->where('code', 'R03')->sole();

        $this->actingAs($this->user)->get(route('apis.show', $this->api))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('api.carry_acceptances', true)
                ->has('carriedAcceptances', 2)
                ->where('carriedAcceptances', fn ($items) => collect($items)->where('id', $acceptance->id)->first()['carried_count'] === 1));

        $this->actingAs($this->user)
            ->from(route('apis.show', $this->api))
            ->delete(route('apis.acceptances.destroy', [$this->api, $acceptance]))
            ->assertRedirect(route('apis.show', $this->api));

        $this->assertNotNull($acceptance->refresh()->revoked_at);
        $this->assertNull($this->change($follow, 'R03')->accepted_at);
        $this->assertSame(Verdict::Block, $follow->refresh()->verdict);
        $this->assertNotNull($this->change($this->first, 'R03')->accepted_at, 'die direkte Akzeptanz bleibt');

        $this->actingAs($this->user)->get(route('apis.show', $this->api))
            ->assertInertia(fn (Assert $page) => $page->has('carriedAcceptances', 1));
    }

    public function test_unaccept_of_source_revokes_signature(): void
    {
        $this->enableCarry();
        $this->accept($this->first, 'R03');
        $follow = $this->reapply();
        $this->assertNotNull($this->change($follow, 'R03')->accepted_at);

        $this->actingAs($this->user)
            ->delete(route('apis.changes.unaccept', [$this->api, $this->first, $this->change($this->first, 'R03')]))
            ->assertStatus(303);

        $this->assertNotNull(ChangeAcceptance::query()->sole()->revoked_at);
        $this->assertNull($this->change($this->first, 'R03')->accepted_at);
        $this->assertNull($this->change($follow, 'R03')->accepted_at);
    }

    public function test_unaccept_of_carried_change_revokes_signature_but_keeps_source(): void
    {
        $this->enableCarry();
        $this->accept($this->first, 'R03');
        $follow = $this->reapply();

        $this->actingAs($this->user)
            ->delete(route('apis.changes.unaccept', [$this->api, $follow, $this->change($follow, 'R03')]))
            ->assertStatus(303);

        $this->assertNotNull(ChangeAcceptance::query()->sole()->revoked_at);
        $this->assertNull($this->change($follow, 'R03')->accepted_at);
        $this->assertNotNull($this->change($this->first, 'R03')->accepted_at);
    }

    public function test_reaccept_after_revoke_reactivates_the_signature(): void
    {
        $this->enableCarry();
        $this->accept($this->first, 'R03');
        $acceptance = ChangeAcceptance::query()->sole();
        $this->actingAs($this->user)->delete(route('apis.acceptances.destroy', [$this->api, $acceptance]));
        $this->actingAs($this->user)->delete(route('apis.changes.unaccept', [$this->api, $this->first, $this->change($this->first, 'R03')]));

        $this->accept($this->first, 'R03', ['reason' => 'Neu abgestimmt']);

        $acceptance->refresh();
        $this->assertNull($acceptance->revoked_at);
        $this->assertSame('Neu abgestimmt', $acceptance->reason);
        $this->assertSame(1, ChangeAcceptance::query()->count());
    }

    public function test_ci_counts_carried_acceptances(): void
    {
        $this->enableCarry();
        $this->accept($this->first, 'R03');
        $this->accept($this->first, 'R08');
        $this->uploadVariant(1, 'v3');   // neueste geparste Version = Stand v1

        $json = $this->ciCheck()->assertOk()->assertJsonPath('verdict', 'review')->json();

        $this->assertSame(2, $json['counts']['accepted']);
        $accepted = collect($json['changes'])->where('accepted', true)->pluck('code')->sort()->values()->all();
        $this->assertSame(['R03', 'R08'], $accepted);

        foreach ($json['changes'] as $change) {
            $this->assertIsBool($change['accepted']);
        }

        // Consumer-Zahlen zählen nur offene Änderungen: keine offene breaking-Änderung trifft noch jemanden
        $this->assertSame(0, $json['counts']['breaking_affecting']);

        foreach ($json['affected_consumers'] as $consumer) {
            $this->assertSame(0, $consumer['breaking']);
        }
    }

    public function test_module_accept_off_disables_carrying_everywhere(): void
    {
        $this->enableCarry();
        $this->accept($this->first, 'R03');
        $this->accept($this->first, 'R08');
        config(['contractlens.features.accept' => false]);

        $this->actingAs($this->user)->patch(route('apis.carry-acceptances', $this->api), ['carry_acceptances' => false])->assertNotFound();
        $this->actingAs($this->user)->delete(route('apis.acceptances.destroy', [$this->api, ChangeAcceptance::query()->firstOrFail()]))->assertNotFound();

        $follow = $this->reapply();
        $this->assertSame(Verdict::Block, $follow->verdict);
        $this->uploadVariant(1, 'v5');
        $this->ciCheck()->assertOk()->assertJsonPath('verdict', 'block')->assertJsonPath('counts.accepted', 0);
    }

    // --- Isolation, Limits, Migration ----------------------------------------------------

    public function test_foreign_user_gets_404(): void
    {
        $this->enableCarry();
        $this->accept($this->first, 'R03');
        $acceptance = ChangeAcceptance::query()->sole();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->patch(route('apis.carry-acceptances', $this->api), ['carry_acceptances' => false])->assertNotFound();
        $this->actingAs($stranger)->delete(route('apis.acceptances.destroy', [$this->api, $acceptance]))->assertNotFound();

        $this->assertTrue($this->api->refresh()->carry_acceptances);
        $this->assertNull($acceptance->refresh()->revoked_at);
    }

    public function test_acceptance_of_other_api_is_404(): void
    {
        $this->enableCarry();
        $this->accept($this->first, 'R03');
        $acceptance = ChangeAcceptance::query()->sole();
        $other = $this->demoApi($this->user);

        $this->actingAs($this->user)->delete(route('apis.acceptances.destroy', [$other, $acceptance]))->assertNotFound();

        $this->assertNull($acceptance->refresh()->revoked_at);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->patch(route('apis.carry-acceptances', $this->api), ['carry_acceptances' => true])->assertRedirect(route('login'));
    }

    public function test_opt_in_requires_boolean(): void
    {
        $this->actingAs($this->user)->patch(route('apis.carry-acceptances', $this->api), ['carry_acceptances' => 'vielleicht'])
            ->assertSessionHasErrors('carry_acceptances');
        $this->assertFalse($this->api->refresh()->carry_acceptances);
    }

    public function test_opt_in_is_rate_limited(): void
    {
        $this->freezeTime();   // langsame Umgebungen brauchen sonst länger als das Minutenfenster

        for ($i = 0; $i < 60; $i++) {
            $this->actingAs($this->user)->patch(route('apis.carry-acceptances', $this->api), ['carry_acceptances' => $i % 2 === 0])->assertStatus(303);
        }

        $this->actingAs($this->user)->patch(route('apis.carry-acceptances', $this->api), ['carry_acceptances' => true])->assertTooManyRequests();
    }

    public function test_account_export_contains_acceptances(): void
    {
        $this->enableCarry();
        $this->accept($this->first, 'R03');

        $export = app(AccountExportService::class)->export($this->user);

        $this->assertTrue($export['apis'][0]['carry_acceptances']);
        $this->assertSame('Mit Team Mobile abgestimmt', $export['apis'][0]['acceptances'][0]['reason']);
    }

    public function test_migration_is_reversible(): void
    {
        $this->enableCarry();
        $this->accept($this->first, 'R03');
        $follow = $this->reapply();
        $this->assertNotNull($this->change($follow, 'R03')->accepted_at);

        $migration = require database_path('migrations/2026_11_07_400000_create_change_acceptances_table.php');
        $migration->down();

        $this->assertFalse(Schema::hasTable('change_acceptances'));
        $this->assertFalse(Schema::hasColumn('apis', 'carry_acceptances'));
        $this->assertFalse(Schema::hasColumn('changes', 'carried_acceptance_id'));
        $this->assertNull($follow->changes()->where('code', 'R03')->value('accepted_at'), 'übernommene Akzeptanz wieder offen');
        $this->assertNotNull($this->first->changes()->where('code', 'R03')->value('accepted_at'), 'direkte bleibt');

        $migration->up();

        $this->assertTrue(Schema::hasTable('change_acceptances'));
        $this->assertTrue(Schema::hasColumn('apis', 'carry_acceptances'));
        $this->assertTrue(Schema::hasColumn('changes', 'carried_acceptance_id'));
    }
}
