<?php

namespace App\Models;

use App\Domain\Spec\Model\Fingerprints;
use App\Enums\VersionStatus;
use App\Exceptions\FingerprintsUnavailableException;
use App\Services\FingerprintRefresher;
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

    /** Alle Spalten außer dem großen Fingerprint-JSON: für Listen und Seiten, die es nicht brauchen. */
    public const HEAD_COLUMNS = ['id', 'api_id', 'label', 'spec_hash', 'storage_path', 'openapi_version', 'status', 'error_message', 'operation_count', 'created_at', 'updated_at'];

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

    /**
     * Fingerprints im aktuellen Format. Ältere gespeicherte Formate werden vorher aus der Rohdatei
     * neu normalisiert und gespeichert, damit Vergleiche keine Scheinänderungen erzeugen.
     *
     * @throws FingerprintsUnavailableException wenn die Rohdatei fehlt oder nicht mehr verarbeitet werden kann
     */
    public function fingerprintsObject(): Fingerprints
    {
        app(FingerprintRefresher::class)->ensureCurrent($this);

        return Fingerprints::fromArray($this->fingerprints ?? []);
    }

    /**
     * Nur für die Anzeige (z. B. Nutzungsbaum): wie fingerprintsObject(), fällt aber auf die
     * gespeicherten Daten eines älteren Formats zurück, wenn die Neuerzeugung scheitert.
     * Orte, Typen und Pflichtangaben sind in allen Formaten gleich.
     */
    public function fingerprintsForDisplay(): Fingerprints
    {
        try {
            return $this->fingerprintsObject();
        } catch (FingerprintsUnavailableException) {
            return Fingerprints::fromArray($this->fingerprints ?? [], allowOutdated: true);
        }
    }
}
