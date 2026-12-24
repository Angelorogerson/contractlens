<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Api;
use App\Models\ApiVersion;
use App\Models\Change;
use App\Models\ChangeAcceptance;
use App\Models\Comparison;
use App\Models\Consumer;
use App\Models\User;

/**
 * Konto-Export (E-43): Metadaten und Rohtext der eigenen Spezifikationen,
 * ohne Passwörter, Tokens, 2FA-/Passkey-Daten und Hashes von Geheimnissen.
 */
final class AccountExportService
{
    public function __construct(private readonly SpecStore $files) {}

    /**
     * @return array<string, mixed>
     */
    public function export(User $user): array
    {
        $apis = $user->apis()
            ->with(['versions' => fn ($q) => $q->select(ApiVersion::HEAD_COLUMNS)->orderBy('id'), 'consumers.usages', 'comparisons' => fn ($q) => $q->orderBy('id'), 'comparisons.base:id,label', 'comparisons.target:id,label', 'comparisons.changes', 'acceptances' => fn ($q) => $q->orderBy('id')])
            ->orderBy('id')
            ->get();

        return [
            'exported_at' => now()->toIso8601String(),
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'apis' => $apis->map(fn (Api $api): array => [
                'name' => $api->name,
                'slug' => $api->slug,
                'description' => $api->description,
                'created_at' => $api->created_at?->toIso8601String(),
                // K16: Opt-in und Signatur-Akzeptanzen (Begründungen sind Nutzertext)
                'carry_acceptances' => $api->carry_acceptances,
                'acceptances' => $api->acceptances->map(fn (ChangeAcceptance $a): array => [
                    'code' => $a->code,
                    'display_location' => $a->display_location,
                    'reason' => $a->reason,
                    'accepted_at' => $a->accepted_at->toIso8601String(),
                    'expires_at' => $a->expires_at?->toIso8601String(),
                    'revoked_at' => $a->revoked_at?->toIso8601String(),
                ])->values()->all(),
                'versions' => $api->versions->map(fn (ApiVersion $v): array => [
                    'label' => $v->label,
                    'status' => $v->status->value,
                    'openapi_version' => $v->openapi_version,
                    'spec_hash' => $v->spec_hash,
                    'created_at' => $v->created_at?->toIso8601String(),
                    'spec_raw' => $this->files->get($v->storage_path),
                ])->values()->all(),
                'consumers' => $api->consumers->map(fn (Consumer $c): array => [
                    'name' => $c->name,
                    'contact_note' => $c->contact_note,
                    'usage_confirmed_at' => $c->usage_confirmed_at?->toIso8601String(),
                    'usages' => $c->usages->pluck('location_prefix')->values()->all(),
                ])->values()->all(),
                'comparisons' => $api->comparisons->map(fn (Comparison $c): array => [
                    'base_label' => $c->base->label,
                    'target_label' => $c->target->label,
                    'status' => $c->status->value,
                    'verdict' => $c->verdict?->value,
                    'breaking_count' => $c->breaking_count,
                    'potential_count' => $c->potential_count,
                    'changes' => $c->changes->sortBy('id')->map(fn (Change $ch): array => [
                        'code' => $ch->code,
                        'rule' => $ch->rule,
                        'severity' => $ch->severity->value,
                        'location' => $ch->location,
                        'display_location' => $ch->display_location,
                        'before' => $ch->before,
                        'after' => $ch->after,
                        'accepted_at' => $ch->accepted_at?->toIso8601String(),
                        'accepted_reason' => $ch->accepted_reason,
                    ])->values()->all(),
                ])->values()->all(),
            ])->values()->all(),
        ];
    }
}
