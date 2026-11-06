<?php

namespace App\Models;

use Database\Factories\ApiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property bool $ai_opt_in
 * @property bool $carry_acceptances
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'description', 'ai_opt_in', 'carry_acceptances'])]
class Api extends Model
{
    /** @use HasFactory<ApiFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['ai_opt_in' => 'boolean', 'carry_acceptances' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (Api $api): void {
            if (empty($api->slug)) {
                $api->slug = self::uniqueSlug($api->name);
            }
        });
    }

    /**
     * E-07: global eindeutig, Str::slug(name) (max. 100) + "-" + 6 Zeichen [a-z0-9].
     */
    public static function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 100, '');
        $base = rtrim($base, '-') !== '' ? rtrim($base, '-') : 'api';

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $slug = $base.'-'.self::randomSuffix();

            if (! self::query()->where('slug', $slug)->exists()) {
                return $slug;
            }
        }

        throw new \RuntimeException('Kein eindeutiger Slug nach 6 Versuchen.');
    }

    private static function randomSuffix(): string
    {
        // Str::random liefert auch Großbuchstaben, deshalb eigene Auswahl aus [a-z0-9]
        $alphabet = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $suffix = '';

        for ($i = 0; $i < 6; $i++) {
            $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $suffix;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ApiVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(ApiVersion::class);
    }

    /**
     * @return HasMany<Comparison, $this>
     */
    public function comparisons(): HasMany
    {
        return $this->hasMany(Comparison::class);
    }

    /**
     * @return HasMany<Consumer, $this>
     */
    public function consumers(): HasMany
    {
        return $this->hasMany(Consumer::class);
    }

    /**
     * @return HasMany<CiToken, $this>
     */
    public function ciTokens(): HasMany
    {
        return $this->hasMany(CiToken::class);
    }

    /**
     * K16: Signatur-Akzeptanzen (Name passend zum gescopten Binding {acceptance}).
     *
     * @return HasMany<ChangeAcceptance, $this>
     */
    public function acceptances(): HasMany
    {
        return $this->hasMany(ChangeAcceptance::class);
    }

    /**
     * K16: Übernahme nur mit Opt-in der API und eingeschaltetem Modul `accept`.
     */
    public function carriesAcceptances(): bool
    {
        return $this->carry_acceptances && (bool) config('contractlens.features.accept');
    }

    /**
     * @return HasOne<ApiVersion, $this>
     */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(ApiVersion::class)->latestOfMany('id');
    }

    /**
     * @return HasOne<Comparison, $this>
     */
    public function latestComparison(): HasOne
    {
        return $this->hasOne(Comparison::class)->latestOfMany('id');
    }
}
