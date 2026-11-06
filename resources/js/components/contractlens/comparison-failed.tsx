import { router } from '@inertiajs/react';
import { RotateCcw } from 'lucide-react';
import { useState } from 'react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { t } from '@/i18n';
import { retry } from '@/routes/apis/comparisons';

/** F1: Fehlermeldung eines Vergleichs mit „Erneut starten“ (nur Besitzer, nur bei `failed`). */
export function ComparisonFailed({
    api,
    comparison,
    message,
}: {
    api: string;
    comparison: number;
    message: string | null;
}) {
    const [sending, setSending] = useState(false);

    return (
        <Alert variant="destructive">
            <AlertDescription className="flex flex-wrap items-center justify-between gap-3">
                <span>{message ?? t('errors.generic')}</span>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={sending}
                    onClick={() =>
                        router.post(
                            retry.url({ api, comparison }),
                            {},
                            {
                                preserveScroll: true,
                                onStart: () => setSending(true),
                                onFinish: () => setSending(false),
                            },
                        )
                    }
                >
                    <RotateCcw aria-hidden="true" />
                    {sending
                        ? t('pages.comparison.retrying')
                        : t('pages.comparison.retry')}
                </Button>
            </AlertDescription>
        </Alert>
    );
}
