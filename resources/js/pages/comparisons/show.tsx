import { Head, Link, router } from '@inertiajs/react';
import { ChevronDown, Download, FileText, Search } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import {
    AcceptChangeDialog,
    AcceptedBadge,
    UnacceptButton,
} from '@/components/contractlens/accept-change';
import { breadcrumbsCl } from '@/components/contractlens/breadcrumbs-cl';
import { CarriedBadge } from '@/components/contractlens/carried-acceptances';
import { CodeBlock } from '@/components/contractlens/code-block';
import { ComparisonFailed } from '@/components/contractlens/comparison-failed';
import { CopyButton } from '@/components/contractlens/copy-button';
import { EmptyState } from '@/components/contractlens/empty-state';
import { FilterChips } from '@/components/contractlens/filter-chips';
import { PollStatusHint } from '@/components/contractlens/poll-status-hint';
import { SeverityBadge } from '@/components/contractlens/severity-badge';
import { SkeletonList } from '@/components/contractlens/skeleton-list';
import { StaleUsageHint } from '@/components/contractlens/stale-usage-hint';
import { UnusedConsumersHint } from '@/components/contractlens/unused-consumers-hint';
import { VerdictBanner } from '@/components/contractlens/verdict-banner';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { useStatusPoll } from '@/hooks/use-status-poll';
import { t } from '@/i18n';
import {
    filterChanges,
    filterToQuery,
    isFiltered,
    parseFilter,
} from '@/lib/change-filter';
import type { ChangeFilter } from '@/lib/change-filter';
import { RULE_CODES } from '@/lib/rules';
import { SEVERITIES, severityMeta } from '@/lib/severity';
import { cn } from '@/lib/utils';
import { rules as rulesPage } from '@/routes';
import { changelog, impact } from '@/routes/apis/comparisons';
import { edit as consumerEdit } from '@/routes/apis/consumers';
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
    consumers: { id: number; name: string; usage_count: number }[];
    banner: Banner | null;
    features: Features;
    /** F8: nur auf der Diff-Seite, erst nach Anforderung geladen */
    changelogMarkdown?: string | null;
};

const ALL_SEVERITIES_FILTER: ChangeFilter = {
    severities: [...SEVERITIES],
    consumerId: null,
    query: '',
    rule: null,
};

/** Ziel der Akzeptieren-Aktionen; null, wenn O-04 abgeschaltet ist. */
type AcceptFor = { api: string; comparison: number } | null;

const initialFilter = (): ChangeFilter =>
    typeof window === 'undefined'
        ? ALL_SEVERITIES_FILTER
        : parseFilter(window.location.search);

