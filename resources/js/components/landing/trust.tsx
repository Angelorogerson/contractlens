import {
    Download,
    EyeOff,
    FileLock2,
    Fingerprint,
    KeyRound,
    ScrollText,
    ServerOff,
    Type,
} from 'lucide-react';
import { t } from '@/i18n';
import { Reveal } from './parts';

/** Nur Eigenschaften, die im Code belegt sind (docs/landingpage-2026-11.md, Abschnitt 4). */
const FACTS = [
    { key: 'private', icon: FileLock2 },
    { key: 'isolation', icon: EyeOff },
    { key: 'logs', icon: ScrollText },
    { key: 'tokens', icon: KeyRound },
    { key: 'ai', icon: ServerOff },
    { key: 'deterministic', icon: Fingerprint },
    { key: 'export', icon: Download },
    { key: 'fonts', icon: Type },
] as const;

const LIMITS = [
    'refs',
    'versions',
    'combinators',
    'additions',
    'media',
] as const;

export function Trust() {
    return (
        <div className="grid grid-cols-1 gap-10 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <Reveal>
                <ul className="grid gap-x-8 gap-y-6 sm:grid-cols-2">
                    {FACTS.map(({ key, icon: Icon }) => (
                        <li key={key} className="flex gap-3">
                            <span className="flex size-9 shrink-0 items-center justify-center rounded-lg border bg-card">
                                <Icon
                                    aria-hidden="true"
                                    className="size-4 text-primary"
                                />
                            </span>
                            <div className="flex flex-col gap-0.5">
                                <h3 className="text-sm font-semibold">
                                    {t(`pages.welcome.trust.${key}.title`)}
                                </h3>
                                <p className="text-sm text-muted-foreground">
                                    {t(`pages.welcome.trust.${key}.text`)}
                                </p>
                            </div>
                        </li>
                    ))}
                </ul>
            </Reveal>
            <Reveal>
                <aside
                    aria-labelledby="limits-heading"
                    className="flex flex-col gap-3 rounded-xl border bg-muted/40 p-5"
                >
                    <h3 id="limits-heading" className="font-semibold">
                        {t('pages.welcome.trust.limits.heading')}
                    </h3>
                    <ul className="flex list-disc flex-col gap-1.5 pl-5 text-sm text-muted-foreground">
                        {LIMITS.map((key) => (
                            <li key={key}>
                                {t(`pages.welcome.trust.limits.${key}`)}
                            </li>
                        ))}
                    </ul>
                </aside>
            </Reveal>
        </div>
    );
}
