<?php

declare(strict_types=1);

namespace App\Domain\Spec\Parsing;

enum SpecFormat: string
{
    case Json = 'json';
    case Yaml = 'yaml';

    /**
     * Datei-Upload: Die Endung entscheidet (E-12).
     */
    public static function fromFilename(string $filename): self
    {
        return strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'json' ? self::Json : self::Yaml;
    }

    /**
     * Eingefügter Text: erstes Nicht-Leerzeichen "{" → JSON, sonst YAML (E-12).
     */
    public static function detect(string $raw): self
    {
        return str_starts_with(ltrim($raw), '{') ? self::Json : self::Yaml;
    }

    public function extension(): string
    {
        return $this->value;
    }
}
