import { Head, Link, router, useForm } from '@inertiajs/react';
import { Plus, Upload } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { breadcrumbsCl } from '@/components/contractlens/breadcrumbs-cl';
import { CarriedAcceptancesPanel } from '@/components/contractlens/carried-acceptances';
import { CiSnippet } from '@/components/contractlens/ci-snippet';
import { EmptyState } from '@/components/contractlens/empty-state';
import { PollStatusHint } from '@/components/contractlens/poll-status-hint';
import { StatusStepper } from '@/components/contractlens/status-stepper';
import { Tabs } from '@/components/contractlens/tabs';
import { VerdictBadge } from '@/components/contractlens/verdict-badge';
import { WorkerHint } from '@/components/contractlens/worker-hint';
import InputError from '@/components/input-error';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useStatusPoll } from '@/hooks/use-status-poll';
import { t } from '@/i18n';
import { aiOptIn as aiOptInRoute } from '@/routes/apis';
import { show as comparisonShow, impact } from '@/routes/apis/comparisons';
import {
    edit as consumerEdit,
    store as consumerStore,
} from '@/routes/apis/consumers';
import { create as versionCreate } from '@/routes/apis/versions';
import type {
    CarriedAcceptanceItem,
    ComparisonSummary,
    ConsumerItem,
    VersionItem,
} from '@/types/contractlens';

type Api = {
    name: string;
    slug: string;
    description: string | null;
    ai_opt_in: boolean;
    /** K16: Opt-in „Akzeptanzen übernehmen“ */
    carry_acceptances?: boolean;
};

type Props = {
    api: Api;
    versions: VersionItem[];
    consumers: ConsumerItem[];
    latestComparison:
        | (ComparisonSummary & { base_label: string; target_label: string })
        | null;
    pendingSince: string | null;
    features: { aiNotes: boolean; accept?: boolean };
    ciUrl: string | null;
    /** K16: aktive Signatur-Akzeptanzen */
    carriedAcceptances?: CarriedAcceptanceItem[];
};

type Tab = 'versions' | 'consumers' | 'latest';

const formatDate = (iso: string | null) =>
    iso === null
        ? ''
        : new Intl.DateTimeFormat('de-DE', {
              dateStyle: 'medium',
              timeStyle: 'short',
          }).format(new Date(iso));

