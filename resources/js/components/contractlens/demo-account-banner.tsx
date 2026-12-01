import { usePage } from '@inertiajs/react';
import { Clock } from 'lucide-react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { t } from '@/i18n';

/**
 * Öffentliche Demo: Hinweis, dass dieses Besucher-Konto befristet ist und Kontodaten gesperrt sind.
 */
export function DemoAccountBanner() {
    const { auth } = usePage().props;
    const expires = auth?.user?.demo_expires_at;

    if (!expires) {
        return null;
    }

    const date = new Date(expires).toLocaleString('de-DE', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

    return (
        <div className="px-4 pt-4 md:px-6" data-testid="demo-account-banner">
            <Alert>
                <Clock aria-hidden="true" />
                <AlertTitle>{t('demo.banner_title')}</AlertTitle>
                <AlertDescription>
                    {t('demo.banner_text', { date })}
                </AlertDescription>
            </Alert>
        </div>
    );
}
