import { de } from './de';

export type TranslationParams = Record<string, string | number>;

/**
 * Übersetzt einen Punkt-Schlüssel und ersetzt :name-Platzhalter. Ein fehlender Schlüssel
 * liefert den Schlüssel selbst; im Entwicklungsmodus zusätzlich eine Warnung.
 */
export function t(key: string, params?: TranslationParams): string {
    const value = key
        .split('.')
        .reduce<unknown>(
            (node, part) =>
                node !== null && typeof node === 'object'
                    ? (node as Record<string, unknown>)[part]
                    : undefined,
            de,
        );

    if (typeof value !== 'string') {
        if (import.meta.env?.DEV) {
            console.warn(`[i18n] fehlender Schlüssel: ${key}`);
        }

        return key;
    }

    if (!params) {
        return value;
    }

    // längere Namen zuerst, damit :breaking nicht von :b getroffen wird
    return Object.keys(params)
        .sort((a, b) => b.length - a.length)
        .reduce(
            (text, name) => text.split(`:${name}`).join(String(params[name])),
            value,
        );
}
