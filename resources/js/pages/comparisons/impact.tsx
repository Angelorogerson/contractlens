import { Head, Link, router, usePoll } from '@inertiajs/react';
import { Sparkles } from 'lucide-react';
import { useEffect, useState } from 'react';
import { breadcrumbsCl } from '@/components/contractlens/breadcrumbs-cl';
import { EmptyState } from '@/components/contractlens/empty-state';
import { ImpactTable } from '@/components/contractlens/impact-table';
import { MigrationNotePanel } from '@/components/contractlens/migration-note-panel';
import { SkeletonList } from '@/components/contractlens/skeleton-list';
import { VerdictBanner } from '@/components/contractlens/verdict-banner';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { t } from '@/i18n';
import { show as apiShow } from '@/routes/apis';
import { show as comparisonShow } from '@/routes/apis/comparisons';
import { store as storeNote } from '@/routes/apis/migration-notes';
import type { MigrationNote } from '@/types/contractlens';
import type { ComparisonPageProps } from './show';

type Props = ComparisonPageProps & {
    matrix: Record<string, number[]>;
    aiOptIn: boolean;
    notes: Record<string, MigrationNote | null>;
};

/** Impact-Matrix: welche Änderung trifft welchen Consumer (10.4.8). */
export default function ComparisonImpact({
    api,
    comparison,
    changes,
    consumers,
    banner,
    features,
    aiOptIn,
    notes,
}: Props) {
    const [onlyAffected, setOnlyAffected] = useState(true);
    const [requested, setRequested] = useState<number[]>([]);
    const [sending, setSending] = useState<number | null>(null);
    const notesEnabled =
        features.aiNotes && aiOptIn && comparison.status === 'done';
    const waiting = requested.some((id) => !notes[id]);
    const { start: startNotes, stop: stopNotes } = usePoll(
        2000,
        { only: ['notes'] },
        { autoStart: false },
    );

    // Polling, bis jede angeforderte Note vorhanden ist (Job im Worker)
    useEffect(() => {
        if (waiting) {
            startNotes();
        } else {
            stopNotes();
        }

        return () => stopNotes();
    }, [waiting, startNotes, stopNotes]);

    const requestNote = (consumerId: number) =>
        router.post(
            storeNote.url({
                api: api.slug,
                comparison: comparison.id,
                consumer: consumerId,
            }),
            {},
            {
                preserveScroll: true,
                onStart: () => setSending(consumerId),
                onFinish: () => setSending(null),
                onSuccess: () =>
                    setRequested((ids) =>
                        ids.includes(consumerId) ? ids : [...ids, consumerId],
                    ),
            },
        );
    const shownNotes = consumers.filter(
        (c) => notes[c.id] || requested.includes(c.id),
    );
    const busy =
        comparison.status === 'pending' || comparison.status === 'running';
    const { start, stop } = usePoll(
        2000,
        { only: ['comparison', 'changes', 'banner', 'matrix'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (busy) {
            start();
        } else {
            stop();
        }

        return () => stop();
    }, [busy, start, stop]);

    const rows = onlyAffected
        ? changes.filter((c) => c.affected_consumer_ids.length > 0)
        : changes;
    const caption = t('pages.impact.caption', {
        base: comparison.base.label,
        target: comparison.target.label,
    });

    return (
        <>
            <Head title={t('pages.impact.title')} />
            <div className="flex w-full flex-col gap-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-semibold">{caption}</h1>
                    <Button asChild variant="outline">
                        <Link
                            href={comparisonShow({
                                api: api.slug,
                                comparison: comparison.id,
                            })}
                        >
                            {t('pages.api.latest.open')}
                        </Link>
                    </Button>
                </div>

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

                {comparison.status === 'done' && consumers.length === 0 && (
                    <EmptyState
                        title={t('pages.impact.no_consumers')}
                        action={{
                            label: t('pages.impact.add_consumer'),
                            href: apiShow(api.slug),
                        }}
                    />
                )}

                {comparison.status === 'done' && consumers.length > 0 && (
                    <>
                        <div
                            role="radiogroup"
                            aria-label={t('pages.comparison.filter')}
                            className="flex flex-wrap gap-4 text-sm"
                        >
                            {[true, false].map((value) => (
                                <label
                                    key={String(value)}
                                    className="inline-flex items-center gap-2"
                                >
                                    <input
                                        type="radio"
                                        name="impact-rows"
                                        checked={onlyAffected === value}
                                        onChange={() => setOnlyAffected(value)}
                                        className="accent-primary"
                                    />
                                    {value
                                        ? t('pages.impact.only_affected')
                                        : t('pages.impact.all_changes')}
                                </label>
                            ))}
                        </div>
                        {rows.length === 0 ? (
                            <EmptyState title={t('pages.impact.empty')} />
                        ) : (
                            <ImpactTable
                                apiSlug={api.slug}
                                comparisonId={comparison.id}
                                caption={caption}
                                changes={rows}
                                consumers={consumers}
                                consumerAction={
                                    notesEnabled
                                        ? (consumer) => (
                                              <Button
                                                  variant="outline"
                                                  size="sm"
                                                  disabled={sending !== null}
                                                  onClick={() =>
                                                      requestNote(consumer.id)
                                                  }
                                                  aria-label={t(
                                                      'pages.impact.note.request_for',
                                                      { name: consumer.name },
                                                  )}
                                              >
                                                  <Sparkles aria-hidden="true" />
                                                  {t(
                                                      'pages.impact.note.request',
                                                  )}
                                              </Button>
                                          )
                                        : undefined
                                }
                            />
                        )}
                        {notesEnabled && shownNotes.length > 0 && (
                            <div className="flex flex-col gap-3">
                                <h2 className="text-lg font-semibold">
                                    {t('pages.impact.note.heading')}
                                </h2>
                                {shownNotes.map((consumer) => (
                                    <MigrationNotePanel
                                        key={consumer.id}
                                        consumerName={consumer.name}
                                        note={notes[consumer.id] ?? null}
                                        changes={changes}
                                    />
                                ))}
                            </div>
                        )}
                    </>
                )}
            </div>
        </>
    );
}

ComparisonImpact.layout = (props: Props) => ({
    breadcrumbs: breadcrumbsCl(props.api, {
        comparison: props.comparison,
        page: 'impact',
    }),
});
