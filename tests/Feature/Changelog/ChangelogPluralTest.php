<?php

namespace Tests\Feature\Changelog;

use App\Services\ChangelogRenderer;
use Closure;
use Tests\TestCase;

/**
 * Urteilstexte mit Einzahl und Mehrzahl ({breaking|eins|mehrere}), wie im Frontend.
 */
class ChangelogPluralTest extends TestCase
{
    /**
     * @param  array<string, int>  $params
     */
    private function text(string $key, array $params): string
    {
        $call = Closure::bind(
            fn (string $k, array $p): string => self::text($k, $p),
            null,
            ChangelogRenderer::class,
        );

        return $call($key, $params);
    }

    public function test_block_banner_uses_the_singular_for_one_breaking_change(): void
    {
        $this->assertSame(
            'Blockieren – 1 Breaking Change betrifft 1 Consumer',
            $this->text('changelog.banner.block', ['breaking' => 1, 'consumers' => 1]),
        );
        $this->assertSame(
            'Blockieren – 2 Breaking Changes betreffen 1 Consumer',
            $this->text('changelog.banner.block', ['breaking' => 2, 'consumers' => 1]),
        );
    }

    public function test_review_banner_chooses_each_word_by_its_own_count(): void
    {
        $this->assertSame(
            'Prüfen – 1 Breaking Change ohne registrierten Betroffenen, 3 potenzielle Änderungen',
            $this->text('changelog.banner.review', ['breaking' => 1, 'potential' => 3]),
        );
        $this->assertSame(
            'Prüfen – 0 Breaking Changes ohne registrierten Betroffenen, 1 potenzielle Änderung',
            $this->text('changelog.banner.review', ['breaking' => 0, 'potential' => 1]),
        );
    }
}
