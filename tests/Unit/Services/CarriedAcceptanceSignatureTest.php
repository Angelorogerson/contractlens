<?php

namespace Tests\Unit\Services;

use App\Domain\Spec\Diff\Change as DetectedChange;
use App\Domain\Spec\Diff\Severity;
use App\Services\CarriedAcceptanceService;
use PHPUnit\Framework\TestCase;

/**
 * K16: Die Signatur muss stabil (gleiche Änderung → gleicher Hash) und trennscharf sein.
 */
class CarriedAcceptanceSignatureTest extends TestCase
{
    private const string LOCATION = 'GET /orders/{} › response.200.items[].price';

    public function test_signature_is_sha256_hex(): void
    {
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', CarriedAcceptanceService::signature('R08', self::LOCATION, ['type' => 'number'], ['type' => 'string']));
    }

    public function test_same_input_gives_same_signature(): void
    {
        $a = CarriedAcceptanceService::signature('R08', self::LOCATION, ['type' => 'number'], ['type' => 'string']);
        $b = CarriedAcceptanceService::signature('R08', self::LOCATION, ['type' => 'number'], ['type' => 'string']);

        $this->assertSame($a, $b);
    }

    public function test_object_key_order_does_not_matter_also_nested(): void
    {
        $a = CarriedAcceptanceService::signature('R10', self::LOCATION, ['type' => 'string', 'enum' => ['a', 'b'], 'meta' => ['x' => 1, 'y' => 2]], null);
        $b = CarriedAcceptanceService::signature('R10', self::LOCATION, ['meta' => ['y' => 2, 'x' => 1], 'enum' => ['a', 'b'], 'type' => 'string'], null);

        $this->assertSame($a, $b);
    }

    public function test_list_order_matters(): void
    {
        $a = CarriedAcceptanceService::signature('R10', self::LOCATION, ['enum' => ['a', 'b']], null);
        $b = CarriedAcceptanceService::signature('R10', self::LOCATION, ['enum' => ['b', 'a']], null);

        $this->assertNotSame($a, $b);
    }

    public function test_every_part_changes_the_signature(): void
    {
        $base = CarriedAcceptanceService::signature('R08', self::LOCATION, ['type' => 'number'], ['type' => 'string']);

        $this->assertNotSame($base, CarriedAcceptanceService::signature('R05', self::LOCATION, ['type' => 'number'], ['type' => 'string']));
        $this->assertNotSame($base, CarriedAcceptanceService::signature('R08', 'GET /orders/{} › response.200.id', ['type' => 'number'], ['type' => 'string']));
        $this->assertNotSame($base, CarriedAcceptanceService::signature('R08', self::LOCATION, ['type' => 'integer'], ['type' => 'string']));
        $this->assertNotSame($base, CarriedAcceptanceService::signature('R08', self::LOCATION, ['type' => 'number'], ['type' => 'boolean']));
    }

    public function test_before_and_after_are_not_interchangeable(): void
    {
        $this->assertNotSame(
            CarriedAcceptanceService::signature('R08', self::LOCATION, ['type' => 'number'], null),
            CarriedAcceptanceService::signature('R08', self::LOCATION, null, ['type' => 'number']),
        );
    }

    public function test_null_and_empty_object_differ(): void
    {
        $this->assertNotSame(
            CarriedAcceptanceService::signature('R01', 'GET /orders', null, null),
            CarriedAcceptanceService::signature('R01', 'GET /orders', [], null),
        );
    }

    public function test_json_round_trip_keeps_signature(): void
    {
        // So kommen before/after aus der Datenbank zurück (JSON-Spalte, Array-Cast)
        $before = ['type' => 'number', 'format' => 'double', 'enum' => [1.5, 2]];
        $roundTrip = json_decode((string) json_encode($before), true);

        $this->assertSame(
            CarriedAcceptanceService::signature('R08', self::LOCATION, $before, null),
            CarriedAcceptanceService::signature('R08', self::LOCATION, $roundTrip, null),
        );
    }

    public function test_severity_and_display_location_are_not_part_of_the_signature(): void
    {
        $a = new DetectedChange('response_field_type_changed', 'R08', Severity::Breaking, self::LOCATION, 'Anzeige A', ['type' => 'number'], ['type' => 'string']);
        $b = new DetectedChange('response_field_type_changed', 'R08', Severity::Potential, self::LOCATION, 'Anzeige B', ['type' => 'number'], ['type' => 'string']);

        $this->assertSame(CarriedAcceptanceService::signatureOf($a), CarriedAcceptanceService::signatureOf($b));
    }

    public function test_known_value_is_stable_across_releases(): void
    {
        // Fester Erwartungswert: ändert sich die Kanonisierung, verlieren gespeicherte Akzeptanzen ihre Wirkung
        $expected = hash('sha256', '{"after":{"type":"string"},"before":{"type":"number"},"code":"R08","location":"GET /orders/{} › response.200.items[].price"}');

        $this->assertSame($expected, CarriedAcceptanceService::signature('R08', self::LOCATION, ['type' => 'number'], ['type' => 'string']));
    }
}
