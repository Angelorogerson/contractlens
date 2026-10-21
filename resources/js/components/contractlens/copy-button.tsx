import { Check, Copy } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { t } from '@/i18n';

export function CopyButton({ value }: { value: string }) {
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        await navigator.clipboard.writeText(value);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 2000);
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
                {copied ? t('common.copied') : t('common.copy')}
            </span>
        </Button>
    );
}
