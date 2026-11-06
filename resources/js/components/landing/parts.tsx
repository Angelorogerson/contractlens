import { Check, Minus } from 'lucide-react';
import type { CSSProperties, ReactNode } from 'react';
import { SeverityBadge } from '@/components/contractlens/severity-badge';
import { useInView } from '@/hooks/use-in-view';
import { t } from '@/i18n';
import { severityMeta, verdictMeta } from '@/lib/severity';
import { cn } from '@/lib/utils';
import type { Severity, Verdict } from '@/types/contractlens';
import type { DemoChange } from './demo';

/**
 * Einmalige Einblendung beim Laden (Hero). Startzustand nur unter `motion-safe:` –
 * bei Reduced Motion ist alles sofort sichtbar.
 */
export function Enter({
    delay,
    children,
    className,
    as: Tag = 'div',
}: {
    delay: number;
    children: ReactNode;
    className?: string;
    as?: 'div' | 'li' | 'span';
}) {
    return (
        <Tag
            className={cn(
                'motion-safe:animate-in motion-safe:fill-mode-both motion-safe:fade-in motion-safe:slide-in-from-bottom-1',
                className,
            )}
            style={
                {
                    '--tw-animation-delay': `${delay}ms`,
                    '--tw-animation-duration': '420ms',
                    '--tw-ease': 'cubic-bezier(0.16, 1, 0.3, 1)',
                } as CSSProperties
            }
        >
            {children}
        </Tag>
    );
}

/** Ruhige Einblendung beim Scrollen, einmalig. */
export function Reveal({
    children,
    className,
}: {
    children: ReactNode;
    className?: string;
}) {
    const { ref, inView } = useInView<HTMLDivElement>();

    return (
        <div
            ref={ref}
            data-inview={inView}
            className={cn(
                'data-[inview=true]:translate-y-0 data-[inview=true]:opacity-100 motion-safe:translate-y-3 motion-safe:opacity-0 motion-safe:transition motion-safe:duration-500 motion-safe:ease-out',
                className,
            )}
        >
            {children}
        </div>
    );
}

/** Rahmen eines Produkt-Ausschnitts: Titelleiste wie ein App-Fenster, Inhalt aus echten Komponenten. */
export function MockupWindow({
    title,
    children,
    className,
}: {
    title: string;
    children: ReactNode;
    className?: string;
}) {
    return (
        <figure
            className={cn(
                'overflow-hidden rounded-xl border bg-card text-card-foreground shadow-[0_1px_2px_rgb(0_0_0/0.04),0_12px_32px_-12px_rgb(0_0_0/0.12)] dark:shadow-none',
                className,
            )}
        >
            <div className="flex items-center gap-2 border-b bg-muted/50 px-4 py-2.5">
                <span aria-hidden="true" className="flex gap-1.5">
                    <span className="size-2.5 rounded-full bg-border" />
                    <span className="size-2.5 rounded-full bg-border" />
                    <span className="size-2.5 rounded-full bg-border" />
                </span>
                <figcaption className="truncate font-mono text-xs text-muted-foreground">
                    {title}
                </figcaption>
            </div>
            <div className="p-4">{children}</div>
        </figure>
    );
}

/** Eine Änderung wie in der Diff-Ansicht: Regel, Ort, Schweregrad. */
export function DiffRow({
    change,
    compact = false,
}: {
    change: DemoChange;
    compact?: boolean;
}) {
    return (
        <div className="flex min-w-0 items-start justify-between gap-3 rounded-lg border bg-background px-3 py-2">
            <div className="min-w-0">
                <p className="text-sm font-medium">
                    <span className="mr-1.5 font-mono text-xs text-muted-foreground">
                        {change.code}
                    </span>
                    {t(`rules.${change.code}.title`)}
                </p>
                {!compact && (
                    <p className="truncate font-mono text-xs text-muted-foreground">
                        {change.location}
                    </p>
                )}
            </div>
            <SeverityBadge severity={change.severity} />
        </div>
    );
}

/** Impact-Zelle: betroffen (mit Schweregrad) oder nicht betroffen. */
export function ImpactCell({
    severity,
    label,
}: {
    severity: Severity | null;
    label: string;
}) {
    if (severity === null) {
        return (
            <span className="flex h-8 items-center justify-center rounded-md border border-dashed text-muted-foreground">
                <Minus aria-hidden="true" className="size-3.5" />
                <span className="sr-only">
                    {t('pages.welcome.mock.not_affected', { name: label })}
                </span>
            </span>
        );
    }

    const meta = severityMeta[severity];
    const Icon = meta.icon;

    return (
        <span
            className={cn(
                'flex h-8 items-center justify-center gap-1 rounded-md border text-xs font-medium',
                meta.className,
            )}
        >
            <Icon aria-hidden="true" className="size-3.5" />
            <span className="sr-only">
                {t('pages.welcome.mock.affected', {
                    name: label,
                    severity: t(meta.labelKey),
                })}
            </span>
        </span>
    );
}

/** Urteilszeile im Stil des Banners, ohne Live-Region (reine Darstellung). */
export function VerdictLine({
    verdict,
    params,
}: {
    verdict: Verdict;
    params: Record<string, number>;
}) {
    const meta = verdictMeta[verdict];
    const Icon = meta.icon;

    return (
        <div
            className={cn(
                'flex items-center gap-3 rounded-lg border px-3 py-2.5 text-sm font-semibold',
                meta.className,
            )}
        >
            <Icon aria-hidden="true" className="size-5 shrink-0" />
            <span>{t(`verdict.banner.${verdict}`, params)}</span>
        </div>
    );
}

/** Kleine Statuszeile wie im Stepper der API-Seite. */
export function DoneStep({ label }: { label: string }) {
    return (
        <span className="inline-flex items-center gap-1 text-xs text-severity-compatible">
            <Check aria-hidden="true" className="size-3.5" />
            {label}
        </span>
    );
}
