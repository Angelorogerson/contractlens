import type { Severity } from '@/types/contractlens';

/** Mögliche Schweregrade je Regel wie in README und Engine (R05/R08/R12/R13 hängen vom Einzelfall ab). */
export const RULE_SEVERITIES: Record<string, Severity[]> = {
    R01: ['breaking'],
    R02: ['breaking'],
    R03: ['breaking'],
    R04: ['breaking'],
    R05: ['breaking', 'compatible'],
    R06: ['breaking'],
    R07: ['breaking'],
    R08: ['breaking', 'compatible'],
    R09: ['breaking'],
    R10: ['breaking'],
    R11: ['potential'],
    R12: ['breaking', 'potential'],
    R13: ['breaking', 'potential'],
    R14: ['potential'],
    R15: ['breaking'],
    R16: ['breaking'],
    R17: ['compatible'],
    R18: ['potential'],
};

export const RULE_CODES = Object.keys(RULE_SEVERITIES);