/** Diff-Ansicht: Urteil, Filter, Änderungen gruppiert nach Schweregrad (10.4.6). */
export default function ComparisonShow({
    api,
    comparison,
    changes,
    consumers,
    banner,
    features,
    changelogMarkdown,
}: ComparisonPageProps) {
    // Consumer- und Regel-Filter aus der URL zählen nur, wenn es sie in diesem Vergleich gibt
    // (sonst stünde die Auswahl auf „alle“, obwohl gefiltert wird)
    const [filter, setFilter] = useState<ChangeFilter>(() => {
        const parsed = initialFilter();

        return {
            ...parsed,
            consumerId: consumers.some((c) => c.id === parsed.consumerId)
                ? parsed.consumerId
                : null,
            rule: changes.some((c) => c.code === parsed.rule)
                ? parsed.rule
                : null,
        };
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
            <div className="page-container">
                <div className="page-header">
                    <h1 className="page-title">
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
                    <ComparisonFailed
                        api={api.slug}
                        comparison={comparison.id}
                        message={comparison.error_message}
                    />
                )}

                {comparison.status === 'done' &&
                    comparison.verdict &&
                    banner && (
                        <VerdictBanner
                            verdict={comparison.verdict}
                            banner={banner}
                        />
                    )}

                {comparison.status === 'done' && (
                    <UnusedConsumersHint api={api.slug} consumers={consumers} />
                )}
                {comparison.status === 'done' && <StaleUsageHint />}

                {comparison.status === 'done' &&
                    features.changelog &&
                    changes.length > 0 && (
                        <ChangelogPreview markdown={changelogMarkdown} />
                    )}

                {comparison.status === 'done' && changes.length === 0 && (
                    <EmptyState
                        title={t('pages.comparison.empty')}
                        description={t('pages.comparison.empty_hint')}
                    />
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
                            <div className="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                                <div className="flex items-center gap-2">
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
                                                        : Number(
                                                              e.target.value,
                                                          ),
                                            }))
                                        }
                                        className="native-field py-1.5"
                                    >
                                        <option value="">
                                            {t(
                                                'pages.comparison.all_consumers',
                                            )}
                                        </option>
                                        {consumers.map((c) => (
                                            <option key={c.id} value={c.id}>
                                                {c.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="flex items-center gap-2">
                                    <label htmlFor="rule-filter">
                                        {t('pages.comparison.rule_filter')}
                                    </label>
                                    <select
                                        id="rule-filter"
                                        value={filter.rule ?? ''}
                                        onChange={(e) =>
                                            setFilter((f) => ({
                                                ...f,
                                                rule: e.target.value || null,
                                            }))
                                        }
                                        className="native-field py-1.5"
                                    >
                                        <option value="">
                                            {t('pages.comparison.all_rules')}
                                        </option>
                                        {RULE_CODES.filter((code) =>
                                            changes.some(
                                                (c) => c.code === code,
                                            ),
                                        ).map((code) => (
                                            <option key={code} value={code}>
                                                {code} –{' '}
                                                {t(`rules.${code}.title`)}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="relative">
                                    <Search
                                        aria-hidden="true"
                                        className="pointer-events-none absolute top-1/2 left-2 size-4 -translate-y-1/2 text-muted-foreground"
                                    />
                                    <input
                                        type="search"
                                        value={filter.query ?? ''}
                                        maxLength={200}
                                        onChange={(e) =>
                                            setFilter((f) => ({
                                                ...f,
                                                query: e.target.value,
                                            }))
                                        }
                                        aria-label={t(
                                            'pages.comparison.search',
                                        )}
                                        placeholder={t(
                                            'pages.comparison.search',
                                        )}
                                        className="w-56 native-field py-1.5 pl-8"
                                    />
                                </div>
                            </div>
                        </section>
                        <p
                            role="status"
                            className="-mt-3 text-sm text-muted-foreground"
                        >
                            {t('pages.comparison.visible_count', {
                                visible: visible.length,
                                total: changes.length,
                            })}
                        </p>

                        {visible.length === 0 ? (
                            <EmptyState
                                title={t('pages.comparison.filtered_empty')}
                            >
                                {isFiltered(filter) && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() =>
                                            setFilter(ALL_SEVERITIES_FILTER)
                                        }
                                    >
                                        {t('pages.comparison.reset_filter')}
                                    </Button>
                                )}
                            </EmptyState>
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
                                        apiSlug={api.slug}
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
    apiSlug,
}: {
    severity: Severity;
    changes: ChangeItem[];
    names: Map<number, string>;
    acceptFor: AcceptFor;
    apiSlug: string;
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
                            apiSlug={apiSlug}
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
    apiSlug,
}: {
    change: ChangeItem;
    names: Map<number, string>;
    acceptFor: AcceptFor;
    apiSlug: string;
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

    return (
        <li id={anchor} className="panel">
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
                {change.accepted_at && change.accepted_carried && (
                    <CarriedBadge
                        expiresAt={change.carried_expires_at ?? null}
                    />
                )}
            </button>
            {open && (
                <div
                    id={`${anchor}-details`}
                    className="flex flex-col gap-3 border-t p-3"
                >
                    <p className="text-sm">
                        {t(`rules.${change.code}.sentence`)}{' '}
                        <Link
                            href={`${rulesPage.url()}#${change.code}`}
                            className="rounded-sm whitespace-nowrap text-primary underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            {t('pages.comparison.rule_link', {
                                code: change.code,
                            })}
                        </Link>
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
                        {change.affected_consumer_ids.length > 0
                            ? change.affected_consumer_ids.map((id, i) => (
                                  <span key={id}>
                                      {i > 0 && ', '}
                                      {/* F4: direkt zur Nutzungspflege des Consumers */}
                                      <Link
                                          href={consumerEdit({
                                              api: apiSlug,
                                              consumer: id,
                                          })}
                                          className="rounded-sm text-primary underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                      >
                                          {names.get(id) ?? `#${id}`}
                                      </Link>
                                  </span>
                              ))
                            : t('pages.comparison.no_affected')}
                    </p>
                    {change.accepted_at && (
                        <p className="text-sm">
                            <span className="font-medium">
                                {t('pages.comparison.reason')}:{' '}
                            </span>
                            {change.accepted_reason}
                            <span className="text-muted-foreground">
                                {' ('}
                                {t('pages.comparison.accepted_on', {
                                    date: new Intl.DateTimeFormat('de-DE', {
                                        dateStyle: 'medium',
                                        timeStyle: 'short',
                                    }).format(new Date(change.accepted_at)),
                                })}
                                {')'}
                            </span>
                        </p>
                    )}
                    {acceptFor && (
                        <div className="flex gap-2">
                            {change.accepted_at ? (
                                <UnacceptButton
                                    target={{ ...acceptFor, change: change.id }}
                                    carried={change.accepted_carried === true}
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

/** F8: Changelog als Text zum Kopieren (z. B. in Pull Request oder Ticket); wird beim Öffnen geladen. */
function ChangelogPreview({ markdown }: { markdown?: string | null }) {
    const [open, setOpen] = useState(false);
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);

    const toggle = () => {
        const next = !open;
        setOpen(next);

        if (next && markdown === undefined) {
            router.reload({
                only: ['changelogMarkdown'],
                onStart: () => {
                    setLoading(true);
                    setFailed(false);
                },
                onHttpException: () => {
                    setFailed(true);

                    return false;
                },
                onNetworkError: () => {
                    setFailed(true);

                    return false;
                },
                onFinish: () => setLoading(false),
            });
        }
    };

    return (
        <section className="flex flex-col gap-2 panel p-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <button
                    type="button"
                    aria-expanded={open}
                    aria-controls="changelog-preview"
                    onClick={toggle}
                    className="inline-flex items-center gap-2 rounded-sm font-medium focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <ChevronDown
                        aria-hidden="true"
                        className={cn(
                            'size-4 transition-transform duration-150',
                            !open && '-rotate-90',
                        )}
                    />
                    <FileText aria-hidden="true" className="size-4" />
                    {t('pages.comparison.changelog_preview')}
                </button>
                {open && typeof markdown === 'string' && (
                    <CopyButton value={markdown} />
                )}
            </div>
            {open && (
                <div id="changelog-preview" aria-busy={loading}>
                    {loading && (
                        <p
                            role="status"
                            className="text-sm text-muted-foreground"
                        >
                            {t('common.loading')}
                        </p>
                    )}
                    {failed && (
                        <Alert variant="destructive">
                            <AlertDescription>
                                {t('pages.comparison.changelog_error')}
                            </AlertDescription>
                        </Alert>
                    )}
                    {typeof markdown === 'string' && (
                        <pre className="max-h-96 overflow-auto rounded-md border bg-muted/50 p-3 font-mono text-xs leading-relaxed whitespace-pre-wrap">
                            {markdown}
                        </pre>
                    )}
                </div>
            )}
        </section>
    );
}

ComparisonShow.layout = (props: ComparisonPageProps) => ({
    breadcrumbs: breadcrumbsCl(props.api, {
        comparison: props.comparison,
        page: 'comparison',
    }),
});
