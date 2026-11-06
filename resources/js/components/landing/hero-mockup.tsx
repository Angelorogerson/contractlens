import { ArrowRight } from 'lucide-react';
import { t } from '@/i18n';
import { demoBanner, demoChanges, demoConsumers } from './demo';
import {
    DoneStep,
    Enter,
    ImpactCell,
    MockupWindow,
    VerdictLine,
} from './parts';

const shown = demoChanges.filter((c) => ['R03', 'R08', 'R11'].includes(c.code));

/**
 * Einmalige Intro-Sequenz (~1,8 s): Versionen → Diff-Zeilen → Impact-Zellen → Urteil.
 * Inhalte sind die echten Ergebnisse der Demo „Order Service“.
 */
export function HeroMockup() {
    return (
        <MockupWindow title={t('pages.welcome.mock.hero_title')}>
            <div className="flex flex-col gap-4">
                <Enter
                    delay={100}
                    className="flex flex-wrap items-center gap-2 text-sm"
                >
                    <span className="rounded-md border bg-background px-2 py-1 font-mono text-xs font-semibold">
                        v1
                    </span>
                    <ArrowRight
                        aria-hidden="true"
                        className="size-4 text-muted-foreground"
                    />
                    <span className="rounded-md border bg-background px-2 py-1 font-mono text-xs font-semibold">
                        v2
                    </span>
                    <span className="ml-auto flex gap-3">
                        <DoneStep label={t('pages.welcome.mock.parsed')} />
                        <DoneStep label={t('pages.welcome.mock.compared')} />
                    </span>
                </Enter>

                <div className="grid grid-cols-[minmax(0,1fr)_4.25rem_4.25rem] items-center gap-2 sm:grid-cols-[minmax(0,1fr)_5rem_5rem]">
                    <Enter
                        delay={300}
                        className="text-xs font-medium text-muted-foreground"
                    >
                        {t('pages.welcome.mock.change')}
                    </Enter>
                    {demoConsumers.map((c) => (
                        <Enter
                            key={c.key}
                            delay={300}
                            className="text-center text-[11px] leading-tight font-medium break-words text-muted-foreground sm:text-xs"
                        >
                            {c.name}
                        </Enter>
                    ))}

                    {shown.map((change, i) => (
                        <div key={change.code} className="contents">
                            <Enter delay={450 + i * 130} className="min-w-0">
                                <div className="flex min-w-0 flex-col rounded-lg border bg-background px-3 py-2">
                                    <span className="truncate text-sm font-medium">
                                        <span className="mr-1.5 font-mono text-xs text-muted-foreground">
                                            {change.code}
                                        </span>
                                        {t(`rules.${change.code}.title`)}
                                    </span>
                                    <span className="truncate font-mono text-[11px] text-muted-foreground">
                                        {change.location}
                                    </span>
                                </div>
                            </Enter>
                            {demoConsumers.map((c) => (
                                <Enter key={c.key} delay={950 + i * 130}>
                                    <ImpactCell
                                        label={c.name}
                                        severity={
                                            change.affects.includes(c.key)
                                                ? change.severity
                                                : null
                                        }
                                    />
                                </Enter>
                            ))}
                        </div>
                    ))}
                </div>

                <Enter delay={1550}>
                    <VerdictLine verdict="block" params={demoBanner} />
                </Enter>
                <Enter
                    delay={1650}
                    className="text-xs text-muted-foreground"
                    as="span"
                >
                    {t('pages.welcome.mock.more', { count: 3 })}
                </Enter>
            </div>
        </MockupWindow>
    );
}
