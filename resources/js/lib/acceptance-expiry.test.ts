import { describe, expect, it } from 'vitest';
import {
    carriedHint,
    DEFAULT_EXPIRY,
    EXPIRY_OPTIONS,
    expiryLabel,
    expiryText,
} from './acceptance-expiry';

describe('acceptance expiry', () => {
    it('offers 30, 90 and never with 90 as default (like the server)', () => {
        expect(EXPIRY_OPTIONS).toEqual(['30', '90', 'never']);
        expect(DEFAULT_EXPIRY).toBe('90');
    });

    it('has a German label for every option', () => {
        expect(EXPIRY_OPTIONS.map(expiryLabel)).toEqual([
            '30 Tage',
            '90 Tage',
            'ohne Ablauf',
        ]);
    });

    it('describes validity with and without expiry', () => {
        expect(expiryText(null)).toBe('ohne Ablauf');
        // Datumsformat hängt von den ICU-Daten der Laufzeit ab (3. Feb. 2027 oder 03.02.2027)
        expect(expiryText('2027-02-03T12:00:00+00:00')).toMatch(
            /^bis (3\. Feb\. 2027|03\.02\.2027)$/,
        );
    });

    it('marks carried acceptances as taken over from an earlier comparison', () => {
        expect(carriedHint(null)).toBe(
            'Übernommen aus früherem Vergleich, ohne Ablauf',
        );
        expect(carriedHint('2027-02-03T12:00:00+00:00')).toMatch(
            /^Übernommen aus früherem Vergleich, gültig bis .*2027$/,
        );
    });
});
