<?php

declare(strict_types=1);

namespace App\Domain\Spec;

/**
 * Grenzwerte der Domain. Kommen per Konstruktor, die Domain liest nie config() (6.2).
 */
final readonly class Limits
{
    public function __construct(
        public int $maxBytes,
        public int $maxDepth,
        public int $maxNodes,
        public int $maxRefDepth,
        public int $maxFingerprints,
        public int $maxSchemaDepth,
        public int $yamlMaxAliases,
        public int $maxIssues,
    ) {}

    /**
     * @param  array<string, int>  $config  Schlüssel wie in config/contractlens.php (limits)
     */
    public static function fromArray(array $config): self
    {
        $defaults = self::defaults();

        return new self(
            maxBytes: (int) ($config['max_bytes'] ?? $defaults->maxBytes),
            maxDepth: (int) ($config['max_depth'] ?? $defaults->maxDepth),
            maxNodes: (int) ($config['max_nodes'] ?? $defaults->maxNodes),
            maxRefDepth: (int) ($config['max_ref_depth'] ?? $defaults->maxRefDepth),
            maxFingerprints: (int) ($config['max_fingerprints'] ?? $defaults->maxFingerprints),
            maxSchemaDepth: (int) ($config['max_schema_depth'] ?? $defaults->maxSchemaDepth),
            yamlMaxAliases: (int) ($config['yaml_max_aliases'] ?? $defaults->yamlMaxAliases),
            maxIssues: (int) ($config['max_issues'] ?? $defaults->maxIssues),
        );
    }

    public static function defaults(): self
    {
        return new self(
            maxBytes: 2 * 1024 * 1024,
            maxDepth: 64,
            maxNodes: 200_000,
            maxRefDepth: 50,
            maxFingerprints: 20_000,
            maxSchemaDepth: 32,
            yamlMaxAliases: 128,
            maxIssues: 20,
        );
    }
}
