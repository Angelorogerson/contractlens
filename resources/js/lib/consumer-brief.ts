import { t } from '@/i18n';
import { SEVERITIES } from '@/lib/severity';
import type { Severity } from '@/types/contractlens';

type BriefChange = {
    code: string;
    severity: Severity;
    display_location: string;
    accepted_at: string | null;
    affected_consumer_ids: number[];
};

/**
 * F9: Markdown-Kurzinfo für genau einen Consumer – nur seine offenen (nicht akzeptierten)
 * Änderungen, sortiert nach Schweregrad. Rein regelbasiert, ohne KI und ohne Netzwerk.
 */
export function consumerBrief({
    apiName,
    base,
    target,
    consumer,
    changes,
}: {
    apiName: string;
    base: string;
    target: string;
    consumer: { id: number; name: string };
    changes: BriefChange[];
}): string {
    const open = changes
        .filter(
            (c) =>
                c.accepted_at === null &&
                c.affected_consumer_ids.includes(consumer.id),
        )
        .sort(
            (a, b) =>
                SEVERITIES.indexOf(a.severity) - SEVERITIES.indexOf(b.severity),
        );

    const lines = [
        `## ${t('pages.impact.brief.heading', { api: apiName, base, target, name: consumer.name })}`,
        '',
    ];

    if (open.length === 0) {
        lines.push(t('pages.impact.brief.none', { name: consumer.name }));
    } else {
        lines.push(
            t('pages.impact.brief.intro', {
                count: open.length,
                name: consumer.name,
            }),
            '',
        );
        open.forEach((c) =>
            lines.push(
                `- **${t(`severity.${c.severity}`)}** ${c.code} ${t(`rules.${c.code}.title`)}: \`${c.display_location.replaceAll('`', "'")}\``,
            ),
        );
    }

    lines.push('', `_${t('pages.impact.brief.source')}_`);

    return lines.join('\n');
}
