<?php

declare(strict_types=1);

namespace App\Domain\Spec\Normalization;

use App\Domain\Spec\Limits;
use App\Domain\Spec\Model\Bound;
use App\Domain\Spec\Model\Fingerprint;
use App\Domain\Spec\Model\Location;
use App\Domain\Spec\Parsing\SpecLimitException;

/**
 * Schema-Baum → Feld-Fingerprints (8.4.3, 8.4.4): $ref-Auflösung, allOf-Merge, oneOf/anyOf als
 * „unbekannt“ (mit Varianten für R18), readOnly/writeOnly je Seite, Tiefenlimit.
 *
 * @phpstan-type Extra array{deprecated: bool, constraints: array<string, int|float|string|array{int|float, bool}>|null, variants: array<string, string>|null}
 */
final class SchemaFlattener
{
    /** Restbudget an Fingerprints für Varianten-Prüfsummen (R18), je Spezifikation. */
    private ?int $variantBudget = null;

    /** Verbrauchte Rechenschritte beim Auflösen von $ref und allOf, je Spezifikation. */
    private int $work = 0;

    /** Feste Ausgabereihenfolge kanonischer Typen (8.4.4). */
    private const TYPE_ORDER = ['object', 'array', 'string', 'number', 'integer', 'boolean', 'null'];

    /** Interne Markierung eines Typkonflikts im allOf-Merge (E-19). */
    private const CONFLICT = "\0type-conflict";

    public function __construct(
        private readonly RefResolver $resolver,
        private readonly Limits $limits,
        private readonly bool $is31,
    ) {}

    /**
     * @param  array<mixed>  $schema
     */
    public function flatten(array $schema, string $location, Side $side, bool $required, ResolutionContext $ctx, FingerprintsBuilder $out): void
    {
        $segments = Location::segments($location);
        $kind = self::rootKind($segments);
        $display = $kind === 'request_body' ? 'request' : self::unescape((string) end($segments));
        $effective = $this->effective($schema, $ctx);

        if ($effective === null) {
            // Zyklus: Typ object, Flag cycle, nicht tiefer
            $this->add($out, $location, new Fingerprint($kind, $side->value, $display, 'object', $required, null, ['cycle']));

            return;
        }

        [$schema, $ctx] = $effective;
        [$type, $enum, $flags, $extra] = $this->describeEffective($schema, $ctx, $location, $side);
        $truncated = count($segments) > $this->limits->maxSchemaDepth;

        if ($truncated) {
            $flags[] = 'truncated';
        }

        $this->add($out, $location, new Fingerprint(
            $kind, $side->value, $display, $type, $required, $enum, $flags,
            deprecated: $extra['deprecated'],
            constraints: $extra['constraints'],
            variants: $extra['variants'],
        ));

        if ($truncated || in_array('composite', $flags, true)) {
            return;
        }

        $types = explode('|', $type);

        if (in_array('object', $types, true) || isset($schema['properties'])) {
            $this->flattenProperties($schema, $location, $side, $ctx, $out);
        }

        if (in_array('array', $types, true) && is_array($schema['items'] ?? null)) {
            $this->flatten($schema['items'], $location.'[]', $side, true, $ctx, $out);
        }
    }

    /**
     * Typ, Enum, Flags und Zusatzangaben eines (noch nicht aufgelösten) Schemas, z. B. für Parameter.
     *
     * @param  array<mixed>|null  $schema
     * @return array{string, list<scalar|null>|null, list<string>, Extra}
     */
    public function describe(?array $schema, ResolutionContext $ctx, string $location, Side $side): array
    {
        $none = ['deprecated' => false, 'constraints' => null, 'variants' => null];

        if ($schema === null) {
            return ['any', null, [], $none];
        }

        $effective = $this->effective($schema, $ctx);

        if ($effective === null) {
            return ['object', null, ['cycle'], $none];
        }

        return $this->describeEffective($effective[0], $effective[1], $location, $side);
    }

    /**
     * @param  array<mixed>  $schema
     */
    private function flattenProperties(array $schema, string $location, Side $side, ResolutionContext $ctx, FingerprintsBuilder $out): void
    {
        $properties = is_array($schema['properties'] ?? null) ? $schema['properties'] : [];
        $required = is_array($schema['required'] ?? null) ? array_map('strval', $schema['required']) : [];
        ksort($properties, SORT_STRING);

        foreach ($properties as $name => $property) {
            $name = (string) $name;
            $property = is_array($property) ? $property : [];
            $effective = $this->effective($property, $ctx);

            // E-21: readOnly nur in Responses, writeOnly nur in Requests
            if ($effective !== null) {
                $flag = $side === Side::Request ? 'readOnly' : 'writeOnly';

                if (($effective[0][$flag] ?? false) === true) {
                    continue;
                }
            }

            $this->flatten($property, $location.'.'.Location::escape($name), $side, in_array($name, $required, true), $ctx, $out);
        }
    }

