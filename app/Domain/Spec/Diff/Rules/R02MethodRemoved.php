<?php

declare(strict_types=1);

namespace App\Domain\Spec\Diff\Rules;

use App\Domain\Spec\Diff\Rule;
use App\Domain\Spec\Diff\RuleHelpers;
use App\Domain\Spec\Diff\Severity;
use App\Domain\Spec\Model\Fingerprints;

/**
 * R02: Methode entfernt, der Pfad hat in der neuen Version noch andere Operationen (E-25). breaking.
 */
final class R02MethodRemoved implements Rule
{
    public function id(): string
    {
        return 'method_removed';
    }

    public function code(): string
    {
        return 'R02';
    }

    public function apply(Fingerprints $old, Fingerprints $new): array
    {
        $changes = [];

        foreach ($old->operations() as $opKey) {
            if ($new->has($opKey) || RuleHelpers::opKeysOfPath($new, RuleHelpers::pathOf($opKey)) === []) {
                continue;
            }

            $display = (string) $old->get($opKey)?->display;
            $changes[] = RuleHelpers::change($this, Severity::Breaking, $opKey, $old, $new, [
                'method' => RuleHelpers::methodOf($opKey),
                'path' => RuleHelpers::pathOf($display),
            ], null);
        }

        return $changes;
    }
}
