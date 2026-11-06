import { RefreshCw, TriangleAlert } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import type { StatusPollState } from '@/hooks/use-status-poll';
import { t } from '@/i18n';

/** Hinweis, wenn die automatische Aktualisierung gestoppt hat (Zeitlimit oder Serverfehler). */
export function PollStatusHint({
    state,
    onRetry,
}: {
    state: StatusPollState;
    onRetry: () => void;
}) {
    if (state !== 'stalled' && state !== 'error') {
        return null;
    }

    return (
        <Alert>
            <TriangleAlert aria-hidden="true" />
            <AlertDescription className="flex flex-wrap items-center justify-between gap-3">
                <span>
                    {state === 'error' ? t('poll.error') : t('poll.stalled')}
                </span>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={onRetry}
                >
                    <RefreshCw aria-hidden="true" />
                    {t('poll.retry')}
                </Button>
            </AlertDescription>
        </Alert>
    );
}
