import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, BookOpen, LoaderCircle } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import AppLogo from '@/components/app-logo';
import { HeroMockup } from '@/components/landing/hero-mockup';
import { Outcomes } from '@/components/landing/outcomes';
import type { LandingFeatures } from '@/components/landing/outcomes';
import { Enter, Reveal } from '@/components/landing/parts';
import { Trust } from '@/components/landing/trust';
import { Workflow } from '@/components/landing/workflow';
import { LanguageSwitcher } from '@/components/language-switcher';
import { SiteLinks } from '@/components/site-links';
import { Button } from '@/components/ui/button';
import { t } from '@/i18n';
import { dashboard, home, login, register, rules } from '@/routes';
import { login as demoLogin } from '@/routes/demo';

type Props = {
    demoLoginEnabled: boolean;
    canRegister: boolean;
    features: LandingFeatures;
};

/**
 * Öffentliche Landingpage. Leitidee: dieselbe Änderung der echten Demo wandert sichtbar durch den
 * Kernablauf (Spezifikation → Diff → Impact → Urteil). Konzept und Belege: docs/landingpage-2026-11.md.
 */
export default function Welcome({
    demoLoginEnabled,
    canRegister,
    features,
}: Props) {
    const { auth } = usePage().props;
    const loggedIn = Boolean(auth.user);

    return (
        <>
            <Head title={t('pages.welcome.head')} />
            <div className="min-h-screen bg-background text-foreground">
                <a
                    href="#inhalt"
                    className="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-background focus:px-3 focus:py-2 focus:ring-2 focus:ring-ring"
                >
                    {t('pages.welcome.skip')}
                </a>

                <header className="sticky top-0 z-40 border-b border-transparent bg-background/85 backdrop-blur supports-[backdrop-filter]:bg-background/70">
                    <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-5 sm:px-6">
                        <Link
                            href={home()}
                            className="flex items-center rounded-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <AppLogo />
                        </Link>
                        <nav
                            aria-label={t('pages.welcome.nav')}
                            className="flex items-center gap-1 text-sm sm:gap-2"
                        >
                            <Button
                                asChild
                                variant="ghost"
                                className="hidden sm:inline-flex"
                            >
                                <Link href={rules()}>
                                    {t('pages.welcome.cta.rules')}
                                </Link>
                            </Button>
                            <LanguageSwitcher />
                            {loggedIn ? (
                                <Button asChild>
                                    <Link href={dashboard()}>
                                        {t('welcome.dashboard')}
                                    </Link>
                                </Button>
                            ) : (
                                <>
                                    <Button asChild variant="ghost">
                                        <Link href={login()}>
                                            {t('welcome.login')}
                                        </Link>
                                    </Button>
                                    {canRegister && (
                                        <Button
                                            asChild
                                            className="hidden sm:inline-flex"
                                        >
                                            <Link href={register()}>
                                                {t(
                                                    'pages.welcome.cta.register',
                                                )}
                                            </Link>
                                        </Button>
                                    )}
                                </>
                            )}
                        </nav>
                    </div>
                </header>

                <main id="inhalt">
                    {/* Hero */}
                    <section className="relative overflow-hidden">
                        <div
                            aria-hidden="true"
                            className="pointer-events-none absolute inset-x-0 top-0 -z-0 h-[520px] bg-[radial-gradient(ellipse_at_top,color-mix(in_oklch,var(--primary)_10%,transparent),transparent_65%)]"
                        />
                        <div className="relative mx-auto grid max-w-6xl items-center gap-12 px-5 pt-12 pb-20 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)] lg:pt-20 lg:pb-28">
                            <div className="flex flex-col items-start gap-6">
                                <Enter
                                    delay={0}
                                    as="span"
                                    className="inline-flex items-center gap-2 rounded-full border bg-card px-3 py-1 text-xs font-medium text-muted-foreground"
                                >
                                    {t('pages.welcome.hero.eyebrow')}
                                </Enter>
                                <h1 className="text-4xl font-semibold tracking-tight text-balance sm:text-5xl lg:text-[3.5rem] lg:leading-[1.05]">
                                    {t('pages.welcome.hero.title')}
                                </h1>
                                <p className="max-w-xl text-lg text-pretty text-muted-foreground">
                                    {t('pages.welcome.hero.lead')}
                                </p>
                                <Ctas
                                    loggedIn={loggedIn}
                                    canRegister={canRegister}
                                    demoLoginEnabled={demoLoginEnabled}
                                />
                                <p className="text-sm text-muted-foreground">
                                    {t('pages.welcome.hero.note')}
                                </p>
                            </div>
                            <HeroMockup />
                        </div>
                    </section>

                    {/* Problem → Lösung */}
                    <Section
                        id="problem"
                        eyebrow={t('pages.welcome.problem.eyebrow')}
                        title={t('pages.welcome.problem.title')}
                        lead={t('pages.welcome.problem.lead')}
                        muted
                    >
                        <Reveal>
                            <dl className="grid gap-4 md:grid-cols-3">
                                {(['before', 'lens', 'after'] as const).map(
                                    (key) => (
                                        <div
                                            key={key}
                                            className="flex flex-col gap-2 rounded-xl border bg-card p-5"
                                        >
                                            <dt className="text-sm font-semibold">
                                                {t(
                                                    `pages.welcome.problem.${key}.title`,
                                                )}
                                            </dt>
                                            <dd className="text-sm text-muted-foreground">
                                                {t(
                                                    `pages.welcome.problem.${key}.text`,
                                                )}
                                            </dd>
                                        </div>
                                    ),
                                )}
                            </dl>
                        </Reveal>
                    </Section>

                    {/* Ablauf */}
                    <Section
                        id="ablauf"
                        eyebrow={t('pages.welcome.workflow.eyebrow')}
                        title={t('pages.welcome.workflow.heading')}
                        lead={t('pages.welcome.workflow.lead')}
                    >
                        <Workflow />
                    </Section>

                    {/* Ergebnisse */}
                    <Section
                        id="ergebnisse"
                        eyebrow={t('pages.welcome.outcomes.eyebrow')}
                        title={t('pages.welcome.outcomes.heading')}
                        lead={t('pages.welcome.outcomes.lead')}
                        muted
                    >
                        <Outcomes features={features} />
                    </Section>

                    {/* Vertrauen und Grenzen */}
                    <Section
                        id="vertrauen"
                        eyebrow={t('pages.welcome.trust.eyebrow')}
                        title={t('pages.welcome.trust.heading')}
                        lead={t('pages.welcome.trust.lead')}
                    >
                        <Trust />
                    </Section>

                    {/* Abschluss */}
                    <section aria-labelledby="cta-heading" className="border-t">
                        <Reveal className="mx-auto flex max-w-3xl flex-col items-center gap-6 px-5 py-20 text-center sm:px-6 lg:py-24">
                            <h2
                                id="cta-heading"
                                className="text-3xl font-semibold tracking-tight text-balance"
                            >
                                {t('pages.welcome.final.title')}
                            </h2>
                            <p className="max-w-xl text-pretty text-muted-foreground">
                                {t(
                                    loggedIn
                                        ? 'pages.welcome.final.text_user'
                                        : demoLoginEnabled
                                          ? 'pages.welcome.final.text_demo'
                                          : 'pages.welcome.final.text',
                                )}
                            </p>
                            <Ctas
                                loggedIn={loggedIn}
                                canRegister={canRegister}
                                demoLoginEnabled={demoLoginEnabled}
                                centered
                            />
                        </Reveal>
                    </section>
                </main>

                <footer className="border-t">
                    <div className="mx-auto flex max-w-6xl flex-col gap-4 px-5 py-8 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <p>{t('pages.welcome.footer.tagline')}</p>
                        <nav
                            aria-label={t('pages.welcome.footer.nav')}
                            className="flex flex-wrap gap-x-5 gap-y-2"
                        >
                            <FooterLink href={rules()}>
                                {t('pages.welcome.cta.rules')}
                            </FooterLink>
                            <FooterLink href="#ablauf">
                                {t('pages.welcome.workflow.eyebrow')}
                            </FooterLink>
                            <FooterLink href="#vertrauen">
                                {t('pages.welcome.trust.eyebrow')}
                            </FooterLink>
                            {!loggedIn && (
                                <FooterLink href={login()}>
                                    {t('welcome.login')}
                                </FooterLink>
                            )}
                            <SiteLinks />
                        </nav>
                    </div>
                </footer>
            </div>
        </>
    );
}