/** API-Detail: Zeitleiste, Stepper, Consumer und letzter Vergleich mit Live-Status (10.4.4). */
export default function ApiShow({
    api,
    versions,
    consumers,
    latestComparison,
    pendingSince,
    features,
    ciUrl,
    carriedAcceptances = [],
}: Props) {
    // F12: ?consumer=new (z. B. aus der leeren Impact-Matrix) öffnet Consumer-Tab und Formular
    const [opensNewConsumer] = useState(
        () =>
            typeof window !== 'undefined' &&
            new URLSearchParams(window.location.search).get('consumer') ===
                'new',
    );
    // Ist der neueste Vergleich fertig und gehört er zur neuesten Version, öffnet die Seite direkt dort.
    // Direkt nach einem Upload bleibt sie bei den Versionen, damit der Fortschritt sichtbar ist.
    const [tab, setTab] = useState<Tab>(() => {
        if (opensNewConsumer) {
            return 'consumers';
        }

        return latestComparison?.status === 'done' &&
            versions[0]?.comparison?.id === latestComparison.id
            ? 'latest'
            : 'versions';
    });
    const [showConsumerForm, setShowConsumerForm] = useState(opensNewConsumer);

    const busy = versions.some(
        (v) =>
            v.status === 'pending' ||
            v.comparison?.status === 'pending' ||
            v.comparison?.status === 'running',
    );
    // Polling nur, solange eine Version oder ein Vergleich in Arbeit ist
    const poll = useStatusPoll(busy, [
        'versions',
        'latestComparison',
        'pendingSince',
    ]);

    return (
        <>
            <Head title={api.name} />
            <div className="page-container">
                <div className="page-header items-start">
                    <div>
                        <h1 className="page-title">{api.name}</h1>
                        {api.description && (
                            <p className="text-muted-foreground">
                                {api.description}
                            </p>
                        )}
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild>
                            <Link href={versionCreate(api.slug)}>
                                <Upload aria-hidden="true" />
                                {t('pages.api.upload')}
                            </Link>
                        </Button>
                        <Button
                            variant="outline"
                            aria-expanded={showConsumerForm}
                            aria-controls="consumer-form"
                            onClick={() => setShowConsumerForm((v) => !v)}
                        >
                            <Plus aria-hidden="true" />
                            {t('pages.api.add_consumer')}
                        </Button>
                    </div>
                </div>

                {showConsumerForm && <ConsumerForm slug={api.slug} />}

                {features.aiNotes && <AiOptIn api={api} />}
                {features.accept && (
                    <CarriedAcceptancesPanel
                        api={{
                            slug: api.slug,
                            carry_acceptances: api.carry_acceptances === true,
                        }}
                        items={carriedAcceptances}
                    />
                )}

                <WorkerHint pendingSince={pendingSince} />
                <PollStatusHint state={poll.state} onRetry={poll.retry} />

                <Tabs<Tab>
                    label={t('pages.api.tabs.label')}
                    active={tab}
                    onChange={setTab}
                    tabs={[
                        {
                            value: 'versions',
                            label: t('pages.api.tabs.versions'),
                        },
                        {
                            value: 'consumers',
                            label: t('pages.api.tabs.consumers'),
                        },
                        { value: 'latest', label: t('pages.api.tabs.latest') },
                    ]}
                >
                    {tab === 'versions' && (
                        <Timeline api={api} versions={versions} />
                    )}
                    {tab === 'consumers' && (
                        <ConsumerTable
                            api={api}
                            consumers={consumers}
                            onAdd={() => setShowConsumerForm(true)}
                        />
                    )}
                    {tab === 'latest' && (
                        <LatestComparison
                            api={api}
                            comparison={latestComparison}
                        />
                    )}
                </Tabs>

                {ciUrl && <CiSnippet url={ciUrl} />}
            </div>
        </>
    );
}

function Timeline({ api, versions }: { api: Api; versions: VersionItem[] }) {
    if (versions.length === 0) {
        return (
            <EmptyState
                title={t('pages.api.empty.versions')}
                action={{
                    label: t('pages.api.upload'),
                    href: versionCreate(api.slug),
                }}
            />
        );
    }

    return (
        <div className="flex flex-col gap-4">
            {versions.length === 1 && (
                <EmptyState
                    title={t('pages.api.empty.second_version')}
                    description={t('pages.api.empty.second_version_hint')}
                    action={{
                        label: t('pages.api.upload'),
                        href: versionCreate(api.slug),
                    }}
                />
            )}
            <ol
                aria-label={t('pages.api.timeline')}
                className="flex flex-col gap-3"
            >
                {versions.map((version, index) => (
                    <li
                        key={version.id}
                        className="flex flex-col gap-2 panel p-4"
                    >
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex flex-wrap items-baseline gap-x-3">
                                <span className="font-mono font-semibold">
                                    {version.label}
                                </span>
                                <span className="text-xs text-muted-foreground">
                                    {t('pages.api.uploaded_at', {
                                        date: formatDate(version.created_at),
                                    })}
                                </span>
                                {version.openapi_version && (
                                    <span className="text-xs text-muted-foreground">
                                        {t('pages.api.openapi', {
                                            version: version.openapi_version,
                                        })}
                                        {' · '}
                                        {t('pages.api.operations', {
                                            count: version.operation_count,
                                        })}
                                    </span>
                                )}
                            </div>
                            {version.comparison?.status === 'done' ? (
                                <Link
                                    href={comparisonShow({
                                        api: api.slug,
                                        comparison: version.comparison.id,
                                    })}
                                    className="rounded-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                >
                                    <VerdictBadge
                                        verdict={version.comparison.verdict}
                                    />
                                    <span className="sr-only">
                                        {' '}
                                        {t('pages.api.open_comparison_for', {
                                            label: version.label,
                                        })}
                                    </span>
                                </Link>
                            ) : (
                                version.comparison && (
                                    <VerdictBadge verdict={null} />
                                )
                            )}
                        </div>
                        <StatusStepper
                            versionStatus={version.status}
                            comparisonStatus={
                                version.comparison?.status ?? null
                            }
                            isFirst={index === versions.length - 1}
                        />
                        {version.status === 'failed' &&
                            version.error_message && (
                                <Alert variant="destructive">
                                    <AlertDescription className="font-mono text-xs whitespace-pre-line">
                                        {version.error_message}
                                    </AlertDescription>
                                </Alert>
                            )}
                    </li>
                ))}
            </ol>
        </div>
    );
}

