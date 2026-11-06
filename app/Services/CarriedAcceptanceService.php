<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Spec\Diff\Change as DetectedChange;
use App\Models\Api;
use App\Models\Change;
use App\Models\ChangeAcceptance;
use App\Models\Comparison;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * K16 / Funktion 7: Akzeptanzen per Opt-in in Folgevergleiche und den CI-Check übernehmen.
 *
 * Grundlage ist eine stabile Signatur je Änderung (Regelcode, Ort, vorher, nachher). Ohne Opt-in
 * der API (oder mit abgeschaltetem Modul `accept`) bleibt alles wie bisher (E-33/E-37).
 * Abhängig nur von Eloquent – die Neubewertung der Urteile übernimmt der ComparisonVerdictService.
 */
final class CarriedAcceptanceService
{
    /** Wählbare Gültigkeit in Tagen; null = ohne Ablauf. */
    public const array EXPIRY_OPTIONS = ['30' => 30, '90' => 90, 'never' => null];

    public const string DEFAULT_EXPIRY = '90';

    /**
     * Deterministische Signatur: sha256 über kanonisches JSON (Objektschlüssel rekursiv sortiert,
     * Listen in ihrer Reihenfolge). Unabhängig von Schweregrad, Anzeige-Ort und Datenbank-IDs.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function signature(string $code, string $location, ?array $before, ?array $after): string
    {
        $canonical = self::canonical(['after' => $after, 'before' => $before, 'code' => $code, 'location' => $location]);

        return hash('sha256', (string) json_encode($canonical, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public static function signatureOf(Change|DetectedChange $change): string
    {
        return self::signature($change->code, $change->location, $change->before, $change->after);
    }

    /**
     * Objekte (assoziative Arrays) nach Schlüssel sortieren, Listen unverändert lassen – rekursiv.
     */
    private static function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return array_map(self::canonical(...), $value);
    }

    /**
     * Aktive Signatur-Akzeptanzen der API, nach Signatur – leer ohne Opt-in.
     *
     * @return Collection<string, ChangeAcceptance>
     */
    public function activeFor(Api $api): Collection
    {
        if (! $api->carriesAcceptances()) {
            return new Collection;
        }

        return $api->acceptances()->active()->get()->keyBy('signature');
    }

    /**
     * Beim direkten Akzeptieren (nur mit Opt-in): Signatur-Akzeptanz anlegen oder erneuern.
     */
    public function remember(Api $api, Change $change, string $reason, string $expiry): ChangeAcceptance
    {
        // nicht `??`: „never“ hat bewusst den Wert null
        $days = array_key_exists($expiry, self::EXPIRY_OPTIONS) ? self::EXPIRY_OPTIONS[$expiry] : self::EXPIRY_OPTIONS[self::DEFAULT_EXPIRY];
        $now = now();

        return $api->acceptances()->updateOrCreate(['signature' => self::signatureOf($change)], [
            'code' => $change->code,
            'display_location' => $change->display_location,
            'reason' => $reason,
            'accepted_at' => $now,
            'expires_at' => $days === null ? null : $now->copy()->addDays($days),
            'revoked_at' => null,
            'source_change_id' => $change->id,
        ]);
    }

    /**
     * Beim Zurücknehmen: die zugehörige Signatur-Akzeptanz widerrufen. Liefert true, wenn eine
     * aktive Akzeptanz widerrufen wurde (dann müssen alle Vergleiche der API neu bewertet werden).
     */
    public function revokeFor(Api $api, Change $change): bool
    {
        $acceptance = $change->carried_acceptance_id !== null
            ? $api->acceptances()->whereKey($change->carried_acceptance_id)->first()
            : $api->acceptances()->where('signature', self::signatureOf($change))->first();

        return $acceptance !== null && $this->revoke($acceptance);
    }

    public function revoke(ChangeAcceptance $acceptance): bool
    {
        if ($acceptance->revoked_at !== null) {
            return false;
        }

        $acceptance->update(['revoked_at' => now()]);

        return true;
    }

    /**
     * Übernommene Akzeptanzen eines Vergleichs mit den aktiven Signaturen abgleichen (ohne Urteil).
     * Direkt gesetzte Akzeptanzen bleiben unangetastet; ohne Opt-in werden übernommene wieder offen.
     */
    public function apply(Comparison $comparison): void
    {
        $active = $this->activeFor($comparison->api);

        if ($active->isEmpty() && ! $comparison->changes()->whereNotNull('carried_acceptance_id')->exists()) {
            return;   // Normalfall ohne Opt-in: keine weitere Abfrage, keine Schreibzugriffe
        }

        foreach ($comparison->changes()->get() as $change) {
            /** @var Change $change */
            if ($change->accepted_at !== null && ! $change->isCarried()) {
                continue;   // direkt im Vergleich akzeptiert – nie überschreiben
            }

            $acceptance = $active->get(self::signatureOf($change));

            if ($acceptance !== null) {
                $change->fill([
                    'accepted_at' => $acceptance->accepted_at,
                    'accepted_reason' => Str::limit((string) __('contractlens.acceptance.carried_reason', ['reason' => $acceptance->reason]), 500, ''),
                    'carried_acceptance_id' => $acceptance->id,
                ]);
            } elseif ($change->isCarried()) {
                $change->fill(['accepted_at' => null, 'accepted_reason' => null, 'carried_acceptance_id' => null]);
            }

            if ($change->isDirty()) {
                $change->save();
            }
        }
    }

    /**
     * IDs fertiger Vergleiche, deren übernommene Akzeptanz inzwischen abgelaufen ist (Ablauf ohne
     * Scheduler: wird beim nächsten Aufruf einer Seite der API nachgezogen).
     *
     * @param  list<int>  $apiIds
     * @return list<int>
     */
    public function comparisonsWithExpiredCarries(array $apiIds): array
    {
        if ($apiIds === []) {
            return [];
        }

        return array_values(Change::query()
            ->whereNotNull('carried_acceptance_id')
            ->whereHas('carriedAcceptance', fn ($q) => $q->whereNotNull('expires_at')->where('expires_at', '<=', now()))
            ->whereHas('comparison', fn ($q) => $q->whereIn('api_id', $apiIds))
            ->distinct()
            ->pluck('comparison_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }

    /**
     * Für die API-Seite: aktive Signatur-Akzeptanzen mit Zahl der Vergleiche, in die sie übernommen wurden.
     *
     * @return list<array{id: int, code: string, display_location: string, reason: string, accepted_at: string|null, expires_at: string|null, carried_count: int}>
     */
    public function listFor(Api $api): array
    {
        return array_values($api->acceptances()->active()->withCount('carriedChanges')->orderByDesc('accepted_at')->orderByDesc('id')->get()
            ->map(fn (ChangeAcceptance $a): array => [
                'id' => $a->id,
                'code' => $a->code,
                'display_location' => $a->display_location,
                'reason' => $a->reason,
                'accepted_at' => $a->accepted_at->toIso8601String(),
                'expires_at' => $a->expires_at?->toIso8601String(),
                'carried_count' => (int) $a->getAttribute('carried_changes_count'),
            ])->all());
    }
}