function Ctas({
    loggedIn,
    canRegister,
    demoLoginEnabled,
    centered = false,
}: {
    loggedIn: boolean;
    canRegister: boolean;
    demoLoginEnabled: boolean;
    centered?: boolean;
}) {
    // Öffentliche Demo: zu viele offene Besucher-Konten (DemoAccountService)
    const demoError = usePage().props.errors?.demo;
    const [starting, setStarting] = useState(false);

    return (
        <div
            className={
                centered
                    ? 'flex flex-wrap justify-center gap-3'
                    : 'flex flex-wrap gap-3'
            }
        >
            {loggedIn ? (
                <Button asChild size="lg">
                    <Link href={dashboard()}>
                        {t('pages.welcome.cta.dashboard')}
                        <ArrowRight aria-hidden="true" />
                    </Link>
                </Button>
            ) : (
                <>
                    {demoLoginEnabled && (
                        <Button asChild size="lg">
                            <Link
                                href={demoLogin()}
                                method="post"
                                as="button"
                                disabled={starting}
                                onStart={() => setStarting(true)}
                                onFinish={() => setStarting(false)}
                            >
                                {t(
                                    starting
                                        ? 'pages.welcome.cta.demo_loading'
                                        : 'pages.welcome.cta.demo',
                                )}
                                {starting ? (
                                    <LoaderCircle
                                        aria-hidden="true"
                                        className="animate-spin motion-reduce:animate-none"
                                    />
                                ) : (
                                    <ArrowRight aria-hidden="true" />
                                )}
                            </Link>
                        </Button>
                    )}
                    {canRegister && (
                        <Button
                            asChild
                            size="lg"
                            variant={demoLoginEnabled ? 'outline' : 'default'}
                        >
                            <Link href={register()}>
                                {t('pages.welcome.cta.register')}
                                {!demoLoginEnabled && (
                                    <ArrowRight aria-hidden="true" />
                                )}
                            </Link>
                        </Button>
                    )}
                </>
            )}
            <Button asChild size="lg" variant="ghost">
                <Link href={rules()}>
                    <BookOpen aria-hidden="true" />
                    {t('pages.welcome.cta.rules')}
                </Link>
            </Button>
            {!loggedIn && demoLoginEnabled && (
                <p className="w-full text-sm text-muted-foreground">
                    {t('pages.welcome.cta.demo_note')}
                </p>
            )}
            {demoError && (
                <p role="alert" className="w-full text-sm text-destructive">
                    {demoError}
                </p>
            )}
        </div>
    );
}

