import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { SeverityBadge } from '@/components/contractlens/severity-badge';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { t } from '@/i18n';
import { SEVERITIES, severityMeta } from '@/lib/severity';
import { cn } from '@/lib/utils';
import { show as comparisonShow } from '@/routes/apis/comparisons';
import type { ChangeItem } from '@/types/contractlens';

type Consumer = { id: number; name: string };

type Props = {
    apiSlug: string;
    comparisonId: number;
    caption: string;
    changes: ChangeItem[];
    consumers: Consumer[];
    /** optionale Aktion je Consumer-Spalte, z. B. Migrationshinweis (O-05) */
    consumerAction?: (consumer: Consumer) => ReactNode;
};

/** Link auf die Diff-Ansicht mit Consumer-Filter: Query vor Hash (S-31). */
function changeHref(
    apiSlug: string,
    comparisonId: number,
    consumerId: number,
    changeId: number,
): string {
    return `${comparisonShow.url({ api: apiSlug, comparison: comparisonId })}?consumer=${consumerId}#change-${changeId}`;
}

/**
 * Impact-Matrix (E-41): Zeilen = Änderungen, Spalten = Consumer. Ab 768 px als Tabelle,
 * darunter als Liste je Consumer; die jeweils andere Darstellung ist per CSS verborgen (10.4.8).
 */
export function ImpactTable({
    apiSlug,
    comparisonId,
    caption,
    changes,
    consumers,
    consumerAction,
}: Props) {
    return (
        <>
            <div
                role="region"
                aria-label={caption}
                tabIndex={0}
                className="hidden overflow-x-auto rounded-lg border focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:block"
            >
                <table className="w-full text-sm">
                    <caption className="p-3 text-left font-medium">
                        {caption}
                    </caption>
                    <thead className="border-y bg-muted/40">
                        <tr>
                            <th
                                scope="col"
                                className="p-2 text-left font-medium"
                            >
                                {t('pages.impact.change')}
                            </th>
                            {consumers.map((consumer) => (
                                <th
                                    key={consumer.id}
                                    scope="col"
                                    className="p-2 text-left align-top font-medium whitespace-nowrap"
                                >
                                    <div className="flex flex-col items-start gap-1">
                                        {consumer.name}
                                        {consumerAction?.(consumer)}
                                    </div>
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {changes.map((change) => (
                            <tr key={change.id} className="border-b align-top">
                                <th
                                    scope="row"
                                    className="p-2 text-left font-normal"
                                >
                                    <div className="flex flex-col items-start gap-1">
                                        <SeverityBadge
                                            severity={change.severity}
                                        />
                                        <span className="font-mono text-xs break-all">
                                            {change.display_location}
                                        </span>
                                    </div>
                                </th>
                                {consumers.map((consumer) => {
                                    const hit =
                                        change.affected_consumer_ids.includes(
                                            consumer.id,
                                        );
                                    const Icon =
                                        severityMeta[change.severity].icon;

                                    return (
                                        <td
                                            key={consumer.id}
                                            className={cn(
                                                'p-2',
                                                hit &&
                                                    severityMeta[
                                                        change.severity
                                                    ].className,
                                            )}
                                        >
                                            {hit ? (
                                                <Tooltip>
                                                    <TooltipTrigger asChild>
                                                        <Link
                                                            href={changeHref(
                                                                apiSlug,
                                                                comparisonId,
                                                                consumer.id,
                                                                change.id,
                                                            )}
                                                            className="inline-flex items-center gap-1 rounded font-medium underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                                        >
                                                            <Icon
                                                                className="size-4"
                                                                aria-hidden="true"
                                                            />
                                                            {t(
                                                                'pages.impact.affected',
                                                            )}
                                                            <span className="sr-only">
                                                                {`: ${t(`rules.${change.code}.title`)}`}
                                                            </span>
                                                        </Link>
                                                    </TooltipTrigger>
                                                    <TooltipContent>
                                                        {t(
                                                            `rules.${change.code}.title`,
                                                        )}
                                                    </TooltipContent>
                                                </Tooltip>
                                            ) : (
                                                <span className="sr-only">
                                                    {t(
                                                        'pages.impact.not_affected',
                                                    )}
                                                </span>
                                            )}
                                        </td>
                                    );
                                })}
                            </tr>
                        ))}
                    </tbody>
                </table>
                <Legend />
            </div>

            <div className="flex flex-col gap-4 md:hidden">
                <h2 className="font-medium">
                    {t('pages.impact.list_heading')}
                </h2>
                {consumers.map((consumer) => {
                    const affected = changes.filter((c) =>
                        c.affected_consumer_ids.includes(consumer.id),
                    );

                    return (
                        <section
                            key={consumer.id}
                            className="flex flex-col gap-2 rounded-lg border p-3"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <h3 className="font-semibold">
                                    {consumer.name}
                                </h3>
                                {consumerAction?.(consumer)}
                            </div>
                            {affected.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    {t('pages.impact.not_affected')}
                                </p>
                            ) : (
                                <ul className="flex flex-col gap-2">
                                    {affected.map((change) => (
                                        <li key={change.id}>
                                            <Link
                                                href={changeHref(
                                                    apiSlug,
                                                    comparisonId,
                                                    consumer.id,
                                                    change.id,
                                                )}
                                                className="flex flex-col items-start gap-1 rounded focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                            >
                                                <SeverityBadge
                                                    severity={change.severity}
                                                />
                                                <span className="text-sm">
                                                    {t(
                                                        `rules.${change.code}.title`,
                                                    )}
                                                </span>
                                                <span className="font-mono text-xs break-all text-muted-foreground">
                                                    {change.display_location}
                                                </span>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>
                    );
                })}
                <Legend />
            </div>
        </>
    );
}

function Legend() {
    return (
        <div className="flex flex-wrap items-center gap-3 border-t p-3 text-xs">
            <span className="font-medium">{t('severity.legend')}:</span>
            {SEVERITIES.map((s) => (
                <SeverityBadge key={s} severity={s} />
            ))}
        </div>
    );
}
