import { Link, usePage } from '@inertiajs/react';
import { t } from '@/i18n';
import { cn } from '@/lib/utils';
import { imprint, privacy } from '@/routes/legal';

const linkClass =
    'rounded-sm hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

/** Impressum, Datenschutz und Quellcode – auf jeder Seite erreichbar. */
export function SiteLinks({ className }: { className?: string }) {
    const { sourceUrl } = usePage().props;

    return (
        <ul className={cn('flex flex-wrap gap-x-5 gap-y-2', className)}>
            <li>
                <Link href={imprint()} className={linkClass}>
                    {t('legal.imprint.title')}
                </Link>
            </li>
            <li>
                <Link href={privacy()} className={linkClass}>
                    {t('legal.privacy.title')}
                </Link>
            </li>
            {sourceUrl && (
                <li>
                    <a
                        href={sourceUrl}
                        rel="noopener"
                        target="_blank"
                        className={linkClass}
                    >
                        {t('legal.source')}
                    </a>
                </li>
            )}
        </ul>
    );
}
