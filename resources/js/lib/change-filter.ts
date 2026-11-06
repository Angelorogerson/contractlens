import { SEVERITIES } from '@/lib/severity';
import type { Severity } from '@/types/contractlens';

export type ChangeFilter = {
    severities: Severity[];
    consumerId: number | null;
    /** Teilstring im Ort (Groß-/Kleinschreibung egal), leer = alle */
    query?: string;
    /** Regelcode R01–R18, null = alle */
    rule?: string | null;
};

type Filterable = {
    severity: Severity;
    affected_consumer_ids: number[];
    code?: string;
    display_location?: string;
};

const RULE_CODE = /^R(0[1-9]|1[0-8])$/;

/**
 * Sichtbar ist eine Änderung, wenn ihr Schweregrad gewählt ist, (alle Consumer oder der
 * gewählte Consumer betroffen ist) (10.4.6) und Regel und Suchtext passen.
 */
export function filterChanges<T extends Filterable>(
    changes: T[],
    filter: ChangeFilter,
): T[] {
    const query = (filter.query ?? '').trim().toLowerCase();

    return changes.filter(
        (change) =>
            filter.severities.includes(change.severity) &&
            (filter.consumerId === null ||
                change.affected_consumer_ids.includes(filter.consumerId)) &&
            (!filter.rule || change.code === filter.rule) &&
            (query === '' ||
                (change.display_location ?? '').toLowerCase().includes(query)),
    );
}

/** Ist irgendein Filter gesetzt, der Änderungen ausblenden kann? */
export function isFiltered(filter: ChangeFilter): boolean {
    return Object.keys(filterToQuery(filter)).length > 0;
}

/** Filter aus der URL (?severity=breaking,potential&consumer=2&rule=R07&q=price); Standard: alle. */
export function parseFilter(search: string): ChangeFilter {
    const params = new URLSearchParams(search);
    const raw = params.get('severity');
    const severities =
        raw === null
            ? [...SEVERITIES]
            : SEVERITIES.filter((s) => raw.split(',').includes(s));
    const consumer = Number(params.get('consumer'));

    const rule = params.get('rule');

    return {
        severities,
        consumerId:
            Number.isInteger(consumer) && consumer > 0 ? consumer : null,
        query: (params.get('q') ?? '').slice(0, 200),
        rule: rule !== null && RULE_CODE.test(rule) ? rule : null,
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

    if (filter.rule) {
        query.rule = filter.rule;
    }

    if (filter.query && filter.query.trim() !== '') {
        query.q = filter.query.trim();
    }

    return query;
}
