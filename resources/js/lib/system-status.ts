import { CircleCheck, CircleX, TriangleAlert } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { t } from '@/i18n';
import { severityMeta } from '@/lib/severity';

/** Funktion 10: Ampel des Systemstatus (Server-Werte aus SystemStatusService). */
export type StatusLevel = 'ok' | 'warning' | 'error';

export type SystemStatus = {
    status: StatusLevel;
    checked_at: string;
    queue_driver: string;
    worker: {
        status: StatusLevel;
        last_seen_at: string | null;
        age_seconds: number | null;
    };
    scheduler: {
        status: StatusLevel;
        last_seen_at: string | null;
        age_seconds: number | null;
    };
    pending: {
        status: StatusLevel;
        count: number;
        oldest_age_seconds: number | null;
    };
    failed: { status: StatusLevel; count: number | null };
};

/** Ampel immer als Icon + Text + Farbe, nie nur Farbe (UI-4); Farben wie Schweregrade. */
export const levelMeta: Record<
    StatusLevel,
    { icon: LucideIcon; className: string }
> = {
    ok: { icon: CircleCheck, className: severityMeta.compatible.className },
    warning: {
        icon: TriangleAlert,
        className: severityMeta.potential.className,
    },
    error: { icon: CircleX, className: severityMeta.breaking.className },
};

/** Kurze Dauer: „45 s“, „3 min“, „2 h“, „4 Tg.“ (abgerundet). */
export function formatDuration(seconds: number): string {
    const s = Math.max(0, Math.floor(seconds));

    if (s < 60) {
        return t('pages.status.duration.seconds', { count: s });
    }

    if (s < 3600) {
        return t('pages.status.duration.minutes', {
            count: Math.floor(s / 60),
        });
    }

    if (s < 86_400) {
        return t('pages.status.duration.hours', {
            count: Math.floor(s / 3600),
        });
    }

    return t('pages.status.duration.days', { count: Math.floor(s / 86_400) });
}

/** „vor 3 min“ bzw. „noch nie“. */
export function formatAge(seconds: number | null): string {
    return seconds === null
        ? t('pages.status.never')
        : t('pages.status.ago', { duration: formatDuration(seconds) });
}
