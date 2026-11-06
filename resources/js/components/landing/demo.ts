import type { Severity } from '@/types/contractlens';

/**
 * Die echte Demo „Order Service“ v1 → v2 (database/seeders/demo, Fixture `_engine/demo_order_service`).
 * Die Landingpage zeigt genau diese Ergebnisse – nichts davon ist erfunden.
 */
export type DemoChange = {
    code: string;
    severity: Severity;
    location: string;
    affects: ('web' | 'mobile')[];
};

export const demoConsumers = [
    { key: 'web', name: 'Web-Shop' },
    { key: 'mobile', name: 'Mobile-App' },
] as const;

export const demoChanges: DemoChange[] = [
    {
        code: 'R03',
        severity: 'breaking',
        location: 'GET /orders/{id} › param.header.x-tenant',
        affects: ['mobile'],
    },
    {
        code: 'R08',
        severity: 'breaking',
        location: 'GET /orders/{id} › response.200.items[].price',
        affects: ['mobile'],
    },
    {
        code: 'R07',
        severity: 'breaking',
        location: 'GET /orders/{id} › response.200.note',
        affects: [],
    },
    {
        code: 'R11',
        severity: 'potential',
        location: 'GET /orders › response.200[].status',
        affects: ['web'],
    },
    {
        code: 'R12',
        severity: 'potential',
        location: 'GET /orders/{id} › response.404',
        affects: [],
    },
    {
        code: 'R05',
        severity: 'compatible',
        location: 'GET /orders › param.query.limit',
        affects: ['web'],
    },
];

/** Urteil der Demo: 2 Breaking Changes treffen 1 Consumer (Mobile-App). */
export const demoBanner = { breaking: 2, consumers: 1, potential: 2 };
