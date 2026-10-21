<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Spec\Verdict;

use App\Domain\Spec\Diff\Change;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Impact\ImpactMatrix;
use App\Domain\Spec\Verdict\ChangeState;
use App\Domain\Spec\Verdict\Verdict;
use App\Domain\Spec\Verdict\VerdictCalculator;
use App\Domain\Spec\Verdict\VerdictResult;
use PHPUnit\Framework\TestCase;

class VerdictCalculatorTest extends TestCase
{
    /**
     * @param  list<array{string, list<int>, 2?: bool}>  $spec  [Schweregrad B/P/C, betroffene Consumer, akzeptiert?]
     */
    private function verdict(array $spec, int $consumerCount): VerdictResult
    {
        $states = [];
        $affected = [];

        foreach ($spec as $i => $entry) {
            $severity = ['B' => Severity::Breaking, 'P' => Severity::Potential, 'C' => Severity::Compatible][$entry[0]];
            $loc = "GET /x$i";
            $states[] = new ChangeState(new Change('r', 'R01', $severity, $loc, $loc, null, null), $entry[2] ?? false);
            $affected[$i] = $entry[1];
        }

        return (new VerdictCalculator)->calculate($states, new ImpactMatrix($affected), $consumerCount);
    }

    public function test_v1_two_breaking_affecting_one_consumer_blocks(): void
    {
        $r = $this->verdict([['B', [1]], ['B', [1]]], 2);

        $this->assertSame(Verdict::Block, $r->verdict);
        $this->assertSame(2, $r->breakingAffecting);
        $this->assertSame([1], $r->breakingConsumerIds);
    }

    public function test_v1b_demo(): void
    {
        $r = $this->verdict([['B', [2]], ['B', []], ['B', [2]], ['P', [1]], ['P', []], ['C', [1]]], 2);

        $this->assertSame(Verdict::Block, $r->verdict);
        $this->assertSame(3, $r->breakingOpen);
        $this->assertSame(2, $r->breakingAffecting);
        $this->assertSame([2], $r->breakingConsumerIds);
        $this->assertSame(2, $r->potentialOpen);
        $this->assertSame(1, $r->compatibleOpen);
        $this->assertSame([1, 2], $r->affectedConsumerIds);
        $this->assertSame(['breaking' => 2, 'consumers' => 1, 'potential' => 2], $r->bannerParams());
    }

    public function test_v2_breaking_without_affected_consumer_is_review(): void
    {
        $r = $this->verdict([['B', []]], 2);

        $this->assertSame(Verdict::Review, $r->verdict);
        $this->assertSame(['breaking' => 1, 'consumers' => 0, 'potential' => 0], $r->bannerParams());
    }

    public function test_v3_potential_affecting_is_review(): void
    {
        $this->assertSame(Verdict::Review, $this->verdict([['P', [2]]], 2)->verdict);
    }

    public function test_v4_potential_without_affected_is_pass(): void
    {
        $this->assertSame(Verdict::Pass, $this->verdict([['P', []]], 2)->verdict);
    }

    public function test_v5_compatible_only_is_pass(): void
    {
        $this->assertSame(Verdict::Pass, $this->verdict([['C', [1]]], 2)->verdict);
    }

    public function test_v6_breaking_without_any_consumer_blocks(): void
    {
        $r = $this->verdict([['B', []]], 0);

        $this->assertSame(Verdict::Block, $r->verdict);
        $this->assertSame(['breaking' => 1, 'consumers' => 0, 'potential' => 0], $r->bannerParams());
    }

    public function test_v7_accepted_breaking_is_pass(): void
    {
        $r = $this->verdict([['B', [1], true]], 2);

        $this->assertSame(Verdict::Pass, $r->verdict);
        $this->assertSame(0, $r->breakingOpen);
    }

    public function test_v8_no_changes_is_pass(): void
    {
        $this->assertSame(Verdict::Pass, $this->verdict([], 0)->verdict);
    }

    public function test_potential_without_consumers_is_review(): void
    {
        $this->assertSame(Verdict::Review, $this->verdict([['P', []]], 0)->verdict);
    }
}
