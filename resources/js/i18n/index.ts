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
    const replaced = Object.keys(params)
        .sort((a, b) => b.length - a.length)
        .reduce(
            (text, name) => text.split(`:${name}`).join(String(params[name])),
            value,
        );

    return plural(replaced, params);
}

/**
 * Einzahl oder Mehrzahl nach einem Parameter: „{breaking|Breaking Change betrifft|Breaking Changes
 * betreffen}“ wählt bei breaking = 1 den ersten Text, sonst den zweiten.
 */
function plural(text: string, params: TranslationParams): string {
    return text.replace(
        /\{(\w+)\|([^|}]*)\|([^}]*)\}/g,
        (match, name: string, one: string, other: string) =>
            name in params ? (Number(params[name]) === 1 ? one : other) : match,
    );
}
