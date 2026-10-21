<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Ai\FallbackTemplates;
use App\Domain\Ai\MigrationNoteGenerator;
use App\Domain\Ai\MigrationNoteInput;
use App\Domain\Ai\MigrationNoteValidator;
use App\Models\AiNote;
use App\Services\SpecLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use RuntimeException;

/**
 * Note erzeugen, validieren, bei ungültiger Ausgabe einmal wiederholen, sonst Standardtexte (FACT §11).
 */
#[Tries(1)]
#[Timeout(60)]
class GenerateMigrationNoteJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $comparisonId,
        public int $consumerId,
        public MigrationNoteInput $input,
    ) {}

    public function handle(MigrationNoteGenerator $generator): void
    {
        $content = null;
        $model = $generator->model();

        for ($attempt = 1; $attempt <= 2 && $content === null; $attempt++) {
            try {
                $note = $generator->generate($this->input);
            } catch (RuntimeException) {
                continue;   // HTTP-Fehler zählen wie ungültige Ausgabe (O-06)
            }

            if (MigrationNoteValidator::validate($note, $this->input->changeIds())) {
                $content = $note;
            }
        }

        $outcome = $content === null ? 'fallback' : 'generated';

        if ($content === null) {
            $content = FallbackTemplates::note($this->input);
            $model = AiNote::FALLBACK_MODEL;
        }

        AiNote::query()->firstOrCreate(
            ['comparison_id' => $this->comparisonId, 'consumer_id' => $this->consumerId, 'input_hash' => $this->input->hash()],
            ['content' => $content, 'model' => $model],
        );

        SpecLog::event('ai.note', ['comparison_id' => $this->comparisonId, 'consumer_id' => $this->consumerId, 'outcome' => $outcome]);
    }
}
