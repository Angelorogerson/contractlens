<?php

declare(strict_types=1);

namespace App\Domain\Spec\Model;

/**
 * Ein normalisierter Eintrag einer Spezifikation an einer Location (8.4.2).
 *
 * Seit Format 2 kommen optionale Zusatzangaben hinzu (R13–R18). Sie stehen nur im Array, wenn sie
 * gesetzt sind, und ändern die Textform (toLine) nicht.
 */
final readonly class Fingerprint
{
    /**
     * @param  'operation'|'parameter'|'request_body'|'response'|'field'  $kind
     * @param  'request'|'response'|null  $side
     * @param  list<scalar|null>|null  $enum  sortiert nach json_encode
     * @param  list<string>  $flags  Teilmenge von cycle, composite, truncated, non_json
     * @param  list<list<string>>|null  $security  nur Operationen: Alternativen aus sortierten Token „schema“ bzw. „schema:scope“; null = offen (R13)
     * @param  array<string, int|float|string|array{int|float, bool}>|null  $constraints  nur Request-Seite: Einschränkungen (R14)
     * @param  list<string>|null  $media  nur Request-Body- und Response-Wurzel: angebotene JSON-Medientypen (R16)
     * @param  array<string, string>|null  $variants  nur oneOf/anyOf: Varianten-Identität → Inhalts-Prüfsumme (R18)
     */
    public function __construct(
        public string $kind,
        public ?string $side,
        public string $display,
        public ?string $type,
        public bool $required,
        public ?array $enum,
        public array $flags,
        public ?array $security = null,
        public bool $deprecated = false,
        public ?array $constraints = null,
        public ?array $media = null,
        public ?array $variants = null,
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
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            'kind' => $this->kind,
            'side' => $this->side,
            'display' => $this->display,
            'type' => $this->type,
            'required' => $this->required,
            'enum' => $this->enum,
            'flags' => $this->flags,
        ];

        // Zusatzangaben nur, wenn gesetzt: hält das gespeicherte JSON klein.
        if ($this->security !== null) {
            $data['security'] = $this->security;
        }

        if ($this->deprecated) {
            $data['deprecated'] = true;
        }

        if ($this->constraints !== null) {
            $data['constraints'] = $this->constraints;
        }

        if ($this->media !== null) {
            $data['media'] = $this->media;
        }

        if ($this->variants !== null) {
            $data['variants'] = $this->variants;
        }

        return $data;
    }

    /**
     * Ungefähre Größe im gespeicherten JSON, für die Obergrenze je Spezifikation.
     */
    public function size(): int
    {
        return strlen((string) json_encode($this->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Kopie mit den angebotenen JSON-Medientypen (Wurzel von Request-Body und Response).
     *
     * @param  list<string>|null  $media
     */
    public function withMedia(?array $media): self
    {
        return new self(
            $this->kind, $this->side, $this->display, $this->type, $this->required, $this->enum, $this->flags,
            $this->security, $this->deprecated, $this->constraints, $media, $this->variants,
        );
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
            self::securityFrom($data['security'] ?? null),
            ($data['deprecated'] ?? false) === true,
            self::constraintsFrom($data['constraints'] ?? null),
            is_array($data['media'] ?? null) ? array_values(array_map('strval', $data['media'])) : null,
            self::variantsFrom($data['variants'] ?? null),
        );
    }

    /**
     * @return list<list<string>>|null
     */
    private static function securityFrom(mixed $value): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        $security = [];

        foreach ($value as $alternative) {
            $security[] = array_values(array_map('strval', (array) $alternative));
        }

        return $security;
    }

    /**
     * @return array<string, int|float|string|array{int|float, bool}>|null
     */
    private static function constraintsFrom(mixed $value): ?array
    {
        if (! is_array($value) || $value === []) {
            return null;
        }

        $constraints = [];

        foreach ($value as $key => $item) {
            if (is_array($item) && (is_int($item[0] ?? null) || is_float($item[0] ?? null))) {
                $constraints[(string) $key] = [$item[0], (bool) ($item[1] ?? false)];
            } elseif (is_int($item) || is_float($item) || is_string($item)) {
                $constraints[(string) $key] = $item;
            }
        }

        return $constraints === [] ? null : $constraints;
    }

    /**
     * @return array<string, string>|null
     */
    private static function variantsFrom(mixed $value): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        $variants = [];

        foreach ($value as $identity => $digest) {
            $variants[(string) $identity] = is_scalar($digest) ? (string) $digest : '';
        }

        return $variants;
    }
}
