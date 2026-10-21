import { describe, expect, it } from 'vitest';
import { isLockedByAncestor, stateOf, toggle } from './tree-selection';

const op = 'GET /orders/{}';
const responses = `${op} › response`;
const price = `${op} › response.200.items[].price`;
const sku = `${op} › response.200.items[].sku`;

describe('toggle', () => {
    it('adds an unselected node', () => {
        expect(toggle([], price)).toEqual([price]);
    });

    it('removes a selected node', () => {
        expect(toggle([price, sku], price)).toEqual([sku]);
    });

    it('checking a parent removes covered child prefixes', () => {
        expect(toggle([price, sku, 'POST /orders'], op)).toEqual([
            'POST /orders',
            op,
        ]);
    });

    it('does not change a node locked by an ancestor', () => {
        expect(toggle([responses], price)).toEqual([responses]);
    });
});

describe('stateOf', () => {
    it('is checked for the node and its descendants', () => {
        expect(stateOf([responses], responses)).toBe('checked');
        expect(stateOf([responses], price)).toBe('checked');
    });

    it('is mixed for ancestors of a selection', () => {
        expect(stateOf([price], op)).toBe('mixed');
        expect(stateOf([price], `${op} › response.200.items`)).toBe('mixed');
    });

    it('is unchecked otherwise', () => {
        expect(stateOf([price], sku)).toBe('unchecked');
        expect(stateOf([], op)).toBe('unchecked');
    });
});

describe('isLockedByAncestor', () => {
    it('locks descendants but not the selected node itself', () => {
        expect(isLockedByAncestor([responses], price)).toBe(true);
        expect(isLockedByAncestor([responses], responses)).toBe(false);
        expect(isLockedByAncestor([price], op)).toBe(false);
    });
});
