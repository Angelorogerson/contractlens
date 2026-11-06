import { Check, Copy } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { t } from '@/i18n';

export function CopyButton({ value }: { value: string }) {
    const [state, setState] = useState<'idle' | 'copied' | 'failed'>('idle');
    const copied = state === 'copied';

    // Zwischenablage fehlt über http oder wird verweigert: dann sichtbar melden statt still scheitern
    const copy = async () => {
        try {
            await navigator.clipboard.writeText(value);
            setState('copied');
        } catch {
            setState('failed');
        }

        window.setTimeout(() => setState('idle'), 2500);
    };

    return (
        <Button
            type="button"
            variant="outline"
            size="sm"
            onClick={() => void copy()}
        >
            {copied ? (
                <Check className="size-4" aria-hidden="true" />
            ) : (
                <Copy className="size-4" aria-hidden="true" />
            )}
            <span aria-live="polite">
                {state === 'copied'
                    ? t('common.copied')
                    : state === 'failed'
                      ? t('common.copy_failed')
                      : t('common.copy')}
            </span>
        </Button>
    );
}
