<?php

declare(strict_types=1);

namespace App\Domain\Spec\Verdict;

final readonly class VerdictResult
{
    /**
     * @param  list<int>  $breakingConsumerIds  von offenen breaking-Änderungen betroffen
     * @param  list<int>  $affectedConsumerIds  von offenen breaking- und potenziellen Änderungen betroffen
     */
    public function __construct(
        public Verdict $verdict,
        public int $breakingOpen,
        public int $potentialOpen,
        public int $compatibleOpen,
        public int $breakingAffecting,
        public array $breakingConsumerIds,
        public array $affectedConsumerIds,
        public int $consumerCount,
    ) {}

    /**
     * Parameter für verdict.banner.<verdict> (8.7).
     *
     * @return array{breaking: int, consumers: int, potential: int}
     */
    public function bannerParams(): array
    {
        $breaking = match ($this->verdict) {
            Verdict::Block => $this->consumerCount === 0 ? $this->breakingOpen : $this->breakingAffecting,
            Verdict::Review => $this->breakingOpen - $this->breakingAffecting,
            Verdict::Pass => 0,
        };

        return [
            'breaking' => $breaking,
            'consumers' => count($this->breakingConsumerIds),
            'potential' => $this->potentialOpen,
        ];
    }
}
