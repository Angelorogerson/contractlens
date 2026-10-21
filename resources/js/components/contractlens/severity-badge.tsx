import { t } from '@/i18n';
import { severityMeta } from '@/lib/severity';
import { cn } from '@/lib/utils';
import type { Severity } from '@/types/contractlens';

/** Schweregrad immer als Icon + Text + Farbe (UI-4). */
export function SeverityBadge({
    severity,
    className,
}: {
    severity: Severity;
    className?: string;
}) {
    const meta = severityMeta[severity];
    const Icon = meta.icon;

    return (
        <span
            className={cn(
                'inline-flex shrink-0 items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-medium whitespace-nowrap',
                meta.className,
                className,
            )}
        >
            <Icon className="size-3.5" aria-hidden="true" />
            {t(meta.labelKey)}
        </span>
    );
}
