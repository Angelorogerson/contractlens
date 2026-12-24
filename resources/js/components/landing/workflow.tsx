import {
    ChevronDown,
    FileCode2,
    Square,
    SquareCheck,
    SquareMinus,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { SeverityBadge } from '@/components/contractlens/severity-badge';
import { t } from '@/i18n';
import { SEVERITIES } from '@/lib/severity';
import { cn } from '@/lib/utils';
import { demoBanner, demoChanges, demoConsumers } from './demo';
import {
    DiffRow,
    DoneStep,
    ImpactCell,
    MockupWindow,
    VerdictLine,
} from './parts';

const STEPS = ['upload', 'diff', 'usage', 'verdict'] as const;
type Step = (typeof STEPS)[number];

/**
 * Kernablauf in vier Schritten. Desktop: Text links, ein mitlaufendes Mockup rechts (sticky),
 * das sich mit dem aktiven Schritt weiterentwickelt. Mobil: jeder Schritt mit eigenem Mockup.
 */
export function Workflow() {
    const [active, setActive] = useState<Step>('upload');
    const refs = useRef<Record<Step, HTMLElement | null>>({
        upload: null,
        diff: null,
        usage: null,
        verdict: null,
    });

    useEffect(() => {
        if (!('IntersectionObserver' in window)) {
            return;
        }

        // aktiv ist der Schritt, der die Mitte des Viewports kreuzt
        const observer = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        setActive(
                            (entry.target as HTMLElement).dataset.step as Step,
                        );
                    }
                }
            },
            { rootMargin: '-45% 0px -50% 0px' },
        );

        for (const el of Object.values(refs.current)) {
            if (el) {
                observer.observe(el);
            }
        }

        return () => observer.disconnect();
    }, []);

    return (
        <div className="grid grid-cols-1 gap-12 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-16">
            <ol className="flex min-w-0 flex-col gap-14 lg:gap-0">
                {STEPS.map((step, i) => (
                    <li
                        key={step}
                        id={`schritt-${i + 1}`}
                        data-step={step}
                        ref={(el) => {
                            refs.current[step] = el;
                        }}
                        className="flex scroll-mt-24 flex-col gap-5 lg:min-h-[64vh] lg:justify-center"
                    >
                        <div
                            className={cn(
                                'flex flex-col gap-3 transition-colors duration-300 lg:border-l-2 lg:pl-6',
                                active === step
                                    ? 'lg:border-primary'
                                    : 'lg:border-border',
                            )}
                        >
                            <span className="flex items-center gap-3 text-sm font-medium text-primary">
                                <span
                                    aria-hidden="true"
                                    className={cn(
                                        'flex size-7 items-center justify-center rounded-full border border-primary/30 font-mono text-xs transition-colors duration-300',
                                        active === step
                                            ? 'bg-primary text-primary-foreground'
                                            : 'bg-primary/10',
                                    )}
                                >
                                    {i + 1}
                                </span>
                                {t(`pages.welcome.workflow.${step}.kicker`)}
                            </span>
                            <h3 className="text-2xl font-semibold tracking-tight text-balance">
                                {t(`pages.welcome.workflow.${step}.title`)}
                            </h3>
                            <p className="max-w-prose text-muted-foreground">
                                {t(`pages.welcome.workflow.${step}.text`)}
                            </p>
                        </div>
                        {/* Mobil: eigenes Mockup je Schritt */}
                        <div className="lg:hidden">
                            <Stage step={step} />
                        </div>
                    </li>
                ))}
            </ol>

            {/* Desktop: ein Mockup, das mit dem aktiven Schritt wechselt */}
            <div className="hidden lg:block">
                <div className="sticky top-16 flex h-[calc(100svh-4rem)] flex-col justify-center">
                    <div className="grid">
                        {STEPS.map((step) => (
                            <div
                                key={step}
                                aria-hidden={active !== step}
                                inert={active !== step}
                                className={cn(
                                    'col-start-1 row-start-1 self-center transition-[opacity,transform] duration-300 ease-out',
                                    active === step
                                        ? 'translate-y-0 opacity-100'
                                        : 'pointer-events-none translate-y-2 opacity-0',
                                )}
                            >
                                <Stage step={step} />
                            </div>
                        ))}
                    </div>
                    <ol
                        aria-label={t('pages.welcome.workflow.progress')}
                        className="mt-5 flex justify-center gap-2"
                    >
                        {STEPS.map((step, i) => (
                            <li key={step}>
                                <a
                                    href={`#schritt-${i + 1}`}
                                    aria-current={
                                        active === step ? 'step' : undefined
                                    }
                                    className="flex h-6 items-center rounded-full px-1 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                >
                                    <span
                                        aria-hidden="true"
                                        className={cn(
                                            'block h-1.5 w-8 rounded-full bg-border transition-colors duration-300',
                                            active === step && 'bg-primary',
                                        )}
                                    />
                                    <span className="sr-only">
                                        {t('pages.welcome.workflow.goto', {
                                            n: i + 1,
                                            title: t(
                                                `pages.welcome.workflow.${step}.title`,
                                            ),
                                        })}
                                    </span>
                                </a>
                            </li>
                        ))}
                    </ol>
                </div>
            </div>
        </div>
    );
}

