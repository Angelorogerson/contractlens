<?php

declare(strict_types=1);

namespace App\Domain\Ai;

/**
 * Standard-Generator ohne Netzwerkzugriff (F-04): deterministisch aus den Standardtexten.
 */
final class FakeMigrationNoteGenerator implements MigrationNoteGenerator
{
    public function generate(MigrationNoteInput $input): array
    {
        return FallbackTemplates::note($input);
    }

    public function model(): string
    {
        return 'fake';
    }
}