    /**
     * Dereferenziert und mergt allOf. Liefert null bei einem $ref-Zyklus.
     *
     * @param  array<mixed>  $schema
     * @return array{array<mixed>, ResolutionContext}|null
     */
    private function effective(array $schema, ResolutionContext $ctx): ?array
    {
        $this->spend(1);

        if (isset($schema['$ref']) && is_string($schema['$ref'])) {
            $ref = $schema['$ref'];
            $target = $this->resolver->resolve($ref, $ctx);

            if ($target instanceof CycleMarker) {
                return null;
            }

            $inner = $this->effective($target, $ctx->push($ref));

            if ($inner === null) {
                return null;
            }

            $siblings = $schema;
            unset($siblings['$ref']);

            // E-18: 3.0 ignoriert Geschwister von $ref, 3.1 behandelt sie wie allOf: [ref, geschwister]
            if ($this->is31 && $siblings !== []) {
                $sibling = $this->effective($siblings, $inner[1]);

                return $sibling === null ? null : [$this->merge([$inner[0], $sibling[0]]), $sibling[1]];
            }

            return $inner;
        }

        if (isset($schema['allOf']) && is_array($schema['allOf'])) {
            $own = $schema;
            unset($own['allOf']);
            $parts = [];
            $stack = $ctx->stack;
            $depth = $ctx->depth;

            foreach ($schema['allOf'] as $part) {
                if (! is_array($part)) {
                    continue;
                }

                $resolved = $this->effective($part, $ctx);

                if ($resolved === null) {
                    return null;
                }

                $parts[] = $resolved[0];
                $stack = array_values(array_unique([...$stack, ...$resolved[1]->stack]));
                $depth = max($depth, $resolved[1]->depth);
            }

            $parts[] = $own;

            return [$this->merge($parts), new ResolutionContext($stack, $depth)];
        }

        return [$schema, $ctx];
    }

    /**
     * allOf-Merge nach E-19.
     *
     * @param  list<array<mixed>>  $parts
     * @return array<mixed>
     */
    private function merge(array $parts): array
    {
        $result = [];
        $properties = [];
        $required = [];
        $types = [];
        $nullables = [];

        foreach ($parts as $part) {
            $this->spend(1 + self::sizeOf($part['properties'] ?? null) + self::sizeOf($part['required'] ?? null));

            foreach ($part as $key => $value) {
                switch ($key) {
                    case 'properties':
                        if (is_array($value)) {
                            foreach ($value as $name => $property) {
                                $properties[$name] = $property;   // der spätere Teil gewinnt
                            }
                        }
                        break;
                    case 'required':
                        if (is_array($value)) {
                            $required = [...$required, ...$value];
                        }
                        break;
                    case 'type':
                        $types[] = $value;
                        break;
                    case 'nullable':
                        $nullables[] = $value === true;
                        break;
                    case self::CONFLICT:
                        $types[] = self::CONFLICT;
                        $types[] = '';
                        break;
                    default:
                        $result[$key] = $value;               // enum, items u. a.: der zuletzt angegebene Wert gilt
                }
            }
        }

        if ($properties !== []) {
            $result['properties'] = $properties;
        }

        if ($required !== []) {
            $result['required'] = array_values(array_unique(array_map('strval', $required)));
        }

        if ($types !== []) {
            $distinct = array_unique(array_map(static fn (mixed $t): string => (string) json_encode(is_array($t) ? self::sortedTypes($t) : $t), $types));

            if (count($distinct) === 1) {
                $result['type'] = $types[0];
            } else {
                $result[self::CONFLICT] = true;
            }
        }

        if ($nullables !== []) {
            $result['nullable'] = ! in_array(false, $nullables, true);
        }

        return $result;
    }

    /**
     * @param  array<mixed>  $schema  bereits aufgelöst und gemergt
     * @return array{string, list<scalar|null>|null, list<string>, Extra}
     */
    private function describeEffective(array $schema, ResolutionContext $ctx, string $location, Side $side): array
    {
        $deprecated = ($schema['deprecated'] ?? false) === true;

        if (isset($schema[self::CONFLICT]) || isset($schema['oneOf']) || isset($schema['anyOf'])) {
            return ['unknown', null, ['composite'], [
                'deprecated' => $deprecated,
                'constraints' => null,
                'variants' => $this->variants($schema, $ctx, $location, $side),
            ]];
        }

        return [$this->canonicalType($schema), self::enumOf($schema), [], [
            'deprecated' => $deprecated,
            // R14 betrachtet nur die Request-Seite; Response-Einschränkungen werden nicht gespeichert.
            'constraints' => $side === Side::Request ? self::constraintsOf($schema) : null,
            'variants' => null,
        ]];
    }

