import { router } from '@inertiajs/react';
import { BadgeCheck, Download, ListPlus } from 'lucide-react';
import { useId, useState } from 'react';
import { CopyButton } from '@/components/contractlens/copy-button';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { t } from '@/i18n';
import { countLines, xsrfToken } from '@/lib/usage-list';
import type { ImportMode, ResolveResult } from '@/lib/usage-list';
import {
    confirm as usageConfirm,
    download as usageDownload,
    resolve as usageResolve,
} from '@/routes/apis/consumers/usage';

type Params = { api: string; consumer: number };

export type UsageConfirmation = {
    confirmed_at: string | null;
    age_days: number | null;
    stale: boolean;
};

/**
 * F8: Liste einfügen und serverseitig gegen die Baum-Version auflösen. Bekannte Orte gehen an
 * `onImport` (Formularauswahl), unbekannte und ungültige Zeilen werden mit Zeilennummer gelistet.
 * Kein eigenes <form>: der Bereich liegt im Consumer-Formular, gespeichert wird mit „Speichern“.
 */
export function UsageImport({
    params,
    maxLines,
    onImport,
}: {
    params: Params;
    maxLines: number;
    onImport: (resolved: string[], mode: ImportMode) => void;
}) {
    const id = useId();
    const [text, setText] = useState('');
    const [mode, setMode] = useState<ImportMode>('add');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [result, setResult] = useState<ResolveResult | null>(null);

    const submit = async () => {
        const count = countLines(text);
        setResult(null);

        if (count === 0) {
            setError(t('pages.usage_list.import.empty'));

            return;
        }

        if (count > maxLines) {
            setError(
                t('pages.usage_list.import.too_many', { count, max: maxLines }),
            );

            return;
        }

        setBusy(true);
        setError(null);

        try {
            const token = xsrfToken(document.cookie);
            const response = await fetch(usageResolve.url(params), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(token ? { 'X-XSRF-TOKEN': token } : {}),
                },
                body: JSON.stringify({ text }),
            });
            const body = (await response.json().catch(() => null)) as
                | (ResolveResult & {
                      message?: string;
                      errors?: { text?: string[] };
                  })
                | null;

            if (!response.ok || body === null) {
                // Nur Validierungsmeldungen (422) sind deutsche Servertexte; sonst allgemeiner Hinweis
                setError(
                    (response.status === 422
                        ? (body?.errors?.text?.[0] ?? body?.message)
                        : undefined) ?? t('pages.usage_list.import.error'),
                );

                return;
            }

            setResult(body);

            if (body.resolved.length > 0) {
                onImport(body.resolved, mode);
            }
        } catch {
            setError(t('pages.usage_list.import.error'));
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className="flex flex-col gap-3 rounded-md border p-4">
            <div>
                <h3 className="font-medium">
                    {t('pages.usage_list.import.heading')}
                </h3>
                <p id={`${id}-hint`} className="text-sm text-muted-foreground">
                    {t('pages.usage_list.import.hint', { max: maxLines })}
                </p>
            </div>
            <div className="grid gap-2">
                <Label htmlFor={`${id}-text`}>
                    {t('pages.usage_list.import.label')}
                </Label>
                <textarea
                    id={`${id}-text`}
                    rows={6}
                    spellCheck={false}
                    value={text}
                    onChange={(e) => setText(e.target.value)}
                    aria-describedby={
                        error ? `${id}-hint ${id}-error` : `${id}-hint`
                    }
                    aria-invalid={error ? true : undefined}
                    className="native-field font-mono text-xs"
                />
                <InputError id={`${id}-error`} message={error ?? undefined} />
            </div>
            <fieldset className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                <legend className="mb-1 text-sm font-medium">
                    {t('pages.usage_list.import.mode')}
                </legend>
                {(['add', 'replace'] as const).map((value) => (
                    <label key={value} className="flex items-center gap-2">
                        <input
                            type="radio"
                            name={`${id}-mode`}
                            value={value}
                            checked={mode === value}
                            onChange={() => setMode(value)}
                            className="accent-primary"
                        />
                        {t(`pages.usage_list.import.mode_${value}`)}
                    </label>
                ))}
            </fieldset>
            <div>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={busy}
                    onClick={() => void submit()}
                >
                    <ListPlus aria-hidden="true" />
                    {busy
                        ? t('pages.usage_list.import.submitting')
                        : t('pages.usage_list.import.submit')}
                </Button>
            </div>
            {/* Live-Region: Ergebnis wird angesagt, ohne den Fokus zu verschieben */}
            <div role="status" aria-live="polite" className="text-sm">
                {result && <ImportResult result={result} />}
            </div>
        </div>
    );
}

