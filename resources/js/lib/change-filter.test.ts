import { describe, expect, it } from 'vitest';
import type { Severity } from '@/types/contractlens';
import { filterChanges, filterToQuery, parseFilter } from './change-filter';

const changes: {
    id: number;
    severity: Severity;
    affected_consumer_ids: number[];
}[] = [
    { id: 1, severity: 'breaking', affected_consumer_ids: [2] },
    { id: 2, severity: 'breaking', affected_consumer_ids: [] },
    { id: 3, severity: 'breaking', affected_consumer_ids: [2] },
    { id: 4, severity: 'potential', affected_consumer_ids: [1] },
    { id: 5, severity: 'potential', affected_consumer_ids: [] },
    { id: 6, severity: 'compatible', affected_consumer_ids: [1] },
];

const ids = (list: { id: number }[]) => list.map((c) => c.id);

describe('filterChanges', () => {
    it('shows everything by default', () => {
        expect(ids(filterChanges(changes, parseFilter('')))).toEqual([
            1, 2, 3, 4, 5, 6,
        ]);
    });

    it('filters by severity', () => {
        expect(
            ids(
                filterChanges(changes, {
                    severities: ['compatible'],
                    consumerId: null,
                }),
            ),
        ).toEqual([6]);
    });

    it('filters by consumer', () => {
        expect(
            ids(
                filterChanges(changes, {
                    severities: ['breaking', 'potential', 'compatible'],
                    consumerId: 2,
                }),
            ),
        ).toEqual([1, 3]);
    });

    it('combines severity and consumer', () => {
        expect(
            ids(
                filterChanges(changes, {
                    severities: ['breaking', 'compatible'],
                    consumerId: 1,
                }),
            ),
        ).toEqual([6]);
    });
});

describe('URL state', () => {
    it('parses severity and consumer', () => {
        expect(parseFilter('?severity=breaking,potential&consumer=2')).toEqual({
            severities: ['breaking', 'potential'],
            consumerId: 2,
        });
    });

    it('ignores unknown values', () => {
        expect(parseFilter('?severity=foo&consumer=abc')).toEqual({
            severities: [],
            consumerId: null,
        });
    });

    it('round-trips without defaults', () => {
        expect(
            filterToQuery({
                severities: ['breaking', 'potential', 'compatible'],
                consumerId: null,
            }),
        ).toEqual({});
        expect(
            filterToQuery({
                severities: ['potential', 'breaking'],
                consumerId: 3,
            }),
        ).toEqual({ severity: 'breaking,potential', consumer: '3' });
    });
});
