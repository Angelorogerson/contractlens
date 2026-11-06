<?php

declare(strict_types=1);

namespace App\Domain\Spec\Model;

/**
 * Geordnete Map Location → Fingerprint (Erzeugungsreihenfolge, 8.4.2).
 */
final readonly class Fingerprints
{
    /**
     * Speicherformat. 2: Security je Operation, deprecated, Request-Einschränkungen, JSON-Medientypen
     * und oneOf/anyOf-Varianten (R13–R18). Ältere Daten werden beim Zugriff neu normalisiert.
     */
    public const FORMAT = 2;

    /**
     * @param  array<string, Fingerprint>  $entries
     */
    public function __construct(private array $entries, private string $openapi = '') {}

    public function get(string $loc): ?Fingerprint
    {
        return $this->entries[$loc] ?? null;
    }

    public function has(string $loc): bool
    {
        return isset($this->entries[$loc]);
    }

    /**
     * @return array<string, Fingerprint>
     */
    public function all(): array
    {
        return $this->entries;
    }

    /**
     * @return list<string>
     */
    public function operations(): array
    {
        $ops = [];

        foreach ($this->entries as $location => $fp) {
            if ($fp->kind === 'operation') {
                $ops[] = (string) $location;
            }
        }

        return $ops;
    }

    public function openapi(): string
    {
        return $this->openapi;
    }

    public function count(): int
    {
        return count($this->entries);
    }

    /**
     * @return array{format: int, openapi: string, entries: array<string, array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'format' => self::FORMAT,
            'openapi' => $this->openapi,
            'entries' => array_map(static fn (Fingerprint $fp): array => $fp->toArray(), $this->entries),
        ];
    }

    /**
     * Gespeicherte Daten eines älteren Formats: Sie müssen aus der Rohdatei neu normalisiert werden,
     * sonst erzeugen fehlende Angaben (z. B. Security) Scheinänderungen. Unbekannte oder neuere
     * Formate gelten nicht als veraltet, sondern als Fehler (fromArray wirft).
     *
     * @param  array<string, mixed>|null  $data
     */
    public static function isOutdated(?array $data): bool
    {
        $format = $data['format'] ?? null;

        return is_int($format) && $format >= 1 && $format < self::FORMAT;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  bool  $allowOutdated  nur für reine Anzeige (z. B. Nutzungsbaum): ältere Formate lesen, ohne die Zusatzangaben
     */
    public static function fromArray(array $data, bool $allowOutdated = false): self
    {
        if (($data['format'] ?? null) !== self::FORMAT && ! ($allowOutdated && self::isOutdated($data))) {
            throw new \UnexpectedValueException('fingerprints.format');
        }

        $entries = [];

        foreach ((array) ($data['entries'] ?? []) as $location => $entry) {
            $entries[(string) $location] = Fingerprint::fromArray((array) $entry);
        }

        return new self($entries, (string) ($data['openapi'] ?? ''));
    }
}
