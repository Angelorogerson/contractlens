<?php

declare(strict_types=1);

namespace App\Domain\Spec\Model;

/**
 * Location-Grammatik (8.4.1): opKey [ " › " section ].
 * Segmente: opKey, dann der Abschnitt an "." getrennt, jedes "[]" ist ein eigenes Segment.
 */
final class Location
{
    public const SEP = ' › ';

    public const METHODS = ['get', 'put', 'post', 'delete', 'options', 'head', 'patch', 'trace'];

    private const OP_KEY_PATTERN = '/^[A-Z]+ \/\S*$/';

    /**
     * @return list<string>
     */
    public static function segments(string $loc): array
    {
        $parts = explode(self::SEP, $loc, 2);
        $opKey = $parts[0];

        if (preg_match(self::OP_KEY_PATTERN, $opKey) !== 1) {
            throw new InvalidLocationException('spec.location.invalid');
        }

        $segments = [$opKey];

        if (! isset($parts[1])) {
            return $segments;
        }

        if ($parts[1] === '') {
            throw new InvalidLocationException('spec.location.invalid');
        }

        foreach (explode('.', $parts[1]) as $piece) {
            // "items[][]" → "items", "[]", "[]"
            $name = $piece;
            $arrays = 0;
            while (str_ends_with($name, '[]')) {
                $name = substr($name, 0, -2);
                $arrays++;
            }

            if ($name === '' && $arrays === 0) {
                throw new InvalidLocationException('spec.location.invalid');
            }

            if ($name !== '') {
                $segments[] = $name;
            }

            for ($i = 0; $i < $arrays; $i++) {
                $segments[] = '[]';
            }
        }

        return $segments;
    }

    public static function opKey(string $loc): string
    {
        return self::segments($loc)[0];
    }

    public static function parent(string $loc): ?string
    {
        $segments = self::segments($loc);

        if (count($segments) === 1) {
            return null;
        }

        array_pop($segments);

        return self::fromSegments($segments);
    }

    public static function isPrefix(string $a, string $b): bool
    {
        $sa = self::segments($a);
        $sb = self::segments($b);

        if (count($sa) > count($sb)) {
            return false;
        }

        foreach ($sa as $i => $segment) {
            if ($sb[$i] !== $segment) {
                return false;
            }
        }

        return true;
    }

    public static function escape(string $name): string
    {
        return strtr($name, ['~' => '~0', '.' => '~1', '[' => '~2', ']' => '~3', '›' => '~4']);
    }

    /**
     * Für von Menschen eingegebene Präfixe (Ersatzlösung, CI): Trenner " > " erlaubt,
     * Methode groß, Pfad normalisiert.
     */
    public static function normalizeInput(string $raw): string
    {
        $raw = trim(str_replace(' > ', self::SEP, trim($raw)));
        $parts = explode(self::SEP, $raw, 2);

        if (preg_match('/^(\S+)\s+(\S+)$/', trim($parts[0]), $m) !== 1) {
            throw new InvalidLocationException('spec.location.invalid');
        }

        $method = strtolower($m[1]);

        if (! in_array($method, self::METHODS, true) || ! str_starts_with($m[2], '/')) {
            throw new InvalidLocationException('spec.location.invalid');
        }

        $location = strtoupper($method).' '.self::normalizePath($m[2]);

        if (isset($parts[1])) {
            $section = trim($parts[1]);

            if (! self::isValidSection($section)) {
                throw new InvalidLocationException('spec.location.invalid');
            }

            $location .= self::SEP.$section;
        }

        // Segmentierung als letzte Formatprüfung.
        self::segments($location);

        return $location;
    }

    /**
     * @param  list<string>  $segments
     */
    private static function fromSegments(array $segments): string
    {
        $opKey = array_shift($segments);
        $section = '';

        foreach ($segments as $segment) {
            if ($segment === '[]') {
                $section .= '[]';
            } else {
                $section .= ($section === '' ? '' : '.').$segment;
            }
        }

        return $section === '' ? (string) $opKey : $opKey.self::SEP.$section;
    }

    private static function isValidSection(string $section): bool
    {
        $name = '[^.\[\]\s][^.\[\]]*';
        $fieldpath = '(?:\.'.$name.'|\[\])+';

        return preg_match('/^(?:param(?:\.(?:query|header|path|cookie)(?:\.'.$name.')?)?'
            .'|request(?:'.$fieldpath.')?'
            .'|response(?:\.'.$name.'(?:'.$fieldpath.')?)?)$/u', $section) === 1;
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
