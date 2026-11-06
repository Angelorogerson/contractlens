<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Spec\Diff\Change as DetectedChange;
use App\Domain\Spec\Impact\ImpactCalculator;
use App\Domain\Spec\Impact\ImpactMatrix;
use App\Domain\Spec\Verdict\ChangeState;
use App\Domain\Spec\Verdict\VerdictCalculator;
use App\Domain\Spec\Verdict\VerdictResult;
use App\Enums\ComparisonStatus;
use App\Models\Api;
use App\Models\Change;
use App\Models\Comparison;
use App\Models\Consumer;
use Illuminate\Support\Collection;

/**
 * Impact und Urteil eines Vergleichs berechnen und speichern (8.10).
 */
final class ComparisonVerdictService
{
    public function __construct(private readonly CarriedAcceptanceService $carried) {}

    /**
     * Berechnet das Urteil neu und speichert verdict, breaking_count und potential_count.
     * K16: vorher übernommene Akzeptanzen abgleichen (nur mit Opt-in der API, sonst wie bisher).
     */
    public function refresh(Comparison $comparison): VerdictResult
    {
        $this->carried->apply($comparison);
        $result = $this->evaluate($comparison)['result'];

        $comparison->update([
            'verdict' => $result->verdict,
            'breaking_count' => $result->breakingOpen,      // E-31: offene Zahlen
            'potential_count' => $result->potentialOpen,
            'affected_consumer_count' => count($result->affectedConsumerIds),   // F13: für das Dashboard
        ]);

        return $result;
    }

    /**
     * E-34: nach Änderungen an Consumern alle fertigen Vergleiche der API neu berechnen.
     */
    public function refreshApi(Api $api): void
    {
        $api->comparisons()->where('status', ComparisonStatus::Done)->get()
            ->each(fn (Comparison $comparison): VerdictResult => $this->refresh($comparison));
    }

    /**
     * K16: Vergleiche neu bewerten, deren übernommene Akzeptanz abgelaufen ist (Ablauf ohne Scheduler).
     *
     * @param  list<int>  $apiIds
     * @return int Zahl der neu bewerteten Vergleiche
     */
    public function refreshExpiredCarries(array $apiIds): int
    {
        $refreshed = 0;

        foreach ($this->carried->comparisonsWithExpiredCarries($apiIds) as $id) {
            $comparison = Comparison::query()->find($id);

            if ($comparison !== null && $comparison->status === ComparisonStatus::Done) {
                $this->refresh($comparison);
                $refreshed++;
            }
        }

        return $refreshed;
    }

    /**
     * Wie refresh(), aber ohne zu speichern – für Seiten-Props.
     *
     * @return array{result: VerdictResult, matrix: ImpactMatrix, changes: Collection<int, Change>}
     */
    public function evaluate(Comparison $comparison): array
    {
        ['matrix' => $matrix, 'changes' => $changes] = $this->impactFor($comparison);
        $states = array_values($changes->map(fn (Change $c): ChangeState => new ChangeState(self::toDomain($c), $c->accepted_at !== null))->all());

        return [
            'result' => self::calculator()->calculate($states, $matrix, $comparison->api->consumers()->count()),
            'matrix' => $matrix,
            'changes' => $changes,
        ];
    }

    /**
     * Matrix und Änderungen in Ergebnis-Sortierung (Index der Collection = Index der Matrix).
     *
     * @return array{matrix: ImpactMatrix, changes: Collection<int, Change>}
     */
    public function impactFor(Comparison $comparison): array
    {
        // K16: carriedAcceptance für Kennzeichnung (Diff-Ansicht, Changelog) gleich mitladen
        $changes = $comparison->changes()->with('carriedAcceptance')->orderBy('id')->get()->values();
        $matrix = (new ImpactCalculator)->calculate(array_values($changes->map(fn (Change $c): DetectedChange => self::toDomain($c))->all()), self::usagesFor($comparison->api));

        return ['matrix' => $matrix, 'changes' => $changes];
    }

    /**
     * Nutzungspräfixe je Consumer-ID für den ImpactCalculator (auch vom CI-Check genutzt).
     *
     * @return array<int, list<string>>
     */
    public static function usagesFor(Api $api): array
    {
        $usages = [];

        foreach ($api->consumers()->with('usages')->get() as $consumer) {
            /** @var Consumer $consumer */
            $usages[$consumer->id] = array_values($consumer->usages->pluck('location_prefix')->map(fn (mixed $p): string => (string) $p)->all());
        }

        return $usages;
    }

    public static function calculator(): VerdictCalculator
    {
        return new VerdictCalculator(
            (int) config('contractlens.verdict.block_min_affecting', 1),
            (int) config('contractlens.verdict.review_min_potential', 1),
        );
    }

    public static function toDomain(Change $change): DetectedChange
    {
        return new DetectedChange(
            $change->rule,
            $change->code,
            $change->severity,
            $change->location,
            $change->display_location,
            $change->before,
            $change->after,
        );
    }
}
