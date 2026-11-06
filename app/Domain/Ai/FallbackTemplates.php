<?php

declare(strict_types=1);

namespace App\Domain\Ai;

/**
 * Deterministische Standardtexte je Regelcode (FACT §11). Arbeitet mit `location`, weil die
 * Eingabe keine Anzeigenamen enthält.
 */
final class FallbackTemplates
{
    private const TEMPLATES = [
        'R01' => 'Operation :location entfällt – Aufrufe entfernen oder auf eine andere Operation umstellen.',
        'R02' => 'Methode :location entfällt – Aufrufe auf eine verbleibende Methode des Pfads umstellen.',
        'R03' => 'Neuer Pflicht-Parameter :location – den Parameter in jedem Aufruf mitsenden.',
        'R04' => 'Parameter :location ist jetzt Pflicht – in jedem Aufruf mitsenden.',
        'R05' => 'Feld :location hat jetzt den Typ :after statt :before – gesendete Werte anpassen.',
        'R06' => 'Pflichtfeld :location im Request-Body – das Feld in jeder Anfrage mitsenden.',
        'R07' => 'Feld :location fehlt in der Response – Zugriffe darauf entfernen.',
        'R08' => 'Feld :location hat jetzt den Typ :after statt :before – Parsing anpassen.',
        'R09' => 'Feld :location ist nicht mehr garantiert – einen fehlenden Wert behandeln.',
        'R10' => 'Erlaubte Werte für :location jetzt :after statt :before – nur noch erlaubte Werte senden.',
        'R11' => 'Feld :location kann jetzt :after liefern – unbekannte Werte im Client behandeln.',
        'R12' => 'Statuscode :location entfällt – die Fehlerbehandlung für diesen Status prüfen.',
        'R13' => 'Operation :location verlangt jetzt :after statt :before – Zugangsdaten für jeden Aufruf mitsenden.',
        'R14' => 'Für :location gilt jetzt :after statt :before – gesendete Werte gegen die neue Grenze prüfen.',
        'R15' => 'Für :location sind nur noch die Werte :after erlaubt – nur noch diese Werte senden.',
        'R16' => ':location bietet :before nicht mehr an (jetzt :after) – Content-Type bzw. Accept-Header anpassen.',
        'R17' => ':location ist abgekündigt – Ersatz einplanen und die Nutzung auslaufen lassen.',
        'R18' => 'Eine Variante von :location ist entfallen oder geändert (jetzt :after) – gesendete bzw. erwartete Varianten prüfen.',
    ];

    public const SUMMARY = ':n Änderungen betreffen diesen Consumer.';

    /**
     * @param  array{code: string, location: string, before?: array<string, mixed>|null, after?: array<string, mixed>|null}  $change
     */
    public static function forChange(array $change): string
    {
        $template = self::TEMPLATES[$change['code']] ?? 'Änderung an :location – Nutzung prüfen.';

        return strtr($template, [
            ':location' => $change['location'],
            ':before' => self::value($change['before'] ?? null),
            ':after' => self::value($change['after'] ?? null),
        ]);
    }

    public static function summary(int $count): string
    {
        return str_replace(':n', (string) $count, self::SUMMARY);
    }

    /**
     * Note aus Standardtexten (Fallback und Fake nutzen dasselbe Format).
     *
     * @return array{summary: string, steps: list<array{change_id: int, action: string, example: null}>}
     */
    public static function note(MigrationNoteInput $input): array
    {
        return [
            'summary' => self::summary(count($input->changes)),
            'steps' => array_map(static fn (array $c): array => [
                'change_id' => $c['change_id'],
                'action' => self::forChange($c),
                'example' => null,
            ], $input->changes),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $value
     */
    private static function value(?array $value): string
    {
        if ($value === null) {
            return '–';
        }

        if (is_array($value['constraints'] ?? null)) {
            return self::constraints($value['constraints']);
        }

        // enum vor type: R15 nennt in „after“ beides, wichtig ist die neue Werteliste
        foreach (['enum', 'type', 'status', 'security', 'media', 'variants'] as $key) {
            if (isset($value[$key])) {
                $v = $value[$key];

                if ($v === []) {
                    return $key === 'security' ? 'keine Authentifizierung' : '–';
                }

                return is_array($v) ? implode(', ', array_map(static fn (mixed $x): string => is_scalar($x) ? (string) $x : '?', $v)) : (is_scalar($v) ? (string) $v : '?');
            }
        }

        return (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * R14: z. B. „maxLength 50, ≤ 10, pattern ^[A-Z]+$“; fehlende Grenze = „keine Grenze“.
     *
     * @param  array<mixed>  $constraints
     */
    private static function constraints(array $constraints): string
    {
        $parts = [];

        foreach ($constraints as $key => $v) {
            $parts[] = match (true) {
                $key === 'max' && is_array($v) => (($v[1] ?? false) ? '< ' : '≤ ').self::scalar($v[0] ?? null),
                $key === 'min' && is_array($v) => (($v[1] ?? false) ? '> ' : '≥ ').self::scalar($v[0] ?? null),
                default => $key.' '.self::scalar($v),
            };
        }

        return $parts === [] ? 'keine Grenze' : implode(', ', $parts);
    }

    private static function scalar(mixed $v): string
    {
        return is_scalar($v) ? (string) $v : '?';
    }
}
