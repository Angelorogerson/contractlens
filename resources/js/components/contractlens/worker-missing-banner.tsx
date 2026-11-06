import { Link, usePage } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { t } from '@/i18n';
import { status } from '@/routes';

/**
 * Funktion 10: dezenter Hinweis, wenn Jobs warten und seit über 2 Minuten kein Worker-Lebenszeichen
 * kam. Die Prop `workerMissing` ist eine once-Prop (höchstens einmal je Minute berechnet).
 */
export function WorkerMissingBanner() {
    const { workerMissing } = usePage().props;
    const { isCurrentUrl } = useCurrentUrl();

    // Auf der Statusseite selbst steht dasselbe ausführlicher
    if (workerMissing !== true || isCurrentUrl(status())) {
        return null;
    }

    return (
        <div className="px-4 pt-4 md:px-6">
            <Alert>
                <TriangleAlert aria-hidden="true" />
                <AlertTitle>{t('pages.status.banner.title')}</AlertTitle>
                <AlertDescription className="flex flex-wrap items-center gap-x-2">
                    <span>{t('pages.status.banner.text')}</span>
                    <Link
                        href={status()}
                        className="rounded-sm text-primary underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        {t('pages.status.banner.link')}
                    </Link>
                </AlertDescription>
            </Alert>
        </div>
    );
}
