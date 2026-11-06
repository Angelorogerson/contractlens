import { FileText, GitPullRequestArrow, Sparkles, Stamp } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { t } from '@/i18n';
import { demoChanges } from './demo';
import { DiffRow, Reveal } from './parts';

export type LandingFeatures = {
    ci: boolean;
    changelog: boolean;
    accept: boolean;
    aiNotes: boolean;
};

// Erste Zeilen des echten Changelogs der Demo (tests/Fixtures/changelog/demo.md)
const CHANGELOG = `# Changelog Order Service: v1 → v2

**Urteil:** Blockieren – 2 Breaking Changes betreffen 1 Consumer

## Breaking (3)
- **Pflicht-Parameter neu** – \`GET /orders/{id} › param.header.x-tenant\`
  … Betroffen: Mobile-App`;

const CURL = `curl -X POST "$CONTRACTLENS_URL/api/ci/order-service/check" \\
  -H "Authorization: Bearer $CONTRACTLENS_TOKEN" \\
  -F "spec=@openapi.yaml" | jq -e '.verdict != "block"'`;

/** „Was am Ende vorliegt“: echte UI-Ausschnitte statt Feature-Icons; nur aktivierte Module. */
export function Outcomes({ features }: { features: LandingFeatures }) {
    const r12 = demoChanges.find((c) => c.code === 'R12')!;

    return (
        <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
            {features.changelog && (
                <Panel
                    icon={FileText}
                    title={t('pages.welcome.outcomes.changelog.title')}
                    text={t('pages.welcome.outcomes.changelog.text')}
                >
                    <Pre label={t('pages.welcome.outcomes.changelog.title')}>
                        {CHANGELOG}
                    </Pre>
                </Panel>
            )}
            {features.ci && (
                <Panel
                    icon={GitPullRequestArrow}
                    title={t('pages.welcome.outcomes.ci.title')}
                    text={t('pages.welcome.outcomes.ci.text')}
                >
                    <Pre label={t('pages.welcome.outcomes.ci.title')}>
                        {CURL}
                    </Pre>
                </Panel>
            )}
            {features.accept && (
                <Panel
                    icon={Stamp}
                    title={t('pages.welcome.outcomes.accept.title')}
                    text={t('pages.welcome.outcomes.accept.text')}
                >
                    <div className="flex flex-col gap-2">
                        <DiffRow change={r12} />
                        <p className="rounded-lg border border-dashed bg-background px-3 py-2 text-xs">
                            <span className="font-medium">
                                {t('pages.welcome.outcomes.accept.label')}
                            </span>{' '}
                            <span className="text-muted-foreground">
                                {t('pages.welcome.outcomes.accept.example')}
                            </span>
                        </p>
                    </div>
                </Panel>
            )}
            {features.aiNotes && (
                <Panel
                    icon={Sparkles}
                    title={t('pages.welcome.outcomes.ai.title')}
                    text={t('pages.welcome.outcomes.ai.text')}
                >
                    <div className="flex flex-col gap-2 rounded-lg border bg-background p-3 text-sm">
                        <p>{t('pages.welcome.outcomes.ai.summary')}</p>
                        <ol className="flex list-decimal flex-col gap-1 pl-5 font-mono text-xs text-muted-foreground">
                            <li>{demoChanges[0]!.location}</li>
                            <li>{demoChanges[1]!.location}</li>
                        </ol>
                        <p className="text-xs text-muted-foreground">
                            {t('pages.impact.note.origin_templates')}
                        </p>
                    </div>
                </Panel>
            )}
        </div>
    );
}

function Panel({
    icon: Icon,
    title,
    text,
    children,
}: {
    icon: LucideIcon;
    title: string;
    text: string;
    children: ReactNode;
}) {
    return (
        <Reveal className="h-full min-w-0">
            <article className="flex h-full flex-col gap-4 rounded-xl border bg-card p-5">
                <div className="flex flex-col gap-1.5">
                    <h3 className="inline-flex items-center gap-2 font-semibold">
                        <Icon
                            aria-hidden="true"
                            className="size-4 text-primary"
                        />
                        {title}
                    </h3>
                    <p className="text-sm text-muted-foreground">{text}</p>
                </div>
                <div className="mt-auto">{children}</div>
            </article>
        </Reveal>
    );
}

function Pre({ children, label }: { children: string; label: string }) {
    return (
        <pre
            tabIndex={0}
            role="region"
            aria-label={label}
            className="overflow-x-auto rounded-lg border bg-muted/50 p-3 font-mono text-xs leading-relaxed focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <code>{children}</code>
        </pre>
    );
}
