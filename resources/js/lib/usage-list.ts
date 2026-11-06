import { isPrefix } from '@/lib/location';

export type ImportMode = 'add' | 'replace';

export type ImportLine = { line: number; text: string };

export type ResolveResult = {
    version: { id: number; label: string };
    resolved: string[];
    unknown: ImportLine[];
    invalid: ImportLine[];
};

/** Verwirft doppelte und von einem anderen Präfix abgedeckte Einträge (Spiegel von ConsumerUsageService::minimize). */
export function minimize(prefixes: string[]): string[] {
    const unique = [...new Set(prefixes)];

    return unique.filter(
        (candidate) =>
            !unique.some(
                (other) => other !== candidate && isPrefix(other, candidate),
            ),
    );
}

/**
 * F8: Aufgelöste Liste in die Formularauswahl übernehmen. „add“ ergänzt die bisherige Auswahl,
 * „replace“ ersetzt sie. Gespeichert wird erst mit „Speichern“.
 */
export function mergeImported(
    current: string[],
    resolved: string[],
    mode: ImportMode,
): string[] {
    return minimize(mode === 'replace' ? resolved : [...current, ...resolved]);
}

/** Zahl der belegten Zeilen wie auf dem Server: leere Zeilen und #-Kommentare zählen nicht. */
export function countLines(text: string): number {
    return text.split(/\r\n|\r|\n/).filter((line) => {
        const trimmed = line.trim();

        return trimmed !== '' && !trimmed.startsWith('#');
    }).length;
}

/** XSRF-Cookie von Laravel für fetch-POSTs (Inertia-Formulare setzen den Header selbst). */
export function xsrfToken(cookie: string): string | null {
    const match = cookie
        .split(';')
        .map((part) => part.trim())
        .find((part) => part.startsWith('XSRF-TOKEN='));

    return match ? decodeURIComponent(match.slice('XSRF-TOKEN='.length)) : null;
}
