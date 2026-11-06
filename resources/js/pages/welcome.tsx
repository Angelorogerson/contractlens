import { Head, Link, usePage } from '@inertiajs/react';
import { GitPullRequestArrow, ListChecks, Users } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import { t } from '@/i18n';
import { dashboard, login, register, rules } from '@/routes';
import { login as demoLogin } from '@/routes/demo';

type Props = {
    demoLoginEnabled: boolean;
    canRegister: boolean;
    features: { ci: boolean };
};

const cards = [
    { key: 'engine', icon: ListChecks },
    { key: 'impact', icon: Users },
    { key: 'ci', icon: GitPullRequestArrow },
] as const;

/** Landingpage: den Nutzen in 10 Sekunden erklären (10.4.1). */
export default function Welcome({
    demoLoginEnabled,
    canRegister,
    features,
}: Props) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title={t('welcome.head')} />
            <div className="min-h-screen bg-background text-foreground">
                <header className="mx-auto flex max-w-[1200px] items-center justify-between p-6">
                    <div className="flex items-center gap-2">
                        <AppLogo />
                    </div>
                    <nav className="flex items-center gap-3 text-sm">
                        {auth.user ? (
                            <Button asChild variant="outline">
                                <Link href={dashboard()}>
                                    {t('welcome.dashboard')}
                                </Link>
                            </Button>
                        ) : (
                            <Button asChild variant="ghost">
                                <Link href={login()}>{t('welcome.login')}</Link>
                            </Button>
                        )}
                    </nav>
                </header>

                <main className="mx-auto flex max-w-[1200px] flex-col gap-12 px-6 pb-16">
                    <section className="flex flex-col items-start gap-4 pt-8">
                        <h1 className="max-w-3xl text-4xl font-bold tracking-tight md:text-5xl">
                            {t('pages.welcome.hero.title')}
                        </h1>
                        <p className="max-w-2xl text-lg text-muted-foreground">
                            {t('pages.welcome.hero.lead')}
                        </p>
                        {!auth.user && (
                            <div className="flex flex-wrap gap-3 pt-2">
                                {canRegister && (
                                    <Button asChild size="lg">
                                        <Link href={register()}>
                                            {t('pages.welcome.cta.register')}
                                        </Link>
                                    </Button>
                                )}
                                {demoLoginEnabled && (
                                    <Button asChild size="lg" variant="outline">
                                        <Link
                                            href={demoLogin()}
                                            method="post"
                                            as="button"
                                        >
                                            {t('pages.welcome.cta.demo')}
                                        </Link>
                                    </Button>
                                )}
                                <Button asChild size="lg" variant="ghost">
                                    <Link href={rules()}>
                                        {t('pages.welcome.cta.rules')}
                                    </Link>
                                </Button>
                            </div>
                        )}
                    </section>

                    <section aria-labelledby="steps-heading">
                        <h2
                            id="steps-heading"
                            className="mb-4 text-lg font-semibold"
                        >
                            {t('pages.welcome.steps.heading')}
                        </h2>
                        <ol className="grid grid-cols-1 gap-3 md:grid-cols-3">
                            {(['one', 'two', 'three'] as const).map(
                                (step, i) => (
                                    <li
                                        key={step}
                                        className="flex items-start gap-3 rounded-lg bg-muted/50 p-4 text-sm"
                                    >
                                        <span
                                            aria-hidden="true"
                                            className="flex size-7 shrink-0 items-center justify-center rounded-full bg-primary font-semibold text-primary-foreground"
                                        >
                                            {i + 1}
                                        </span>
                                        <span className="pt-1">
                                            {t(`pages.welcome.steps.${step}`)}
                                        </span>
                                    </li>
                                ),
                            )}
                        </ol>
                    </section>

                    <section className="grid grid-cols-1 gap-4 md:grid-cols-3">
                        {cards.map(({ key, icon: Icon }) => (
                            <article
                                key={key}
                                className="flex flex-col gap-2 rounded-lg border p-5"
                            >
                                <Icon
                                    className="size-6 text-primary"
                                    aria-hidden="true"
                                />
                                <h2 className="font-semibold">
                                    {t(`pages.welcome.cards.${key}.title`)}
                                    {key === 'ci' && !features.ci && (
                                        <span className="ml-2 rounded border px-1.5 py-0.5 text-xs font-normal text-muted-foreground">
                                            {t('pages.welcome.optional')}
                                        </span>
                                    )}
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    {t(`pages.welcome.cards.${key}.text`)}
                                </p>
                            </article>
                        ))}
                    </section>

                    <section>
                        <img
                            src="/images/impact-matrix.png"
                            alt={t('pages.welcome.screenshot_alt')}
                            className="w-full rounded-lg border"
                        />
                    </section>
                </main>
            </div>
        </>
    );
}
