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
use Throwable;

/**
 * Note erzeugen, validieren, bei ungültiger Ausgabe einmal wiederholen, sonst Standardtexte (FACT §11).
 */
#[Tries(1)]
#[Timeout(90)] // zwei Versuche à höchstens 30 s HTTP (config ai.ollama.timeout) plus Puffer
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

        if ($content === null) {
            $this->storeFallback();

            return;
        }

        $this->store($content, $model, 'generated');
    }

    /**
     * Auch bei Timeout oder unerwartetem Fehler bekommt die Oberfläche eine Note (Standardtexte),
     * sonst würde sie endlos auf „Wird erzeugt …“ warten.
     */
    public function failed(?Throwable $exception): void
    {
        $this->storeFallback();
    }

    private function storeFallback(): void
    {
        $this->store(FallbackTemplates::note($this->input), AiNote::FALLBACK_MODEL, 'fallback');
    }

    /**
     * @param  array<string, mixed>  $content
     */
    private function store(array $content, string $model, string $outcome): void
    {
        AiNote::query()->firstOrCreate(
            ['comparison_id' => $this->comparisonId, 'consumer_id' => $this->consumerId, 'input_hash' => $this->input->hash()],
            ['content' => $content, 'model' => $model],
        );

        SpecLog::event('ai.note', ['comparison_id' => $this->comparisonId, 'consumer_id' => $this->consumerId, 'outcome' => $outcome]);
    }
}
