<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Spec\Diff\Change as DetectedChange;
use App\Domain\Spec\Diff\DiffEngine;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Impact\ImpactCalculator;
use App\Domain\Spec\Parsing\SpecFormat;
use App\Domain\Spec\SpecException;
use App\Domain\Spec\Validation\SpecValidationException;
use App\Domain\Spec\Verdict\ChangeState;
use App\Exceptions\CiCheckException;
use App\Exceptions\FingerprintsUnavailableException;
use App\Models\Api;

/**
 * Release-Gate für Pipelines (6.3.5, E-37): synchron gegen die neueste geparste Version, ohne zu speichern.
 * K16: Mit Opt-in der API zählen Änderungen mit aktiver Signatur-Akzeptanz als akzeptiert; ohne Opt-in
 * sind wie bisher alle Änderungen offen.
 */
final class CiCheckService
{
    public function __construct(
        private readonly SpecAnalysisService $analysis,
        private readonly DiffEngine $engine,
        private readonly ApiTreeService $tree,
        private readonly CarriedAcceptanceService $carried,
    ) {}

    /**
     * @return array<string, mixed> Antwort nach 9.4
     */
    public function check(Api $api, string $raw, SpecFormat $format): array
    {
        $started = hrtime(true);
        $base = $this->tree->latestParsed($api) ?? throw new CiCheckException(409, 'no_base_version');

        try {
            $analysis = $this->analysis->analyze($raw, $format);
        } catch (SpecException $e) {
            throw new CiCheckException(422, 'invalid_spec', self::issues($e));
        }

        try {
            $baseFingerprints = $base->fingerprintsObject();
        } catch (FingerprintsUnavailableException) {
            // veraltetes Format ohne lesbare Rohdatei: verständlicher Fehler statt Scheinänderungen
            throw new CiCheckException(409, 'base_unavailable');
        }

        $changes = $this->engine->compare($baseFingerprints, $analysis->fingerprints);
        $matrix = (new ImpactCalculator)->calculate($changes, ComparisonVerdictService::usagesFor($api));
        $consumers = $api->consumers()->orderBy('name')->get(['id', 'name']);

        // E-37: ohne Opt-in sind alle Änderungen offen; K16: mit Opt-in zählen aktive Signatur-Akzeptanzen
        $active = $this->carried->activeFor($api);
        $accepted = array_map(static fn (DetectedChange $c): bool => $active->has(CarriedAcceptanceService::signatureOf($c)), $changes);
        $states = array_map(static fn (DetectedChange $c, bool $isAccepted): ChangeState => new ChangeState($c, $isAccepted), $changes, $accepted);
        $result = ComparisonVerdictService::calculator()->calculate($states, $matrix, $consumers->count());

        $names = $consumers->pluck('name', 'id')->map(fn (mixed $n): string => (string) $n)->all();
        $perConsumer = [];
        $changeRows = [];

        foreach ($changes as $index => $change) {
            $affected = $matrix->affectedConsumers($index);
            $changeRows[] = [
                ...$change->toArray(),
                'accepted' => $accepted[$index],
                'affected_consumers' => array_map(static fn (int $id): string => $names[$id] ?? '', $affected),
            ];

            // Akzeptierte Änderungen zählen in den Consumer-Zahlen nicht mit (wie im Urteil)
            if ($accepted[$index]) {
                continue;
            }

            foreach ($affected as $id) {
                $perConsumer[$id] ??= ['breaking' => 0, 'potential' => 0];

                if ($change->severity === Severity::Breaking) {
                    $perConsumer[$id]['breaking']++;
                } elseif ($change->severity === Severity::Potential) {
                    $perConsumer[$id]['potential']++;
                }
            }
        }

        $affectedConsumers = [];

        foreach ($names as $id => $name) {
            if (in_array($id, $result->affectedConsumerIds, true)) {
                $affectedConsumers[] = ['name' => $name, ...($perConsumer[$id] ?? ['breaking' => 0, 'potential' => 0])];
            }
        }

        // Consumer-Namen gehören nicht ins Server-Log (O-02)
        SpecLog::event('ci.check', [
            'api_id' => $api->id,
            'duration_ms' => (int) ((hrtime(true) - $started) / 1_000_000),
            'change_count' => count($changes),
            'verdict' => $result->verdict->value,
        ]);

        return [
            'verdict' => $result->verdict->value,
            'api' => ['slug' => $api->slug, 'name' => $api->name],
            'base_version' => ['label' => $base->label, 'openapi_version' => (string) $base->openapi_version],
            'counts' => [
                'breaking' => $result->breakingOpen,
                'potential' => $result->potentialOpen,
                'compatible' => $result->compatibleOpen,
                'breaking_affecting' => $result->breakingAffecting,
                'accepted' => count(array_filter($accepted)),
            ],
            'changes' => $changeRows,
            'affected_consumers' => $affectedConsumers,
        ];
    }

    /**
     * @return list<array{path: string, line: int|null, message: string}>
     */
    private static function issues(SpecException $e): array
    {
        if ($e instanceof SpecValidationException) {
            return array_map(static fn ($issue): array => [
                'path' => $issue->path,
                'line' => $issue->line,
                'message' => (string) __($issue->messageKey, $issue->params),
            ], $e->issues());
        }

        $line = $e->getParams()['line'] ?? null;

        return [[
            'path' => '',
            'line' => is_numeric($line) ? (int) $line : null,
            'message' => (string) __($e->getMessageKey(), $e->getParams()),
        ]];
    }
}
