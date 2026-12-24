import { afterEach, describe, expect, it, vi } from 'vitest';
import { t } from './index';

describe('t', () => {
    afterEach(() => vi.restoreAllMocks());

    it('returns the German text', () => {
        expect(t('severity.breaking')).toBe('Breaking');
        expect(t('verdict.block')).toBe('Blockieren');
    });

    it('replaces placeholders', () => {
        expect(t('verdict.banner.block', { breaking: 2, consumers: 1 })).toBe(
            'Blockieren – 2 Breaking Changes betreffen 1 Consumer',
        );
    });

    it('uses the singular for exactly one', () => {
        expect(t('verdict.banner.block', { breaking: 1, consumers: 1 })).toBe(
            'Blockieren – 1 Breaking Change betrifft 1 Consumer',
        );
        expect(t('verdict.banner.review', { breaking: 1, potential: 1 })).toBe(
            'Prüfen – 1 Breaking Change ohne registrierten Betroffenen, 1 potenzielle Änderung',
        );
        expect(t('verdict.banner.review', { breaking: 0, potential: 3 })).toBe(
            'Prüfen – 0 Breaking Changes ohne registrierten Betroffenen, 3 potenzielle Änderungen',
        );
    });

    it('returns the key and warns for a missing key', () => {
        const warn = vi.spyOn(console, 'warn').mockImplementation(() => {});

        expect(t('does.not.exist')).toBe('does.not.exist');
        expect(warn).toHaveBeenCalledOnce();
    });

    it('does not resolve objects as texts', () => {
        vi.spyOn(console, 'warn').mockImplementation(() => {});

        expect(t('verdict.banner')).toBe('verdict.banner');
    });
});
