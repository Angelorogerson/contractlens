import { describe, expect, it } from 'vitest';
import type { TreeNode } from '@/types/contractlens';
import {
    appendPage,
    initialRootLevel,
    levelFromResponse,
    setSizeOf,
} from './tree-paging';

const node = (i: number): TreeNode => ({
    location: `GET /r${i}`,
    label: `GET /r${i}`,
    kind: 'operation',
    type: null,
    required: null,
    has_children: true,
    path: [],
});
const nodes = (from: number, count: number) =>
    Array.from({ length: count }, (_, i) => node(from + i));

describe('initialRootLevel', () => {
    it('treats a partial first page as complete', () => {
        const level = initialRootLevel(nodes(0, 3), undefined, 200);
        expect(level).toEqual({ nodes: nodes(0, 3), next: null, total: 3 });
        expect(setSizeOf(level)).toBe(3);
    });

    it('assumes more roots when the first page is full', () => {
        const level = initialRootLevel(nodes(0, 2), undefined, 2);
        expect(level.next).toBe(2);
        expect(level.total).toBeNull();
        expect(setSizeOf(level)).toBe(-1);
    });

    it('follows an explicit hint', () => {
        expect(initialRootLevel(nodes(0, 2), false, 2).next).toBeNull();
        expect(initialRootLevel(nodes(0, 1), true, 2).next).toBe(1);
    });

    it('handles an empty tree', () => {
        expect(initialRootLevel([])).toEqual({
            nodes: [],
            next: null,
            total: 0,
        });
    });
});

describe('appendPage', () => {
    it('appends the next page and keeps the server offset', () => {
        const first = levelFromResponse({
            nodes: nodes(0, 2),
            next: 2,
            has_more: true,
            total: 5,
        });
        expect(setSizeOf(first)).toBe(5);

        const second = appendPage(first, {
            nodes: nodes(2, 2),
            next: 4,
            has_more: true,
            total: 5,
        });
        expect(second.nodes.map((n) => n.location)).toEqual(
            nodes(0, 4).map((n) => n.location),
        );
        expect(second.next).toBe(4);

        const last = appendPage(second, {
            nodes: nodes(4, 1),
            next: null,
            has_more: false,
            total: 5,
        });
        expect(last.next).toBeNull();
        expect(last.nodes).toHaveLength(5);
    });

    it('skips duplicates from a repeated request', () => {
        const level = levelFromResponse({ nodes: nodes(0, 2) });
        expect(appendPage(level, { nodes: nodes(1, 2) }).nodes).toHaveLength(3);
    });

    it('treats a response without paging fields as complete (old server)', () => {
        const level = levelFromResponse({ nodes: nodes(0, 3) });
        expect(level).toEqual({ nodes: nodes(0, 3), next: null, total: 3 });
    });

    it('ends when a guessed extra page turns out empty', () => {
        const guessed = initialRootLevel(nodes(0, 2), undefined, 2);
        const after = appendPage(guessed, {
            nodes: [],
            next: null,
            has_more: false,
            total: 2,
        });
        expect(after.next).toBeNull();
        expect(setSizeOf(after)).toBe(2);
    });
});
