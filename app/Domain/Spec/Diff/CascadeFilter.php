<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff;

use App\Domain\Spec\Model\Location;

/**
 * Unterdrückt Folgeänderungen (E-23): Eine Änderung entfällt, wenn eine andere Änderung einer
 * auslösenden Regel an einem echten Segment-Präfix ihrer Location liegt. Gemeldet wird nur die
 * oberste Ursache. Ursachen stehen in einer Menge, geprüft werden nur die Vorfahren jeder Location.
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
        $causes = [];

        foreach ($changes as $change) {
            if (in_array($change->code, self::CAUSES, true)) {
                $causes[implode("\0", Location::segments($change->location))] = true;
            }
        }

        return array_values(array_filter($changes, static function (Change $change) use ($causes): bool {
            $segments = Location::segments($change->location);
            array_pop($segments);
            $ancestor = '';

            foreach ($segments as $i => $segment) {
                $ancestor .= ($i === 0 ? '' : "\0").$segment;

                if (isset($causes[$ancestor])) {
                    return false;
                }
            }

            return true;
        }));
    }
}
