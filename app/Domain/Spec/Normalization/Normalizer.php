<?php

declare(strict_types=1);

namespace App\Domain\Spec\Normalization;

use App\Domain\Spec\Limits;
use App\Domain\Spec\Model\Fingerprint;
use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Model\Location;
use App\Domain\Spec\Validation\ValidatedSpec;

/**
 * ValidatedSpec → Fingerprints (8.4.3): Operationen, Parameter, Request-Body, Responses.
 * Seit Format 2 zusätzlich: effektive Security je Operation, deprecated, angebotene JSON-Medientypen.
 */
final class Normalizer
{
    private const PARAM_ORDER = ['path' => 0, 'query' => 1, 'header' => 2, 'cookie' => 3];

    /** Header-Parameter, die laut OpenAPI-Parameter-Objekt ignoriert werden (5.4). */
    private const IGNORED_HEADERS = ['accept', 'content-type', 'authorization'];

    private const JSON_MEDIA = '/^[^\/]+\/([^;]+\+)?json(;.*)?$/i';

    private RefResolver $resolver;

    private SchemaFlattener $flattener;

    private FingerprintsBuilder $out;

    /** Globales `security` der Spezifikation (Rohwert), gilt für Operationen ohne eigenes. */
    private mixed $globalSecurity = null;

    public function __construct(private readonly Limits $limits) {}

    public function normalize(ValidatedSpec $spec): Fingerprints
    {
        $this->resolver = new RefResolver($spec->doc, $this->limits);
        $this->flattener = new SchemaFlattener($this->resolver, $this->limits, $spec->is31);
        $this->out = new FingerprintsBuilder($this->limits->maxFingerprints, $this->limits->maxFingerprintBytes, $this->limits->maxLocationLength);
        $this->globalSecurity = $spec->doc['security'] ?? null;

        $paths = is_array($spec->doc['paths'] ?? null) ? $spec->doc['paths'] : [];
        ksort($paths, SORT_STRING);

        foreach ($paths as $path => $item) {
            $path = (string) $path;
            $resolved = $this->deref($item, ResolutionContext::empty());

            if ($resolved === null) {
                continue;
            }

            [$item] = $resolved;

            foreach (Location::METHODS as $method) {
                if (is_array($item[$method] ?? null)) {
                    $this->operation($path, $method, $item, $item[$method]);
                }
            }
        }

        return $this->out->build($spec->openapiVersion);
    }

    /**
     * @param  array<mixed>  $item
     * @param  array<mixed>  $operation
     */
    private function operation(string $path, string $method, array $item, array $operation): void
    {
        $opKey = strtoupper($method).' '.PathNormalizer::normalize($path);

        if ($this->out->has($opKey)) {
            return;
        }

        // R13: Operation-`security` (auch ein leeres) ersetzt das globale.
        $security = array_key_exists('security', $operation) ? $operation['security'] : $this->globalSecurity;
        $this->add($opKey, new Fingerprint(
            'operation', null, strtoupper($method).' '.$path, null, true, null, [],
            security: self::security($security),
            deprecated: ($operation['deprecated'] ?? false) === true,
        ));
        $this->parameters($opKey, $path, $item, $operation);
        $this->requestBody($opKey, $operation);
        $this->responses($opKey, $operation);
    }

