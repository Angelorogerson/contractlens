<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Api;
use App\Models\Consumer;

/**
 * F9: Darstellung des Bestätigungsstands einer Nutzung. Reiner Hinweis – Impact und Urteil
 * berücksichtigen den Zeitstempel bewusst nicht.
 *
 * @phpstan-type Freshness array{confirmed_at: string|null, age_days: int|null, stale: bool}
 */
final class UsageFreshness
{
    /**
     * @return Freshness
     */
    public static function of(Consumer $consumer): array
    {
        return [
            'confirmed_at' => $consumer->usage_confirmed_at?->toIso8601String(),
            'age_days' => $consumer->usageAgeDays(),
            'stale' => $consumer->isUsageStale(),
        ];
    }

    /**
     * Consumer mit erfasster, aber veralteter Nutzung. Consumer ohne Nutzung deckt schon der F5-Hinweis ab.
     *
     * @return array{stale_days: int, consumers: list<array{id: int, name: string, age_days: int|null}>}
     */
    public static function staleConsumers(Api $api): array
    {
        $consumers = array_values($api->consumers()->has('usages')->orderBy('name')->get()
            ->filter(fn (Consumer $c): bool => $c->isUsageStale())
            ->map(fn (Consumer $c): array => ['id' => $c->id, 'name' => $c->name, 'age_days' => $c->usageAgeDays()])
            ->all());

        return ['stale_days' => (int) config('contractlens.consumer.usage_stale_days', 90), 'consumers' => $consumers];
    }
}
