import { de } from './de';
import type { Messages } from './de';
import { en } from './en';

export type TranslationParams = Record<string, string | number>;
export type Locale = 'de' | 'en';

const CATALOGS: Record<Locale, Messages> = { de, en };

/**
 * Der Server legt die Sprache fest (Middleware SetLocale) und schreibt sie in <html lang>. Ein Wechsel lädt
 * die Seite neu, deshalb bleibt sie für die ganze Laufzeit gleich – auch für Texte auf Modulebene.
 */
export const locale: Locale =
    typeof document !== 'undefined' && document.documentElement.lang === 'en'
        ? 'en'
        : 'de';

const intlLocale = locale === 'en' ? 'en-GB' : 'de-DE';

export function switchLocale(next: Locale): void {
    document.cookie = `locale=${next};path=/;max-age=31536000;SameSite=Lax${location.protocol === 'https:' ? ';Secure' : ''}`;

    // ?lang= hätte Vorrang vor dem Cookie
    const url = new URL(location.href);
    url.searchParams.delete('lang');
    location.replace(url);

    if (url.hash !== '') {
        location.reload();
    }
}

export const formatDate = (iso: string): string =>
    new Intl.DateTimeFormat(intlLocale, { dateStyle: 'medium' }).format(
        new Date(iso),
    );

export const formatDateTime = (iso: string): string =>
    new Intl.DateTimeFormat(intlLocale, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(iso));

export const formatTime = (iso: string): string =>
    new Intl.DateTimeFormat(intlLocale, { timeStyle: 'medium' }).format(
        new Date(iso),
    );

/**
 * Übersetzt einen Punkt-Schlüssel und ersetzt :name-Platzhalter. Ein fehlender Schlüssel
 * liefert den Schlüssel selbst; im Entwicklungsmodus zusätzlich eine Warnung.
 */
export function t(key: string, params?: TranslationParams): string {
    return translate(CATALOGS[locale], key, params);
}

export function translate(
    catalog: Messages,
    key: string,
    params?: TranslationParams,
): string {
    const value = key
        .split('.')
        .reduce<unknown>(
            (node, part) =>
                node !== null && typeof node === 'object'
                    ? (node as Record<string, unknown>)[part]
                    : undefined,
            catalog,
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
