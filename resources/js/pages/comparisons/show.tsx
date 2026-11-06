import { Head, Link } from '@inertiajs/react';
import { ChevronDown, Download } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import {
    AcceptChangeDialog,
    AcceptedBadge,
    UnacceptButton,
} from '@/components/contractlens/accept-change';
import { breadcrumbsCl } from '@/components/contractlens/breadcrumbs-cl';
import { CodeBlock } from '@/components/contractlens/code-block';
import { EmptyState } from '@/components/contractlens/empty-state';
import { FilterChips } from '@/components/contractlens/filter-chips';
import { PollStatusHint } from '@/components/contractlens/poll-status-hint';
import { SeverityBadge } from '@/components/contractlens/severity-badge';
import { SkeletonList } from '@/components/contractlens/skeleton-list';
import { VerdictBanner } from '@/components/contractlens/verdict-banner';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { useStatusPoll } from '@/hooks/use-status-poll';
import { t } from '@/i18n';
import { filterChanges, filterToQuery, parseFilter } from '@/lib/change-filter';
import type { ChangeFilter } from '@/lib/change-filter';
import { SEVERITIES, severityMeta } from '@/lib/severity';
import { cn } from '@/lib/utils';
import { changelog, impact } from '@/routes/apis/comparisons';
import type {
    Banner,
    ChangeItem,
    ComparisonDetail,
    Features,
    Severity,
} from '@/types/contractlens';

export type ComparisonPageProps = {
    api: { name: string; slug: string };
    comparison: ComparisonDetail;
    changes: ChangeItem[];
    consumers: { id: number; name: string }[];
    banner: Banner | null;
    features: Features;
};

/** Ziel der Akzeptieren-Aktionen; null, wenn O-04 abgeschaltet ist. */
type AcceptFor = { api: string; comparison: number } | null;

const initialFilter = (): ChangeFilter =>
    typeof window === 'undefined'
        ? { severities: [...SEVERITIES], consumerId: null }
        : parseFilter(window.location.search);

