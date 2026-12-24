import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { LanguageSwitcher } from '@/components/language-switcher';
import { SiteLinks } from '@/components/site-links';
import { t } from '@/i18n';
import { home } from '@/routes';

type Operator = {
    name: string | null;
    street: string | null;
    city: string | null;
    country: string | null;
    email: string | null;
    phone: string | null;
    hosting: string | null;
};

const PRIVACY_SECTIONS = [
    'summary',
    'visit',
    'cookies',
    'demo',
    'account',
    'uploads',
    'hosting',
    'rights',
] as const;

/** Impressum und Datenschutz. Entwurf ohne Rechtsberatung; der Betreiber trägt seine Angaben in der Umgebung ein. */
export default function Legal({
    page,
    operator,
}: {
    page: 'imprint' | 'privacy';
    operator: Operator;
}) {
    const complete = Boolean(
        operator.name && operator.street && operator.city && operator.email,
    );

    return (
        <>
            <Head title={t(`legal.${page}.title`)} />
            <div className="min-h-screen bg-background text-foreground">
                <header className="mx-auto flex max-w-3xl flex-wrap items-center justify-between gap-4 px-6 py-6">
                    <AppLogo />
                    <div className="flex items-center gap-4">
                        <Link
                            href={home()}
                            className="inline-flex items-center gap-2 rounded-md text-sm text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <ArrowLeft aria-hidden="true" className="size-4" />
                            {t('pages.rules.back_home')}
                        </Link>
                        <LanguageSwitcher />
                    </div>
                </header>
                <main className="mx-auto flex max-w-3xl flex-col gap-8 px-6 pb-16">
                    <h1 className="text-3xl font-bold tracking-tight">
                        {t(`legal.${page}.title`)}
                    </h1>
                    {!complete && (
                        <p className="rounded-lg border border-severity-potential bg-severity-potential-bg p-4 text-sm text-severity-potential">
                            {t('legal.incomplete')}
                        </p>
                    )}
                    <section
                        aria-labelledby="operator"
                        className="flex flex-col gap-2"
                    >
                        <h2 id="operator" className="text-xl font-semibold">
                            {t(`legal.${page}.operator`)}
                        </h2>
                        <address className="not-italic">
                            {[
                                operator.name ?? t('legal.placeholder.name'),
                                operator.street ??
                                    t('legal.placeholder.street'),
                                operator.city ?? t('legal.placeholder.city'),
                                operator.country,
                            ]
                                .filter(Boolean)
                                .map((line) => (
                                    <span key={line} className="block">
                                        {line}
                                    </span>
                                ))}
                            <span className="mt-2 block">
                                {t('legal.email')}:{' '}
                                {operator.email ? (
                                    <a
                                        href={`mailto:${operator.email}`}
                                        className="text-primary underline underline-offset-4"
                                    >
                                        {operator.email}
                                    </a>
                                ) : (
                                    t('legal.placeholder.email')
                                )}
                            </span>
                            {operator.phone && (
                                <span className="block">
                                    {t('legal.phone')}: {operator.phone}
                                </span>
                            )}
                        </address>
                    </section>
                    {page === 'imprint' ? (
                        <Section id="notice" prefix="legal.imprint.notice" />
                    ) : (
                        PRIVACY_SECTIONS.map((key) => (
                            <Section
                                key={key}
                                id={key}
                                prefix={`legal.privacy.${key}`}
                                extra={
                                    key === 'hosting' && operator.hosting
                                        ? operator.hosting
                                        : undefined
                                }
                            />
                        ))
                    )}
                </main>
                <footer className="border-t">
                    <SiteLinks className="mx-auto max-w-3xl px-6 py-8 text-sm text-muted-foreground" />
                </footer>
            </div>
        </>
    );
}

function Section({
    id,
    prefix,
    extra,
}: {
    id: string;
    prefix: string;
    extra?: string;
}) {
    return (
        <section aria-labelledby={id} className="flex flex-col gap-2">
            <h2 id={id} className="text-xl font-semibold">
                {t(`${prefix}.title`)}
            </h2>
            <p className="text-pretty text-muted-foreground">
                {t(`${prefix}.text`)}
            </p>
            {extra && <p className="text-muted-foreground">{extra}</p>}
        </section>
    );
}
