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
 */
final class CiCheckService
{
    public function __construct(
        private readonly SpecAnalysisService $analysis,
        private readonly DiffEngine $engine,
        private readonly ApiTreeService $tree,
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

        // E-37: Accepted-Status spielt im CI keine Rolle, alle Änderungen sind offen
        $states = array_map(static fn (DetectedChange $c): ChangeState => new ChangeState($c, false), $changes);
        $result = ComparisonVerdictService::calculator()->calculate($states, $matrix, $consumers->count());

        $names = $consumers->pluck('name', 'id')->map(fn (mixed $n): string => (string) $n)->all();
        $perConsumer = [];
        $changeRows = [];

        foreach ($changes as $index => $change) {
            $affected = $matrix->affectedConsumers($index);
            $changeRows[] = [
                ...$change->toArray(),
                'affected_consumers' => array_map(static fn (int $id): string => $names[$id] ?? '', $affected),
            ];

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
