import { Check, Copy } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { t } from '@/i18n';

/** Kopiert `value`; `label`/`ariaLabel` für Kontexte, in denen „Kopieren“ allein unklar wäre. */
export function CopyButton({
    value,
    label,
    ariaLabel,
}: {
    value: string;
    label?: string;
    ariaLabel?: string;
}) {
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
        <>
            <Button
                type="button"
                variant="outline"
                size="sm"
                aria-label={ariaLabel}
                onClick={() => void copy()}
            >
                {copied ? (
                    <Check className="size-4" aria-hidden="true" />
                ) : (
                    <Copy className="size-4" aria-hidden="true" />
                )}
                <span>
                    {state === 'copied'
                        ? t('common.copied')
                        : state === 'failed'
                          ? t('common.copy_failed')
                          : (label ?? t('common.copy'))}
                </span>
            </Button>
            {/* Statusansage außerhalb des Buttons: ein aria-label am Button würde sie sonst überdecken */}
            <span role="status" className="sr-only">
                {state === 'copied'
                    ? t('common.copied')
                    : state === 'failed'
                      ? t('common.copy_failed')
                      : ''}
            </span>
        </>
    );
}