function ImportResult({ result }: { result: ResolveResult }) {
    const label = result.version.label;

    return (
        <div className="flex flex-col gap-2">
            <p>
                {result.resolved.length > 0
                    ? t('pages.usage_list.import.result', {
                          count: result.resolved.length,
                          label,
                      })
                    : t('pages.usage_list.import.result_none', { label })}
            </p>
            {result.unknown.length > 0 && (
                <LineList
                    title={t('pages.usage_list.import.unknown', { label })}
                    lines={result.unknown}
                />
            )}
            {result.invalid.length > 0 && (
                <LineList
                    title={t('pages.usage_list.import.invalid')}
                    lines={result.invalid}
                />
            )}
        </div>
    );
}

function LineList({
    title,
    lines,
}: {
    title: string;
    lines: ResolveResult['unknown'];
}) {
    return (
        <div>
            <p className="font-medium text-amber-900 dark:text-amber-100">
                {title}
            </p>
            <ul className="mt-1 flex flex-col gap-1">
                {lines.map((line) => (
                    <li key={line.line} className="flex flex-wrap gap-2">
                        <span className="text-muted-foreground">
                            {t('pages.usage_list.import.line', {
                                line: line.line,
                            })}
                        </span>
                        <code className="font-mono text-xs break-all">
                            {line.text}
                        </code>
                    </li>
                ))}
            </ul>
        </div>
    );
}

/** F8: gespeicherte Nutzung im Anzeigeformat – kopierbar und als .txt. */
export function UsageExport({
    params,
    text,
}: {
    params: Params;
    text: string;
}) {
    const id = useId();

    return (
        <div className="flex flex-col gap-3 rounded-md border p-4">
            <div>
                <h3 className="font-medium">
                    {t('pages.usage_list.export.heading')}
                </h3>
                <p id={`${id}-hint`} className="text-sm text-muted-foreground">
                    {t('pages.usage_list.export.hint')}
                </p>
            </div>
            {text === '' ? (
                <p className="text-sm text-muted-foreground">
                    {t('pages.usage_list.export.empty')}
                </p>
            ) : (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor={`${id}-text`}>
                            {t('pages.usage_list.export.label')}
                        </Label>
                        <textarea
                            id={`${id}-text`}
                            readOnly
                            rows={Math.min(8, text.split('\n').length + 1)}
                            spellCheck={false}
                            value={text}
                            aria-describedby={`${id}-hint`}
                            className="native-field font-mono text-xs"
                        />
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <CopyButton
                            value={text}
                            ariaLabel={t('pages.usage_list.export.label')}
                        />
                        <Button asChild variant="outline" size="sm">
                            <a href={usageDownload.url(params)} download>
                                <Download aria-hidden="true" />
                                {t('pages.usage_list.export.download')}
                            </a>
                        </Button>
                    </div>
                </>
            )}
        </div>
    );
}

/** F9: Stand der Bestätigung und Button, der nur den Zeitstempel setzt. */
export function UsageConfirm({
    params,
    confirmation,
    disabled,
}: {
    params: Params;
    confirmation: UsageConfirmation;
    disabled?: boolean;
}) {
    const [busy, setBusy] = useState(false);

    return (
        <div className="flex flex-wrap items-center gap-3 text-sm">
            <span
                className={
                    confirmation.stale
                        ? 'text-amber-900 dark:text-amber-100'
                        : 'text-muted-foreground'
                }
            >
                {confirmationText(confirmation)}
                {confirmation.stale &&
                    ` ${t('pages.usage_list.confirm.stale_hint')}`}
            </span>
            <Button
                type="button"
                variant="outline"
                size="sm"
                disabled={busy || disabled}
                onClick={() =>
                    router.post(
                        usageConfirm.url(params),
                        {},
                        {
                            preserveScroll: true,
                            // Ungespeicherte Formularänderungen bleiben erhalten
                            preserveState: true,
                            onStart: () => setBusy(true),
                            onFinish: () => setBusy(false),
                        },
                    )
                }
            >
                <BadgeCheck aria-hidden="true" />
                {t('pages.usage_list.confirm.button')}
            </Button>
        </div>
    );
}

function confirmationText(confirmation: UsageConfirmation): string {
    if (confirmation.age_days === null) {
        return t('pages.usage_list.confirm.never');
    }

    return confirmation.age_days === 0
        ? t('pages.usage_list.confirm.today')
        : t('pages.usage_list.confirm.at', { days: confirmation.age_days });
}
