<?php

declare(strict_types=1);

namespace App\Domain\Spec\Validation;

use App\Domain\Spec\Limits;
use App\Domain\Spec\Model\Location;

/**
 * Minimalvalidierung V01–V11 (8.3): prüft genau das, was die Engine braucht.
 * Sammelt höchstens limits.maxIssues Issues und bricht dann ab.
 */
final class SpecValidator
{
    /** @var list<ValidationIssue> */
    private array $issues = [];

    public function __construct(private readonly Limits $limits) {}

    /**
     * @param  array<mixed>  $doc
     */
    public function validate(array $doc): ValidatedSpec
    {
        $this->issues = [];

        // V01–V03: sofort abbrechen
        if (array_key_exists('swagger', $doc)) {
            throw SpecValidationException::single('swagger', 'spec.validation.swagger2');
        }

        if (! isset($doc['openapi']) || ! is_string($doc['openapi'])) {
            throw SpecValidationException::single('openapi', 'spec.validation.openapi_missing');
        }

        $version = $doc['openapi'];

        if (preg_match('/^3\.[01]\.\d+$/', $version) !== 1) {
            throw new SpecValidationException([
                new ValidationIssue('openapi', 'spec.validation.openapi_unsupported', ['version' => $version]),
            ]);
        }

        $this->validatePaths($doc);
        $this->validateRefs($doc);

        if ($this->issues !== []) {
            throw new SpecValidationException($this->issues);
        }

        return new ValidatedSpec($doc, $version, str_starts_with($version, '3.1.'));
    }

    /**
     * @param  array<mixed>  $doc
     */
    private function validatePaths(array $doc): void
    {
        // V04/V05
        if (! array_key_exists('paths', $doc)) {
            $this->add('paths', 'spec.validation.paths_missing');

            return;
        }

        $paths = $doc['paths'];

        if (! is_array($paths) || $paths === [] || array_is_list($paths)) {
            $this->add('paths', 'spec.validation.paths_empty');

            return;
        }

        $seen = [];

        foreach ($paths as $key => $item) {
            $key = (string) $key;
            $path = 'paths.'.$key;

            // V06/V07/V10
            if (! str_starts_with($key, '/')) {
                $this->add($path, 'spec.validation.path_slash');
            }

            if (! is_array($item) || ($item !== [] && array_is_list($item))) {
                $this->add($path, 'spec.validation.path_item');

                continue;
            }

            foreach (Location::METHODS as $method) {
                $operation = $item[$method] ?? null;

                if (is_array($operation) && array_key_exists('responses', $operation)
                    && (! is_array($operation['responses']) || ($operation['responses'] !== [] && array_is_list($operation['responses'])))) {
                    $this->add($path.'.'.$method.'.responses', 'spec.validation.responses');
                }
            }

            // V11
            $normalized = self::normalizePath($key);

            if (isset($seen[$normalized])) {
                $this->add($path, 'spec.validation.path_duplicate', ['other' => $seen[$normalized]]);
            } else {
                $seen[$normalized] = $key;
            }
        }
    }

    /**
     * V08/V09: iterativer Lauf über alle $ref-Schlüssel; V09 über einen einfachen Pointer-Lookup
     * ohne Zyklusbehandlung.
     *
     * @param  array<mixed>  $doc
     */
    private function validateRefs(array $doc): void
    {
        /** @var list<array{array<mixed>, string}> $stack */
        $stack = [[$doc, '']];

        while ($stack !== []) {
            [$node, $path] = array_pop($stack);

            if (isset($node['$ref']) && is_string($node['$ref'])) {
                $ref = $node['$ref'];

                if (! str_starts_with($ref, '#')) {
                    $this->add($path, 'spec.validation.ref_external');
                } elseif (! is_array(self::lookup($doc, $ref))) {
                    $this->add($path, 'spec.validation.ref_unresolvable', ['ref' => $ref]);
                }
            }

            $children = [];

            foreach ($node as $key => $child) {
                if (is_array($child)) {
                    $children[] = [$child, $path === '' ? (string) $key : $path.'.'.$key];
                }
            }

            // umgekehrt auf den Stack, damit die Issues in Dokumentreihenfolge entstehen
            foreach (array_reverse($children) as $entry) {
                $stack[] = $entry;
            }
        }
    }

    /**
     * @param  array<mixed>  $doc
     */
    public static function lookup(array $doc, string $ref): mixed
    {
        if (! str_starts_with($ref, '#/')) {
            return null;
        }

        $node = $doc;

        foreach (explode('/', substr(rawurldecode($ref), 2)) as $token) {
            $token = strtr($token, ['~1' => '/', '~0' => '~']);

            if (! is_array($node) || ! array_key_exists($token, $node)) {
                return null;
            }

            $node = $node[$token];
        }

        return $node;
    }

    /**
     * @param  array<string, scalar|null>  $params
     */
    private function add(string $path, string $key, array $params = []): void
    {
        $this->issues[] = new ValidationIssue($path, $key, $params);

        if (count($this->issues) >= $this->limits->maxIssues) {
            throw new SpecValidationException($this->issues);
        }
    }

    /**
     * Regeln aus 8.5. Vorläufige private Kopie, bis PathNormalizer existiert (S-09).
     */
    private static function normalizePath(string $path): string
    {
        $path = trim($path);

        if (! str_starts_with($path, '/')) {
            $path = '/'.$path;
        }

        $path = (string) preg_replace('#/{2,}#', '/', $path);

        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        return (string) preg_replace('/\{[^}\/]+\}/', '{}', $path);
    }
}
