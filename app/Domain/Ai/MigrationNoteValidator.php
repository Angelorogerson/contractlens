<?php

declare(strict_types=1);

namespace App\Domain\Ai;

/**
 * Prüft eine Note gegen Schema 9.5 und die Zusatzregel: jede change_id stammt aus der Eingabe.
 */
final class MigrationNoteValidator
{
    /**
     * @param  array<mixed>  $note
     * @param  list<int>  $allowedIds
     */
    public static function validate(array $note, array $allowedIds): bool
    {
        if (array_keys($note) !== ['summary', 'steps'] && array_keys($note) !== ['steps', 'summary']) {
            return false;
        }

        if (! self::string($note['summary'], 1, 1000)) {
            return false;
        }

        $steps = $note['steps'];

        if (! is_array($steps) || ! array_is_list($steps) || count($steps) > 30) {
            return false;
        }

        $seen = [];

        foreach ($steps as $step) {
            if (! is_array($step) || count($step) !== 3 || ! array_key_exists('change_id', $step) || ! array_key_exists('action', $step) || ! array_key_exists('example', $step)) {
                return false;
            }

            if (! is_int($step['change_id']) || ! in_array($step['change_id'], $allowedIds, true) || isset($seen[$step['change_id']])) {
                return false;
            }

            $seen[$step['change_id']] = true;

            if (! self::string($step['action'], 1, 500)) {
                return false;
            }

            if ($step['example'] !== null && ! self::string($step['example'], 0, 1000)) {
                return false;
            }
        }

        return true;
    }

    private static function string(mixed $value, int $min, int $max): bool
    {
        // Steuer- und Bidi-Zeichen (außer Zeilenumbruch/Tab) ablehnen: sie können Text in der Anzeige verfälschen.
        return is_string($value)
            && mb_strlen($value) >= $min && mb_strlen($value) <= $max
            && preg_match('/[^\P{Cc}\n\t]|\p{Cf}/u', $value) !== 1;
    }
}
