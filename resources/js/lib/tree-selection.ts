import { isPrefix } from '@/lib/location';

export type CheckState = 'checked' | 'mixed' | 'unchecked';

/** Ein gewählter Vorfahre deckt den Knoten ab; er ist dann angehakt und gesperrt (E-40). */
export function isLockedByAncestor(
    selected: string[],
    location: string,
): boolean {
    return selected.some((p) => p !== location && isPrefix(p, location));
}

/**
 * checked: ein Präfix ist Präfix des Knotens (gleich zählt mit);
 * mixed: der Knoten ist echtes Präfix eines Präfixes (10.4.7).
 */
export function stateOf(selected: string[], location: string): CheckState {
    if (selected.some((p) => isPrefix(p, location))) {
        return 'checked';
    }

    if (selected.some((p) => p !== location && isPrefix(location, p))) {
        return 'mixed';
    }

    return 'unchecked';
}

/** Anhaken fügt hinzu und entfernt überdeckte Präfixe; Abhaken entfernt. Gesperrte Knoten bleiben unverändert. */
export function toggle(selected: string[], location: string): string[] {
    if (selected.includes(location)) {
        return selected.filter((p) => p !== location);
    }

    if (isLockedByAncestor(selected, location)) {
        return selected;
    }

    return [...selected.filter((p) => !isPrefix(location, p)), location];
}
