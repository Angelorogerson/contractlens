<?php

namespace Tests\Unit\Services;

use App\Models\Comparison;
use App\Services\ChangelogRenderer;
use App\Services\ComparisonVerdictService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesDemoData;
use Tests\TestCase;

class ChangelogRendererTest extends TestCase
{
    use CreatesDemoData, RefreshDatabase;

    private const SNAPSHOT = 'tests/Fixtures/changelog/demo.md';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-10-21 12:34:00', 'UTC'));
    }

    private function render(Comparison $comparison): string
    {
        $result = app(ComparisonVerdictService::class)->evaluate($comparison)['result'];

        return app(ChangelogRenderer::class)->render($comparison, $result);
    }

    public function test_demo_changelog_matches_snapshot(): void
    {
        $api = $this->demoApi();
        $this->demoConsumers($api);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);

        $this->assertSame((string) file_get_contents(base_path(self::SNAPSHOT)), $this->render(Comparison::query()->sole()));
    }

    public function test_escaping(): void
    {
        $api = $this->demoApi();
        $this->demoConsumer($api, 'Web*Shop', 'Team Frontend', ['GET /orders']);
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);

        $markdown = $this->render(Comparison::query()->sole());

        $this->assertStringContainsString('Betroffen: Web\*Shop', $markdown);
        $this->assertStringNotContainsString('Betroffen: Web*Shop', $markdown);
        $this->assertSame('\\\\ \` \* \_ \[ \] \# \< \>', ChangelogRenderer::escape('\\ ` * _ [ ] # < >'));
    }

    public function test_empty_sections_say_none_and_accepted_section_is_hidden(): void
    {
        $api = $this->demoApi();
        $this->uploadDemoVersion($api, 1);
        $this->uploadDemoVersion($api, 2);

        $markdown = $this->render(Comparison::query()->sole());

        $this->assertStringContainsString("## Kompatibel (1)\n", $markdown);
        $this->assertStringContainsString('Betroffen: kein registrierter Consumer', $markdown);
        $this->assertStringNotContainsString('## Akzeptiert', $markdown);
    }
}
