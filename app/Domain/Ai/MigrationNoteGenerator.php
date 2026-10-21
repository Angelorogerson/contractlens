<?php

declare(strict_types=1);

namespace App\Domain\Ai;

interface MigrationNoteGenerator
{
    /**
     * @return array<mixed> rohes, noch nicht validiertes Ergebnis (Schema 9.5 erwartet)
     */
    public function generate(MigrationNoteInput $input): array;

    /**
     * Herkunft für `ai_notes.model`.
     */
    public function model(): string;
}
