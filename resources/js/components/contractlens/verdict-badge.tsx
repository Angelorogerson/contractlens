import { t } from '@/i18n';
import { verdictMeta } from '@/lib/severity';
import { cn } from '@/lib/utils';
import type { Verdict } from '@/types/contractlens';

/** Urteil als Icon + Text + Farbe; ohne Urteil ein neutraler Hinweis. */
export function VerdictBadge({
    verdict,
    className,
}: {
    verdict: Verdict | null;
    className?: string;
}) {
    if (verdict === null) {
        return (
            <span
                className={cn(
                    'inline-flex items-center rounded-md border px-2 py-0.5 text-xs text-muted-foreground',
                    className,
                )}
            >
                {t('verdict.none')}
            </span>
        );
    }

    const meta = verdictMeta[verdict];
    const Icon = meta.icon;

    return (
        <span
            className={cn(
                'inline-flex shrink-0 items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-semibold whitespace-nowrap',
                meta.className,
                className,
            )}
        >
            <Icon className="size-3.5" aria-hidden="true" />
            {t(meta.labelKey)}
        </span>
    );
}