function ConsumerTable({
    api,
    consumers,
    onAdd,
}: {
    api: Api;
    consumers: ConsumerItem[];
    onAdd: () => void;
}) {
    if (consumers.length === 0) {
        return (
            <EmptyState
                title={t('pages.api.empty.consumers')}
                description={t('pages.api.empty.consumers_hint')}
            >
                <Button type="button" onClick={onAdd}>
                    <Plus aria-hidden="true" />
                    {t('pages.api.add_consumer')}
                </Button>
            </EmptyState>
        );
    }

    return (
        <div
            role="region"
            aria-label={t('pages.api.consumer_table.caption')}
            tabIndex={0}
            className="overflow-x-auto"
        >
            <table className="w-full text-left text-sm">
                <caption className="sr-only">
                    {t('pages.api.consumer_table.caption')}
                </caption>
                <thead className="border-b text-muted-foreground">
                    <tr>
                        <th scope="col" className="p-2 font-medium">
                            {t('pages.api.consumer_table.name')}
                        </th>
                        <th scope="col" className="p-2 font-medium">
                            {t('pages.api.consumer_table.contact')}
                        </th>
                        <th scope="col" className="p-2 font-medium">
                            {t('pages.api.consumer_table.usages')}
                        </th>
                        <th scope="col" className="p-2 font-medium">
                            <span className="sr-only">
                                {t('pages.api.consumer_table.actions')}
                            </span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {consumers.map((consumer) => (
                        <tr key={consumer.id} className="border-b">
                            <th scope="row" className="p-2 font-medium">
                                {consumer.name}
                            </th>
                            <td className="p-2">
                                {consumer.contact_note ?? t('common.none')}
                            </td>
                            <td className="p-2">
                                {consumer.usage_count === 0 ? (
                                    // F5: ohne Nutzung kann der Consumer nie betroffen sein
                                    <span className="inline-flex items-center rounded-md border border-amber-300 bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100">
                                        {t('pages.api.consumer_table.no_usage')}
                                    </span>
                                ) : (
                                    consumer.usage_count
                                )}
                                {consumer.usage_count > 0 &&
                                    consumer.usage_confirmation?.stale && (
                                        // F9: veraltete Nutzung (nur Hinweis, das Urteil bleibt unverändert)
                                        <span className="ml-2 inline-flex items-center rounded-md border border-amber-300 bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100">
                                            {consumer.usage_confirmation
                                                .age_days === null
                                                ? t(
                                                      'pages.usage_list.stale.never',
                                                  )
                                                : t(
                                                      'pages.usage_list.stale.days',
                                                      {
                                                          days: consumer
                                                              .usage_confirmation
                                                              .age_days,
                                                      },
                                                  )}
                                        </span>
                                    )}
                            </td>
                            <td className="p-2 text-right">
                                <Link
                                    href={consumerEdit({
                                        api: api.slug,
                                        consumer: consumer.id,
                                    })}
                                    className="rounded-sm text-primary underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                >
                                    {t('pages.api.consumer_table.edit')}
                                    <span className="sr-only">
                                        {' '}
                                        {consumer.name}
                                    </span>
                                </Link>
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function LatestComparison({
    api,
    comparison,
}: {
    api: Api;
    comparison: Props['latestComparison'];
}) {
    if (comparison === null) {
        return (
            <EmptyState
                title={t('pages.api.empty.latest')}
                description={t('pages.api.empty.second_version_hint')}
                action={{
                    label: t('pages.api.upload'),
                    href: versionCreate(api.slug),
                }}
            />
        );
    }

    const params = { api: api.slug, comparison: comparison.id };

    return (
        <div className="flex flex-col gap-3 panel p-4">
            <div className="flex flex-wrap items-center gap-3">
                <h2 className="font-semibold">
                    {t('pages.api.latest.heading', {
                        base: comparison.base_label,
                        target: comparison.target_label,
                    })}
                </h2>
                {comparison.status === 'done' ? (
                    <VerdictBadge verdict={comparison.verdict} />
                ) : (
                    <span className="text-sm text-muted-foreground">
                        {t(`status.comparison.${comparison.status}`)}
                    </span>
                )}
            </div>
            <div className="flex flex-wrap gap-2">
                <Button asChild variant="outline">
                    <Link href={comparisonShow(params)}>
                        {t('pages.api.latest.open')}
                    </Link>
                </Button>
                <Button asChild variant="outline">
                    <Link href={impact(params)}>
                        {t('pages.api.latest.impact')}
                    </Link>
                </Button>
            </div>
        </div>
    );
}

function ConsumerForm({ slug }: { slug: string }) {
    const form = useForm({ name: '', contact_note: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(consumerStore.url(slug));
    };

    return (
        <form
            id="consumer-form"
            onSubmit={submit}
            className="flex flex-col gap-3 panel p-4 md:flex-row md:items-end"
        >
            <div className="grid flex-1 gap-2">
                <Label htmlFor="consumer-name">
                    {t('pages.api.consumer_form.name')}
                </Label>
                <Input
                    id="consumer-name"
                    required
                    maxLength={100}
                    autoFocus
                    value={form.data.name}
                    onChange={(e) => form.setData('name', e.target.value)}
                />
                <InputError message={form.errors.name} />
            </div>
            <div className="grid flex-1 gap-2">
                <Label htmlFor="consumer-contact">
                    {t('pages.api.consumer_form.contact')}
                </Label>
                <Input
                    id="consumer-contact"
                    maxLength={500}
                    value={form.data.contact_note}
                    onChange={(e) =>
                        form.setData('contact_note', e.target.value)
                    }
                />
                <InputError message={form.errors.contact_note} />
            </div>
            <Button type="submit" disabled={form.processing}>
                {t('pages.api.consumer_form.submit')}
            </Button>
        </form>
    );
}

ApiShow.layout = (props: Props) => ({ breadcrumbs: breadcrumbsCl(props.api) });

/** Opt-in pro API für KI-Migrationshinweise (O-05, 11.18). */
function AiOptIn({ api }: { api: Api }) {
    const [processing, setProcessing] = useState(false);

    return (
        <div className="flex flex-col gap-1 panel p-3">
            <label className="inline-flex items-center gap-2 font-medium">
                <input
                    type="checkbox"
                    role="switch"
                    checked={api.ai_opt_in}
                    disabled={processing}
                    aria-describedby="ai-opt-in-help"
                    onChange={(e) =>
                        router.patch(
                            aiOptInRoute.url(api.slug),
                            { ai_opt_in: e.target.checked },
                            {
                                preserveScroll: true,
                                onStart: () => setProcessing(true),
                                onFinish: () => setProcessing(false),
                            },
                        )
                    }
                    className="size-4 accent-primary"
                />
                {t('pages.api.ai_opt_in.label')}
            </label>
            <p id="ai-opt-in-help" className="text-sm text-muted-foreground">
                {t('pages.api.ai_opt_in.help')}
            </p>
        </div>
    );
}
