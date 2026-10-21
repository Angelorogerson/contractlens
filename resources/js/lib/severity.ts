import {
    CircleCheck,
    CircleX,
    ShieldAlert,
    ShieldCheck,
    ShieldX,
    TriangleAlert,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { Severity, Verdict } from '@/types/contractlens';

export type Meta = { icon: LucideIcon; labelKey: string; className: string };

/** Schweregrad und Urteil immer als Icon + Text + Farbe, nie nur Farbe (UI-4). */
export const SEVERITIES: Severity[] = ['breaking', 'potential', 'compatible'];

export const severityMeta: Record<Severity, Meta> = {
    breaking: {
        icon: CircleX,
        labelKey: 'severity.breaking',
        className:
            'bg-severity-breaking-bg text-severity-breaking border-severity-breaking/40',
    },
    potential: {
        icon: TriangleAlert,
        labelKey: 'severity.potential',
        className:
            'bg-severity-potential-bg text-severity-potential border-severity-potential/40',
    },
    compatible: {
        icon: CircleCheck,
        labelKey: 'severity.compatible',
        className:
            'bg-severity-compatible-bg text-severity-compatible border-severity-compatible/40',
    },
};

export const verdictMeta: Record<Verdict, Meta> = {
    block: {
        icon: ShieldX,
        labelKey: 'verdict.block',
        className: severityMeta.breaking.className,
    },
    review: {
        icon: ShieldAlert,
        labelKey: 'verdict.review',
        className: severityMeta.potential.className,
    },
    pass: {
        icon: ShieldCheck,
        labelKey: 'verdict.pass',
        className: severityMeta.compatible.className,
    },
};
