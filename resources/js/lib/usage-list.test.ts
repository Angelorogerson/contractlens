import { describe, expect, it } from 'vitest';
import {
    countLines,
    mergeImported,
    minimize,
    xsrfToken,
} from '@/lib/usage-list';

describe('minimize', () => {
    it('drops duplicates and covered prefixes, keeps order', () => {
        expect(
            minimize([
                'GET /orders/{} › response.200.items[].price',
                'POST /orders',
                'GET /orders/{}',
                'POST /orders',
            ]),
        ).toEqual(['POST /orders', 'GET /orders/{}']);
    });

    it('compares segments, not strings', () => {
        expect(
            minimize([
                'GET /a › response.200.items',
                'GET /a › response.200.itemsCount',
            ]),
        ).toHaveLength(2);
    });
});

describe('mergeImported', () => {
    const current = ['GET /orders', 'POST /orders › request.sku'];

    it('adds to the current selection', () => {
        expect(
            mergeImported(current, ['POST /orders', 'GET /orders/{}'], 'add'),
        ).toEqual(['GET /orders', 'POST /orders', 'GET /orders/{}']);
    });

    it('replaces the current selection', () => {
        expect(mergeImported(current, ['GET /orders/{}'], 'replace')).toEqual([
            'GET /orders/{}',
        ]);
    });

    it('replace with nothing resolved empties the selection', () => {
        expect(mergeImported(current, [], 'replace')).toEqual([]);
    });
});

describe('countLines', () => {
    it('ignores empty lines and comments', () => {
        expect(countLines('GET /a\r\n\n  # x\n  POST /b  \r')).toBe(2);
        expect(countLines('')).toBe(0);
    });
});

describe('xsrfToken', () => {
    it('reads and decodes the Laravel cookie', () => {
        expect(xsrfToken('a=1; XSRF-TOKEN=abc%3D%3D; b=2')).toBe('abc==');
        expect(xsrfToken('a=1')).toBeNull();
    });
});