function Stage({ step }: { step: Step }) {
    return (
        <MockupWindow title={t(`pages.welcome.workflow.${step}.window`)}>
            {step === 'upload' && <UploadStage />}
            {step === 'diff' && <DiffStage />}
            {step === 'usage' && <UsageStage />}
            {step === 'verdict' && <VerdictStage />}
        </MockupWindow>
    );
}

function UploadStage() {
    const versions = [
        { label: 'v2', compared: true },
        { label: 'v1', compared: false },
    ];

    return (
        <div className="flex flex-col gap-3">
            {versions.map((v) => (
                <div
                    key={v.label}
                    className="flex flex-col gap-2 rounded-lg border bg-background p-3"
                >
                    <div className="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                        <span className="inline-flex items-center gap-1.5 font-mono text-sm font-semibold">
                            <FileCode2
                                aria-hidden="true"
                                className="size-4 self-center text-muted-foreground"
                            />
                            {v.label}
                        </span>
                        <span className="text-xs text-muted-foreground">
                            {t('pages.welcome.mock.openapi_meta')}
                        </span>
                    </div>
                    <div className="flex flex-wrap gap-x-4 gap-y-1 text-xs">
                        <DoneStep label={t('pages.welcome.mock.uploaded')} />
                        <DoneStep label={t('pages.welcome.mock.parsed')} />
                        {v.compared ? (
                            <DoneStep
                                label={t('pages.welcome.mock.compared')}
                            />
                        ) : (
                            <span className="text-muted-foreground">
                                {t('pages.welcome.mock.first_version')}
                            </span>
                        )}
                    </div>
                </div>
            ))}
            <p className="text-xs text-muted-foreground">
                {t('pages.welcome.mock.validation_note')}
            </p>
        </div>
    );
}

function DiffStage() {
    return (
        <div className="flex flex-col gap-3">
            <div className="flex flex-wrap gap-3">
                {SEVERITIES.map((s) => (
                    <span
                        key={s}
                        className="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground"
                    >
                        <SeverityBadge severity={s} />
                        {demoChanges.filter((c) => c.severity === s).length}
                    </span>
                ))}
            </div>
            <div className="flex flex-col gap-2">
                {demoChanges.slice(0, 4).map((c) => (
                    <DiffRow key={c.code} change={c} />
                ))}
            </div>
        </div>
    );
}

