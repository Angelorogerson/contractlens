import { describe, expect, it } from 'vitest';
import type { Severity } from '@/types/contractlens';
import { consumerBrief } from './consumer-brief';

const change = (
    code: string,
    severity: Severity,
    location: string,
    ids: number[],
    accepted = false,
) => ({
    code,
    severity,
    display_location: location,
    accepted_at: accepted ? '2026-11-06T10:00:00Z' : null,
    affected_consumer_ids: ids,
});

const base = {
    apiName: 'Order Service',
    base: 'v1',
    target: 'v2',
    consumer: { id: 2, name: 'Mobile-App' },
};

describe('consumerBrief', () => {
    it('lists only open changes affecting the consumer, breaking first', () => {
        const text = consumerBrief({
            ...base,
            changes: [
                change(
                    'R11',
                    'potential',
                    'GET /orders › response.200[].status',
                    [2],
                ),
                change(
                    'R08',
                    'breaking',
                    'GET /orders/{id} › response.200.items[].price',
                    [2],
                ),
                change(
                    'R03',
                    'breaking',
                    'GET /orders/{id} › param.header.x-tenant',
                    [1],
                ),
                change(
                    'R07',
                    'breaking',
                    'GET /orders/{id} › response.200.note',
                    [2],
                    true,
                ),
            ],
        });

        expect(text).toContain('Mobile-App');
        expect(text).toContain('Order Service');
        expect(text.indexOf('R08')).toBeLessThan(text.indexOf('R11'));
        expect(text).not.toContain('R03');
        expect(text).not.toContain('R07');
        expect(text).toContain(
            '`GET /orders/{id} › response.200.items[].price`',
        );
    });

    it('says so when nothing affects the consumer', () => {
        const text = consumerBrief({ ...base, changes: [] });

        expect(text).toContain('Keine offenen Änderungen');
    });

    it('cannot break out of the inline code span', () => {
        const text = consumerBrief({
            ...base,
            changes: [
                change('R07', 'breaking', 'GET /x › response.200.a`b', [2]),
            ],
        });

        expect(text).toContain("`GET /x › response.200.a'b`");
    });
});
