<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Verdict\VerdictResult;
use App\Models\Change;
use App\Models\Comparison;
use Illuminate\Support\Carbon;

/**
 * Markdown-Changelog eines Vergleichs (O-03).
 */
final class ChangelogRenderer
{
    public function __construct(private readonly ComparisonVerdictService $verdicts) {}

    public function render(Comparison $comparison, VerdictResult $result): string
    {
        $comparison->loadMissing(['api', 'base', 'target']);
        ['matrix' => $matrix, 'changes' => $changes] = $this->verdicts->impactFor($comparison);
        $names = $comparison->api->consumers()->pluck('name', 'id')->all();

        $lines = [
            self::text('changelog.title', ['api' => $comparison->api->name, 'base' => $comparison->base->label, 'target' => $comparison->target->label]),
            '',
            self::text('changelog.verdict', [
                'banner' => self::text('changelog.banner.'.$result->verdict->value, $result->bannerParams()),
                'created' => Carbon::now('UTC')->format('Y-m-d H:i'),
            ]),
        ];

        // Index der Collection = Index der Matrix (impactFor), deshalb filtern statt neu nummerieren
        $open = $changes->filter(fn (Change $c): bool => $c->accepted_at === null);

        foreach ([Severity::Breaking, Severity::Potential, Severity::Compatible] as $severity) {
            $section = $open->filter(fn (Change $c): bool => $c->severity === $severity);
            $lines[] = '';
            $lines[] = '## '.self::text('changelog.sections.'.$severity->value).' ('.$section->count().')';

            if ($section->isEmpty()) {
                $lines[] = self::text('changelog.none');
            }

            foreach ($section as $index => $change) {
                $affected = array_map(
                    static fn (int $id): string => self::escape((string) ($names[$id] ?? '')),
                    $matrix->affectedConsumers($index),
                );

                $lines[] = '- **'.self::text("changelog.rules.{$change->code}.title").'** – `'.self::location($change).'`';
                $lines[] = '  '.rtrim(self::text("changelog.rules.{$change->code}.sentence"), '.').'. '
                    .self::text('changelog.affected', ['consumers' => $affected === [] ? self::text('changelog.no_affected') : implode(', ', $affected)]);
            }
        }

        $accepted = $changes->filter(fn (Change $c): bool => $c->accepted_at !== null);

        if ($accepted->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '## '.self::text('changelog.sections.accepted').' ('.$accepted->count().')';

            foreach ($accepted as $change) {
                // K16: übernommene Akzeptanzen kennzeichnen und die ursprüngliche Begründung zeigen
                $carried = $change->carriedAcceptance;
                $reason = $carried !== null ? $carried->reason : (string) $change->accepted_reason;

                $lines[] = '- **'.self::text("changelog.rules.{$change->code}.title").'** – `'.self::location($change).'` – '
                    .($change->isCarried() ? self::text('changelog.carried').' – ' : '')
                    .self::text('changelog.reason', ['reason' => self::escape($reason)]);
            }
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * Freitext der Nutzerin (Consumer-Namen, Begründungen): Markdown-Steuerzeichen maskieren.
     */
    public static function escape(string $text): string
    {
        return (string) preg_replace('/([\\\\`*_\[\]#<>])/', '\\\\$1', $text);
    }

    private static function location(Change $change): string
    {
        return str_replace('`', "'", $change->display_location);
    }

    /**
     * @param  array<string, scalar>  $params
     */
    private static function text(string $key, array $params = []): string
    {
        $text = __($key, $params);

        if (! is_string($text)) {
            return $key;
        }

        // Einzahl oder Mehrzahl wie im Frontend (resources/js/i18n/index.ts): {breaking|eins|mehrere}
        return (string) preg_replace_callback(
            '/\{(\w+)\|([^|}]*)\|([^}]*)\}/u',
            fn (array $m): string => array_key_exists($m[1], $params)
                ? ((int) $params[$m[1]] === 1 ? $m[2] : $m[3])
                : $m[0],
            $text,
        );
    }
}
