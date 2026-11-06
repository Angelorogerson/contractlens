import { Head, Link } from '@inertiajs/react';
import { Clock, Plus } from 'lucide-react';
import { EmptyState } from '@/components/contractlens/empty-state';
import { VerdictBadge } from '@/components/contractlens/verdict-badge';
import { Button } from '@/components/ui/button';
import { t } from '@/i18n';
import { dashboard } from '@/routes';
import { create as apiCreate, show as apiShow } from '@/routes/apis';
import type { ApiSummary } from '@/types/contractlens';

/** Dashboard: „Wo brennt es?“ – Karte je API mit letzter Version und Urteil (10.4.3). */
export default function Dashboard({ apis }: { apis: ApiSummary[] }) {
    const total = apis.reduce(
        (sum, api) => sum + (api.latestComparison?.breaking_count ?? 0),
        0,
    );

    return (
        <>
            <Head title={t('pages.dashboard.title')} />
            <div className="mx-auto flex w-full max-w-[1200px] flex-col gap-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            {t('pages.dashboard.heading')}
                        </h1>
                        {apis.length > 0 && (
                            <p className="text-sm text-muted-foreground">
                                {t('pages.dashboard.open_breaking_total', {
                                    count: total,
                                })}
                            </p>
                        )}
                    </div>
                    <Button asChild>
                        <Link href={apiCreate()}>
                            <Plus aria-hidden="true" />
                            {t('pages.dashboard.create')}
                        </Link>
                    </Button>
                </div>

                {apis.length === 0 ? (
                    <EmptyState
                        title={t('pages.dashboard.empty.title')}
                        description={t('pages.dashboard.empty.description')}
                        action={{
                            label: t('pages.dashboard.empty.action'),
                            href: apiCreate(),
                        }}
                    />
                ) : (
                    <ul className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {apis.map((api) => (
                            <li key={api.slug}>
                                <ApiCard api={api} />
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

function ApiCard({ api }: { api: ApiSummary }) {
    const comparison = api.latestComparison;
    const running =
        api.latestVersion?.status === 'pending' ||
        comparison?.status === 'pending' ||
        comparison?.status === 'running';

    return (
        <Link
            href={apiShow(api.slug)}
            className="flex h-full flex-col gap-3 rounded-lg border p-4 hover:bg-accent/40 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <div className="flex items-start justify-between gap-2">
                <h2 className="font-semibold">{api.name}</h2>
                <VerdictBadge verdict={comparison?.verdict ?? null} />
            </div>
            {api.description && (
                <p className="line-clamp-2 text-sm text-muted-foreground">
                    {api.description}
                </p>
            )}
            <div className="mt-auto flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                {api.latestVersion ? (
                    <span className="font-mono">{api.latestVersion.label}</span>
                ) : (
                    <span className="text-muted-foreground">
                        {t('pages.dashboard.no_version')}
                    </span>
                )}
                {running && (
                    <span className="inline-flex items-center gap-1 text-muted-foreground">
                        <Clock className="size-3.5" aria-hidden="true" />
                        {api.latestVersion?.status === 'pending'
                            ? t('status.version.pending')
                            : t(`status.comparison.${comparison?.status}`)}
                    </span>
                )}
                {comparison && comparison.status === 'done' && (
                    <span>
                        {t('pages.dashboard.open_breaking', {
                            count: comparison.breaking_count,
                        })}
                        {typeof comparison.affected_consumer_count ===
                            'number' && (
                            <>
                                {' · '}
                                {t('pages.dashboard.affected_consumers', {
                                    count: comparison.affected_consumer_count,
                                })}
                            </>
                        )}
                    </span>
                )}
            </div>
        </Link>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: t('pages.dashboard.title'), href: dashboard() }],
};
