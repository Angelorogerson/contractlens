import { usePage } from '@inertiajs/react';
import { Clock } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { t } from '@/i18n';

const THRESHOLD_MS = 30_000;

/** Hinweis, wenn eine Analyse länger als 30 s wartet (A-026); wird bei jedem Poll neu berechnet. */
export function WorkerHint({ pendingSince }: { pendingSince: string | null }) {
    const isDemo = Boolean(usePage().props.auth.user?.demo_expires_at);
    const [now, setNow] = useState(() => Date.now());

    useEffect(() => {
        if (pendingSince === null) {
            return;
        }

        const timer = window.setInterval(() => setNow(Date.now()), 5000);

        return () => window.clearInterval(timer);
    }, [pendingSince]);

    if (
        pendingSince === null ||
        now - Date.parse(pendingSince) <= THRESHOLD_MS
    ) {
        return null;
    }

    return (
        <Alert role="status">
            <Clock aria-hidden="true" />
            <AlertDescription>
                {t(
                    isDemo
                        ? 'pages.api.worker_hint_demo'
                        : 'pages.api.worker_hint',
                )}
            </AlertDescription>
        </Alert>
    );
}
