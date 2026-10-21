import { SEVERITIES } from '@/lib/severity';
import type { Severity } from '@/types/contractlens';

export type ChangeFilter = {
    severities: Severity[];
    consumerId: number | null;
};

type Filterable = { severity: Severity; affected_consumer_ids: number[] };

/**
 * Sichtbar ist eine Änderung, wenn ihr Schweregrad gewählt ist und (alle Consumer
 * oder der gewählte Consumer betroffen ist) (10.4.6).
 */
export function filterChanges<T extends Filterable>(
    changes: T[],
    filter: ChangeFilter,
): T[] {
    return changes.filter(
        (change) =>
            filter.severities.includes(change.severity) &&
            (filter.consumerId === null ||
                change.affected_consumer_ids.includes(filter.consumerId)),
    );
}

/** Filter aus der URL (?severity=breaking,potential&consumer=2); Standard: alle. */
export function parseFilter(search: string): ChangeFilter {
    const params = new URLSearchParams(search);
    const raw = params.get('severity');
    const severities =
        raw === null
            ? [...SEVERITIES]
            : SEVERITIES.filter((s) => raw.split(',').includes(s));
    const consumer = Number(params.get('consumer'));

    return {
        severities,
        consumerId:
            Number.isInteger(consumer) && consumer > 0 ? consumer : null,
    };
}

/** Query-Parameter für teilbare Links; Standardwerte entfallen. */
export function filterToQuery(filter: ChangeFilter): Record<string, string> {
    const query: Record<string, string> = {};
    const all = SEVERITIES.every((s) => filter.severities.includes(s));

    if (!all) {
        query.severity = SEVERITIES.filter((s) =>
            filter.severities.includes(s),
        ).join(',');
    }

    if (filter.consumerId !== null) {
        query.consumer = String(filter.consumerId);
    }

    return query;
}
