import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { LanguageSwitcher } from '@/components/language-switcher';
import { SiteLinks } from '@/components/site-links';
import { SeverityBadge } from '@/components/contractlens/severity-badge';
import { t } from '@/i18n';
import { RULE_SEVERITIES } from '@/lib/rules';
import { verdictMeta } from '@/lib/severity';
import { cn } from '@/lib/utils';
import { dashboard, home } from '@/routes';
import type { Verdict } from '@/types/contractlens';

const VERDICTS: Verdict[] = ['block', 'review', 'pass'];
const TERMS = ['consumer', 'usage', 'impact', 'accept'] as const;

/** F11: Regeln, Urteilslogik und Begriffe auf einer Seite – öffentlich lesbar. */
export default function Rules() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title={t('pages.rules.title')} />
            <div className="min-h-screen bg-background text-foreground">
                <header className="mx-auto flex max-w-[960px] items-center justify-between gap-4 px-6 py-6">
                    <AppLogo />
                    <div className="flex items-center gap-4">
                        <Link
                            href={auth.user ? dashboard() : home()}
                            className="inline-flex items-center gap-2 rounded-md text-sm text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <ArrowLeft aria-hidden="true" className="size-4" />
                            {auth.user
                                ? t('pages.rules.back_app')
                                : t('pages.rules.back_home')}
                        </Link>
                        <LanguageSwitcher />
                    </div>
                </header>

                <main className="mx-auto flex max-w-[960px] flex-col gap-10 px-6 pb-16">
                    <section className="flex flex-col gap-3">
                        <h1 className="text-3xl font-bold tracking-tight">
                            {t('pages.rules.title')}
                        </h1>
                        <p className="max-w-2xl text-muted-foreground">
                            {t('pages.rules.lead')}
                        </p>
                    </section>

                    <section
                        aria-labelledby="verdicts"
                        className="flex flex-col gap-3"
                    >
                        <h2 id="verdicts" className="text-xl font-semibold">
                            {t('pages.rules.verdict_heading')}
                        </h2>
                        <ul className="grid grid-cols-1 gap-3 md:grid-cols-3">
                            {VERDICTS.map((verdict) => {
                                const meta = verdictMeta[verdict];
                                const Icon = meta.icon;

                                return (
                                    <li
                                        key={verdict}
                                        className={cn(
                                            'flex flex-col gap-2 rounded-lg border p-4',
                                            meta.className,
                                        )}
                                    >
                                        <span className="inline-flex items-center gap-2 font-semibold">
                                            <Icon
                                                aria-hidden="true"
                                                className="size-5"
                                            />
                                            {t(`verdict.${verdict}`)}
                                        </span>
                                        <span className="text-sm">
                                            {t(
                                                `pages.rules.verdict.${verdict}`,
                                            )}
                                        </span>
                                    </li>
                                );
                            })}
                        </ul>
                    </section>

                    <section
                        aria-labelledby="terms"
                        className="flex flex-col gap-3"
                    >
                        <h2 id="terms" className="text-xl font-semibold">
                            {t('pages.rules.terms_heading')}
                        </h2>
                        <dl className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            {TERMS.map((term) => (
                                <div key={term} className="panel p-4">
                                    <dt className="font-semibold">
                                        {t(`pages.rules.terms.${term}.title`)}
                                    </dt>
                                    <dd className="mt-1 text-sm text-muted-foreground">
                                        {t(`pages.rules.terms.${term}.text`)}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </section>

                    <section
                        aria-labelledby="rule-list"
                        className="flex flex-col gap-3"
                    >
                        <h2 id="rule-list" className="text-xl font-semibold">
                            {t('pages.rules.rules_heading')}
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            {t('pages.rules.rules_lead')}
                        </p>
                        <ol className="flex flex-col gap-3">
                            {Object.entries(RULE_SEVERITIES).map(
                                ([code, severities]) => (
                                    <li
                                        key={code}
                                        id={code}
                                        className="scroll-mt-6 panel p-4 target:ring-2 target:ring-ring"
                                    >
                                        <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                                            <span className="font-mono text-sm font-semibold">
                                                {code}
                                            </span>
                                            <h3 className="font-semibold">
                                                {t(`rules.${code}.title`)}
                                            </h3>
                                            <span className="flex flex-wrap gap-1">
                                                {severities.map((s) => (
                                                    <SeverityBadge
                                                        key={s}
                                                        severity={s}
                                                    />
                                                ))}
                                            </span>
                                        </div>
                                        <p className="mt-2 text-sm text-muted-foreground">
                                            {t(`rules.${code}.sentence`)}
                                        </p>
                                    </li>
                                ),
                            )}
                        </ol>
                    </section>

                    <section
                        aria-labelledby="limits"
                        className="flex flex-col gap-2"
                    >
                        <h2 id="limits" className="text-xl font-semibold">
                            {t('pages.rules.limits_heading')}
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            {t('pages.rules.limits')}
                        </p>
                    </section>
                </main>
                <footer className="border-t">
                    <SiteLinks className="mx-auto max-w-[960px] px-6 py-8 text-sm text-muted-foreground" />
                </footer>
            </div>
        </>
    );
}
