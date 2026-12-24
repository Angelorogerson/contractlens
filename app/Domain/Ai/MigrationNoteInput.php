<?php

declare(strict_types=1);

namespace App\Domain\Ai;

/**
 * Eingabe des Generators (11.18): nur strukturierte Änderungen. Keine Consumer-Namen,
 * keine Beschreibungen, keine Spezifikation.
 */
final readonly class MigrationNoteInput
{
    /**
     * @param  list<array{change_id: int, code: string, rule: string, location: string, before: array<string, mixed>|null, after: array<string, mixed>|null}>  $changes
     */
    public function __construct(public array $changes, public string $locale = 'de') {}

    /**
     * @return list<int>
     */
    public function changeIds(): array
    {
        return array_map(static fn (array $c): int => $c['change_id'], $this->changes);
    }

    /**
     * Kanonisches JSON für den Cache-Schlüssel `input_hash`.
     */
    public function toJson(): string
    {
        // Deutsch ohne Zusatz, damit bereits gespeicherte Hinweise gültig bleiben
        $language = $this->locale === 'de' ? [] : ['language' => $this->locale];

        return (string) json_encode([...$language, 'changes' => $this->changes], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function hash(): string
    {
        return hash('sha256', $this->toJson());
    }
}
