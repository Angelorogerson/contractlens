import { Link } from '@inertiajs/react';
import { ChevronDown, Terminal } from 'lucide-react';
import { useState } from 'react';
import { CopyButton } from '@/components/contractlens/copy-button';
import { t } from '@/i18n';
import { cn } from '@/lib/utils';
import { tokens as tokensIndex } from '@/routes/settings';

/**
 * F10: Fertiger CI-Aufruf für genau diese API. Das Token bleibt ein Platzhalter
 * ($CONTRACTLENS_TOKEN) – der Klartext wird nie in die Seite geschrieben.
 * `--fail-with-body` lässt die Pipeline bei 401/404/422/429 scheitern; `jq -e` nur bei
 * „pass“/„review“ erfolgreich – eine Antwort ohne Urteil zählt also nie als grün.
 */
export function ciCommand(url: string): string {
    return [
        `curl -sS --fail-with-body -X POST "${url}" \\`,
        '  -H "Authorization: Bearer $CONTRACTLENS_TOKEN" \\',
        '  -H "Accept: application/json" \\',
        '  -F "spec=@openapi.yaml" -o result.json',
        'jq -e \'.verdict == "pass" or .verdict == "review"\' result.json',
    ].join('\n');
}

export function CiSnippet({ url }: { url: string }) {
    const [open, setOpen] = useState(false);
    const command = ciCommand(url);

    return (
        <section className="flex flex-col gap-2 panel p-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <button
                    type="button"
                    aria-expanded={open}
                    aria-controls="ci-snippet"
                    onClick={() => setOpen((v) => !v)}
                    className="inline-flex items-center gap-2 rounded-sm font-medium focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <ChevronDown
                        aria-hidden="true"
                        className={cn(
                            'size-4 transition-transform duration-150',
                            !open && '-rotate-90',
                        )}
                    />
                    <Terminal aria-hidden="true" className="size-4" />
                    {t('components.ci_snippet.title')}
                </button>
                {open && (
                    <CopyButton
                        value={command}
                        ariaLabel={t('components.ci_snippet.copy')}
                    />
                )}
            </div>
            <div
                id="ci-snippet"
                hidden={!open}
                className="flex flex-col gap-2 text-sm"
            >
                <p className="text-muted-foreground">
                    {t('components.ci_snippet.lead')}{' '}
                    <Link
                        href={tokensIndex()}
                        className="rounded-sm text-primary underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        {t('components.ci_snippet.tokens_link')}
                    </Link>
                </p>
                <pre
                    tabIndex={0}
                    className="overflow-x-auto rounded-md border bg-muted/50 p-3 font-mono text-xs leading-relaxed"
                >
                    {command}
                </pre>
                <p className="text-muted-foreground">
                    {t('components.ci_snippet.exit')}
                </p>
            </div>
        </section>
    );
}