    /**
     * @param  array<mixed>  $item
     * @param  array<mixed>  $operation
     */
    private function parameters(string $opKey, string $path, array $item, array $operation): void
    {
        /** @var array<string, array{array<mixed>, ResolutionContext}> $merged */
        $merged = [];

        // Operationsebene überschreibt gleiches (in, name) der Pfadebene
        foreach ([$item['parameters'] ?? [], $operation['parameters'] ?? []] as $list) {
            foreach (is_array($list) ? $list : [] as $raw) {
                $resolved = $this->deref($raw, ResolutionContext::empty());

                if ($resolved === null || ! is_string($resolved[0]['in'] ?? null) || ! is_string($resolved[0]['name'] ?? null)) {
                    continue;
                }

                $in = $resolved[0]['in'];
                $name = $in === 'header' ? strtolower($resolved[0]['name']) : $resolved[0]['name'];
                $merged[$in."\0".$name] = $resolved;
            }
        }

        preg_match_all('/\{([^}\/]+)\}/', $path, $placeholders);
        $entries = [];

        foreach ($merged as [$param, $ctx]) {
            $in = (string) $param['in'];
            $name = (string) $param['name'];

            if (! isset(self::PARAM_ORDER[$in])) {
                continue;
            }

            if ($in === 'header' && in_array(strtolower($name), self::IGNORED_HEADERS, true)) {
                continue;
            }

            if ($in === 'path') {
                // positionsbasiert: #n = Position des Platzhalters mit diesem Namen
                $position = array_search($name, $placeholders[1], true);

                if ($position === false) {
                    continue;
                }

                $pname = '#'.((int) $position + 1);
                $required = true;
            } else {
                $pname = Location::escape($in === 'header' ? strtolower($name) : $name);
                $required = (bool) ($param['required'] ?? false);
            }

            $location = $opKey.Location::SEP.'param.'.$in.'.'.$pname;
            [$type, $enum, $flags, $extra] = $this->flattener->describe($this->parameterSchema($param), $ctx, $location, Side::Request);
            $entries[] = [
                self::PARAM_ORDER[$in],
                $pname,
                $location,
                new Fingerprint(
                    'parameter', 'request', $name, $type, $required, $enum, $flags,
                    deprecated: ($param['deprecated'] ?? false) === true || $extra['deprecated'],
                    constraints: $extra['constraints'],
                    variants: $extra['variants'],
                ),
            ];
        }

        usort($entries, static fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        foreach ($entries as [, , $location, $fp]) {
            $this->add($location, $fp);
        }
    }

    /**
     * @param  array<mixed>  $param
     * @return array<mixed>|null
     */
    private function parameterSchema(array $param): ?array
    {
        if (is_array($param['schema'] ?? null)) {
            return $param['schema'];
        }

        if (is_array($param['content'] ?? null)) {
            foreach ($param['content'] as $media) {
                return is_array($media) && is_array($media['schema'] ?? null) ? $media['schema'] : null;
            }
        }

        return null;
    }

    /**
     * @param  array<mixed>  $operation
     */
    private function requestBody(string $opKey, array $operation): void
    {
        if (! array_key_exists('requestBody', $operation)) {
            return;
        }

        $resolved = $this->deref($operation['requestBody'], ResolutionContext::empty());

        if ($resolved === null) {
            return;
        }

        [$body, $ctx] = $resolved;
        $location = $opKey.Location::SEP.'request';
        $required = (bool) ($body['required'] ?? false);
        $media = $this->jsonMedia($body['content'] ?? null);

        if ($media === null) {
            $this->add($location, new Fingerprint('request_body', 'request', 'request', 'unknown', $required, null, ['non_json']));

            return;
        }

        if (is_array($media['schema'] ?? null)) {
            $this->flattener->flatten($media['schema'], $location, Side::Request, $required, $ctx, $this->out);
        } else {
            $this->add($location, new Fingerprint('request_body', 'request', 'request', 'any', $required, null, []));
        }

        $this->withMedia($location, $body['content'] ?? null);
    }

    /**
     * @param  array<mixed>  $operation
     */
    private function responses(string $opKey, array $operation): void
    {
        $byStatus = [];

        foreach (is_array($operation['responses'] ?? null) ? $operation['responses'] : [] as $status => $response) {
            $status = (string) $status;

            if (preg_match('/^[1-5]xx$/i', $status) === 1) {
                $status = strtoupper($status);
            }

            $byStatus[$status] ??= $response;
        }

        ksort($byStatus, SORT_STRING);

        foreach ($byStatus as $status => $response) {
            $status = (string) $status;
            $resolved = $this->deref($response, ResolutionContext::empty());

            if ($resolved === null) {
                continue;
            }

            [$response, $ctx] = $resolved;
            $location = $opKey.Location::SEP.'response.'.Location::escape($status);
            $content = $response['content'] ?? null;

            // ohne Inhalt (z. B. 204): type = null
            if (! is_array($content) || $content === []) {
                $this->add($location, new Fingerprint('response', 'response', $status, null, true, null, []));

                continue;
            }

            $media = $this->jsonMedia($content);

            if ($media === null) {
                $this->add($location, new Fingerprint('response', 'response', $status, 'unknown', true, null, ['non_json']));
            } elseif (is_array($media['schema'] ?? null)) {
                $this->flattener->flatten($media['schema'], $location, Side::Response, true, $ctx, $this->out);
            } else {
                $this->add($location, new Fingerprint('response', 'response', $status, 'any', true, null, []));
            }

            if ($media !== null) {
                $this->withMedia($location, $content);
            }
        }
    }

    /**
     * R16: angebotene JSON-Medientypen an der Wurzel von Request-Body bzw. Response vermerken.
     */
    private function withMedia(string $location, mixed $content): void
    {
        $fp = $this->out->get($location);
        $media = self::jsonMediaTypes($content);

        if ($fp !== null && $media !== null) {
            $this->out->replace($location, $fp->withMedia($media));
        }
    }

    /**
     * Alle JSON-artigen Medientypen, kleingeschrieben und ohne Parameter (`; charset=…`), sortiert.
     *
     * @return list<string>|null
     */
    private static function jsonMediaTypes(mixed $content): ?array
    {
        if (! is_array($content)) {
            return null;
        }

        $types = [];

        foreach (array_keys($content) as $type) {
            if (preg_match(self::JSON_MEDIA, (string) $type) === 1) {
                $types[] = strtolower(trim(explode(';', (string) $type)[0]));
            }
        }

        $types = array_values(array_unique($types));
        sort($types, SORT_STRING);

        return $types === [] ? null : $types;
    }

    /**
     * Effektive Security (R13) als sortierte Alternativen aus Token „schema“ und „schema:scope“.
     * Null bedeutet offen: kein `security`, ein leeres Array oder eine leere Alternative `{}`.
     *
     * @return list<list<string>>|null
     */
    private static function security(mixed $requirements): ?array
    {
        if (! is_array($requirements)) {
            return null;
        }

        $alternatives = [];

        foreach ($requirements as $requirement) {
            if (! is_array($requirement)) {
                continue;
            }

            $tokens = [];

            foreach ($requirement as $scheme => $scopes) {
                $scheme = (string) $scheme;
                $tokens[] = $scheme;

                foreach (is_array($scopes) ? $scopes : [] as $scope) {
                    if (is_scalar($scope)) {
                        $tokens[] = $scheme.':'.$scope;
                    }
                }
            }

            if ($tokens === []) {
                return null;   // {} = Authentifizierung optional
            }

            $tokens = array_values(array_unique($tokens));
            sort($tokens, SORT_STRING);
            $alternatives[implode("\0", $tokens)] = $tokens;
        }

        if ($alternatives === []) {
            return null;
        }

        ksort($alternatives, SORT_STRING);

        return array_values($alternatives);
    }

    /**
     * E-17: zuerst application/json, sonst der erste JSON-artige Medientyp.
     *
     * @return array<mixed>|null
     */
    private function jsonMedia(mixed $content): ?array
    {
        if (! is_array($content)) {
            return null;
        }

        if (is_array($content['application/json'] ?? null)) {
            return $content['application/json'];
        }

        foreach ($content as $type => $media) {
            if (is_array($media) && preg_match(self::JSON_MEDIA, (string) $type) === 1) {
                return $media;
            }
        }

        return null;
    }

    /**
     * Folgt $ref-Ketten von Path Items, Parametern, Bodies und Responses.
     *
     * @return array{array<mixed>, ResolutionContext}|null
     */
    private function deref(mixed $node, ResolutionContext $ctx): ?array
    {
        while (is_array($node) && isset($node['$ref']) && is_string($node['$ref'])) {
            $target = $this->resolver->resolve($node['$ref'], $ctx);

            if ($target instanceof CycleMarker) {
                return null;
            }

            $ctx = $ctx->push($node['$ref']);
            $node = $target;
        }

        return is_array($node) ? [$node, $ctx] : null;
    }

    private function add(string $location, Fingerprint $fp): void
    {
        $this->out->assertCapacity();
        $this->out->add($location, $fp);
    }
}
