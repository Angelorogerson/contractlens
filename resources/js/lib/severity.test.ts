import {
    CircleCheck,
    CircleX,
    ShieldAlert,
    ShieldCheck,
    ShieldX,
    TriangleAlert,
} from 'lucide-react';
import { describe, expect, it } from 'vitest';
import { t } from '@/i18n';
import { SEVERITIES, severityMeta, verdictMeta } from './severity';

describe('severityMeta', () => {
    it.each([
        ['breaking', CircleX, 'Breaking'],
        ['potential', TriangleAlert, 'Potenziell breaking'],
        ['compatible', CircleCheck, 'Kompatibel'],
    ] as const)('%s has icon and text', (severity, icon, label) => {
        const meta = severityMeta[severity];

        expect(meta.icon).toBe(icon);
        expect(t(meta.labelKey)).toBe(label);
        expect(meta.className).toContain(`severity-${severity}`);
    });

    it('covers every severity in rank order', () => {
        expect(SEVERITIES).toEqual(['breaking', 'potential', 'compatible']);
    });
});

describe('verdictMeta', () => {
    it.each([
        ['block', ShieldX, 'Blockieren'],
        ['review', ShieldAlert, 'Prüfen'],
        ['pass', ShieldCheck, 'Freigeben'],
    ] as const)('%s has icon and text', (verdict, icon, label) => {
        expect(verdictMeta[verdict].icon).toBe(icon);
        expect(t(verdictMeta[verdict].labelKey)).toBe(label);
        expect(verdictMeta[verdict].className).not.toBe('');
    });
});
