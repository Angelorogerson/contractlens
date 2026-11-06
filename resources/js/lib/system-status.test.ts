import { describe, expect, it } from 'vitest';
import { formatAge, formatDuration, levelMeta } from './system-status';

describe('formatDuration', () => {
    it('formats seconds, minutes, hours and days (rounded down)', () => {
        expect(formatDuration(0)).toBe('0 s');
        expect(formatDuration(59.9)).toBe('59 s');
        expect(formatDuration(60)).toBe('1 min');
        expect(formatDuration(3599)).toBe('59 min');
        expect(formatDuration(7200)).toBe('2 h');
        expect(formatDuration(3 * 86_400 + 5)).toBe('3 Tg.');
    });

    it('never shows negative values', () => {
        expect(formatDuration(-5)).toBe('0 s');
    });
});

describe('formatAge', () => {
    it('says "noch nie" without a heartbeat', () => {
        expect(formatAge(null)).toBe('noch nie');
        expect(formatAge(125)).toBe('vor 2 min');
    });
});

describe('levelMeta', () => {
    it('has an icon for every level (not only color)', () => {
        for (const level of ['ok', 'warning', 'error'] as const) {
            expect(levelMeta[level].icon).toBeDefined();
            expect(levelMeta[level].className).not.toBe('');
        }
    });
});
