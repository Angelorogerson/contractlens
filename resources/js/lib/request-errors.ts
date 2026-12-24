import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import { t } from '@/i18n';

/**
 * Antworten, die keine Inertia-Seite sind (429, 419, 5xx) und Netzwerkausfälle als kurze Meldung zeigen.
 * Ohne das öffnet Inertia die Fehlerseite in einem Rahmen über der App bzw. schweigt bei Netzwerkfehlern.
 */
export function handleRequestErrors(): void {
    router.on('httpException', (event) => {
        event.preventDefault();
        toast.error(t(`errors.${errorKey(event.detail.response.status)}`));
    });

    router.on('networkError', (event) => {
        event.preventDefault();
        toast.error(t('errors.offline'));
    });
}

export function errorKey(status: number): string {
    switch (status) {
        case 403:
            return 'forbidden';
        case 404:
            return 'not_found';
        case 419:
            return 'expired';
        case 429:
            return 'rate_limited';
        default:
            return 'server';
    }
}
