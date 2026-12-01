<?php

declare(strict_types=1);

namespace App\Domain\Spec\Parsing;

use App\Domain\Spec\Limits;
use App\Domain\Spec\Validation\SpecValidationException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * JSON/YAML → PHP-Array mit Format- und Größenlimits (8.2).
 * Ausnahmen tragen nie den Originaltext und kein $previous: Symfony-Meldungen enthalten Ausschnitte.
 */
final class SpecParser
{
    private readonly SpecLimits $specLimits;

    public function __construct(private readonly Limits $limits)
    {
        $this->specLimits = new SpecLimits($limits);
    }

    /**
     * @return array<mixed>
     */
    public function parse(string $raw, SpecFormat $format): array
    {
        if (strlen($raw) > $this->limits->maxBytes) {
            throw new SpecLimitException('spec.limit.size');
        }

        $doc = $format === SpecFormat::Json ? $this->parseJson($raw) : $this->parseYaml($raw);

        if (! is_array($doc)) {
            throw SpecValidationException::single('', 'spec.validation.root_not_object');
        }

        $this->specLimits->assertWithinLimits($doc);

        if ($doc !== [] && array_is_list($doc)) {
            throw SpecValidationException::single('', 'spec.validation.root_not_object');
        }

        return $doc;
    }

    private function parseJson(string $raw): mixed
    {
        try {
            // PHP verlangt depth = Verschachtelung + 1; so gilt für JSON dieselbe Grenze wie für YAML.
            return json_decode($raw, true, max(1, $this->limits->maxDepth + 1), JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (\JsonException $e) {
            if ($e->getCode() === JSON_ERROR_DEPTH) {
                throw new SpecLimitException('spec.limit.depth');
            }

            // json_last_error_msg() nennt nur den Fehlertyp, keine Dokumentinhalte (INFERENCE, 8.2).
            throw new SpecSyntaxException('spec.syntax.json', ['detail' => $e->getMessage()]);
        }
    }

    private function parseYaml(string $raw): mixed
    {
        try {
            return Yaml::parse(
                $raw,
                Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE,  // !php/object, !php/const, !php/enum → Exception statt still null
                $this->limits->maxDepth,
                $this->limits->yamlMaxAliases,
            );
        } catch (ParseException $e) {
            if (preg_match('/^Maximum number of collection aliases/', $e->getMessage()) === 1) {
                throw new SpecLimitException('spec.limit.yaml_aliases');
            }

            // symfony/yaml ≥ 7.4.23 / 8.1.11 begrenzt selbst, wie viele Knoten Aliase erzeugen dürfen
            // (Billion Laughs) – fachlich dasselbe wie unser Knotenlimit.
            if (preg_match('/^Maximum number of nodes expanded by collection aliases/', $e->getMessage()) === 1) {
                throw new SpecLimitException('spec.limit.nodes');
            }

            if (preg_match('/^Maximum nesting depth/', $e->getMessage()) === 1) {
                throw new SpecLimitException('spec.limit.depth');
            }

            throw new SpecSyntaxException('spec.syntax.yaml', ['line' => $e->getParsedLine()]);
        }
    }
}
