import { t } from '@/i18n';

/** Vorher/Nachher als JSON in Monospace (E-42); null erscheint als „—“. */
export function CodeBlock({ label, value }: { label: string; value: unknown }) {
    return (
        <figure className="flex min-w-0 flex-col gap-1">
            <figcaption className="text-xs font-medium text-muted-foreground">
                {label}
            </figcaption>
            <pre
                tabIndex={0}
                className="overflow-x-auto rounded-md border bg-muted/50 p-3 font-mono text-xs leading-relaxed"
            >
                <code>
                    {value === null || value === undefined
                        ? t('common.none')
                        : JSON.stringify(value, null, 2)}
                </code>
            </pre>
        </figure>
    );
}