const treeRows = [
    { depth: 0, label: 'GET /orders/{id}', state: 'mixed', open: true },
    { depth: 1, label: 'Responses › 200', state: 'mixed', open: true },
    { depth: 2, label: 'id', state: 'checked', open: null },
    { depth: 2, label: 'items › [] › price', state: 'checked', open: null },
    { depth: 2, label: 'note', state: 'unchecked', open: null },
    { depth: 0, label: 'GET /orders', state: 'unchecked', open: false },
] as const;

const treeIcons = {
    checked: SquareCheck,
    mixed: SquareMinus,
    unchecked: Square,
};

function UsageStage() {
    return (
        <div className="flex flex-col gap-3">
            <p className="text-sm">
                <span className="text-muted-foreground">
                    {t('pages.welcome.mock.consumer')}{' '}
                </span>
                <span className="font-medium">Mobile-App</span>
            </p>
            <ul className="flex flex-col gap-0.5 rounded-lg border bg-background p-2 font-mono text-xs">
                {treeRows.map((r) => {
                    const Icon = treeIcons[r.state];

                    return (
                        <li
                            key={r.label}
                            className={cn(
                                'flex items-center gap-2 rounded-md py-1 pr-2',
                                r.state === 'checked' && 'bg-primary/5',
                            )}
                            style={{ paddingLeft: `${0.5 + r.depth * 1.1}rem` }}
                        >
                            {r.open === null ? (
                                <span className="size-3.5" />
                            ) : (
                                <ChevronDown
                                    aria-hidden="true"
                                    className={cn(
                                        'size-3.5 text-muted-foreground',
                                        !r.open && '-rotate-90',
                                    )}
                                />
                            )}
                            <Icon
                                aria-hidden="true"
                                className={cn(
                                    'size-4',
                                    r.state === 'unchecked'
                                        ? 'text-muted-foreground'
                                        : 'text-primary',
                                )}
                            />
                            <span>{r.label}</span>
                            <span className="sr-only">
                                {t(`pages.welcome.mock.tree_${r.state}`)}
                            </span>
                        </li>
                    );
                })}
            </ul>
            <p className="text-xs text-muted-foreground">
                {t('pages.welcome.mock.usage_note')}
            </p>
        </div>
    );
}

// Auszug der echten Antwort (docs/schemas/ci-check-result.schema.json) für die Demo
const CI_RESULT = `{ "verdict": "block",
  "counts": { "breaking": 3, "potential": 2, "compatible": 1,
              "breaking_affecting": 2 }, … }`;

function VerdictStage() {
    const rows = demoChanges.filter(
        (c) => c.code !== 'R05' && c.code !== 'R12',
    );

    return (
        <div className="flex flex-col gap-3">
            <VerdictLine verdict="block" params={demoBanner} />
            <div className="grid grid-cols-[minmax(0,1fr)_4.5rem_4.5rem] items-center gap-x-2 gap-y-1.5">
                <span className="text-xs font-medium text-muted-foreground">
                    {t('pages.welcome.mock.change')}
                </span>
                {demoConsumers.map((c) => (
                    <span
                        key={c.key}
                        className="truncate text-center text-xs font-medium text-muted-foreground"
                    >
                        {c.name}
                    </span>
                ))}
                {rows.map((change) => (
                    <div key={change.code} className="contents">
                        <span className="truncate font-mono text-xs">
                            {change.location}
                        </span>
                        {demoConsumers.map((c) => (
                            <ImpactCell
                                key={c.key}
                                label={c.name}
                                severity={
                                    change.affects.includes(c.key)
                                        ? change.severity
                                        : null
                                }
                            />
                        ))}
                    </div>
                ))}
            </div>
            <figure className="flex min-w-0 flex-col gap-1">
                <figcaption className="text-xs font-medium text-muted-foreground">
                    {t('pages.welcome.mock.ci_label')}
                </figcaption>
                <pre
                    tabIndex={0}
                    className="overflow-x-auto rounded-md border bg-muted/50 p-3 font-mono text-xs leading-relaxed"
                >
                    <code>{CI_RESULT}</code>
                </pre>
            </figure>
        </div>
    );
}
