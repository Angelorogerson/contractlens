import { describe, expect, it } from 'vitest';
import type { Severity } from '@/types/contractlens';
import {
    filterChanges,
    filterToQuery,
    isFiltered,
    parseFilter,
} from './change-filter';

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
            query: '',
            rule: null,
        });
    });

    it('ignores unknown values', () => {
        expect(parseFilter('?severity=foo&consumer=abc')).toEqual({
            severities: [],
            consumerId: null,
            query: '',
            rule: null,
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

describe('search and rule filter', () => {
    const located = [
        {
            id: 1,
            severity: 'breaking' as Severity,
            affected_consumer_ids: [],
            code: 'R07',
            display_location: 'GET /orders/{id} › response.200.items[].price',
        },
        {
            id: 2,
            severity: 'breaking' as Severity,
            affected_consumer_ids: [],
            code: 'R03',
            display_location: 'GET /orders/{id} › param.header.x-tenant',
        },
        {
            id: 3,
            severity: 'potential' as Severity,
            affected_consumer_ids: [],
            code: 'R11',
            display_location: 'GET /orders › response.200[].status',
        },
    ];
    const all = {
        severities: ['breaking', 'potential', 'compatible'] as Severity[],
        consumerId: null,
    };

    it('matches the location case-insensitively', () => {
        expect(ids(filterChanges(located, { ...all, query: 'PRICE' }))).toEqual(
            [1],
        );
        expect(
            ids(filterChanges(located, { ...all, query: '  /orders/{id} ' })),
        ).toEqual([1, 2]);
    });

    it('filters by rule code and combines with search', () => {
        expect(ids(filterChanges(located, { ...all, rule: 'R11' }))).toEqual([
            3,
        ]);
        expect(
            ids(
                filterChanges(located, { ...all, rule: 'R03', query: 'price' }),
            ),
        ).toEqual([]);
    });

    it('reads and writes rule and query in the URL, rejecting unknown rules', () => {
        expect(parseFilter('?rule=R07&q=price')).toMatchObject({
            rule: 'R07',
            query: 'price',
        });
        expect(parseFilter('?rule=R18').rule).toBe('R18');
        expect(parseFilter('?rule=R19').rule).toBeNull();
        expect(parseFilter('?rule=r07').rule).toBeNull();
        expect(
            filterToQuery({ ...all, rule: 'R07', query: ' price ' }),
        ).toEqual({ rule: 'R07', q: 'price' });
        expect(isFiltered({ ...all, query: '   ' })).toBe(false);
        expect(isFiltered({ ...all, rule: 'R01' })).toBe(true);
    });
});
