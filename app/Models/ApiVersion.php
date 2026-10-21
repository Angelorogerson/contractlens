<?php

namespace App\Models;

use App\Domain\Spec\Model\Fingerprints;
use App\Enums\VersionStatus;
use Database\Factories\ApiVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $api_id
 * @property string $label
 * @property string $spec_hash
 * @property string $storage_path
 * @property string|null $openapi_version
 * @property VersionStatus $status
 * @property string|null $error_message
 * @property array<string, mixed>|null $fingerprints
 * @property int $operation_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['label', 'spec_hash', 'storage_path', 'openapi_version', 'status', 'error_message', 'fingerprints', 'operation_count'])]
#[Hidden(['fingerprints'])] // das große JSON soll nie versehentlich in Inertia-Props landen
class ApiVersion extends Model
{
    /** @use HasFactory<ApiVersionFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'operation_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => VersionStatus::class,
            'fingerprints' => 'array',
            'operation_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Api, $this>
     */
    public function api(): BelongsTo
    {
        return $this->belongsTo(Api::class);
    }

    public function fingerprintsObject(): Fingerprints
    {
        return Fingerprints::fromArray($this->fingerprints ?? []);
    }
}
