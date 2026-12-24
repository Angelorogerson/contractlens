<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Ai\MigrationNoteInput;
use App\Domain\Spec\Impact\ImpactMatrix;
use App\Jobs\GenerateMigrationNoteJob;
use App\Models\AiNote;
use App\Models\Change;
use App\Models\Comparison;
use App\Models\Consumer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;

/**
 * Migrationshinweis je Consumer anfordern (O-05): Opt-in, Datensparsamkeit (11.18), Cache, Limits (E-45).
 */
final class MigrationNoteService
{
    public function __construct(private readonly ComparisonVerdictService $verdicts) {}

    /**
     * @return AiNote|null die gespeicherte Note bei Cache-Treffer, sonst null (Job läuft)
     *
     * @throws AuthorizationException ohne Opt-in der API
     */
    public function request(Comparison $comparison, Consumer $consumer): ?AiNote
    {
        if (! $comparison->api->ai_opt_in) {
            throw new AuthorizationException(__('contractlens.ai.opt_in_required'));
        }

        $input = $this->input($comparison, $consumer);
        $cached = $this->cached($comparison, $consumer, $input);

        if ($cached !== null) {
            return $cached;
        }

        GenerateMigrationNoteJob::dispatch($comparison->id, $consumer->id, $input);

        return null;
    }

    /**
     * Offene Änderungen, die den Consumer treffen, in Ergebnis-Sortierung, höchstens ai.max_changes.
     */
    public function input(Comparison $comparison, Consumer $consumer): MigrationNoteInput
    {
        return self::inputFrom($this->verdicts->impactFor($comparison), $consumer->id);
    }

    /**
     * Aktuelle Note je Consumer (passend zur heutigen Eingabe) für die Prop `notes` der Impact-Seite.
     *
     * @return array<int, array{content: array<string, mixed>, model: string, created_at: string|null}|null>
     */
    public function notesFor(Comparison $comparison): array
    {
        $impact = $this->verdicts->impactFor($comparison);
        $notes = $comparison->aiNotes()->get()->groupBy('consumer_id');
        $result = [];

        foreach ($comparison->api->consumers()->pluck('id') as $consumerId) {
            $hash = self::inputFrom($impact, (int) $consumerId)->hash();
            $note = $notes->get($consumerId)?->first(fn (AiNote $n): bool => $n->input_hash === $hash);
            $result[(int) $consumerId] = $note instanceof AiNote ? [
                'content' => $note->content,
                'model' => $note->model,
                'created_at' => $note->created_at?->toIso8601String(),
            ] : null;
        }

        return $result;
    }

    /**
     * @param  array{matrix: ImpactMatrix, changes: Collection<int, Change>}  $impact
     */
    private static function inputFrom(array $impact, int $consumerId): MigrationNoteInput
    {
        ['matrix' => $matrix, 'changes' => $changes] = $impact;
        $rows = [];

        foreach ($matrix->changesFor($consumerId) as $index) {
            $change = $changes->get($index);

            if (! $change instanceof Change || $change->accepted_at !== null) {
                continue;
            }

            $rows[] = [
                'change_id' => $change->id,
                'code' => $change->code,
                'rule' => $change->rule,
                'location' => $change->location,
                'before' => $change->before,
                'after' => $change->after,
            ];
        }

        return new MigrationNoteInput(array_slice($rows, 0, (int) config('contractlens.ai.max_changes', 30)), app()->getLocale());
    }

    public function cached(Comparison $comparison, Consumer $consumer, MigrationNoteInput $input): ?AiNote
    {
        return AiNote::query()
            ->where('comparison_id', $comparison->id)
            ->where('consumer_id', $consumer->id)
            ->where('input_hash', $input->hash())
            ->first();
    }
}