    /**
     * oneOf/anyOf-Varianten (R18): Identität → Prüfsumme des abgeflachten Inhalts.
     * Identität ist der Name aus einem direkten $ref, sonst eine Signatur aus Typ und sortierten
     * Property-Namen (bzw. Enum-Werten). Gleiche Identitäten erhalten „#2“, „#3“ … in Reihenfolge.
     * Null bei einem reinen allOf-Typkonflikt (keine Varianten).
     *
     * @param  array<mixed>  $schema
     * @return array<string, string>|null
     */
    private function variants(array $schema, ResolutionContext $ctx, string $location, Side $side): ?array
    {
        $list = [];

        foreach (['oneOf', 'anyOf'] as $keyword) {
            foreach (is_array($schema[$keyword] ?? null) ? $schema[$keyword] : [] as $variant) {
                if (is_array($variant)) {
                    $list[] = $variant;
                }
            }
        }

        if ($list === []) {
            return null;
        }

        $variants = [];

        foreach ($list as $variant) {
            $identity = $this->variantIdentity($variant, $ctx);
            $key = $identity;

            for ($n = 2; isset($variants[$key]); $n++) {
                $key = $identity.'#'.$n;
            }

            $variants[$key] = $this->variantDigest($variant, $ctx, $location, $side);
        }

        ksort($variants, SORT_STRING);

        return $variants;
    }

    /**
     * @param  array<mixed>  $variant
     */
    private function variantIdentity(array $variant, ResolutionContext $ctx): string
    {
        if (is_string($variant['$ref'] ?? null)) {
            $segments = explode('/', $variant['$ref']);

            return strtr((string) end($segments), ['~1' => '/', '~0' => '~']);
        }

        $effective = $this->effective($variant, $ctx);

        if ($effective === null) {
            return 'cycle';
        }

        $schema = $effective[0];

        if (isset($schema[self::CONFLICT]) || isset($schema['oneOf']) || isset($schema['anyOf'])) {
            return 'composite';
        }

        $signature = $this->canonicalType($schema);

        if (is_array($schema['properties'] ?? null)) {
            $this->spend(count($schema['properties']));
            $names = array_map('strval', array_keys($schema['properties']));
            sort($names, SORT_STRING);

            return $signature.'{'.implode(',', $names).'}';
        }

        $this->spend(self::sizeOf($schema['enum'] ?? null));
        $enum = self::enumOf($schema);

        if ($enum !== null) {
            $signature .= '='.implode('|', array_map(static fn (mixed $v): string => (string) json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $enum));
        }

        return $signature;
    }

    /**
     * Prüfsumme über alle Fingerprints, die die Variante an derselben Stelle erzeugen würde.
     * Teilt sich ein Budget von maxFingerprints je Spezifikation; ist es aufgebraucht, bleibt die
     * Prüfsumme leer und R18 erkennt nur noch entfernte Varianten.
     *
     * @param  array<mixed>  $variant
     */
    private function variantDigest(array $variant, ResolutionContext $ctx, string $location, Side $side): string
    {
        $this->variantBudget ??= $this->limits->maxFingerprints;

        if ($this->variantBudget <= 0) {
            return '';
        }

        $scratch = new FingerprintsBuilder($this->variantBudget, $this->limits->maxFingerprintBytes, $this->limits->maxLocationLength);

        try {
            $this->flatten($variant, $location, $side, true, $ctx, $scratch);
        } catch (SpecLimitException) {
            $this->variantBudget = 0;

            return '';
        }

        $this->variantBudget -= count($scratch->entries());
        $rows = [];

        foreach ($scratch->entries() as $loc => $fp) {
            $rows[substr((string) $loc, strlen($location))] = $fp->toArray();
        }

        return substr(hash('sha256', (string) json_encode($rows, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)), 0, 16);
    }