/** Diff-Ansicht: Urteil, Filter, Änderungen gruppiert nach Schweregrad (10.4.6). */
export default function ComparisonShow({
    api,
    comparison,
    changes,
    consumers,
    banner,
    features,
}: ComparisonPageProps) {
    // Ein Consumer-Filter aus der URL zählt nur, wenn es den Consumer (noch) gibt
    const [filter, setFilter] = useState<ChangeFilter>(() => {
        const parsed = initialFilter();

        return parsed.consumerId !== null &&
            !consumers.some((c) => c.id === parsed.consumerId)
            ? { ...parsed, consumerId: null }
            : parsed;
    });
    const busy =
        comparison.status === 'pending' || comparison.status === 'running';
    const poll = useStatusPoll(busy, ['comparison', 'changes', 'banner']);

    // Filterzustand in der URL, damit Links teilbar sind (Rückfall history.replaceState)
    useEffect(() => {
        const query = new URLSearchParams(filterToQuery(filter)).toString();
        const url = `${window.location.pathname}${query ? `?${query}` : ''}${window.location.hash}`;
        window.history.replaceState(window.history.state, '', url);
    }, [filter]);

    const visible = useMemo(
        () => filterChanges(changes, filter),
        [changes, filter],
    );
    const acceptFor: AcceptFor = features.accept
        ? { api: api.slug, comparison: comparison.id }
        : null;
    const names = useMemo(
        () => new Map(consumers.map((c) => [c.id, c.name])),
        [consumers],
    );

    const toggleSeverity = (severity: Severity) =>
        setFilter((f) => ({
            ...f,
            severities: f.severities.includes(severity)
                ? f.severities.filter((s) => s !== severity)
                : [...f.severities, severity],
        }));

    return (
        <>
            <Head title={t('pages.comparison.title')} />
            <div className="flex w-full flex-col gap-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-semibold">
                        {t('pages.comparison.heading', {
                            base: comparison.base.label,
                            target: comparison.target.label,
                        })}
                    </h1>
                    <div className="flex flex-wrap gap-2">
                        {features.changelog && comparison.status === 'done' && (
                            <Button asChild variant="outline">
                                <a
                                    href={changelog.url({
                                        api: api.slug,
                                        comparison: comparison.id,
                                    })}
                                    download
                                >
                                    <Download aria-hidden="true" />
                                    {t('pages.comparison.download_changelog')}
                                </a>
                            </Button>
                        )}
                        <Button asChild variant="outline">
                            <Link
                                href={impact({
                                    api: api.slug,
                                    comparison: comparison.id,
                                })}
                            >
                                {t('pages.comparison.open_impact')}
                            </Link>
                        </Button>
                    </div>
                </div>

                <PollStatusHint state={poll.state} onRetry={poll.retry} />
                {busy && <SkeletonList rows={4} />}

                {comparison.status === 'failed' && (
                    <Alert variant="destructive">
                        <AlertDescription>
                            {comparison.error_message ?? t('errors.generic')}
                        </AlertDescription>
                    </Alert>
                )}

                {comparison.status === 'done' &&
                    comparison.verdict &&
                    banner && (
                        <VerdictBanner
                            verdict={comparison.verdict}
                            banner={banner}
                        />
                    )}

                {comparison.status === 'done' && changes.length === 0 && (
                    <EmptyState title={t('pages.comparison.empty')} />
                )}

                {comparison.status === 'done' && changes.length > 0 && (
                    <>
                        <section
                            aria-label={t('pages.comparison.filter')}
                            className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between"
                        >
                            <FilterChips<Severity>
                                label={t('pages.comparison.severity_filter')}
                                selected={filter.severities}
                                onToggle={toggleSeverity}
                                options={SEVERITIES.map((s) => ({
                                    value: s,
                                    label: t(severityMeta[s].labelKey),
                                    icon: severityMeta[s].icon,
                                    count: changes.filter(
                                        (c) => c.severity === s,
                                    ).length,
                                }))}
                            />
                            <div className="flex items-center gap-2 text-sm">
                                <label htmlFor="consumer-filter">
                                    {t('pages.comparison.consumer_filter')}
                                </label>
                                <select
                                    id="consumer-filter"
                                    value={filter.consumerId ?? ''}
                                    onChange={(e) =>
                                        setFilter((f) => ({
                                            ...f,
                                            consumerId:
                                                e.target.value === ''
                                                    ? null
                                                    : Number(e.target.value),
                                        }))
                                    }
                                    className="rounded-md border border-input bg-background px-2 py-1.5 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                >
                                    <option value="">
                                        {t('pages.comparison.all_consumers')}
                                    </option>
                                    {consumers.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </section>

                        {visible.length === 0 ? (
                            <EmptyState
                                title={t('pages.comparison.filtered_empty')}
                            />
                        ) : (
                            SEVERITIES.filter((s) =>
                                filter.severities.includes(s),
                            ).map((severity) => {
                                const group = visible.filter(
                                    (c) => c.severity === severity,
                                );

                                return group.length === 0 ? null : (
                                    <SeverityGroup
                                        key={severity}
                                        severity={severity}
                                        changes={group}
                                        names={names}
                                        acceptFor={acceptFor}
                                    />
                                );
                            })
                        )}
                    </>
                )}
            </div>
        </>
    );
}

function SeverityGroup({
    severity,
    changes,
    names,
    acceptFor,
}: {
    severity: Severity;
    changes: ChangeItem[];
    names: Map<number, string>;
    acceptFor: AcceptFor;
}) {
    const [open, setOpen] = useState(true);
    const id = `group-${severity}`;

    return (
        <section className="flex flex-col gap-2">
            <h2>
                <button
                    type="button"
                    aria-expanded={open}
                    aria-controls={id}
                    onClick={() => setOpen((v) => !v)}
                    className="inline-flex items-center gap-2 text-lg font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <ChevronDown
                        aria-hidden="true"
                        className={cn(
                            'size-4 transition-transform duration-150',
                            !open && '-rotate-90',
                        )}
                    />
                    {t(severityMeta[severity].labelKey)}
                    <span className="text-sm font-normal text-muted-foreground">
                        ({changes.length})
                    </span>
                </button>
            </h2>
            {open && (
                <ul id={id} className="flex flex-col gap-2">
                    {changes.map((change) => (
                        <ChangeEntry
                            key={change.id}
                            change={change}
                            names={names}
                            acceptFor={acceptFor}
                        />
                    ))}
                </ul>
            )}
        </section>
    );
}

function ChangeEntry({
    change,
    names,
    acceptFor,
}: {
    change: ChangeItem;
    names: Map<number, string>;
    acceptFor: AcceptFor;
}) {
    const anchor = `change-${change.id}`;
    const [open, setOpen] = useState(
        () =>
            typeof window !== 'undefined' &&
            window.location.hash === `#${anchor}`,
    );

    useEffect(() => {
        if (open && window.location.hash === `#${anchor}`) {
            document
                .getElementById(anchor)
                ?.scrollIntoView({ block: 'center' });
        }
    }, [anchor, open]);

    const affected = change.affected_consumer_ids.map(
        (id) => names.get(id) ?? `#${id}`,
    );

    return (
        <li id={anchor} className="rounded-lg border">
            <button
                type="button"
                aria-expanded={open}
                aria-controls={`${anchor}-details`}
                onClick={() => setOpen((v) => !v)}
                className="flex w-full flex-wrap items-center gap-x-3 gap-y-1 p-3 text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <SeverityBadge severity={change.severity} />
                <span className="font-medium">
                    {t(`rules.${change.code}.title`)}
                </span>
                <span className="font-mono text-xs break-all text-muted-foreground">
                    {change.display_location}
                </span>
                {change.accepted_at && (
                    <AcceptedBadge reason={change.accepted_reason} />
                )}
            </button>
            {open && (
                <div
                    id={`${anchor}-details`}
                    className="flex flex-col gap-3 border-t p-3"
                >
                    <p className="text-sm">
                        {t(`rules.${change.code}.sentence`)}
                    </p>
                    <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <CodeBlock
                            label={t('components.code_block.before')}
                            value={change.before}
                        />
                        <CodeBlock
                            label={t('components.code_block.after')}
                            value={change.after}
                        />
                    </div>
                    <p className="text-sm">
                        <span className="font-medium">
                            {t('pages.comparison.affected')}:{' '}
                        </span>
                        {affected.length > 0
                            ? affected.join(', ')
                            : t('pages.comparison.no_affected')}
                    </p>
                    {change.accepted_at && (
                        <p className="text-sm">
                            <span className="font-medium">
                                {t('pages.comparison.reason')}:{' '}
                            </span>
                            {change.accepted_reason}
                        </p>
                    )}
                    {acceptFor && (
                        <div className="flex gap-2">
                            {change.accepted_at ? (
                                <UnacceptButton
                                    target={{ ...acceptFor, change: change.id }}
                                />
                            ) : (
                                <AcceptChangeDialog
                                    target={{ ...acceptFor, change: change.id }}
                                />
                            )}
                        </div>
                    )}
                </div>
            )}
        </li>
    );
}

ComparisonShow.layout = (props: ComparisonPageProps) => ({
    breadcrumbs: breadcrumbsCl(props.api, {
        comparison: props.comparison,
        page: 'comparison',
    }),
});
