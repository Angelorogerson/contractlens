<?php

declare(strict_types=1);

namespace App\Domain\Spec\Model;

/**
 * Ein normalisierter Eintrag einer Spezifikation an einer Location (8.4.2).
 */
final readonly class Fingerprint
{
    /**
     * @param  'operation'|'parameter'|'request_body'|'response'|'field'  $kind
     * @param  'request'|'response'|null  $side
     * @param  list<scalar|null>|null  $enum  sortiert nach json_encode
     * @param  list<string>  $flags  Teilmenge von cycle, composite, truncated, non_json
     */
    public function __construct(
        public string $kind,
        public ?string $side,
        public string $display,
        public ?string $type,
        public bool $required,
        public ?array $enum,
        public array $flags,
    ) {}

    /**
     * Textform: "<location>: <type>[, required][, enum=<a|b>][ (flags)]".
     * Ohne Typ steht dort die Art (z. B. "operation" oder eine Response ohne Inhalt).
     */
    public function toLine(string $location): string
    {
        $line = $location.': '.($this->type ?? $this->kind);

        if ($this->required && $this->kind !== 'operation') {
            $line .= ', required';
        }

        if ($this->enum !== null) {
            $line .= ', enum='.implode('|', array_map(
                static fn (mixed $v): string => (string) json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                $this->enum,
            ));
        }

        if ($this->flags !== []) {
            $flags = $this->flags;
            sort($flags);
            $line .= ' ('.implode(', ', $flags).')';
        }

        return $line;
    }

    /**
     * @return array{kind: string, side: string|null, display: string, type: string|null, required: bool, enum: list<scalar|null>|null, flags: list<string>}
     */
    public function toArray(): array
    {
        return [
            'kind' => $this->kind,
            'side' => $this->side,
            'display' => $this->display,
            'type' => $this->type,
            'required' => $this->required,
            'enum' => $this->enum,
            'flags' => $this->flags,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $kind = (string) ($data['kind'] ?? '');

        if (! in_array($kind, ['operation', 'parameter', 'request_body', 'response', 'field'], true)) {
            throw new \UnexpectedValueException('fingerprint.kind');
        }

        $side = $data['side'] ?? null;

        if (! in_array($side, ['request', 'response', null], true)) {
            throw new \UnexpectedValueException('fingerprint.side');
        }

        /** @var list<scalar|null>|null $enum */
        $enum = isset($data['enum']) && is_array($data['enum']) ? array_values($data['enum']) : null;
        /** @var list<string> $flags */
        $flags = array_values(array_map('strval', (array) ($data['flags'] ?? [])));

        return new self(
            $kind,
            $side,
            (string) ($data['display'] ?? ''),
            isset($data['type']) ? (string) $data['type'] : null,
            (bool) ($data['required'] ?? false),
            $enum,
            $flags,
        );
    }
}
