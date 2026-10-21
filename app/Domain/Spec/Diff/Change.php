<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff;

/**
 * Eine erkannte Änderung (8.1). Heißt wie das Eloquent-Model App\Models\Change (6.4.1).
 */
final readonly class Change
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function __construct(
        public string $rule,
        public string $code,
        public Severity $severity,
        public string $location,
        public string $displayLocation,
        public ?array $before,
        public ?array $after,
    ) {}

    /**
     * @return array{code: string, rule: string, severity: string, location: string, display_location: string, before: array<string, mixed>|null, after: array<string, mixed>|null}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'rule' => $this->rule,
            'severity' => $this->severity->value,
            'location' => $this->location,
            'display_location' => $this->displayLocation,
            'before' => $this->before,
            'after' => $this->after,
        ];
    }
}
