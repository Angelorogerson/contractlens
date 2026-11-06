<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Spec\Diff;

use App\Domain\Spec\Diff\CascadeFilter;
use App\Domain\Spec\Diff\Change;
use App\Domain\Spec\Diff\Severity;
use PHPUnit\Framework\TestCase;

class CascadeFilterTest extends TestCase
{
    private const OP = 'GET /orders/{}';

    private function change(string $code, string $section): Change
    {
        $loc = self::OP.' › '.$section;

        return new Change(strtolower($code), $code, Severity::Breaking, $loc, $loc, null, null);
    }

    /**
     * @param  list<Change>  $changes
     * @return list<string>
     */
    private function codesAndLocations(array $changes): array
    {
        return array_map(static fn (Change $c): string => $c->code.' '.$c->location, $changes);
    }

    public function test_removed_object_hides_removed_children(): void
    {
        $result = (new CascadeFilter)->filter([
            $this->change('R07', 'response.200.customer'),
            $this->change('R07', 'response.200.customer.name'),
            $this->change('R07', 'response.200.customer.email'),
        ]);

        $this->assertSame(['R07 GET /orders/{} › response.200.customer'], $this->codesAndLocations($result));
    }

    public function test_status_removed_hides_field_changes_below(): void
    {
        $result = (new CascadeFilter)->filter([
            $this->change('R12', 'response.200'),
            $this->change('R07', 'response.200.id'),
        ]);

        $this->assertSame(['R12 GET /orders/{} › response.200'], $this->codesAndLocations($result));
    }

    public function test_r09_below_r08_is_removed_only_on_prefix_conflict(): void
    {
        $result = (new CascadeFilter)->filter([
            $this->change('R08', 'response.200.a'),
            $this->change('R09', 'response.200.a.b'),   // echter Präfix → entfernt
            $this->change('R09', 'response.200.a'),     // gleiche Location → bleibt
            $this->change('R09', 'response.200.ab'),    // Segmentgrenze → bleibt
            $this->change('R09', 'response.200.c'),     // kein Konflikt → bleibt
        ]);

        $this->assertSame([
            'R08 GET /orders/{} › response.200.a',
            'R09 GET /orders/{} › response.200.a',
            'R09 GET /orders/{} › response.200.ab',
            'R09 GET /orders/{} › response.200.c',
        ], $this->codesAndLocations($result));
    }

    public function test_non_cascading_rules_do_not_hide(): void
    {
        $result = (new CascadeFilter)->filter([
            $this->change('R09', 'response.200.a'),
            $this->change('R11', 'response.200.a.b'),
        ]);

        $this->assertCount(2, $result);
    }

    public function test_json_media_removed_hides_field_changes_below(): void
    {
        $result = (new CascadeFilter)->filter([
            $this->change('R16', 'response.200'),
            $this->change('R07', 'response.200.id'),
            $this->change('R14', 'request.name'),
        ]);

        $this->assertSame(['R16 GET /orders/{} › response.200', 'R14 GET /orders/{} › request.name'], $this->codesAndLocations($result));
    }

    public function test_security_and_deprecation_do_not_hide(): void
    {
        $op = new Change('security_tightened', 'R13', Severity::Breaking, self::OP, self::OP, null, null);
        $deprecated = new Change('newly_deprecated', 'R17', Severity::Compatible, self::OP, self::OP, null, null);
        $result = (new CascadeFilter)->filter([$op, $deprecated, $this->change('R07', 'response.200.id')]);

        $this->assertCount(3, $result);
    }

    public function test_operation_removed_hides_everything_below(): void
    {
        $op = new Change('operation_removed', 'R01', Severity::Breaking, self::OP, self::OP, null, null);
        $result = (new CascadeFilter)->filter([$op, $this->change('R12', 'response.404')]);

        $this->assertSame(['R01 GET /orders/{}'], $this->codesAndLocations($result));
    }
}
