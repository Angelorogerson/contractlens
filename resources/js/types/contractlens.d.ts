// Gemeinsame Typen der ContractLens-Seiten (10.4); Felder entsprechen den Server-Props.

export type Severity = 'breaking' | 'potential' | 'compatible';
export type Verdict = 'pass' | 'review' | 'block';
export type VersionStatus = 'pending' | 'parsed' | 'failed';
export type ComparisonStatus = 'pending' | 'running' | 'done' | 'failed';

export type ComparisonSummary = {
    id: number;
    status: ComparisonStatus;
    verdict: Verdict | null;
    breaking_count: number;
    potential_count: number;
};

export type ApiSummary = {
    name: string;
    slug: string;
    description: string | null;
    latestVersion: {
        label: string;
        status: VersionStatus;
        created_at: string | null;
    } | null;
    latestComparison: {
        id: number;
        verdict: Verdict | null;
        status: ComparisonStatus;
        breaking_count: number;
        /** F13: null bei Vergleichen, die vor der Spalte bewertet wurden */
        affected_consumer_count?: number | null;
    } | null;
};

export type VersionItem = {
    id: number;
    label: string;
    status: VersionStatus;
    openapi_version: string | null;
    operation_count: number;
    error_message: string | null;
    created_at: string | null;
    comparison: ComparisonSummary | null;
};

export type ConsumerItem = {
    id: number;
    name: string;
    contact_note: string | null;
    usage_count: number;
    // F9: Bestätigungsstand der Nutzung (nur Hinweis)
    usage_confirmation?: {
        confirmed_at: string | null;
        age_days: number | null;
        stale: boolean;
    };
};

export type JsonObject = { [key: string]: unknown };

export type ChangeItem = {
    id: number;
    code: string;
    rule: string;
    severity: Severity;
    location: string;
    display_location: string;
    before: JsonObject | null;
    after: JsonObject | null;
    accepted_at: string | null;
    accepted_reason: string | null;
    /** K16: Akzeptanz aus früherem Vergleich übernommen (Signatur-Akzeptanz der API) */
    accepted_carried?: boolean;
    /** K16: Ablauf der übernommenen Akzeptanz; null = ohne Ablauf */
    carried_expires_at?: string | null;
    affected_consumer_ids: number[];
};

export type TreeNode = {
    location: string;
    label: string;
    kind:
        | 'operation'
        | 'parameter'
        | 'request_body'
        | 'response'
        | 'field'
        | 'group';
    type: string | null;
    required: boolean | null;
    has_children: boolean;
    path: string[];
};

export type ComparisonDetail = {
    id: number;
    status: ComparisonStatus;
    verdict: Verdict | null;
    breaking_count: number;
    potential_count: number;
    error_message: string | null;
    base: { id: number; label: string };
    target: { id: number; label: string };
    created_at: string | null;
};

export type Banner = { breaking: number; consumers: number; potential: number };

/** KI-Migrationshinweis (Schema 9.5, O-05). */
export type MigrationNote = {
    content: {
        summary: string;
        steps: { change_id: number; action: string; example: string | null }[];
    };
    model: string;
    created_at: string | null;
};

export type Features = {
    accept: boolean;
    changelog: boolean;
    aiNotes: boolean;
};

/** K16: aktive Signatur-Akzeptanz einer API (Liste auf der API-Seite). */
export type CarriedAcceptanceItem = {
    id: number;
    code: string;
    display_location: string;
    reason: string;
    accepted_at: string | null;
    expires_at: string | null;
    carried_count: number;
};
