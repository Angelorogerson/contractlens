<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff;

use App\Domain\Spec\Model\Location;

/**
 * Unterdrückt Folgeänderungen (E-23): Eine Änderung entfällt, wenn eine andere Änderung einer
 * auslösenden Regel an einem echten Segment-Präfix ihrer Location liegt. Gemeldet wird nur die
 * oberste Ursache. O(n²) ist bei der erwarteten Größe zulässig.
 */
final class CascadeFilter
{
    /** R16: fehlt der JSON-Medientyp, sind Feldänderungen darunter nur Folgen (der Typ wird „unbekannt“). */
    private const CAUSES = ['R01', 'R02', 'R05', 'R06', 'R07', 'R08', 'R12', 'R16'];

    /**
     * @param  list<Change>  $changes
     * @return list<Change>
     */
    public function filter(array $changes): array
    {
        $causes = array_values(array_filter($changes, static fn (Change $c): bool => in_array($c->code, self::CAUSES, true)));

        return array_values(array_filter($changes, static function (Change $change) use ($causes): bool {
            foreach ($causes as $cause) {
                if ($cause->location !== $change->location && Location::isPrefix($cause->location, $change->location)) {
                    return false;
                }
            }

            return true;
        }));
    }
}
