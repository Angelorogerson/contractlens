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
