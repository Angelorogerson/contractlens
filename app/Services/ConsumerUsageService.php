<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Spec\Model\Location;
use App\Models\Consumer;
use Illuminate\Support\Facades\DB;

/**
 * Nutzungsregister eines Consumers speichern (8.8): normalisieren, minimieren, Diff gegen den Bestand,
 * danach alle fertigen Vergleiche der API neu bewerten (E-34).
 */
final class ConsumerUsageService
{
    public function __construct(private readonly ComparisonVerdictService $verdicts) {}

    /**
     * @param  list<string>  $prefixes
     */
    public function sync(Consumer $consumer, array $prefixes): void
    {
        $wanted = self::minimize(array_map(static fn (string $p): string => Location::normalizeInput($p), $prefixes));
        $existing = $consumer->usages()->pluck('location_prefix')->map(fn (mixed $p): string => (string) $p)->all();

        DB::transaction(function () use ($consumer, $wanted, $existing): void {
            $consumer->usages()->whereIn('location_prefix', array_values(array_diff($existing, $wanted)))->delete();

            foreach (array_diff($wanted, $existing) as $prefix) {
                $consumer->usages()->create(['location_prefix' => $prefix]);
            }
        });

        $this->verdicts->refreshApi($consumer->api);
    }

    /**
     * Verwirft Präfixe, die schon von einem anderen gewählten Präfix abgedeckt sind.
     *
     * @param  list<string>  $prefixes
     * @return list<string>
     */
    public static function minimize(array $prefixes): array
    {
        $prefixes = array_values(array_unique($prefixes));

        return array_values(array_filter($prefixes, static function (string $candidate) use ($prefixes): bool {
            foreach ($prefixes as $other) {
                if ($other !== $candidate && Location::isPrefix($other, $candidate)) {
                    return false;
                }
            }

            return true;
        }));
    }
}
