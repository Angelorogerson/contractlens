import { Link } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { LanguageSwitcher } from '@/components/language-switcher';
import { SiteLinks } from '@/components/site-links';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

/** Anmeldung, Registrierung usw.: gleiche Bildmarke, Fläche und Lichtverlauf wie die Landingpage. */
export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <main className="relative flex min-h-svh flex-col items-center justify-center gap-6 overflow-hidden bg-background p-6 md:p-10">
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-0 top-0 h-[420px] bg-[radial-gradient(ellipse_at_top,color-mix(in_oklch,var(--primary)_10%,transparent),transparent_65%)]"
            />
            <div className="relative w-full max-w-sm">
                <div className="flex flex-col gap-6">
                    <Link
                        href={home()}
                        className="flex items-center justify-center gap-2 self-center rounded-md font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <span className="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                            <AppLogoIcon className="size-5" />
                        </span>
                        <span>ContractLens</span>
                    </Link>

                    <div className="flex flex-col gap-6 panel p-6 shadow-[0_1px_2px_rgb(0_0_0/0.04),0_12px_32px_-12px_rgb(0_0_0/0.12)] sm:p-8 dark:shadow-none">
                        <div className="space-y-1.5 text-center">
                            <h1 className="text-xl font-semibold tracking-tight">
                                {title}
                            </h1>
                            <p className="text-center text-sm text-muted-foreground">
                                {description}
                            </p>
                        </div>
                        {children}
                    </div>
                    <div className="flex flex-col items-center gap-4 text-xs text-muted-foreground">
                        <LanguageSwitcher />
                        <SiteLinks className="justify-center" />
                    </div>
                </div>
            </div>
        </main>
    );
}