    /**
     * Einschränkungen für R14. Grenzen werden als [Wert, exklusiv] gespeichert; in 3.0 macht
     * exclusiveMaximum: true das maximum exklusiv, in 3.1 ist exclusiveMaximum selbst eine Zahl.
     * Bei mehreren Angaben zählt die engste.
     *
     * @param  array<mixed>  $schema
     * @return array<string, int|float|string|array{int|float, bool}>|null
     */
    private static function constraintsOf(array $schema): ?array
    {
        $constraints = [];

        foreach (['maxLength', 'minLength', 'maxItems', 'minItems'] as $key) {
            if (is_int($schema[$key] ?? null) || is_float($schema[$key] ?? null)) {
                $constraints[$key] = $schema[$key];
            }
        }

        foreach (['max' => ['maximum', 'exclusiveMaximum', true], 'min' => ['minimum', 'exclusiveMinimum', false]] as $key => [$inclusive, $exclusive, $upper]) {
            $bound = self::bound($schema[$inclusive] ?? null, $schema[$exclusive] ?? null, $upper);

            if ($bound !== null) {
                $constraints[$key] = $bound;
            }
        }

        foreach (['pattern', 'format'] as $key) {
            if (is_string($schema[$key] ?? null) && $schema[$key] !== '') {
                $constraints[$key] = $schema[$key];
            }
        }

        return $constraints === [] ? null : $constraints;
    }

    /**
     * @return array{int|float, bool}|null
     */
    private static function bound(mixed $inclusive, mixed $exclusive, bool $upper): ?array
    {
        $candidates = [];

        if (is_int($inclusive) || is_float($inclusive)) {
            $candidates[] = [$inclusive, $exclusive === true];
        }

        if (is_int($exclusive) || is_float($exclusive)) {
            $candidates[] = [$exclusive, true];
        }

        $best = null;

        foreach ($candidates as $candidate) {
            if ($best === null || Bound::tighter($candidate, $best, $upper)) {
                $best = $candidate;
            }
        }

        return $best;
    }

    /**
     * @param  array<mixed>  $schema
     */
    private function canonicalType(array $schema): string
    {
        $type = $schema['type'] ?? null;
        $set = match (true) {
            is_string($type) => [$type],
            is_array($type) => array_values(array_filter($type, 'is_string')),
            default => [],
        };

        if ($set === []) {
            if (isset($schema['properties'])) {
                $set = ['object'];
            } elseif (isset($schema['items'])) {
                $set = ['array'];
            } else {
                return 'any';
            }
        }

        // nur 3.0: nullable ergänzt null; in 3.1 wird nullable ignoriert
        if (! $this->is31 && ($schema['nullable'] ?? false) === true) {
            $set[] = 'null';
        }

        return implode('|', self::sortedTypes($set));
    }

    /**
     * @param  array<mixed>  $types
     * @return list<string>
     */
    private static function sortedTypes(array $types): array
    {
        $types = array_values(array_unique(array_map('strval', $types)));

        usort($types, static function (string $a, string $b): int {
            $ia = array_search($a, self::TYPE_ORDER, true);
            $ib = array_search($b, self::TYPE_ORDER, true);

            return [$ia === false ? 99 : $ia, $a] <=> [$ib === false ? 99 : $ib, $b];
        });

        return $types;
    }

    /**
     * Sortierte Enum-Werte (nach json_encode); const v wird zu [v].
     *
     * @param  array<mixed>  $schema
     * @return list<scalar|null>|null
     */
    private static function enumOf(array $schema): ?array
    {
        if (array_key_exists('const', $schema)) {
            $values = [$schema['const']];
        } elseif (is_array($schema['enum'] ?? null) && $schema['enum'] !== []) {
            $values = $schema['enum'];
        } else {
            return null;
        }

        $values = array_values(array_filter($values, static fn (mixed $v): bool => is_scalar($v) || $v === null));

        if ($values === []) {
            return null;
        }

        $encoded = [];
        foreach ($values as $value) {
            $encoded[(string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)] = $value;
        }
        ksort($encoded, SORT_STRING);

        return array_values($encoded);
    }

    /**
     * @param  list<string>  $segments
     * @return 'request_body'|'response'|'field'
     */
    private static function rootKind(array $segments): string
    {
        if (count($segments) === 2 && $segments[1] === 'request') {
            return 'request_body';
        }

        if (count($segments) === 3 && $segments[1] === 'response') {
            return 'response';
        }

        return 'field';
    }

    private static function unescape(string $name): string
    {
        return (string) preg_replace_callback('/~([0-4])/', static fn (array $m): string => ['~', '.', '[', ']', '›'][(int) $m[1]], $name);
    }

    /**
     * Bricht ab, bevor eine kleine Datei mit verschachtelten allOf-Verweisen exponentiell viel Arbeit auslöst.
     */
    private function spend(int $units): void
    {
        $this->work += $units;

        if ($this->work > $this->limits->maxSchemaWork) {
            throw new SpecLimitException('spec.limit.schema_work');
        }
    }

    private static function sizeOf(mixed $value): int
    {
        return is_array($value) ? count($value) : 0;
    }

    private function add(FingerprintsBuilder $out, string $location, Fingerprint $fp): void
    {
        $this->spend(intdiv($fp->size(), 256));
        $out->assertCapacity();
        $out->add($location, $fp);
    }
}
