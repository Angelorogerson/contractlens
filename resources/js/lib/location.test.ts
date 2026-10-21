import { describe, expect, it } from 'vitest';
import { isPrefix, opKey, segments, SEP } from './location';

describe('segments', () => {
    it.each([
        ['GET /orders/{}', ['GET /orders/{}']],
        [
            'GET /orders/{} › response.200.items[].price',
            ['GET /orders/{}', 'response', '200', 'items', '[]', 'price'],
        ],
        [
            'GET /orders/{} › response.200[]',
            ['GET /orders/{}', 'response', '200', '[]'],
        ],
        [
            'POST /orders › param.header.x-request-id',
            ['POST /orders', 'param', 'header', 'x-request-id'],
        ],
    ])('%s', (location, expected) => {
        expect(segments(location)).toEqual(expected);
    });

    it('rejects an empty string', () => {
        expect(() => segments('')).toThrow();
    });

    it('rejects a location without method and path', () => {
        expect(() => segments('response.200.items')).toThrow();
    });
});

describe('isPrefix', () => {
    const price = 'GET /orders/{} › response.200.items[].price';

    it('counts equal locations', () => {
        expect(isPrefix(price, price)).toBe(true);
    });

    it('accepts a true prefix', () => {
        expect(isPrefix('GET /orders/{}', price)).toBe(true);
        expect(isPrefix('GET /orders/{} › response.200.items', price)).toBe(
            true,
        );
    });

    it('respects segment boundaries', () => {
        expect(
            isPrefix(
                'GET /orders/{} › response.200.items',
                'GET /orders/{} › response.200.itemsCount',
            ),
        ).toBe(false);
    });

    it('rejects different op keys and reversed order', () => {
        expect(isPrefix('GET /orders', 'GET /orders/{} › response.200')).toBe(
            false,
        );
        expect(isPrefix(price, 'GET /orders/{} › response.200.items')).toBe(
            false,
        );
    });
});

describe('opKey', () => {
    it('returns the first segment', () => {
        expect(opKey(`GET /orders/{}${SEP}param.query.limit`)).toBe(
            'GET /orders/{}',
        );
    });
});
