import { Head, router, usePage } from '@inertiajs/react';
import { RefreshCw } from 'lucide-react';
import { useState } from 'react';
import { CopyButton } from '@/components/contractlens/copy-button';
import { Button } from '@/components/ui/button';
import { useStatusPoll } from '@/hooks/use-status-poll';
import { formatTime, t } from '@/i18n';
import { formatAge, formatDuration, levelMeta } from '@/lib/system-status';
import type { StatusLevel, SystemStatus } from '@/lib/system-status';
import { cn } from '@/lib/utils';
import { status as statusRoute } from '@/routes';

const WORKER_COMMAND = 'php artisan queue:work --tries=1 --timeout=120';
const SCHEDULER_COMMAND = 'php artisan schedule:work';
const FAILED_COMMAND = 'php artisan queue:failed\nphp artisan queue:flush';

function LevelBadge({ level }: { level: StatusLevel }) {
    const meta = levelMeta[level];
    const Icon = meta.icon;

    return (
        <span
            className={cn(
                'inline-flex shrink-0 items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-semibold whitespace-nowrap',
                meta.className,
            )}
        >
            <Icon className="size-3.5" aria-hidden="true" />
            {t(`pages.status.level.${level}`)}
        </span>
    );
}

function StatusCard({
    id,
    title,
    level,
    value,
    text,
    action,
    command,
}: {
    id: string;
    title: string;
    level: StatusLevel;
    value: string;
    text: string;
    action?: string;
    command?: string;
}) {
    // Demo-Besucher betreiben den Server nicht: Befehle wären für sie nutzlos
    const isDemo = Boolean(usePage().props.auth.user?.demo_expires_at);
    const showAction = level !== 'ok' && action && command && !isDemo;

    return (
        <section
            aria-labelledby={`${id}-title`}
            className="flex flex-col gap-3 panel p-4"
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 id={`${id}-title`} className="font-semibold">
                    {title}
                </h2>
                <LevelBadge level={level} />
            </div>
            <p className="text-lg font-medium tabular-nums">{value}</p>
            <p className="text-sm text-muted-foreground">{text}</p>
            {showAction && (
                <div className="flex flex-col gap-2 text-sm">
                    <p>{action}</p>
                    <div className="flex items-start gap-2">
                        <pre
                            tabIndex={0}
                            role="region"
                            aria-label={t('pages.status.command_label')}
                            className="flex-1 overflow-x-auto rounded-md border bg-muted/50 p-2 font-mono text-xs"
                        >
                            {command}
                        </pre>
                        <CopyButton value={command} />
                    </div>
                </div>
            )}
        </section>
    );
}

/** Funktion 10: Worker, Scheduler und Warteschlange auf einen Blick – nur Zeitpunkte und Zahlen. */
export default function Status({ system }: { system: SystemStatus }) {
    const [refreshing, setRefreshing] = useState(false);
    // 10 s Takt, nach 5 min Pause; „Aktualisieren“ lädt sofort und startet neu
    const poll = useStatusPoll(true, ['system'], {
        intervalMs: 10_000,
        maxMs: 300_000,
    });

    const refresh = () => {
        router.reload({
            only: ['system'],
            onStart: () => setRefreshing(true),
            onFinish: () => setRefreshing(false),
        });
        poll.retry();
    };

    const sync = system.queue_driver !== 'database';
    const { worker, scheduler, pending, failed } = system;
    const OverallIcon = levelMeta[system.status].icon;

    return (
        <>
            <Head title={t('pages.status.title')} />
            <div className="page-container">
                <div className="page-header">
                    <div className="flex flex-col gap-1">
                        <h1 className="page-title">
                            {t('pages.status.title')}
                        </h1>
                        <p className="max-w-prose text-sm text-muted-foreground">
                            {t('pages.status.description')}
                        </p>
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={refresh}
                        disabled={refreshing}
                    >
                        <RefreshCw
                            aria-hidden="true"
                            className={cn(
                                refreshing &&
                                    'animate-spin motion-reduce:animate-none',
                            )}
                        />
                        {refreshing
                            ? t('pages.status.refreshing')
                            : t('pages.status.refresh')}
                    </Button>
                </div>

                <div
                    className={cn(
                        'flex flex-wrap items-center gap-2 rounded-md border px-3 py-2 text-sm',
                        levelMeta[system.status].className,
                    )}
                >
                    <OverallIcon aria-hidden="true" className="size-4" />
                    <span className="font-semibold">
                        {t(`pages.status.overall.${system.status}`)}
                    </span>
                    <span>
                        ·{' '}
                        {t('pages.status.checked_at', {
                            time: formatTime(system.checked_at),
                        })}
                    </span>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    <StatusCard
                        id="status-worker"
                        title={t('pages.status.worker.title')}
                        level={worker.status}
                        value={t('pages.status.worker.value', {
                            when: formatAge(worker.age_seconds),
                        })}
                        text={
                            sync && worker.status === 'ok'
                                ? t('pages.status.worker.sync')
                                : t(`pages.status.worker.${worker.status}`)
                        }
                        action={t('pages.status.worker.action')}
                        command={WORKER_COMMAND}
                    />
                    <StatusCard
                        id="status-scheduler"
                        title={t('pages.status.scheduler.title')}
                        level={scheduler.status}
                        value={t('pages.status.scheduler.value', {
                            when: formatAge(scheduler.age_seconds),
                        })}
                        text={t(
                            `pages.status.scheduler.${scheduler.status === 'ok' ? 'ok' : 'warning'}`,
                        )}
                        action={t('pages.status.scheduler.action')}
                        command={SCHEDULER_COMMAND}
                    />
                    <StatusCard
                        id="status-pending"
                        title={t('pages.status.pending.title')}
                        level={pending.status}
                        value={
                            pending.count === 0
                                ? t('pages.status.pending.none')
                                : [
                                      t('pages.status.pending.value', {
                                          count: pending.count,
                                      }),
                                      pending.oldest_age_seconds === null
                                          ? null
                                          : t('pages.status.pending.oldest', {
                                                duration: formatDuration(
                                                    pending.oldest_age_seconds,
                                                ),
                                            }),
                                  ]
                                      .filter(Boolean)
                                      .join(', ')
                        }
                        text={t(`pages.status.pending.${pending.status}`)}
                        action={t('pages.status.pending.action')}
                        command={WORKER_COMMAND}
                    />
                    <StatusCard
                        id="status-failed"
                        title={t('pages.status.failed.title')}
                        level={failed.status}
                        value={
                            failed.count === null
                                ? t('pages.status.failed.unknown')
                                : t('pages.status.failed.value', {
                                      count: failed.count,
                                  })
                        }
                        text={t(
                            `pages.status.failed.${failed.status === 'ok' ? 'ok' : 'warning'}`,
                        )}
                        action={t('pages.status.failed.action')}
                        command={FAILED_COMMAND}
                    />
                </div>

                <p className="text-xs text-muted-foreground" aria-live="polite">
                    {poll.state === 'polling'
                        ? t('pages.status.auto')
                        : t('pages.status.auto_stopped')}
                </p>
            </div>
        </>
    );
}

Status.layout = {
    breadcrumbs: [{ title: t('pages.status.title'), href: statusRoute() }],
};