function Section({
    id,
    eyebrow,
    title,
    lead,
    muted = false,
    children,
}: {
    id: string;
    eyebrow: string;
    title: string;
    lead: string;
    muted?: boolean;
    children: ReactNode;
}) {
    return (
        <section
            id={id}
            aria-labelledby={`${id}-heading`}
            className={
                muted ? 'scroll-mt-16 border-y bg-muted/30' : 'scroll-mt-16'
            }
        >
            <div className="mx-auto flex max-w-6xl flex-col gap-10 px-5 py-20 sm:px-6 lg:py-24">
                <Reveal className="flex max-w-2xl flex-col gap-3">
                    <p className="text-sm font-medium text-primary">
                        {eyebrow}
                    </p>
                    <h2
                        id={`${id}-heading`}
                        className="text-3xl font-semibold tracking-tight text-balance"
                    >
                        {title}
                    </h2>
                    <p className="text-pretty text-muted-foreground">{lead}</p>
                </Reveal>
                {children}
            </div>
        </section>
    );
}

function FooterLink({
    href,
    children,
}: {
    href: Parameters<typeof Link>[0]['href'];
    children: ReactNode;
}) {
    const className =
        'rounded-sm hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

    return typeof href === 'string' && href.startsWith('#') ? (
        <a href={href} className={className}>
            {children}
        </a>
    ) : (
        <Link href={href} className={className}>
            {children}
        </Link>
    );
}
