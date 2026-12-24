import { execFileSync } from 'node:child_process';
import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';
import { errorKey } from '@/lib/request-errors';
import { de } from './de';
import { en } from './en';
import { translate } from './index';

function flatten(node: object, prefix = ''): Map<string, string> {
    const out = new Map<string, string>();

    for (const [key, value] of Object.entries(node)) {
        if (typeof value === 'string') {
            out.set(prefix + key, value);
        } else {
            flatten(value as object, `${prefix}${key}.`).forEach((v, k) =>
                out.set(k, v),
            );
        }
    }

    return out;
}

const german = flatten(de);
const english = flatten(en);

const placeholders = (text: string) =>
    [
        ...new Set(
            [...text.matchAll(/(?<![\w])(?::([a-z]+)|\{(\w+)\|)/g)].map(
                (m) => m[1] ?? m[2],
            ),
        ),
    ].sort();

/** Alle eigenen Quelldateien der Oberfläche (ohne Tests und generierte Dateien). */
function sources(dir: string): string[] {
    return readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
        const path = join(dir, entry.name);

        if (entry.isDirectory()) {
            return ['actions', 'routes', 'wayfinder', 'i18n'].includes(
                entry.name,
            )
                ? []
                : sources(path);
        }

        return /\.tsx?$/.test(entry.name) && !entry.name.includes('.test.')
            ? [path]
            : [];
    });
}

const files = sources('resources/js').map((path) => ({
    path,
    // Kommentare sind deutsch und zählen nicht
    code: readFileSync(path, 'utf8')
        .replace(/\/\*[\s\S]*?\*\//g, '')
        .replace(/(^|\s)\/\/.*$/gm, ''),
}));

describe('Textkataloge', () => {
    it('haben in beiden Sprachen dieselben Schlüssel und Platzhalter', () => {
        expect([...english.keys()].sort()).toEqual([...german.keys()].sort());

        for (const [key, text] of german) {
            expect(placeholders(english.get(key) ?? ''), key).toEqual(
                placeholders(text),
            );
        }
    });

    it('sind im Englischen frei von deutschen Umlauten und Anführungszeichen', () => {
        expect([...english].filter(([, v]) => /[äöüßÄÖÜ„]/.test(v))).toEqual(
            [],
        );
    });

    it('enthalten jeden fest geschriebenen Schlüssel aus dem Code', () => {
        const missing = files.flatMap(({ path, code }) =>
            [...code.matchAll(/\bt\(\s*'([a-zA-Z0-9_.]+)'/g)]
                .map((m) => m[1])
                .filter((key) => !german.has(key))
                .map((key) => `${path}: ${key}`),
        );

        expect(missing).toEqual([]);
    });

    it('lassen keinen deutschen Text und kein festes Datumsformat im Code', () => {
        const found = files.flatMap(({ path, code }) =>
            code
                .split('\n')
                .filter((line) => /[äöüßÄÖÜ„]|de-DE/.test(line))
                .map((line) => `${path}: ${line.trim()}`),
        );

        expect(found).toEqual([]);
    });

    it('stimmen bei Regeltexten und Urteilen mit dem Changelog des Servers überein', () => {
        for (const [language, catalog] of Object.entries({ de, en })) {
            const server = JSON.parse(
                execFileSync('php', [
                    '-r',
                    `echo json_encode(require 'lang/${language}/changelog.php');`,
                ]).toString(),
            ) as { rules: unknown; banner: unknown };

            expect(server.rules).toEqual(catalog.rules);
            expect(server.banner).toEqual(catalog.verdict.banner);
        }
    });

    it('bilden englische Einzahl und Mehrzahl', () => {
        expect(
            translate(en, 'verdict.banner.block', {
                breaking: 1,
                consumers: 1,
            }),
        ).toBe('Block – 1 breaking change affects 1 consumer');
        expect(
            translate(en, 'verdict.banner.block', {
                breaking: 2,
                consumers: 3,
            }),
        ).toBe('Block – 2 breaking changes affect 3 consumers');
    });

    it('haben für jeden Fehlerstatus einen Text', () => {
        for (const status of [403, 404, 419, 429, 500, 502, 503]) {
            expect(german.has(`errors.${errorKey(status)}`)).toBe(true);
        }
    });
});
