<?php

declare(strict_types=1);

namespace App\Domain\Ai;

/**
 * Deterministische Standardtexte je Regelcode (FACT §11). Arbeitet mit `location`, weil die
 * Eingabe keine Anzeigenamen enthält.
 */
final class FallbackTemplates
{
    private const TEMPLATES = ['de' => [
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
    ], 'en' => [
        'R01' => 'Operation :location is removed – remove the calls or switch to another operation.',
        'R02' => 'Method :location is removed – switch the calls to a remaining method of the path.',
        'R03' => 'New required parameter :location – send the parameter with every call.',
        'R04' => 'Parameter :location is now required – send it with every call.',
        'R05' => 'Field :location now has the type :after instead of :before – adapt the values you send.',
        'R06' => 'Required field :location in the request body – send the field with every request.',
        'R07' => 'Field :location is missing in the response – remove any access to it.',
        'R08' => 'Field :location now has the type :after instead of :before – adapt the parsing.',
        'R09' => 'Field :location is no longer guaranteed – handle a missing value.',
        'R10' => 'Allowed values for :location are now :after instead of :before – send allowed values only.',
        'R11' => 'Field :location can now return :after – handle unknown values in the client.',
        'R12' => 'Status code :location is removed – check the error handling for this status.',
        'R13' => 'Operation :location now requires :after instead of :before – send credentials with every call.',
        'R14' => ':location now has the limit :after instead of :before – check the values you send against the new limit.',
        'R15' => 'Only the values :after are allowed for :location now – send only these values.',
        'R16' => ':location no longer offers :before (now :after) – adapt the Content-Type or Accept header.',
        'R17' => ':location is deprecated – plan a replacement and phase out its use.',
        'R18' => 'A variant of :location was removed or changed (now :after) – check the variants you send or expect.',
    ]];

    /** Weitere Texte je Sprache */
    private const TEXTS = [
        'de' => ['one' => ':n Änderung betrifft diesen Consumer.', 'many' => ':n Änderungen betreffen diesen Consumer.', 'other' => 'Änderung an :location – Nutzung prüfen.', 'no_auth' => 'keine Authentifizierung', 'no_limit' => 'keine Grenze'],
        'en' => ['one' => ':n change affects this consumer.', 'many' => ':n changes affect this consumer.', 'other' => 'Change to :location – check your usage.', 'no_auth' => 'no authentication', 'no_limit' => 'no limit'],
    ];

    /**
     * @param  array{code: string, location: string, before?: array<string, mixed>|null, after?: array<string, mixed>|null}  $change
     */
    public static function forChange(array $change, string $locale = 'de'): string
    {
        $locale = $locale === 'en' ? 'en' : 'de';
        $template = self::TEMPLATES[$locale][$change['code']] ?? self::TEXTS[$locale]['other'];

        return strtr($template, [
            ':location' => $change['location'],
            ':before' => self::value($change['before'] ?? null, $locale),
            ':after' => self::value($change['after'] ?? null, $locale),
        ]);
    }

    public static function summary(int $count, string $locale = 'de'): string
    {
        return str_replace(':n', (string) $count, self::TEXTS[$locale === 'en' ? 'en' : 'de'][$count === 1 ? 'one' : 'many']);
    }

    /**
     * Note aus Standardtexten (Fallback und Fake nutzen dasselbe Format).
     *
     * @return array{summary: string, steps: list<array{change_id: int, action: string, example: null}>}
     */
    public static function note(MigrationNoteInput $input): array
    {
        return [
            'summary' => self::summary(count($input->changes), $input->locale),
            'steps' => array_map(static fn (array $c): array => [
                'change_id' => $c['change_id'],
                'action' => self::forChange($c, $input->locale),
                'example' => null,
            ], $input->changes),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $value
     * @param  'de'|'en'  $locale
     */
    private static function value(?array $value, string $locale): string
    {
        if ($value === null) {
            return '–';
        }

        if (is_array($value['constraints'] ?? null)) {
            return self::constraints($value['constraints'], $locale);
        }

        // enum vor type: R15 nennt in „after“ beides, wichtig ist die neue Werteliste
        foreach (['enum', 'type', 'status', 'security', 'media', 'variants'] as $key) {
            if (isset($value[$key])) {
                $v = $value[$key];

                if ($v === []) {
                    return $key === 'security' ? self::TEXTS[$locale]['no_auth'] : '–';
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
     * @param  'de'|'en'  $locale
     */
    private static function constraints(array $constraints, string $locale): string
    {
        $parts = [];

        foreach ($constraints as $key => $v) {
            $parts[] = match (true) {
                $key === 'max' && is_array($v) => (($v[1] ?? false) ? '< ' : '≤ ').self::scalar($v[0] ?? null),
                $key === 'min' && is_array($v) => (($v[1] ?? false) ? '> ' : '≥ ').self::scalar($v[0] ?? null),
                default => $key.' '.self::scalar($v),
            };
        }

        return $parts === [] ? self::TEXTS[$locale]['no_limit'] : implode(', ', $parts);
    }

    private static function scalar(mixed $v): string
    {
        return is_scalar($v) ? (string) $v : '?';
    }
}
