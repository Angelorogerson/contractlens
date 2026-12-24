<?php

declare(strict_types=1);

namespace App\Domain\Spec\Normalization;

use App\Domain\Spec\Model\Fingerprint;
use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Parsing\SpecLimitException;

/**
 * Sammelt Fingerprints in Erzeugungsreihenfolge.
 */
final class FingerprintsBuilder
{
    /** @var array<string, Fingerprint> */
    private array $entries = [];

    private int $bytes = 0;

    public function __construct(
        private readonly int $maxFingerprints,
        private readonly int $maxBytes = PHP_INT_MAX,
        private readonly int $maxLocationLength = PHP_INT_MAX,
    ) {}

    public function add(string $location, Fingerprint $fp): void
    {
        if (isset($this->entries[$location])) {
            throw new \LogicException('duplicate fingerprint location');
        }

        if (count($this->entries) >= $this->maxFingerprints) {
            throw new \LogicException('fingerprint limit exceeded');
        }

        if (strlen($location) > $this->maxLocationLength) {
            throw new SpecLimitException('spec.limit.location');
        }

        $this->bytes += strlen($location) + $fp->size();

        if ($this->bytes > $this->maxBytes) {
            throw new SpecLimitException('spec.limit.fingerprint_bytes');
        }

        $this->entries[$location] = $fp;
    }

    public function has(string $location): bool
    {
        return isset($this->entries[$location]);
    }

    public function get(string $location): ?Fingerprint
    {
        return $this->entries[$location] ?? null;
    }

    /**
     * Ersetzt einen bereits erzeugten Eintrag an derselben Stelle (z. B. um Medientypen zu ergänzen).
     */
    public function replace(string $location, Fingerprint $fp): void
    {
        if (! isset($this->entries[$location])) {
            throw new \LogicException('unknown fingerprint location');
        }

        $this->entries[$location] = $fp;
    }

    /**
     * @return array<string, Fingerprint>
     */
    public function entries(): array
    {
        return $this->entries;
    }

    /**
     * Vor jedem Hinzufügen aufzurufen: Fachfehler statt Programmierfehler (8.4.3 Punkt 3).
     */
    public function assertCapacity(): void
    {
        if (count($this->entries) >= $this->maxFingerprints) {
            throw new SpecLimitException('spec.limit.fingerprints');
        }
    }

    public function build(string $openapi): Fingerprints
    {
        return new Fingerprints($this->entries, $openapi);
    }
}
