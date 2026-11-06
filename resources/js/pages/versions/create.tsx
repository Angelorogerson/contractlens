import { Head, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { breadcrumbsCl } from '@/components/contractlens/breadcrumbs-cl';
import { Dropzone } from '@/components/contractlens/dropzone';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/i18n';
import { store } from '@/routes/apis/versions';

type Props = {
    api: { name: string; slug: string };
    limits: { maxKb: number };
    suggestedLabel: string;
};

type Mode = 'file' | 'text';

// Beispiel-Spezifikationen der Demo (eine Quelle mit dem Seeder), erst bei Bedarf geladen
const examples = {
    v1: () =>
        import('../../../../database/seeders/demo/order-service-v1.yaml?raw'),
    v2: () =>
        import('../../../../database/seeders/demo/order-service-v2.yaml?raw'),
};

/** Version hochladen: Datei per Drag & Drop/Auswahl oder Text einfügen (10.4.5). */
export default function VersionCreate({ api, limits, suggestedLabel }: Props) {
    const [mode, setMode] = useState<Mode>('file');
    const form = useForm<{
        label: string;
        spec_file: File | null;
        spec_text: string;
    }>({ label: suggestedLabel, spec_file: null, spec_text: '' });

    // `spec` enthält alle Issues zeilengetrennt (HandleInertiaRequests::resolveValidationErrors)
    const pageErrors = usePage<{ errors: Record<string, string | undefined> }>()
        .props.errors;
    const [clientError, setClientError] = useState<string | null>(null);
    const specErrors = clientError
        ? [clientError]
        : [
              ...new Set(
                  [
                      form.errors.spec_file,
                      form.errors.spec_text,
                      ...(pageErrors.spec?.split('\n') ?? []),
                  ].filter((m): m is string => Boolean(m)),
              ),
          ];

    const insertExample = async (which: keyof typeof examples) => {
        const { default: raw } = await examples[which]();
        setClientError(null);
        form.setData('spec_text', raw);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        // Komfortprüfung im Client; maßgeblich bleibt die Serverprüfung
        if (
            mode === 'file' &&
            form.data.spec_file &&
            form.data.spec_file.size > limits.maxKb * 1024
        ) {
            setClientError(t('pages.upload.too_large'));

            return;
        }

        setClientError(null);

        // Der Modus wird nicht gesendet; das jeweils andere Feld wird geleert
        form.transform((data) => ({
            label: data.label,
            spec_file: mode === 'file' ? data.spec_file : null,
            spec_text: mode === 'text' ? data.spec_text : '',
        }));
        form.post(store.url(api.slug), { forceFormData: true });
    };

    return (
        <>
            <Head title={t('pages.upload.title')} />
            <div className="mx-auto flex w-full max-w-[1200px] flex-col gap-6 p-4">
                <h1 className="text-2xl font-semibold">
                    {t('pages.upload.title')}
                </h1>
                <form
                    onSubmit={submit}
                    className="flex max-w-3xl flex-col gap-5"
                >
                    <div className="grid max-w-xs gap-2">
                        <Label htmlFor="label">{t('pages.upload.label')}</Label>
                        <Input
                            id="label"
                            required
                            maxLength={50}
                            value={form.data.label}
                            onChange={(e) =>
                                form.setData('label', e.target.value)
                            }
                            className="font-mono"
                        />
                        <InputError message={form.errors.label} />
                    </div>

                    <fieldset className="flex flex-col gap-2">
                        <legend className="mb-2 text-sm font-medium">
                            {t('pages.upload.mode')}
                        </legend>
                        <div className="flex gap-4 text-sm">
                            {(['file', 'text'] as const).map((value) => (
                                <label
                                    key={value}
                                    className="inline-flex items-center gap-2"
                                >
                                    <input
                                        type="radio"
                                        name="mode"
                                        value={value}
                                        checked={mode === value}
                                        onChange={() => {
                                            setMode(value);
                                            setClientError(null);
                                        }}
                                        className="accent-primary"
                                    />
                                    {t(
                                        value === 'file'
                                            ? 'pages.upload.mode_file'
                                            : 'pages.upload.mode_text',
                                    )}
                                </label>
                            ))}
                        </div>
                    </fieldset>

                    {mode === 'file' ? (
                        <Dropzone
                            id="spec_file"
                            file={form.data.spec_file}
                            onFile={(file) => {
                                setClientError(null);
                                form.setData('spec_file', file);
                            }}
                            describedBy="spec-errors"
                            invalid={specErrors.length > 0}
                        />
                    ) : null}
                    {mode === 'file' ? (
                        <p className="text-sm text-muted-foreground">
                            {t('pages.upload.mode_hint')}
                        </p>
                    ) : (
                        <div className="grid gap-2">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <Label htmlFor="spec_text">
                                    {t('pages.upload.text')}
                                </Label>
                                <div className="flex flex-wrap items-center gap-2 text-sm">
                                    <span className="text-muted-foreground">
                                        {t('pages.upload.example')}
                                    </span>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => void insertExample('v1')}
                                    >
                                        {t('pages.upload.example_v1')}
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => void insertExample('v2')}
                                    >
                                        {t('pages.upload.example_v2')}
                                    </Button>
                                </div>
                            </div>
                            <textarea
                                id="spec_text"
                                rows={20}
                                spellCheck={false}
                                value={form.data.spec_text}
                                onChange={(e) =>
                                    form.setData('spec_text', e.target.value)
                                }
                                aria-describedby="spec-errors"
                                aria-invalid={
                                    specErrors.length > 0 || undefined
                                }
                                className="rounded-md border border-input bg-transparent p-3 font-mono text-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            />
                        </div>
                    )}

                    <div id="spec-errors" aria-live="polite">
                        {specErrors.length > 0 && (
                            <div className="flex flex-col gap-1 rounded-md border border-destructive/40 p-3">
                                <p className="text-sm font-medium text-red-600 dark:text-red-400">
                                    {t('pages.upload.errors')}
                                </p>
                                <ul className="flex flex-col gap-1">
                                    {specErrors.map((message) => (
                                        <li
                                            key={message}
                                            className="font-mono text-xs break-all text-red-600 dark:text-red-400"
                                        >
                                            {message}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </div>

                    <div>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing
                                ? t('pages.upload.submitting')
                                : t('pages.upload.submit')}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

VersionCreate.layout = (props: Props) => ({
    breadcrumbs: breadcrumbsCl(props.api, undefined, t('pages.upload.title')),
});
