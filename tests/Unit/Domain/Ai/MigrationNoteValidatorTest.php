<?php

namespace Tests\Unit\Domain\Ai;

use App\Domain\Ai\MigrationNoteValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MigrationNoteValidatorTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function valid(): array
    {
        return ['summary' => 'Zwei Änderungen.', 'steps' => [
            ['change_id' => 1, 'action' => 'Feld entfernen', 'example' => null],
            ['change_id' => 2, 'action' => 'Typ anpassen', 'example' => 'price: "12.50"'],
        ]];
    }

    public function test_valid_note_passes(): void
    {
        $this->assertTrue(MigrationNoteValidator::validate(self::valid(), [1, 2]));
    }

    public function test_unknown_change_id_is_invalid(): void
    {
        $this->assertFalse(MigrationNoteValidator::validate(self::valid(), [1]));
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function invalidNotes(): iterable
    {
        $valid = self::valid();

        yield 'ohne summary' => [['steps' => $valid['steps']]];
        yield 'leere summary' => [[...$valid, 'summary' => '']];
        yield 'summary zu lang' => [[...$valid, 'summary' => str_repeat('a', 1001)]];
        yield 'zusätzlicher Schlüssel' => [[...$valid, 'extra' => 1]];
        yield 'steps kein Array' => [[...$valid, 'steps' => 'x']];
        yield 'mehr als 30 steps' => [[...$valid, 'steps' => array_fill(0, 31, ['change_id' => 1, 'action' => 'a', 'example' => null])]];
        yield 'change_id als String' => [[...$valid, 'steps' => [['change_id' => '1', 'action' => 'a', 'example' => null]]]];
        yield 'leere action' => [[...$valid, 'steps' => [['change_id' => 1, 'action' => '', 'example' => null]]]];
        yield 'action zu lang' => [[...$valid, 'steps' => [['change_id' => 1, 'action' => str_repeat('a', 501), 'example' => null]]]];
        yield 'example fehlt' => [[...$valid, 'steps' => [['change_id' => 1, 'action' => 'a']]]];
        yield 'example Zahl' => [[...$valid, 'steps' => [['change_id' => 1, 'action' => 'a', 'example' => 5]]]];
        yield 'example zu lang' => [[...$valid, 'steps' => [['change_id' => 1, 'action' => 'a', 'example' => str_repeat('a', 1001)]]]];
        yield 'step mit Zusatzfeld' => [[...$valid, 'steps' => [['change_id' => 1, 'action' => 'a', 'example' => null, 'x' => 1]]]];
    }

    /**
     * @param  array<mixed>  $note
     */
    #[DataProvider('invalidNotes')]
    public function test_schema_violations_are_invalid(array $note): void
    {
        $this->assertFalse(MigrationNoteValidator::validate($note, [1, 2]));
    }

    public function test_duplicate_change_ids_are_invalid(): void
    {
        $note = self::valid();
        $note['steps'][1]['change_id'] = 1;

        $this->assertFalse(MigrationNoteValidator::validate($note, [1, 2]));
    }

    public function test_control_and_bidi_characters_are_invalid(): void
    {
        $bidi = self::valid();
        $bidi['steps'][0]['action'] = "Feld \u{202E}entfernen";
        $bell = self::valid();
        $bell['summary'] = "Zwei\x07 Änderungen.";
        $multiline = self::valid();
        $multiline['steps'][1]['example'] = "price:\n\t\"12.50\"";

        $this->assertFalse(MigrationNoteValidator::validate($bidi, [1, 2]));
        $this->assertFalse(MigrationNoteValidator::validate($bell, [1, 2]));
        $this->assertTrue(MigrationNoteValidator::validate($multiline, [1, 2]));
    }
}
